    <?php
    /**
     * API Notes - Compatible PHP 5.5+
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
    $user_id  = $_SESSION['user_id'];
    $book_id  = isset($_POST['book_id']) ? trim($_POST['book_id']) : '';
    $rating   = isset($_POST['rating'])  ? (int)$_POST['rating']  : 0;

    if (empty($book_id) || $rating < 1 || $rating > 5) {
        echo json_encode(array('success'=>false,'message'=>'Donnees invalides'));
        exit;
    }

    try {
        // Upsert : inserer ou mettre a jour
        $q = $db->prepare("INSERT INTO ratings (user_id, book_id, rating, is_approved, created_at)
                        VALUES (:uid, :bid, :r, 1, NOW())
                        ON DUPLICATE KEY UPDATE rating=:r2, updated_at=NOW()");
        $q->execute(array(':uid'=>$user_id,':bid'=>$book_id,':r'=>$rating,':r2'=>$rating));

        // Recalculer la moyenne manuellement (trigger peut ne pas exister)
        $qm = $db->prepare("UPDATE books SET
            average_rating = COALESCE((SELECT AVG(rating) FROM ratings WHERE book_id=:bid AND is_approved=1), 0),
            rating_count   = (SELECT COUNT(*) FROM ratings WHERE book_id=:bid2 AND is_approved=1)
            WHERE id=:bid3");
        $qm->execute(array(':bid'=>$book_id,':bid2'=>$book_id,':bid3'=>$book_id));

        // Recuperer la nouvelle moyenne
        $qs = $db->prepare("SELECT average_rating, rating_count FROM books WHERE id=:bid LIMIT 1");
        $qs->execute(array(':bid'=>$book_id));
        $stats = $qs->fetch(PDO::FETCH_ASSOC);

        echo json_encode(array(
            'success'        => true,
            'message'        => 'Note enregistree !',
            'user_rating'    => $rating,
            'average_rating' => $stats ? round((float)$stats['average_rating'],1) : 0,
            'rating_count'   => $stats ? (int)$stats['rating_count'] : 0,
        ));
    } catch (Exception $e) {
        echo json_encode(array('success'=>false,'message'=>$e->getMessage()));
    }