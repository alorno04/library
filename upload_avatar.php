<?php
/**
 * BIBLIOTHEQUE NUMERIQUE - Upload Avatar
 * Compatible PHP 5.5+
 * Retourne JSON
 */

define('AKANATE_ACCESS', true);
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');

// Verifier connexion
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(array('success' => false, 'message' => 'Non connecte'));
    exit;
}

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    $err = isset($_FILES['avatar']) ? $_FILES['avatar']['error'] : 'aucun fichier';
    echo json_encode(array('success' => false, 'message' => 'Erreur upload: ' . $err));
    exit;
}

$file     = $_FILES['avatar'];
$user_id  = $_SESSION['user_id'];
$max_size = 2 * 1024 * 1024; // 2 Mo

// Verifier la taille
if ($file['size'] > $max_size) {
    echo json_encode(array('success' => false, 'message' => 'Fichier trop volumineux (max 2 Mo)'));
    exit;
}

// Verifier le type
$allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
$allowed_exts  = array('jpg', 'jpeg', 'png', 'gif', 'webp');
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

// Verifier l'extension et le type MIME reel
$finfo_func = false;
if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $real_mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $finfo_func = true;
}

if (!in_array($ext, $allowed_exts)) {
    echo json_encode(array('success' => false, 'message' => 'Format non supporte. Utilisez JPG, PNG, GIF ou WEBP'));
    exit;
}

if ($finfo_func && !in_array($real_mime, $allowed_types)) {
    echo json_encode(array('success' => false, 'message' => 'Type de fichier invalide'));
    exit;
}

// Creer le dossier si absent
$upload_dir = __DIR__ . '/uploads/avatars/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Nom de fichier unique
$new_name = 'avatar_' . md5($user_id . time()) . '.' . $ext;
$dest     = $upload_dir . $new_name;

// Redimensionner si GD est disponible
if (function_exists('imagecreatefromjpeg') && in_array($ext, array('jpg','jpeg','png','gif'))) {
    $ok = redimensionner_image($file['tmp_name'], $dest, $ext, 200, 200);
} else {
    $ok = move_uploaded_file($file['tmp_name'], $dest);
}

if (!$ok) {
    echo json_encode(array('success' => false, 'message' => 'Erreur lors de la sauvegarde'));
    exit;
}

// Mettre a jour en base
try {
    $database = new Database();
    $db = $database->getConnection();

    // Recuperer l'ancien avatar pour le supprimer
    $q = $db->prepare("SELECT avatar FROM users WHERE id = :id LIMIT 1");
    $q->execute(array(':id' => $user_id));
    $old = $q->fetch(PDO::FETCH_ASSOC);
    if ($old && !empty($old['avatar'])) {
        $old_path = __DIR__ . '/' . ltrim($old['avatar'], '/');
        if (file_exists($old_path) && strpos($old_path, 'uploads/avatars/') !== false) {
            @unlink($old_path);
        }
    }

    // Sauvegarder le nouveau
    $avatar_url = 'uploads/avatars/' . $new_name;
    $q = $db->prepare("UPDATE users SET avatar = :avatar WHERE id = :id");
    $q->execute(array(':avatar' => $avatar_url, ':id' => $user_id));

    // Mettre a jour la session
    $_SESSION['avatar'] = $avatar_url;

    echo json_encode(array(
        'success' => true,
        'avatar'  => $avatar_url,
        'message' => 'Photo de profil mise a jour !'
    ));

} catch (Exception $e) {
    echo json_encode(array('success' => false, 'message' => 'Erreur base de donnees: ' . $e->getMessage()));
}

// Fonction redimensionnement image
function redimensionner_image($src, $dest, $ext, $w_max, $h_max) {
    if ($ext === 'jpg' || $ext === 'jpeg') {
        $img = @imagecreatefromjpeg($src);
    } elseif ($ext === 'png') {
        $img = @imagecreatefrompng($src);
    } elseif ($ext === 'gif') {
        $img = @imagecreatefromgif($src);
    } else {
        return move_uploaded_file($src, $dest);
    }

    if (!$img) return move_uploaded_file($src, $dest);

    $w_orig = imagesx($img);
    $h_orig = imagesy($img);

    // Calculer nouvelles dimensions (carree centree)
    $size = min($w_orig, $h_orig);
    $x    = (int)(($w_orig - $size) / 2);
    $y    = (int)(($h_orig - $size) / 2);

    $thumb = imagecreatetruecolor($w_max, $h_max);

    // Transparence pour PNG
    if ($ext === 'png') {
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        imagefilledrectangle($thumb, 0, 0, $w_max, $h_max, $transparent);
    }

    imagecopyresampled($thumb, $img, 0, 0, $x, $y, $w_max, $h_max, $size, $size);

    if ($ext === 'jpg' || $ext === 'jpeg') {
        $ok = imagejpeg($thumb, $dest, 88);
    } elseif ($ext === 'png') {
        $ok = imagepng($thumb, $dest, 8);
    } else {
        $ok = imagegif($thumb, $dest);
    }

    imagedestroy($img);
    imagedestroy($thumb);
    return $ok;
}