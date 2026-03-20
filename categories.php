    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Page Categories
     * Compatible PHP 5.5+ / WAMP
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';

    $database = new Database();
    $db       = $database->getConnection();

    $categories    = array();
    $sous_cats     = array();
    $nb_par_cat    = array();

    try {
        $q = $db->prepare("SELECT * FROM categories WHERE parent_id IS NULL AND is_active = 1 ORDER BY sort_order");
        $q->execute();
        $categories = $q->fetchAll(PDO::FETCH_ASSOC);

        $qs = $db->prepare("SELECT * FROM categories WHERE parent_id IS NOT NULL AND is_active = 1 ORDER BY sort_order");
        $qs->execute();
        $subs = $qs->fetchAll(PDO::FETCH_ASSOC);
        foreach ($subs as $s) {
            $sous_cats[$s['parent_id']][] = $s;
        }
    } catch (Exception $e) {}

    // Livres recents par categorie (5 par categorie)
    $livres_par_cat = array();
    try {
        $ql = $db->prepare("
            SELECT b.id, b.title, b.author, b.average_rating, b.is_free, b.is_new, b.category_id, b.block_type
            FROM books b
            WHERE b.is_active = 1
            ORDER BY b.created_at DESC
            LIMIT 60
        ");
        $ql->execute();
        $tous = $ql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tous as $l) {
            $cid = (int)$l['category_id'];
            if (!isset($livres_par_cat[$cid])) $livres_par_cat[$cid] = array();
            if (count($livres_par_cat[$cid]) < 5) $livres_par_cat[$cid][] = $l;
        }
    } catch (Exception $e) {}

    $connecte  = isset($_SESSION['logged_in']) && $_SESSION['logged_in'];
    $nom_user  = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
    $est_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

    // Couleurs de fond par slug
    $fonds = array(
        'education'  => '#1a2a42',
        'culture'    => '#2a1520',
        'sciences'   => '#0a2015',
        'actualites' => '#181b28',
        'business'   => '#1a1500',
        'sante'      => '#1a0a14',
    );
    $icones_fa = array(
        'fa-graduation-cap' => 'fa-graduation-cap',
        'fa-palette'        => 'fa-palette',
        'fa-flask'          => 'fa-flask',
        'fa-newspaper'      => 'fa-newspaper',
        'fa-briefcase'      => 'fa-briefcase',
        'fa-heartbeat'      => 'fa-heartbeat',
        'fa-book'           => 'fa-book',
        'fa-globe'          => 'fa-globe',
        'fa-calculator'     => 'fa-calculator',
        'fa-atom'           => 'fa-atom',
        'fa-laptop-code'    => 'fa-laptop-code',
        'fa-leaf'           => 'fa-leaf',
        'fa-landmark'       => 'fa-landmark',
        'fa-brain'          => 'fa-brain',
    );
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Bibliotheque Numerique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;0,700;1,300;1,400;1,600&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    /* -- RESET -- */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 16px; -webkit-font-smoothing: antialiased; }
    body { font-family: 'Jost', system-ui, sans-serif; background: #f5f2ed; color: #1a1d2e; line-height: 1.65; }
    a { text-decoration: none; color: inherit; }
    ul { list-style: none; }
    button { font-family: 'Jost', sans-serif; border: none; background: none; }

    /* -- NAV -- */
    .nav {
        position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
        padding: 1rem 0;
        transition: padding .36s, background .36s, box-shadow .36s;
    }
    .nav.collant {
        padding: .6rem 0;
        background: rgba(245,242,237,.96);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        box-shadow: 0 1px 0 rgba(0,0,0,.07);
    }
    .nav-in {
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
        font-size: 1.1rem; font-weight: 600; color: #fff;
        transition: color .18s;
    }
    .nav.collant .logo { color: #1a1d2e; }
    .logo-sq {
        width: 32px; height: 32px; background: #b83232; border-radius: 8px;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        font-size: .85rem; color: #fff;
    }
    .logo-meta { display: -webkit-flex; display: flex; -webkit-flex-direction: column; flex-direction: column; line-height: 1.1; }
    .logo-sub { font-size: .42rem; letter-spacing: .18em; text-transform: uppercase; opacity: .42; font-family: 'Jost', sans-serif; }
    .nav-links {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .1rem;
    }
    .nav-links a {
        font-size: .81rem; font-weight: 500; letter-spacing: .03em;
        padding: .45rem .8rem; border-radius: 6px;
        color: rgba(255,255,255,.72);
        transition: color .18s, background .18s;
    }
    .nav.collant .nav-links a { color: #2c3050; }
    .nav-links a:hover { background: rgba(255,255,255,.1); color: #fff; }
    .nav.collant .nav-links a:hover { background: rgba(184,50,50,.08); color: #b83232; }
    .nav-links a.actif { color: #b83232 !important; font-weight: 600; }
    .nav-cnx {
        padding: .48rem 1.1rem !important; background: #b83232 !important;
        color: #fff !important; border-radius: 6px !important;
    }
    .nav-cnx:hover { background: #d43c3c !important; }
    .nav-user-wrap { position: relative; }
    .nav-user {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .45rem; padding: .45rem .8rem; border-radius: 6px;
        cursor: pointer; font-size: .81rem; font-weight: 500;
        color: rgba(255,255,255,.72); transition: background .18s;
    }
    .nav.collant .nav-user { color: #2c3050; }
    .nav-user-av {
        width: 26px; height: 26px; background: #b83232; border-radius: 50%;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        font-size: .68rem; color: #fff;
    }
    .nav-dd {
        position: absolute; top: calc(100% + .5rem); right: 0;
        min-width: 200px; background: #fff; border-radius: 14px;
        box-shadow: 0 20px 50px rgba(0,0,0,.18);
        border: 1px solid rgba(0,0,0,.06);
        padding: .4rem; opacity: 0; visibility: hidden;
        -webkit-transform: translateY(-6px); transform: translateY(-6px);
        transition: all .25s ease;
    }
    .nav-user-wrap:hover .nav-dd {
        opacity: 1; visibility: visible;
        -webkit-transform: translateY(0); transform: translateY(0);
    }
    .nav-dd a {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .55rem; padding: .55rem .85rem; border-radius: 6px;
        font-size: .82rem; color: #2c3050;
        transition: background .15s, color .15s;
    }
    .nav-dd a:hover { background: #f5f2ed; color: #b83232; }
    .nav-sep { height: 1px; background: #e8e5e0; margin: .3rem .5rem; }

    /* -- PAGE -- */
    .page { padding-top: 76px; min-height: 100vh; background: #f5f2ed; }
    .wrap { max-width: 1300px; margin: 0 auto; padding: 2.5rem 2rem 5rem; }

    /* -- HERO -- */
    .hero {
        background: #1a1d2e;
        background-image: radial-gradient(ellipse 65% 110% at 85% 50%, rgba(184,50,50,.18), transparent);
        border-radius: 16px;
        padding: 2.8rem 3rem 2.5rem;
        margin-bottom: 3rem;
        text-align: center;
    }
    .hero-titre {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 2.4rem; font-weight: 600;
        color: #fff; margin-bottom: .4rem; line-height: 1.1;
    }
    .hero-titre em { font-style: italic; color: #b83232; }
    .hero-sous { font-size: .88rem; color: rgba(255,255,255,.36); margin-bottom: 1.8rem; }
    .hero-stats {
        display: -webkit-flex; display: flex;
        -webkit-justify-content: center; justify-content: center;
        gap: 2.5rem; -webkit-flex-wrap: wrap; flex-wrap: wrap;
    }
    .hero-stat { text-align: center; }
    .hero-stat-n {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 2.2rem; font-weight: 700; color: #fff;
        display: block; line-height: 1;
    }
    .hero-stat-l { font-size: .68rem; letter-spacing: .12em; text-transform: uppercase; color: rgba(255,255,255,.35); margin-top: .2rem; }

    /* -- CATEGORIE BLOC -- */
    .cat-section { margin-bottom: 3.5rem; }
    .cat-header {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: space-between; justify-content: space-between;
        margin-bottom: 1.2rem; gap: 1rem;
    }
    .cat-header-gauche {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: 1rem;
    }
    .cat-icone-grand {
        width: 48px; height: 48px; border-radius: 12px;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        font-size: 1.2rem; color: #fff;
        -webkit-flex-shrink: 0; flex-shrink: 0;
    }
    .cat-nom {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 1.5rem; font-weight: 600; color: #1a1d2e;
    }
    .cat-nb { font-size: .75rem; color: #7b8099; margin-top: .1rem; }
    .cat-voir-tout {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .4rem; font-size: .8rem; font-weight: 600; color: #b83232;
        border-bottom: 1px solid transparent; padding-bottom: 1px;
        transition: border-color .15s; white-space: nowrap;
    }
    .cat-voir-tout:hover { border-color: #b83232; }

    /* Sous-categories badges */
    .sous-cats {
        display: -webkit-flex; display: flex;
        -webkit-flex-wrap: wrap; flex-wrap: wrap;
        gap: .5rem; margin-bottom: 1.2rem;
    }
    .sous-cat-badge {
        padding: .3rem .85rem; background: #fff;
        border: 1px solid #e0ddd8; border-radius: 20px;
        font-size: .74rem; color: #7b8099;
        transition: background .15s, color .15s, border-color .15s;
    }
    .sous-cat-badge:hover { background: rgba(184,50,50,.07); color: #b83232; border-color: rgba(184,50,50,.2); }

    /* Grille livres par categorie */
    .livres-grille {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 1rem;
    }
    .carte {
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e8e5e0;
        transition: box-shadow .2s, -webkit-transform .2s;
        transition: box-shadow .2s, transform .2s;
    }
    .carte:hover {
        box-shadow: 0 8px 26px rgba(0,0,0,.1);
        -webkit-transform: translateY(-4px); transform: translateY(-4px);
    }
    .couv {
        position: relative;
        padding-bottom: 140%;
        overflow: hidden;
    }
    .couv-fond {
        position: absolute; inset: 0;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
    }
    .couv-fond i { font-size: 2.4rem; color: rgba(255,255,255,.38); }
    .couv-fond img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .badge {
        position: absolute; top: .5rem; left: .5rem;
        padding: .15rem .42rem; border-radius: 4px;
        font-size: .56rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .06em; z-index: 2;
    }
    .b-n { background: #b83232; color: #fff; }
    .b-g { background: #166534; color: #fff; }
    .b-p { background: #c8903a; color: #fff; }
    .overlay {
        position: absolute; inset: 0;
        background: rgba(15,17,23,.85);
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        opacity: 0; transition: opacity .2s; z-index: 3;
    }
    .carte:hover .overlay { opacity: 1; }
    .btn-lire {
        padding: .44rem 1rem; background: #b83232; color: #fff;
        border-radius: 6px; font-size: .74rem; font-weight: 600;
        font-family: 'Jost', sans-serif;
    }
    .corps { padding: .72rem .78rem; }
    .titre-livre {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: .9rem; font-weight: 600; color: #1a1d2e;
        line-height: 1.2; margin-bottom: .12rem;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .auteur { font-size: .68rem; color: #7b8099; margin-bottom: .45rem; }
    .bas {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: space-between; justify-content: space-between;
        font-size: .67rem;
    }
    .note { color: #c8903a; display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: .18rem; }
    .note span { color: #7b8099; }
    .dl { color: #b0b4c8; }

    /* Section vide */
    .cat-vide {
        grid-column: 1 / -1;
        text-align: center; padding: 2rem;
        color: #b0b4c8; font-size: .83rem;
    }

    /* Separateur */
    .separateur {
        height: 1px; background: #e8e5e0;
        margin-bottom: 3.5rem;
    }

    /* -- Responsive -- */
    @media(max-width: 1100px) {
        .livres-grille { grid-template-columns: repeat(4, 1fr); }
    }
    @media(max-width: 860px) {
        .livres-grille { grid-template-columns: repeat(3, 1fr); }
        .hero-titre { font-size: 1.9rem; }
    }
    @media(max-width: 580px) {
        .livres-grille { grid-template-columns: repeat(2, 1fr); }
        .wrap { padding: 1.5rem 1rem 4rem; }
        .hero { padding: 1.8rem 1.4rem; }
        .hero-stats { gap: 1.5rem; }
    }
    </style>
    </head>
    <body>

    <!-- == NAV == -->
    <nav class="nav" id="nav">
    <div class="nav-in">
        <a href="index.php" class="logo">
        <div class="logo-sq"><i class="fas fa-book-open"></i></div>
        <div class="logo-meta">
            <span>Biblioth&egrave;que</span>
            <span class="logo-sub">Num&eacute;rique</span>
        </div>
        </a>
        <ul class="nav-links">
        <li><a href="index.php">Accueil</a></li>
        <li><a href="livres.php">Collections</a></li>
        <li><a href="categories.php" class="actif">Cat&eacute;gories</a></li>
        <?php if ($connecte): ?>
            <li class="nav-user-wrap">
            <div class="nav-user">
                <div class="nav-user-av"><i class="fas fa-user"></i></div>
                <span><?php echo htmlspecialchars($nom_user ?: 'Mon compte'); ?></span>
                <i class="fas fa-chevron-down" style="font-size:.55rem;opacity:.5;margin-left:.2rem;"></i>
            </div>
            <div class="nav-dd">
                <?php if ($est_admin): ?>
                <a href="dashboard_admin.php"><i class="fas fa-chart-bar"></i> Tableau de bord</a>
                <?php endif; ?>
                <a href="profile.php"><i class="fas fa-user-circle"></i> Mon profil</a>
                <a href="mes-livres.php"><i class="fas fa-bookmark"></i> Mes livres</a>
                <div class="nav-sep"></div>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> D&eacute;connexion</a>
            </div>
            </li>
        <?php else: ?>
            <li><a href="login.php" class="nav-cnx">Connexion</a></li>
        <?php endif; ?>
        </ul>
    </div>
    </nav>

    <!-- == PAGE == -->
    <div class="page">
    <div class="wrap">

    <!-- Hero -->
    <div class="hero">
        <h1 class="hero-titre">Toutes les <em>cat&eacute;gories</em></h1>
        <p class="hero-sous">Explorez notre biblioth&egrave;que class&eacute;e par th&egrave;mes</p>
        <form method="GET" action="livres.php" style="display:-webkit-flex;display:flex;max-width:460px;margin:0 auto 1.8rem;overflow:hidden;border-radius:8px;border:1px solid rgba(255,255,255,.14);background:rgba(255,255,255,.07);">
        <input type="text" name="q" placeholder="Rechercher un titre, un auteur..." style="flex:1;-webkit-flex:1;background:transparent;border:none;outline:none;padding:.78rem 1rem;color:#fff;font-family:Jost,sans-serif;font-size:.87rem;">
        <button type="submit" style="padding:.78rem 1.25rem;background:#b83232;color:#fff;border:none;cursor:pointer;font-size:.85rem;-webkit-flex-shrink:0;flex-shrink:0;"><i class="fas fa-search"></i></button>
        </form>
        <div class="hero-stats">
        <div class="hero-stat">
            <span class="hero-stat-n"><?php echo count($categories); ?></span>
            <span class="hero-stat-l">Cat&eacute;gories</span>
        </div>
        <div class="hero-stat">
            <?php
            $total_livres = 0;
            foreach ($categories as $cat) $total_livres += (int)$cat['nb_titres'];
            ?>
            <span class="hero-stat-n"><?php echo number_format($total_livres); ?></span>
            <span class="hero-stat-l">Livres</span>
        </div>
        <div class="hero-stat">
            <span class="hero-stat-n"><?php echo count($sous_cats) ? array_sum(array_map('count',$sous_cats)) : 0; ?></span>
            <span class="hero-stat-l">Sous-cat&eacute;gories</span>
        </div>
        </div>
    </div>

    <!-- Boucle categories -->
    <?php foreach ($categories as $idx => $cat):
        $slug  = $cat['slug'];
        $fond  = isset($fonds[$slug]) ? $fonds[$slug] : '#1a1d2e';
        $icon  = isset($icones_fa[$cat['icon']]) ? $cat['icon'] : 'fa-book';
        $livres = isset($livres_par_cat[$cat['id']]) ? $livres_par_cat[$cat['id']] : array();
        $subs   = isset($sous_cats[$cat['id']])      ? $sous_cats[$cat['id']]      : array();
    ?>
    <div class="cat-section">

        <!-- En-tete categorie -->
        <div class="cat-header">
        <div class="cat-header-gauche">
            <div class="cat-icone-grand" style="background:<?php echo $fond; ?>">
            <i class="fas <?php echo htmlspecialchars($icon); ?>"></i>
            </div>
            <div>
            <div class="cat-nom"><?php echo htmlspecialchars($cat['name']); ?></div>
            <div class="cat-nb"><?php echo (int)$cat['nb_titres']; ?> titre<?php echo $cat['nb_titres']>1?'s':''; ?></div>
            </div>
        </div>
        <a href="livres.php?categorie=<?php echo urlencode($slug); ?>" class="cat-voir-tout">
            Voir tout <i class="fas fa-arrow-right" style="font-size:.65rem;"></i>
        </a>
        </div>

        <!-- Sous-categories -->
        <?php if (!empty($subs)): ?>
        <div class="sous-cats">
        <?php foreach ($subs as $sub): ?>
        <a href="livres.php?categorie=<?php echo urlencode($sub['slug']); ?>" class="sous-cat-badge">
            <?php echo htmlspecialchars($sub['name']); ?>
        </a>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Grille livres -->
        <div class="livres-grille">
        <?php if (empty($livres)): ?>
        <div class="cat-vide">
            <i class="fas fa-book" style="display:block;font-size:1.8rem;margin-bottom:.5rem;opacity:.2;"></i>
            Aucun livre dans cette cat&eacute;gorie pour l'instant.
        </div>
        <?php else: ?>
        <?php foreach ($livres as $l):
            $bt   = isset($l['block_type']) ? $l['block_type'] : 'educatif';
            $fonds_bt = array('educatif'=>'#1a2a42','culture'=>'#2a1520','infos'=>'#181b28');
            $bg   = isset($fonds_bt[$bt]) ? $fonds_bt[$bt] : '#1a1d2e';
            $ico_bt = array('educatif'=>'fa-book','culture'=>'fa-globe','infos'=>'fa-newspaper');
            $ico  = isset($ico_bt[$bt]) ? $ico_bt[$bt] : 'fa-book';
        ?>
        <article class="carte">
            <div class="couv">
            <div class="couv-fond" style="background:<?php echo $bg; ?>">
                <?php if (!empty($l['cover_image'])): ?>
                <img src="<?php echo htmlspecialchars($l['cover_image']); ?>" alt="">
                <?php else: ?>
                <i class="fas <?php echo $ico; ?>"></i>
                <?php endif; ?>
            </div>
            <?php if (!empty($l['is_new'])): ?>
                <span class="badge b-n">Nouveau</span>
            <?php elseif (!empty($l['is_free'])): ?>
                <span class="badge b-g">Gratuit</span>
            <?php else: ?>
                <span class="badge b-p">Premium</span>
            <?php endif; ?>
            <div class="overlay">
                <a href="reader.php?id=<?php echo htmlspecialchars($l['id']); ?>" class="btn-lire">
                <i class="fas fa-book-open"></i> Lire
                </a>
                <a href="download.php?id=<?php echo htmlspecialchars($l['id']); ?>"
                style="display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.3rem;padding:.38rem .75rem;background:rgba(255,255,255,.12);color:#fff;border-radius:6px;font-size:.72rem;margin-top:.3rem;font-family:Jost,sans-serif;">
                <i class="fas fa-download"></i> Telecharger
                </a>
            </div>
            </div>
            <div class="corps">
            <h3 class="titre-livre"><?php echo htmlspecialchars($l['title']); ?></h3>
            <p class="auteur"><?php echo htmlspecialchars($l['author']); ?></p>
            <div class="bas">
                <span class="note">
                <i class="fas fa-star"></i>
                <span><?php echo number_format((float)$l['average_rating'],1); ?></span>
                </span>
            </div>
            </div>
        </article>
        <?php endforeach; ?>
        <?php endif; ?>
        </div>

    </div>
    <?php if ($idx < count($categories)-1): ?>
    <div class="separateur"></div>
    <?php endif; ?>
    <?php endforeach; ?>

    </div><!-- /wrap -->
    </div><!-- /page -->

    <script>
    var nav = document.getElementById('nav');
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 40) nav.classList.add('collant');
        else nav.classList.remove('collant');
    }, false);
    </script>
    </body>
    </html>