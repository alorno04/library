    <?php
    /**
     * API Likes commentaires - Compatible PHP 5.5+
     */
    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/../config/database.php';
    header('Content-Type: application/json; charset=UTF-8');

    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        echo json_encode(array('success'=>false,'message'=>'Connexion requise'));
        exit;
    }

    $database   = new Database();
    $db         = $database->getConnection();
    $user_id    = $_SESSION['user_id'];
    $comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;

    if ($comment_id < 1) {
        echo json_encode(array('success'=>false,'message'=>'ID invalide'));
        exit;
    }

    try {
        // Verifier si deja like
        $q = $db->prepare("SELECT id FROM comment_likes WHERE user_id=:uid AND comment_id=:cid LIMIT 1");
        $q->execute(array(':uid'=>$user_id,':cid'=>$comment_id));
        $already = $q->fetch(PDO::FETCH_ASSOC);

        if ($already) {
            // Retirer le like
            $q2 = $db->prepare("DELETE FROM comment_likes WHERE user_id=:uid AND comment_id=:cid");
            $q2->execute(array(':uid'=>$user_id,':cid'=>$comment_id));
            $db->prepare("UPDATE comments SET likes_count = GREATEST(0, likes_count-1) WHERE id=:cid")
            ->execute(array(':cid'=>$comment_id));
            $liked = false;
        } else {
            // Ajouter le like
            $q2 = $db->prepare("INSERT IGNORE INTO comment_likes (user_id, comment_id, created_at) VALUES (:uid,:cid,NOW())");
            $q2->execute(array(':uid'=>$user_id,':cid'=>$comment_id));
            $db->prepare("UPDATE comments SET likes_count = likes_count+1 WHERE id=:cid")
            ->execute(array(':cid'=>$comment_id));
            $liked = true;
        }

        // Recuperer nouveau compteur
        $ql = $db->prepare("SELECT likes_count FROM comments WHERE id=:cid LIMIT 1");
        $ql->execute(array(':cid'=>$comment_id));
        $lc = $ql->fetch(PDO::FETCH_ASSOC);

        echo json_encode(array(
            'success'     => true,
            'liked'       => $liked,
            'likes_count' => $lc ? (int)$lc['likes_count'] : 0,
        ));
    } catch (Exception $e) {
        echo json_encode(array('success'=>false,'message'=>$e->getMessage()));
    }