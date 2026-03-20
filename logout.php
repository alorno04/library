    <?php
    /**
     * ╔══════════════════════════════════════════════════╗
     * ║   BIBLIOTHÈQUE NUMÉRIQUE AKANATE                ║
     * ║   logout.php — Déconnexion sécurisée            ║
     * ╚══════════════════════════════════════════════════╝
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';

    // ── Supprimer le cookie « se souvenir » ───────────────────────────
    if (isset($_COOKIE['remember_token'])) {
        $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie('remember_token', '', [
            'expires'  => time() - 86400,
            'path'     => '/',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        // TODO : révoquer le token en base de données
    }

    // ── Détruire complètement la session ─────────────────────────────
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 86400,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => 'Strict',
        ]);
    }
    /**
     * BIBLIOTHEQUE NUMERIQUE
     * Deconnexion - Compatible PHP 5.5+
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';

    // Detruire toutes les variables de session
    $_SESSION = array();

    // Detruire le cookie de session - PHP 5.5 compatible
    // setcookie() avec parametres individuels (pas de tableau, pas de syntaxe PHP 8)
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // Supprimer aussi le cookie remember_token si present
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 42000, '/');
    }

    // Detruire la session
    session_destroy();

    // Redirection vers accueil - header() direct, pas de fonction redirect()
    header('Location: index.php');
    exit;

    session_destroy();

    redirect('index.php');