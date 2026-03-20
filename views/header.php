    <?php
    /**
     * BIBLIOTHÈQUE NUMÉRIQUE
     * Template Header - Navigation et Meta Tags
     */

    if (!defined('AKANATE_ACCESS')) { define('AKANATE_ACCESS', true); }
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    // Charger avatar depuis session
    $_nav_avatar = isset($_SESSION['avatar']) ? $_SESSION['avatar'] : '';

    $page_title       = isset($page_title)       ? $page_title       : 'Bibliothèque Numérique - Lire, Découvrir, Partager';
    $page_description = isset($page_description) ? $page_description : 'Bibliothèque numérique moderne : des milliers de livres éducatifs, culturels et informatifs accessibles partout.';
    $page_courante    = isset($page_courante)     ? $page_courante    : 'accueil';
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="keywords" content="bibliothèque numérique, livres, éducation, culture, lecture en ligne">

    <!-- Open Graph -->
    <meta property="og:title"       content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta property="og:type"        content="website">

    <!-- Favicon SVG -->
    <link rel="icon" type="image/svg+xml"
            href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%23b83232'/><text y='.9em' font-size='65' x='18'>📖</text></svg>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;0,700;1,300;1,400;1,600&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <link rel="stylesheet" href="assets/css/responsive.css">

    <?php if (isset($css_page)): ?>
    <style><?php echo $css_page; ?></style>
    <?php endif; ?>
    </head>
    <body>

    <!-- Barre de progression scroll -->
    <div id="barre-scroll"></div>

    <!-- Loader -->
    <div id="loader">
    <div class="loader-icone"><i class="fas fa-book-open"></i></div>
    <div class="loader-titre">Bibliothèque Numérique</div>
    <div class="loader-barre"><div class="loader-barre-fill"></div></div>
    </div>

    <!-- ═══ NAVIGATION ═══════════════════════════════ -->
    <nav class="nav" role="navigation" aria-label="Navigation principale">
    <div class="nav-interieur">

        <!-- Logo -->
        <a href="index.php" class="logo" aria-label="Bibliothèque Numérique - Accueil">
        <div class="logo-carre"><i class="fas fa-book-open"></i></div>
        <div class="logo-meta">
            <span>Bibliothèque</span>
            <span class="logo-soustitre">Numérique</span>
        </div>
        </a>

        <!-- Liens -->
        <ul class="nav-liens" role="list">
        <li><a href="index.php"      class="<?php echo $page_courante === 'accueil'      ? 'actif' : ''; ?>">Accueil</a></li>
        <li><a href="#collections"   class="<?php echo $page_courante === 'collections'  ? 'actif' : ''; ?>">Collections</a></li>
        <li><a href="#categories"    class="<?php echo $page_courante === 'categories'   ? 'actif' : ''; ?>">Catégories</a></li>
        <li><a href="#a-propos"      class="<?php echo $page_courante === 'apropos'      ? 'actif' : ''; ?>">À propos</a></li>

        <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
            <li class="nav-user-wrap">
            <div class="nav-user" role="button" tabindex="0" aria-haspopup="true">
                <div class="nav-user-av" style="overflow:hidden;padding:0;">
                <?php if (!empty($_nav_avatar)): ?>
                    <img src="<?php echo htmlspecialchars($_nav_avatar); ?>"
                        style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt=""
                        onerror="this.style.display='none';this.nextSibling.style.display='';">
                    <i class="fas fa-user" style="display:none;"></i>
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
                </div>
                <span><?php echo htmlspecialchars(isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Mon compte'); ?></span>
                <i class="fas fa-chevron-down" style="font-size:.6rem;opacity:.6;"></i>
            </div>
            <div class="nav-dropdown" role="menu">
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="dashboard_admin.php" role="menuitem"><i class="fas fa-chart-bar"></i> Tableau de bord</a>
                <?php endif; ?>
                <a href="profile.php" role="menuitem"><i class="fas fa-user-circle"></i> Mon profil</a>
                <a href="mes-livres.php" role="menuitem"><i class="fas fa-bookmark"></i> Mes livres</a>
                <div class="nav-separateur"></div>
                <a href="logout.php" role="menuitem"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
            </li>
        <?php else: ?>
            <li><a href="login.php" class="nav-connexion">Connexion</a></li>
        <?php endif; ?>
        </ul>

        <!-- Hamburger mobile -->
        <button class="hamburger" aria-label="Menu" aria-expanded="false" aria-controls="nav-liens">
        <span></span><span></span><span></span>
        </button>

    </div>
    </nav>

    <!-- Flash messages -->
    <?php if (isset($_SESSION['flash_message'])): ?>
    <div class="flash <?php echo htmlspecialchars(isset($_SESSION['flash_type']) ? $_SESSION['flash_type'] : 'info'); ?>" role="alert">
    <i class="flash-icone fas fa-<?php
        $type = isset($_SESSION['flash_type']) ? $_SESSION['flash_type'] : 'info';
        if ($type === 'succes') echo 'check-circle';
        elseif ($type === 'erreur') echo 'exclamation-circle';
        else echo 'info-circle';
    ?>"></i>
    <span class="flash-texte"><?php echo htmlspecialchars($_SESSION['flash_message']); ?></span>
    <button class="flash-fermer" aria-label="Fermer"><i class="fas fa-times"></i></button>
    </div>
    <?php
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    endif;
    ?>

    <!-- Contenu principal -->
    <main role="main">