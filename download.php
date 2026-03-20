<?php
/**
 * BIBLIOTHEQUE NUMERIQUE - Telechargement de livres
 * Compatible PHP 5.5+ / WAMP
 */

define('AKANATE_ACCESS', true);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Book.php';

// Verifier connexion
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$book_id = isset($_GET['id']) ? trim($_GET['id']) : '';
if (empty($book_id)) {
    header('Location: livres.php');
    exit;
}

$database = new Database();
$db       = $database->getConnection();
$book     = new Book($db);

if (!$book->readOne($book_id)) {
    $_SESSION['flash_message'] = 'Livre introuvable.';
    $_SESSION['flash_type']    = 'erreur';
    header('Location: livres.php');
    exit;
}

// Controle acces premium
$est_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
if (!$book->is_free && !$est_admin) {
    try {
        $qp = $db->prepare("SELECT is_premium, premium_until FROM users WHERE id = :uid LIMIT 1");
        $qp->execute(array(':uid' => $_SESSION['user_id']));
        $u = $qp->fetch(PDO::FETCH_ASSOC);
        $ok = ($u && $u['is_premium'] == 1 && (empty($u['premium_until']) || strtotime($u['premium_until']) > time()));
    } catch (Exception $e) {
        $ok = true; // Si colonne absente, autoriser
    }
    if (!$ok) {
        $_SESSION['flash_message'] = 'Ce livre est reserve aux membres Premium.';
        $_SESSION['flash_type']    = 'info';
        header('Location: premium.php?book=' . urlencode($book_id));
        exit;
    }
}

// Verifier que le fichier existe
$file_path = $book->file_path;

// Securite : empecher path traversal
$file_path = str_replace(array('..', '\\'), '', $file_path);
$file_path = ltrim($file_path, '/');
$full_path = __DIR__ . '/' . $file_path;

if (empty($file_path) || !file_exists($full_path)) {
    // Si pas de fichier physique, essayer un lien externe
    if (!empty($file_path) && (substr($file_path, 0, 7) === 'http://' || substr($file_path, 0, 8) === 'https://')) {
        // Enregistrer le telechargement
        enregistrerTelechargement($db, $_SESSION['user_id'], $book_id);
        $book->incrementDownloadCount($book_id);
        header('Location: ' . $file_path);
        exit;
    }

    $_SESSION['flash_message'] = 'Le fichier de ce livre n\'est pas encore disponible au telechargement.';
    $_SESSION['flash_type']    = 'info';
    header('Location: reader.php?id=' . urlencode($book_id));
    exit;
}

// Enregistrer le telechargement en base
enregistrerTelechargement($db, $_SESSION['user_id'], $book_id);
$book->incrementDownloadCount($book_id);

// Determiner le type MIME
$ext = strtolower(pathinfo($full_path, PATHINFO_EXTENSION));
$mime_types = array(
    'pdf'  => 'application/pdf',
    'epub' => 'application/epub+zip',
    'mobi' => 'application/x-mobipocket-ebook',
    'txt'  => 'text/plain',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
);
$mime = isset($mime_types[$ext]) ? $mime_types[$ext] : 'application/octet-stream';

// Nom de fichier propre pour le telechargement
$titre_propre = preg_replace('/[^a-zA-Z0-9_\-]/', '_', iconv('UTF-8', 'ASCII//TRANSLIT', $book->title));
$titre_propre = trim($titre_propre, '_');
if (empty($titre_propre)) $titre_propre = 'livre';
$nom_fichier = $titre_propre . '.' . $ext;

// Envoyer le fichier
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $nom_fichier . '"');
header('Content-Length: ' . filesize($full_path));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Nettoyer le buffer de sortie
if (ob_get_level()) ob_end_clean();

readfile($full_path);
exit;

// ── Fonction helper ──────────────────────────────
function enregistrerTelechargement($db, $user_id, $book_id) {
    try {
        if (function_exists('openssl_random_pseudo_bytes')) {
            $token = bin2hex(openssl_random_pseudo_bytes(16));
        } else {
            $token = md5(uniqid(mt_rand(), true));
        }
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : '';

        $q = $db->prepare("INSERT INTO downloads
            (user_id, book_id, download_token, ip_address, user_agent, is_paid, downloaded_at)
            VALUES (:uid, :bid, :tok, :ip, :ua, 0, NOW())");
        $q->execute(array(
            ':uid' => $user_id,
            ':bid' => $book_id,
            ':tok' => $token,
            ':ip'  => $ip,
            ':ua'  => $ua,
        ));
    } catch (Exception $e) {
        error_log('Erreur enregistrement DL: ' . $e->getMessage());
    }
}