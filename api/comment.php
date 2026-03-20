    <?php
    /**
     * API Commentaires - Compatible PHP 5.5+
     * Actions : add, delete, list
     */
    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/../config/database.php';
    header('Content-Type: application/json; charset=UTF-8');

    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        echo json_encode(array('success'=>false,'message'=>'Connexion requise'));
        exit;
    }

    $database = new Database();
    $db       = $database->getConnection();
    $action   = isset($_POST['action']) ? trim($_POST['action']) : (isset($_GET['action']) ? trim($_GET['action']) : '');
    $user_id  = $_SESSION['user_id'];

    // ── LISTER ──────────────────────────────────────
    if ($action === 'list') {
        $book_id = isset($_GET['book_id']) ? trim($_GET['book_id']) : '';
        if (empty($book_id)) { echo json_encode(array('success'=>false,'message'=>'book_id manquant')); exit; }
        try {
            $q = $db->prepare("
                SELECT c.id, c.content, c.created_at, c.likes_count,
                    u.username, u.first_name, u.last_name, u.avatar,
                    (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id=c.id AND cl.user_id=:uid) as user_liked
                FROM comments c
                JOIN users u ON c.user_id = u.id
                WHERE c.book_id = :bid AND c.is_approved = 1 AND c.parent_id IS NULL
                ORDER BY c.created_at DESC
                LIMIT 50
            ");
            $q->bindValue(':bid', $book_id);
            $q->bindValue(':uid', $user_id);
            $q->execute();
            $comments = $q->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(array('success'=>true,'comments'=>$comments));
        } catch (Exception $e) {
            echo json_encode(array('success'=>false,'message'=>$e->getMessage()));
        }
        exit;
    }

    // ── AJOUTER ──────────────────────────────────────
    if ($action === 'add') {
        $book_id = isset($_POST['book_id']) ? trim($_POST['book_id']) : '';
        $content = isset($_POST['content']) ? trim($_POST['content']) : '';
        if (empty($book_id) || empty($content)) { echo json_encode(array('success'=>false,'message'=>'Champs manquants')); exit; }
        if (strlen($content) < 5)  { echo json_encode(array('success'=>false,'message'=>'Commentaire trop court (5 min)')); exit; }
        if (strlen($content) > 1000) { $content = substr($content, 0, 1000); }

        // Anti-flood : max 3 commentaires par heure par utilisateur/livre
        try {
            $qf = $db->prepare("SELECT COUNT(*) as n FROM comments WHERE user_id=:uid AND book_id=:bid AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
            $qf->execute(array(':uid'=>$user_id,':bid'=>$book_id));
            $flood = $qf->fetch(PDO::FETCH_ASSOC);
            if ($flood && $flood['n'] >= 3) {
                echo json_encode(array('success'=>false,'message'=>'Limite atteinte (3 commentaires/heure)'));
                exit;
            }
        } catch (Exception $e) {}

        try {
            $q = $db->prepare("INSERT INTO comments (user_id, book_id, content, is_approved, created_at) VALUES (:uid,:bid,:content,1,NOW())");
            $q->execute(array(':uid'=>$user_id,':bid'=>$book_id,':content'=>htmlspecialchars($content, ENT_QUOTES, 'UTF-8')));
            $new_id = $db->lastInsertId();

            // Recuperer le commentaire avec infos user
            $q2 = $db->prepare("SELECT c.id, c.content, c.created_at, c.likes_count, u.username, u.first_name, u.last_name, u.avatar, 0 as user_liked FROM comments c JOIN users u ON c.user_id=u.id WHERE c.id=:id");
            $q2->execute(array(':id'=>$new_id));
            $new_comment = $q2->fetch(PDO::FETCH_ASSOC);
            echo json_encode(array('success'=>true,'message'=>'Commentaire publie !','comment'=>$new_comment));
        } catch (Exception $e) {
            echo json_encode(array('success'=>false,'message'=>'Erreur: '.$e->getMessage()));
        }
        exit;
    }

    // ── SUPPRIMER (proprio ou admin) ─────────────────
    if ($action === 'delete') {
        $comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
        $est_admin  = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
        try {
            if ($est_admin) {
                $q = $db->prepare("DELETE FROM comments WHERE id=:id");
                $q->execute(array(':id'=>$comment_id));
            } else {
                $q = $db->prepare("DELETE FROM comments WHERE id=:id AND user_id=:uid");
                $q->execute(array(':id'=>$comment_id,':uid'=>$user_id));
            }
            echo json_encode(array('success'=>true,'message'=>'Commentaire supprime'));
        } catch (Exception $e) {
            echo json_encode(array('success'=>false,'message'=>$e->getMessage()));
        }
        exit;
    }

    echo json_encode(array('success'=>false,'message'=>'Action inconnue'));