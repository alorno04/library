    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Newsletter
     * Compatible PHP 5.5+ - Retourne JSON
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';

    header('Content-Type: application/json; charset=UTF-8');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(array('success' => false, 'message' => 'Methode non autorisee'));
        exit;
    }

    $email = isset($_POST['email']) ? trim($_POST['email']) : '';

    if (empty($email)) {
        echo json_encode(array('success' => false, 'message' => 'Veuillez entrer une adresse email'));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(array('success' => false, 'message' => 'Adresse email invalide'));
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    try {
        // Verifier si deja inscrit
        $q = $db->prepare("SELECT id, is_confirmed FROM newsletters WHERE email = :email LIMIT 1");
        $q->execute(array(':email' => $email));
        $existing = $q->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            if ($existing['is_confirmed']) {
                echo json_encode(array('success' => true, 'message' => 'Vous etes deja abonne a notre newsletter !'));
            } else {
                // Marquer comme confirme
                $q2 = $db->prepare("UPDATE newsletters SET is_confirmed = 1 WHERE email = :email");
                $q2->execute(array(':email' => $email));
                echo json_encode(array('success' => true, 'message' => 'Abonnement confirme ! Merci.'));
            }
            exit;
        }

        // Generer token de confirmation
        if (function_exists('openssl_random_pseudo_bytes')) {
            $token = bin2hex(openssl_random_pseudo_bytes(16));
        } else {
            $token = md5(uniqid(mt_rand(), true));
        }

        // Inserer en base
        $q = $db->prepare("INSERT INTO newsletters (email, is_confirmed, token, created_at)
                        VALUES (:email, 1, :token, NOW())");
        $q->execute(array(
            ':email' => $email,
            ':token' => $token,
        ));

        echo json_encode(array(
            'success' => true,
            'message' => 'Merci ! Vous etes bien inscrit a notre newsletter.'
        ));

    } catch (Exception $e) {
        error_log('Newsletter error: ' . $e->getMessage());
        echo json_encode(array('success' => false, 'message' => 'Erreur technique. Veuillez reessayer.'));
    }