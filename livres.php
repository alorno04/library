    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Catalogue
     * Page autonome - compatible PHP 5.5+ / WAMP
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/Book.php';

    $database = new Database();
    $db       = $database->getConnection();

    /* -- Paramètres -- */
    // Pour la recherche : trim() seul, PAS sanitize_input() qui encode HTML et casse le LIKE
    $recherche = isset($_GET['q']) ? trim($_GET['q']) : '';
    $categorie = isset($_GET['categorie']) ? sanitize_input($_GET['categorie']) : '';
    $bloc      = isset($_GET['bloc'])      ? sanitize_input($_GET['bloc'])      : '';
    $gratuit   = (isset($_GET['gratuit']) && $_GET['gratuit'] !== '') ? (int)$_GET['gratuit'] : -1;
    $tri       = isset($_GET['tri'])       ? sanitize_input($_GET['tri'])       : 'recent';
    $page_num  = isset($_GET['p'])         ? max(1,(int)$_GET['p'])             : 1;
    $par_page  = 12;
    $offset    = ($page_num - 1) * $par_page;

    $tris = array(
        'recent' => 'b.created_at DESC',
        'note'   => 'b.average_rating DESC',
        'dl'     => 'b.download_count DESC',
        'titre'  => 'b.title ASC',
    );
    $order_sql = isset($tris[$tri]) ? $tris[$tri] : $tris['recent'];

    /* -- Requêtes -- */
    $where  = array('b.is_active = 1');
    $params = array();
    if ($recherche !== '') { $where[] = '(b.title LIKE :q1 OR b.author LIKE :q2 OR b.description LIKE :q3)'; $params[':q1'] = '%'.$recherche.'%'; $params[':q2'] = '%'.$recherche.'%'; $params[':q3'] = '%'.$recherche.'%'; }
    if ($categorie !== '') { $where[] = 'c.slug = :cat';        $params[':cat']  = $categorie; }
    if ($bloc      !== '') { $where[] = 'b.block_type = :bloc'; $params[':bloc'] = $bloc; }
    if ($gratuit   >= 0)   { $where[] = 'b.is_free = :grat';   $params[':grat'] = $gratuit; }
    $wsql = 'WHERE ' . implode(' AND ', $where);

    $total = 0; $total_pages = 1;
    try {
        $qc = $db->prepare("SELECT COUNT(*) as n FROM books b LEFT JOIN categories c ON b.category_id=c.id $wsql");
        $qc->execute($params);
        $rc = $qc->fetch(PDO::FETCH_ASSOC);
        $total = $rc ? (int)$rc['n'] : 0;
        $total_pages = max(1,(int)ceil($total/$par_page));
    } catch (Exception $e) {}

    $livres = array();
    try {
        $pl = $params; $pl[':lim'] = $par_page; $pl[':off'] = $offset;
        $ql = $db->prepare("SELECT b.*, c.name AS cat_name, c.slug AS cat_slug
            FROM books b LEFT JOIN categories c ON b.category_id=c.id
            $wsql ORDER BY $order_sql LIMIT :lim OFFSET :off");
        foreach ($pl as $k => $v) {
            if ($k===':lim'||$k===':off') $ql->bindValue($k,(int)$v,PDO::PARAM_INT);
            else $ql->bindValue($k,$v);
        }
        $ql->execute();
        $livres = $ql->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    $categories = array();
    try {
        $qcat = $db->prepare("SELECT * FROM categories WHERE parent_id IS NULL AND is_active=1 ORDER BY sort_order");
        $qcat->execute();
        $categories = $qcat->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    function purl($p) { $g = $_GET; $g['p'] = $p; return 'livres.php?'.http_build_query($g); }

    $nom_user   = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
    $est_admin  = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    $connecte   = isset($_SESSION['logged_in']) && $_SESSION['logged_in'];
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue - Bibliothèque Numérique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;0,700;1,300;1,400;1,600&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    /* =====================================================
    RESET COMPLET - pas de dépendance à style.css
    ===================================================== */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 16px; -webkit-font-smoothing: antialiased; scroll-behavior: smooth; }
    body {
        font-family: 'Jost', system-ui, sans-serif;
        background: #f5f2ed;
        color: #1a1d2e;
        line-height: 1.65;
        /* PAS de overflow:hidden - essentiel pour que sticky fonctionne */
    }
    a  { text-decoration: none; color: inherit; }
    img { display: block; max-width: 100%; }
    ul  { list-style: none; }
    button { font-family: 'Jost', sans-serif; border: none; background: none; }

    /* =====================================================
    NAVIGATION FIXE
    ===================================================== */
    .nav {
        position: fixed;
        top: 0; left: 0; right: 0;
        z-index: 1000;
        padding: 1rem 0;
        transition: padding .36s ease, background .36s ease, box-shadow .36s ease;
    }
    .nav.collant {
        padding: .6rem 0;
        background: rgba(245,242,237,.96);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        box-shadow: 0 1px 0 rgba(0,0,0,.07);
    }
    .nav-interieur {
        max-width: 1340px; margin: 0 auto; padding: 0 2rem;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: space-between; justify-content: space-between;
        gap: 1.5rem;
    }
    .logo {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .65rem;
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 1.1rem; font-weight: 600;
        color: #fff;
        transition: color .18s;
    }
    .nav.collant .logo { color: #1a1d2e; }
    .logo-carre {
        width: 32px; height: 32px; background: #b83232; border-radius: 8px;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        font-size: .85rem; color: #fff; -webkit-flex-shrink: 0; flex-shrink: 0;
    }
    .logo-meta { display: -webkit-flex; display: flex; -webkit-flex-direction: column; flex-direction: column; line-height: 1.1; }
    .logo-sub  { font-size: .42rem; letter-spacing: .18em; text-transform: uppercase; opacity: .45; font-family: 'Jost', sans-serif; font-weight: 400; }
    .nav-liens {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .1rem;
    }
    .nav-liens a {
        font-size: .81rem; font-weight: 500; letter-spacing: .03em;
        padding: .45rem .8rem; border-radius: 6px;
        color: rgba(255,255,255,.72);
        transition: color .18s, background .18s;
    }
    .nav.collant .nav-liens a { color: #2c3050; }
    .nav-liens a:hover { background: rgba(255,255,255,.1); color: #fff; }
    .nav.collant .nav-liens a:hover { background: rgba(184,50,50,.08); color: #b83232; }
    .nav-liens a.actif { color: #b83232; font-weight: 600; }
    .nav-cnx {
        padding: .48rem 1.1rem !important;
        background: #b83232 !important;
        color: #fff !important; border-radius: 6px !important;
    }
    .nav-cnx:hover { background: #d43c3c !important; color: #fff !important; }
    .nav-user-wrap { position: relative; }
    .nav-user {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .45rem; padding: .45rem .8rem; border-radius: 6px;
        cursor: pointer; font-size: .81rem; font-weight: 500;
        color: rgba(255,255,255,.72);
        transition: background .18s;
    }
    .nav.collant .nav-user { color: #2c3050; }
    .nav-user:hover { background: rgba(255,255,255,.08); }
    .nav-user-av {
        width: 26px; height: 26px; background: #b83232; border-radius: 50%;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        font-size: .68rem; color: #fff;
    }
    .nav-dropdown {
        position: absolute; top: calc(100% + .5rem); right: 0;
        min-width: 200px; background: #fff; border-radius: 14px;
        box-shadow: 0 20px 50px rgba(0,0,0,.18);
        border: 1px solid rgba(0,0,0,.06);
        padding: .4rem; opacity: 0; visibility: hidden;
        -webkit-transform: translateY(-6px) scale(.97);
        transform: translateY(-6px) scale(.97);
        transition: all .25s ease;
    }
    .nav-user-wrap:hover .nav-dropdown {
        opacity: 1; visibility: visible;
        -webkit-transform: translateY(0) scale(1);
        transform: translateY(0) scale(1);
    }
    .nav-dropdown a {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .55rem; padding: .55rem .85rem; border-radius: 6px;
        font-size: .82rem; color: #2c3050;
        transition: background .15s, color .15s;
    }
    .nav-dropdown a:hover { background: #f5f2ed; color: #b83232; }
    .nav-sep { height: 1px; background: #e8e5e0; margin: .3rem .5rem; }

    /* =====================================================
    PAGE LAYOUT
    ===================================================== */
    .page-catalogue {
        /* padding-top = hauteur de la nav fixe */
        padding-top: 76px;
        min-height: 100vh;
        background: #f5f2ed;
    }
    .wrap {
        max-width: 1300px;
        margin: 0 auto;
        padding: 2rem 2rem 5rem;
    }

    /* =====================================================
    HERO - BANDEAU SOMBRE
    ===================================================== */
    .cat-hero {
        background: #1a1d2e;
        background-image: radial-gradient(ellipse 65% 110% at 85% 50%, rgba(184,50,50,.18), transparent);
        border-radius: 16px;
        padding: 2.8rem 3rem 2.4rem;
        margin-bottom: 2.5rem;
        /* PAS de position:relative sur le hero - évite les conflits de stacking */
    }
    .cat-hero-titre {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 2.1rem; font-weight: 600;
        color: #fff; margin-bottom: .25rem; line-height: 1.1;
    }
    .cat-hero-titre em { font-style: italic; color: #b83232; }
    .cat-hero-sous { font-size: .82rem; color: rgba(255,255,255,.36); margin-bottom: 1.6rem; }
    .rech-form { display: -webkit-flex; display: flex; max-width: 480px; }
    .rech-input {
        -webkit-flex: 1; flex: 1;
        padding: .82rem 1rem;
        background: rgba(255,255,255,.08);
        border: 1px solid rgba(255,255,255,.14);
        border-right: none;
        border-radius: 8px 0 0 8px;
        font-family: 'Jost', sans-serif; font-size: .87rem; color: #fff;
        outline: none;
    }
    .rech-input::placeholder { color: rgba(255,255,255,.3); }
    .rech-btn {
        padding: .82rem 1.3rem;
        background: #b83232; color: #fff; border: none;
        border-radius: 0 8px 8px 0;
        font-size: .85rem; cursor: pointer;
        transition: background .15s;
    }
    .rech-btn:hover { background: #d43c3c; }

    /* =====================================================
    LAYOUT 2 COLONNES - sidebar + grille
    Utilise display:flex simple et propre
    ===================================================== */
    .cat-layout {
        display: -webkit-flex;
        display: flex;
        gap: 2rem;
        -webkit-align-items: flex-start;
        align-items: flex-start;
    }

    /* =====================================================
    SIDEBAR FILTRES
    ===================================================== */
    .sidebar {
        -webkit-flex: 0 0 215px;
        flex: 0 0 215px;
        width: 215px;
        /* sticky fonctionne car body n'a PAS overflow:hidden */
        position: -webkit-sticky;
        position: sticky;
        top: 80px;
    }
    .f-bloc {
        background: #fff;
        border-radius: 12px;
        padding: .95rem;
        margin-bottom: .85rem;
        border: 1px solid #e8e5e0;
    }
    .f-titre {
        font-size: .62rem; font-weight: 700;
        letter-spacing: .14em; text-transform: uppercase;
        color: #b0b4c8; margin-bottom: .6rem;
        padding-bottom: .45rem;
        border-bottom: 1px solid #f0ede8;
    }
    .f-lien {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: space-between; justify-content: space-between;
        padding: .44rem .52rem; border-radius: 6px;
        font-size: .8rem; color: #7b8099;
        margin-bottom: .07rem;
        transition: background .12s, color .12s;
    }
    .f-lien:hover  { background: rgba(184,50,50,.06); color: #b83232; }
    .f-lien.actif  { background: rgba(184,50,50,.09); color: #b83232; font-weight: 600; }
    .f-lien i { width: 14px; text-align: center; margin-right: .38rem; font-size: .72rem; }
    .f-nb {
        font-size: .62rem; background: #f0ede8; color: #b0b4c8;
        border-radius: 10px; padding: .07rem .38rem;
    }
    .f-lien.actif .f-nb { background: rgba(184,50,50,.14); color: #b83232; }
    .btn-eff {
        display: block; width: 100%; padding: .48rem;
        background: #f5f2ed; color: #7b8099;
        border: none; border-radius: 6px; cursor: pointer;
        font-family: 'Jost', sans-serif; font-size: .77rem;
        text-align: center; margin-top: .4rem;
        transition: background .12s, color .12s;
    }
    .btn-eff:hover { background: #e8e5e0; color: #1a1d2e; }

    /* =====================================================
    CONTENU - GRILLE LIVRES
    ===================================================== */
    .contenu {
        -webkit-flex: 1;
        flex: 1;
        min-width: 0; /* empêche le débordement de la grille */
    }
    .toolbar {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: space-between; justify-content: space-between;
        -webkit-flex-wrap: wrap; flex-wrap: wrap;
        gap: .75rem;
        padding: .82rem 1rem;
        background: #fff; border-radius: 10px;
        border: 1px solid #e8e5e0;
        margin-bottom: 1.4rem;
    }
    .nb-res { font-size: .8rem; color: #7b8099; }
    .nb-res strong { color: #1a1d2e; font-weight: 600; }
    .tri-wrap { display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: .45rem; }
    .tri-wrap label { font-size: .77rem; color: #7b8099; }
    .sel-tri {
        padding: .44rem .8rem;
        background: #f5f2ed; border: 1.5px solid #e0ddd8;
        border-radius: 7px;
        font-family: 'Jost', sans-serif; font-size: .79rem; color: #1a1d2e;
        outline: none; cursor: pointer;
    }
    .sel-tri:focus { border-color: #b83232; }

    /* Grille */
    .grille {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(168px, 1fr));
        gap: 1.1rem;
        margin-bottom: 2.2rem;
    }

    /* Carte livre */
    .carte {
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e8e5e0;
        display: block; /* flux normal */
        transition: box-shadow .22s, -webkit-transform .22s;
        transition: box-shadow .22s, transform .22s;
    }
    .carte:hover {
        box-shadow: 0 10px 32px rgba(0,0,0,.1);
        -webkit-transform: translateY(-5px);
        transform: translateY(-5px);
    }
    .couv {
        position: relative;
        padding-bottom: 150%; /* ratio 2:3 */
        overflow: hidden;
    }
    .couv-fond {
        position: absolute; inset: 0;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        font-size: 3rem;
    }
    .couv-fond img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .badge {
        position: absolute; top: .55rem; left: .55rem;
        padding: .16rem .45rem; border-radius: 4px;
        font-size: .57rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: .06em;
        z-index: 2;
    }
    .b-n { background: #b83232; color: #fff; }
    .b-g { background: #166534; color: #fff; }
    .b-p { background: #c8903a; color: #fff; }
    .overlay {
        position: absolute; inset: 0;
        background: rgba(15,17,23,.86);
        display: -webkit-flex; display: flex;
        -webkit-flex-direction: column; flex-direction: column;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        gap: .5rem;
        opacity: 0;
        transition: opacity .2s;
        z-index: 3;
    }
    .carte:hover .overlay { opacity: 1; }
    .btn-lire {
        padding: .46rem 1.1rem;
        background: #b83232; color: #fff;
        border-radius: 6px; font-size: .75rem; font-weight: 600;
        font-family: 'Jost', sans-serif;
    }
    .btn-lire:hover { background: #d43c3c; }
    .corps { padding: .78rem .82rem; }
    .cat-label { font-size: .58rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #b83232; margin-bottom: .18rem; }
    .titre-livre {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: .94rem; font-weight: 600; color: #1a1d2e;
        line-height: 1.2; margin-bottom: .15rem;
        display: -webkit-box; -webkit-line-clamp: 2;
        -webkit-box-orient: vertical; overflow: hidden;
    }
    .auteur { font-size: .7rem; color: #7b8099; margin-bottom: .5rem; }
    .bas {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: space-between; justify-content: space-between;
        font-size: .68rem;
    }
    .note { color: #c8903a; display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: .18rem; }
    .note span { color: #7b8099; }
    .dl   { color: #b0b4c8; }

    /* Vide */
    .vide {
        text-align: center; padding: 4rem 2rem;
        background: #fff; border-radius: 12px;
        color: #7b8099; font-size: .87rem;
    }
    .vide i { font-size: 2.5rem; opacity: .18; display: block; margin-bottom: .85rem; }
    .vide a { color: #b83232; font-weight: 600; }

    /* Pagination */
    .pag {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        gap: .35rem; -webkit-flex-wrap: wrap; flex-wrap: wrap;
    }
    .pag a, .pag span {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        width: 36px; height: 36px; border-radius: 8px;
        font-size: .8rem; font-weight: 500;
        background: #fff; border: 1.5px solid #e0ddd8;
        color: #7b8099;
        transition: background .12s, color .12s, border-color .12s;
    }
    .pag a:hover       { border-color: #b83232; color: #b83232; }
    .pag a.actif       { background: #b83232; border-color: #b83232; color: #fff; }
    .pag a.off         { opacity: .3; pointer-events: none; }
    .pag span.pts      { background: transparent; border-color: transparent; color: #b0b4c8; }

    /* Responsive */
    @media(max-width: 900px) { .sidebar { display: none; } }
    @media(max-width: 560px) {
        .grille { grid-template-columns: repeat(2,1fr); }
        .wrap { padding: 1.5rem 1rem 4rem; }
        .cat-hero { padding: 1.8rem 1.4rem 1.5rem; margin-bottom: 1.8rem; }
    }
    </style>
    </head>
    <body>

    <!-- ====== NAVIGATION ====== -->
    <nav class="nav" id="nav">
    <div class="nav-interieur">
        <a href="index.php" class="logo">
        <div class="logo-carre"><i class="fas fa-book-open"></i></div>
        <div class="logo-meta">
            <span>Bibliothèque</span>
            <span class="logo-sub">Numérique</span>
        </div>
        </a>
        <ul class="nav-liens">
        <li><a href="index.php">Accueil</a></li>
        <li><a href="livres.php" class="actif">Collections</a></li>
        <li><a href="livres.php">Catégories</a></li>
        <?php if ($connecte): ?>
            <li class="nav-user-wrap">
            <div class="nav-user">
                <div class="nav-user-av"><i class="fas fa-user"></i></div>
                <span><?php echo htmlspecialchars($nom_user ?: 'Mon compte'); ?></span>
                <i class="fas fa-chevron-down" style="font-size:.55rem;opacity:.55;"></i>
            </div>
            <div class="nav-dropdown">
                <?php if ($est_admin): ?>
                <a href="dashboard_admin.php"><i class="fas fa-chart-bar"></i> Tableau de bord</a>
                <?php endif; ?>
                <a href="profile.php"><i class="fas fa-user-circle"></i> Mon profil</a>
                <a href="mes-livres.php"><i class="fas fa-bookmark"></i> Mes livres</a>
                <div class="nav-sep"></div>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
            </li>
        <?php else: ?>
            <li><a href="login.php" class="nav-cnx">Connexion</a></li>
        <?php endif; ?>
        </ul>
    </div>
    </nav>

    <!-- ====== PAGE CATALOGUE ====== -->
    <div class="page-catalogue">
    <div class="wrap">

    <!-- 1. HERO BANDEAU -->
    <div class="cat-hero">
        <h1 class="cat-hero-titre">Notre <em>catalogue</em></h1>
        <p class="cat-hero-sous">
        <?php echo number_format($total); ?> livre<?php echo $total>1?'s':''; ?>
        disponible<?php echo $total>1?'s':''; ?>
        </p>
        <form method="GET" action="livres.php" class="rech-form">
        <?php if ($categorie!==''): ?><input type="hidden" name="categorie" value="<?php echo htmlspecialchars($categorie); ?>"><?php endif; ?>
        <?php if ($bloc!==''):      ?><input type="hidden" name="bloc"      value="<?php echo htmlspecialchars($bloc); ?>"><?php endif; ?>
        <?php if ($gratuit>=0):     ?><input type="hidden" name="gratuit"   value="<?php echo $gratuit; ?>"><?php endif; ?>
        <?php if ($tri!=='recent'): ?><input type="hidden" name="tri"       value="<?php echo htmlspecialchars($tri); ?>"><?php endif; ?>
        <input type="text" name="q" class="rech-input"
                placeholder="Titre, auteur, thème..."
                value="<?php echo htmlspecialchars($recherche); ?>">
        <button type="submit" class="rech-btn"><i class="fas fa-search"></i></button>
        </form>
    </div>

    <!-- 2. LAYOUT : SIDEBAR + CONTENU -->
    <div class="cat-layout">

        <!-- SIDEBAR FILTRES -->
        <aside class="sidebar">
        <div class="f-bloc">
            <div class="f-titre">Catégories</div>
            <a href="livres.php" class="f-lien <?php echo ($categorie===''&&$bloc===''&&$gratuit<0)?'actif':''; ?>">
            <span>Toutes</span><span class="f-nb"><?php echo number_format($total); ?></span>
            </a>
            <?php foreach ($categories as $cat): ?>
            <a href="livres.php?categorie=<?php echo urlencode($cat['slug']); ?><?php echo $recherche!==''?'&q='.urlencode($recherche):''; ?>"
            class="f-lien <?php echo $categorie===$cat['slug']?'actif':''; ?>">
            <span><i class="fas <?php echo htmlspecialchars($cat['icon']); ?>"></i><?php echo htmlspecialchars($cat['name']); ?></span>
            <span class="f-nb"><?php echo (int)$cat['nb_titres']; ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="f-bloc">
            <div class="f-titre">Type</div>
            <a href="livres.php?bloc=educatif<?php echo $recherche!==''?'&q='.urlencode($recherche):''; ?>" class="f-lien <?php echo $bloc==='educatif'?'actif':''; ?>">
            <span><i class="fas fa-graduation-cap"></i>Éducatif</span>
            </a>
            <a href="livres.php?bloc=culture<?php echo $recherche!==''?'&q='.urlencode($recherche):''; ?>" class="f-lien <?php echo $bloc==='culture'?'actif':''; ?>">
            <span><i class="fas fa-palette"></i>Culture</span>
            </a>
            <a href="livres.php?bloc=infos<?php echo $recherche!==''?'&q='.urlencode($recherche):''; ?>" class="f-lien <?php echo $bloc==='infos'?'actif':''; ?>">
            <span><i class="fas fa-newspaper"></i>Infos</span>
            </a>
        </div>

        <div class="f-bloc">
            <div class="f-titre">Accès</div>
            <a href="livres.php?gratuit=1<?php echo $categorie!==''?'&categorie='.urlencode($categorie):''; ?>"
            class="f-lien <?php echo $gratuit===1?'actif':''; ?>">
            <span><i class="fas fa-unlock"></i>Gratuit</span>
            </a>
            <a href="livres.php?gratuit=0<?php echo $categorie!==''?'&categorie='.urlencode($categorie):''; ?>"
            class="f-lien <?php echo $gratuit===0?'actif':''; ?>">
            <span><i class="fas fa-star"></i>Premium</span>
            </a>
        </div>

        <?php if ($recherche!==''||$categorie!==''||$bloc!==''||$gratuit>=0): ?>
        <button class="btn-eff" onclick="window.location='livres.php'">
            <i class="fas fa-times"></i> Effacer les filtres
        </button>
        <?php endif; ?>
        </aside>

        <!-- CONTENU PRINCIPAL -->
        <div class="contenu">

        <!-- Barre tri / résultats -->
        <div class="toolbar">
            <p class="nb-res">
            <strong><?php echo number_format($total); ?></strong>
            livre<?php echo $total>1?'s':''; ?>
            <?php if ($recherche!==''): ?>
                pour &laquo; <?php echo htmlspecialchars($recherche); ?> &raquo;
            <?php endif; ?>
            </p>
            <div class="tri-wrap">
            <label>Trier :</label>
            <select class="sel-tri" onchange="window.location.href=this.value">
                <?php
                function triUrl($t,$r,$c) {
                    $u = 'livres.php?tri='.$t;
                    if ($c!=='') $u .= '&categorie='.urlencode($c);
                    if ($r!=='') $u .= '&q='.urlencode($r);
                    return $u;
                }
                ?>
                <option value="<?php echo triUrl('recent',$recherche,$categorie); ?>" <?php echo $tri==='recent'?'selected':''; ?>>Plus récents</option>
                <option value="<?php echo triUrl('note',  $recherche,$categorie); ?>" <?php echo $tri==='note'  ?'selected':''; ?>>Mieux notés</option>
                <option value="<?php echo triUrl('dl',    $recherche,$categorie); ?>" <?php echo $tri==='dl'    ?'selected':''; ?>>Plus téléchargés</option>
                <option value="<?php echo triUrl('titre', $recherche,$categorie); ?>" <?php echo $tri==='titre' ?'selected':''; ?>>Titre A-Z</option>
            </select>
            </div>
        </div>

        <?php if (empty($livres)): ?>
        <!-- RÉSULTAT VIDE -->
        <div class="vide">
            <i class="fas fa-search"></i>
            Aucun livre trouvé.<br>
            <a href="livres.php">Voir tous les livres</a>
        </div>

        <?php else: ?>
        <!-- GRILLE -->
        <div class="grille">
            <?php
            $emojis = array('educatif'=>'fa-book','culture'=>'fa-globe','infos'=>'fa-newspaper');
            $fonds  = array('educatif'=>'#1a2a42','culture'=>'#2a1520','infos'=>'#181b28');
            foreach ($livres as $l):
                $bt    = isset($l['block_type']) ? $l['block_type'] : 'educatif';
                $emoji = isset($emojis[$bt]) ? $emojis[$bt] : 'fa-book';
                $fond  = isset($fonds[$bt])  ? $fonds[$bt]  : '#1a1d2e';
            ?>
            <article class="carte">
            <div class="couv">
                <div class="couv-fond" style="background:<?php echo $fond; ?>">
                <?php if (!empty($l['cover_image'])): ?>
                    <img src="<?php echo htmlspecialchars($l['cover_image']); ?>" alt="">
                <?php else: ?>
                    <i class="fas <?php echo htmlspecialchars($emoji); ?>" style="font-size:2.4rem;color:rgba(255,255,255,.45);"></i>
                <?php endif; ?>
                </div>
                <!-- Badge -->
                <?php if (!empty($l['is_new'])): ?>
                <span class="badge b-n">Nouveau</span>
                <?php elseif (!empty($l['is_free'])): ?>
                <span class="badge b-g">Gratuit</span>
                <?php else: ?>
                <span class="badge b-p">Premium</span>
                <?php endif; ?>
                <!-- Overlay lecture -->
                <div class="overlay">
                <a href="reader.php?id=<?php echo htmlspecialchars($l['id']); ?>" class="btn-lire">
                    <i class="fas fa-book-open"></i> Lire
                </a>
                <a href="download.php?id=<?php echo htmlspecialchars($l['id']); ?>"
                    style="display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.35rem;padding:.38rem .85rem;background:rgba(255,255,255,.12);color:#fff;border-radius:6px;font-size:.73rem;font-weight:500;font-family:Jost,sans-serif;border:1px solid rgba(255,255,255,.2);transition:background .15s;"
                    onmouseover="this.style.background='rgba(255,255,255,.22)'"
                    onmouseout="this.style.background='rgba(255,255,255,.12)'">
                    <i class="fas fa-download"></i> Telecharger
                </a>
                </div>
            </div>
            <div class="corps">
                <?php if (!empty($l['cat_name'])): ?>
                <p class="cat-label"><?php echo htmlspecialchars($l['cat_name']); ?></p>
                <?php endif; ?>
                <h3 class="titre-livre"><?php echo htmlspecialchars($l['title']); ?></h3>
                <p class="auteur"><?php echo htmlspecialchars($l['author']); ?></p>
                <div class="bas">
                <span class="note">
                    <i class="fas fa-star"></i>
                    <span><?php echo number_format((float)$l['average_rating'],1); ?></span>
                </span>
                <span class="dl">
                    <i class="fas fa-download"></i>
                    <?php echo number_format((int)$l['download_count']); ?>
                </span>
                </div>
            </div>
            </article>
            <?php endforeach; ?>
        </div>

        <!-- PAGINATION -->
        <?php if ($total_pages > 1): ?>
        <nav class="pag">
            <a href="<?php echo purl($page_num-1); ?>" class="<?php echo $page_num<=1?'off':''; ?>">
            <i class="fas fa-chevron-left"></i>
            </a>
            <?php
            $d=max(1,$page_num-2); $f=min($total_pages,$page_num+2);
            if ($d>1) { echo '<a href="'.purl(1).'">1</a>'; if ($d>2) echo '<span class="pts">...</span>'; }
            for ($pp=$d;$pp<=$f;$pp++) { echo '<a href="'.purl($pp).'" class="'.($pp===$page_num?'actif':'').'">'.$pp.'</a>'; }
            if ($f<$total_pages) { if ($f<$total_pages-1) echo '<span class="pts">...</span>'; echo '<a href="'.purl($total_pages).'">'.$total_pages.'</a>'; }
            ?>
            <a href="<?php echo purl($page_num+1); ?>" class="<?php echo $page_num>=$total_pages?'off':''; ?>">
            <i class="fas fa-chevron-right"></i>
            </a>
        </nav>
        <?php endif; ?>
        <?php endif; ?>

        </div><!-- /contenu -->
    </div><!-- /cat-layout -->
    </div><!-- /wrap -->
    </div><!-- /page-catalogue -->

    <script>
    // Nav sticky
    var nav = document.getElementById('nav');
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 40) nav.classList.add('collant');
        else nav.classList.remove('collant');
    }, false);
    </script>
    </body>
    </html>