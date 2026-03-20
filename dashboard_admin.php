    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Tableau de bord Administrateur
     * Compatible PHP 5.5+ / WAMP
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';

    // Securite : admin uniquement
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] ||
        !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header('Location: login.php');
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    /* -- Statistiques globales -- */
    $stats = array('livres'=>0,'users'=>0,'dl'=>0,'commentaires'=>0,'notes'=>0,'newsletters'=>0);
    try {
        $q = $db->prepare("SELECT COUNT(*) as n FROM books WHERE is_active=1"); $q->execute(); $r=$q->fetch(PDO::FETCH_ASSOC); $stats['livres']=(int)$r['n'];
        $q = $db->prepare("SELECT COUNT(*) as n FROM users WHERE is_active=1"); $q->execute(); $r=$q->fetch(PDO::FETCH_ASSOC); $stats['users']=(int)$r['n'];
        $q = $db->prepare("SELECT COALESCE(SUM(download_count),0) as n FROM books"); $q->execute(); $r=$q->fetch(PDO::FETCH_ASSOC); $stats['dl']=(int)$r['n'];
        $q = $db->prepare("SELECT COUNT(*) as n FROM comments"); $q->execute(); $r=$q->fetch(PDO::FETCH_ASSOC); $stats['commentaires']=(int)$r['n'];
        $q = $db->prepare("SELECT COUNT(*) as n FROM ratings"); $q->execute(); $r=$q->fetch(PDO::FETCH_ASSOC); $stats['notes']=(int)$r['n'];
        $q = $db->prepare("SELECT COUNT(*) as n FROM newsletters"); $q->execute(); $r=$q->fetch(PDO::FETCH_ASSOC); $stats['newsletters']=(int)$r['n'];
    } catch (Exception $e) {}

    /* -- Livres recents -- */
    $livres_recents = array();
    try {
        $q = $db->prepare("SELECT b.*, c.name as cat_name FROM books b LEFT JOIN categories c ON b.category_id=c.id ORDER BY b.created_at DESC LIMIT 10");
        $q->execute(); $livres_recents = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    /* -- Utilisateurs recents -- */
    $users_recents = array();
    try {
        $q = $db->prepare("SELECT id,username,email,first_name,last_name,role,is_active,created_at FROM users ORDER BY created_at DESC LIMIT 8");
        $q->execute(); $users_recents = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    /* -- Telechargements recents -- */
    $dl_recents = array();
    try {
        $q = $db->prepare("SELECT d.*, b.title, u.username FROM downloads d JOIN books b ON d.book_id=b.id JOIN users u ON d.user_id=u.id ORDER BY d.downloaded_at DESC LIMIT 8");
        $q->execute(); $dl_recents = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    /* -- Top livres -- */
    $top_livres = array();
    try {
        $q = $db->prepare("SELECT title, author, download_count, view_count, average_rating FROM books WHERE is_active=1 ORDER BY download_count DESC LIMIT 5");
        $q->execute(); $top_livres = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    /* -- Commentaires en attente -- */
    $comments_att = array();
    try {
        $q = $db->prepare("SELECT c.*, b.title as book_title, u.username FROM comments c JOIN books b ON c.book_id=b.id JOIN users u ON c.user_id=u.id WHERE c.is_approved=0 ORDER BY c.created_at DESC LIMIT 5");
        $q->execute(); $comments_att = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    /* -- Livres par categorie -- */
    $stats_cat = array();
    try {
        $q = $db->prepare("SELECT c.name, COUNT(b.id) as nb, COALESCE(SUM(b.download_count),0) as dl FROM categories c LEFT JOIN books b ON b.category_id=c.id WHERE c.parent_id IS NULL GROUP BY c.id, c.name ORDER BY nb DESC");
        $q->execute(); $stats_cat = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    /* -- Actions rapides -- */
    $msg = ''; $msg_type = '';
    if (isset($_GET['action'])) {
        try {
            if ($_GET['action'] === 'approve_comment' && isset($_GET['id'])) {
                $q = $db->prepare("UPDATE comments SET is_approved=1 WHERE id=:id");
                $q->execute(array(':id' => (int)$_GET['id']));
                $msg = 'Commentaire approuve.'; $msg_type = 'succes';
            }
            if ($_GET['action'] === 'delete_comment' && isset($_GET['id'])) {
                $q = $db->prepare("DELETE FROM comments WHERE id=:id");
                $q->execute(array(':id' => (int)$_GET['id']));
                $msg = 'Commentaire supprime.'; $msg_type = 'succes';
            }
            if ($_GET['action'] === 'toggle_user' && isset($_GET['id'])) {
                $q = $db->prepare("UPDATE users SET is_active = IF(is_active=1,0,1) WHERE id=:id AND role!='admin'");
                $q->execute(array(':id' => $_GET['id']));
                $msg = 'Statut utilisateur modifie.'; $msg_type = 'succes';
            }
            if ($_GET['action'] === 'delete_book' && isset($_GET['id'])) {
                $q = $db->prepare("UPDATE books SET is_active=0 WHERE id=:id");
                $q->execute(array(':id' => $_GET['id']));
                $msg = 'Livre desactive.'; $msg_type = 'succes';
            }
        } catch (Exception $e) {
            $msg = 'Erreur : ' . $e->getMessage(); $msg_type = 'erreur';
        }
        header('Location: dashboard_admin.php?tab=' . (isset($_GET['tab'])?$_GET['tab']:'') . '&msg=' . urlencode($msg) . '&type=' . $msg_type);
        exit;
    }
    if (isset($_GET['msg'])) { $msg = $_GET['msg']; $msg_type = isset($_GET['type'])?$_GET['type']:'info'; }

    $onglet = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
    $nom_admin   = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Admin';
    $admin_avatar = isset($_SESSION['avatar']) ? $_SESSION['avatar'] : '';
    // Recharger depuis BDD si absent de session
    if (empty($admin_avatar) && isset($_SESSION['user_id'])) {
        try {
            $qa = $db->prepare("SELECT avatar FROM users WHERE id=:id LIMIT 1");
            $qa->execute(array(':id' => $_SESSION['user_id']));
            $ra = $qa->fetch(PDO::FETCH_ASSOC);
            if ($ra && !empty($ra['avatar'])) {
                $admin_avatar = $ra['avatar'];
                $_SESSION['avatar'] = $admin_avatar;
            }
        } catch (Exception $e) {}
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Bibliotheque Numerique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html{font-size:15px;-webkit-font-smoothing:antialiased}
    body{font-family:'Jost',system-ui,sans-serif;background:#f0f0f5;color:#1a1d2e;display:-webkit-flex;display:flex;min-height:100vh}
    a{text-decoration:none;color:inherit}
    button{font-family:'Jost',sans-serif;border:none;background:none;cursor:pointer}
    table{border-collapse:collapse;width:100%}

    /* -- SIDEBAR -- */
    .sidebar{
    width:240px;-webkit-flex-shrink:0;flex-shrink:0;
    background:#1a1d2e;min-height:100vh;
    display:-webkit-flex;display:flex;
    -webkit-flex-direction:column;flex-direction:column;
    position:fixed;top:0;left:0;bottom:0;z-index:100;
    overflow-y:auto;
    }
    .sb-logo{
    padding:1.6rem 1.4rem 1.2rem;
    border-bottom:1px solid rgba(255,255,255,.07);
    }
    .sb-logo-inner{
    display:-webkit-flex;display:flex;
    -webkit-align-items:center;align-items:center;gap:.7rem;
    }
    .sb-logo-sq{
    width:34px;height:34px;background:#b83232;border-radius:8px;
    display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;
    -webkit-justify-content:center;justify-content:center;
    font-size:.9rem;color:#fff;
    }
    .sb-logo-txt{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:600;color:#fff}
    .sb-logo-sub{font-size:.55rem;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.3);font-family:'Jost',sans-serif;display:block;margin-top:1px}
    .sb-section{padding:.9rem .9rem .3rem;font-size:.6rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.22)}
    .sb-link{
    display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;
    gap:.75rem;padding:.7rem 1.2rem;margin:0 .5rem .1rem;
    border-radius:8px;font-size:.83rem;color:rgba(255,255,255,.55);
    transition:background .15s,color .15s;
    }
    .sb-link i{width:16px;text-align:center;font-size:.8rem}
    .sb-link:hover{background:rgba(255,255,255,.06);color:rgba(255,255,255,.85)}
    .sb-link.actif{background:rgba(184,50,50,.25);color:#fff;font-weight:600}
    .sb-link.actif i{color:#b83232}
    .sb-bas{margin-top:auto;padding:1rem;border-top:1px solid rgba(255,255,255,.07)}
    .sb-user{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.65rem;padding:.6rem .5rem}
    .sb-av{width:30px;height:30px;background:#b83232;border-radius:50%;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:.72rem;color:#fff;-webkit-flex-shrink:0;flex-shrink:0}
    .sb-user-nom{font-size:.8rem;color:rgba(255,255,255,.7);font-weight:500}
    .sb-user-role{font-size:.62rem;color:rgba(255,255,255,.3);letter-spacing:.06em;text-transform:uppercase}
    .sb-deconn{display:block;text-align:center;margin:.5rem;padding:.55rem;background:rgba(184,50,50,.2);color:rgba(255,255,255,.6);border-radius:7px;font-size:.78rem;transition:background .15s,color .15s}
    .sb-deconn:hover{background:rgba(184,50,50,.45);color:#fff}

    /* -- CONTENU -- */
    .contenu{margin-left:240px;-webkit-flex:1;flex:1;display:-webkit-flex;display:flex;-webkit-flex-direction:column;flex-direction:column}

    /* -- TOPBAR -- */
    .topbar{
    background:#fff;padding:.85rem 2rem;
    display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;
    -webkit-justify-content:space-between;justify-content:space-between;
    border-bottom:1px solid #e8e5e0;position:sticky;top:0;z-index:50;
    }
    .topbar-titre{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.4rem;font-weight:600;color:#1a1d2e}
    .topbar-droite{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.75rem}
    .btn-ajouter{
    display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem;
    padding:.55rem 1.2rem;background:#b83232;color:#fff;
    border-radius:7px;font-size:.82rem;font-weight:600;
    transition:background .15s,-webkit-transform .15s;transition:background .15s,transform .15s;
    }
    .btn-ajouter:hover{background:#d43c3c;-webkit-transform:translateY(-1px);transform:translateY(-1px)}
    .btn-site{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.45rem;padding:.55rem 1rem;background:#f0f0f5;color:#7b8099;border-radius:7px;font-size:.82rem;transition:background .15s,color .15s}
    .btn-site:hover{background:#e0ddd8;color:#1a1d2e}

    /* -- WRAPPER PAGE -- */
    .page-wrap{padding:2rem;-webkit-flex:1;flex:1}

    /* -- ALERTES -- */
    .alerte{padding:.82rem 1rem;border-radius:8px;margin-bottom:1.5rem;font-size:.83rem;display:-webkit-flex;display:flex;-webkit-align-items:flex-start;align-items:flex-start;gap:.6rem}
    .al-succes{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
    .al-erreur{background:#fef2f2;color:#b83232;border:1px solid #fecaca}
    .al-info{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe}

    /* -- CARTES STATS -- */
    .stats-grille{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem}
    .stat-carte{
    background:#fff;border-radius:12px;padding:1.4rem;
    border:1px solid #e8e5e0;
    display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:1rem;
    transition:box-shadow .2s,-webkit-transform .2s;transition:box-shadow .2s,transform .2s;
    }
    .stat-carte:hover{box-shadow:0 6px 20px rgba(0,0,0,.08);-webkit-transform:translateY(-2px);transform:translateY(-2px)}
    .stat-ico{width:46px;height:46px;border-radius:10px;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:1.1rem;-webkit-flex-shrink:0;flex-shrink:0}
    .ic-rouge{background:rgba(184,50,50,.1);color:#b83232}
    .ic-bleu{background:rgba(37,99,235,.1);color:#2563eb}
    .ic-vert{background:rgba(22,101,52,.1);color:#166534}
    .ic-or{background:rgba(200,144,58,.1);color:#c8903a}
    .ic-violet{background:rgba(124,58,237,.1);color:#7c3aed}
    .ic-cyan{background:rgba(8,145,178,.1);color:#0891b2}
    .stat-info{}
    .stat-n{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.9rem;font-weight:700;color:#1a1d2e;line-height:1}
    .stat-l{font-size:.72rem;color:#7b8099;letter-spacing:.05em;margin-top:.2rem}

    /* -- SECTIONS -- */
    .section{background:#fff;border-radius:12px;border:1px solid #e8e5e0;margin-bottom:1.5rem;overflow:hidden}
    .section-header{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:space-between;justify-content:space-between;padding:1.1rem 1.4rem;border-bottom:1px solid #f0ede8}
    .section-titre{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.15rem;font-weight:600;color:#1a1d2e;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem}
    .section-titre i{color:#b83232;font-size:.9rem}
    .lien-voir{font-size:.78rem;color:#b83232;font-weight:600}
    .lien-voir:hover{opacity:.75}

    /* -- TABLES -- */
    .tbl-wrap{overflow-x:auto}
    .tbl{width:100%}
    .tbl th{padding:.65rem 1.2rem;font-size:.65rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#b0b4c8;background:#faf8f5;text-align:left;border-bottom:1px solid #f0ede8;white-space:nowrap}
    .tbl td{padding:.7rem 1.2rem;font-size:.82rem;color:#2c3050;border-bottom:1px solid #f5f3f0;vertical-align:middle}
    .tbl tr:last-child td{border-bottom:none}
    .tbl tr:hover td{background:#fdfcfb}
    .tbl-titre{font-weight:600;color:#1a1d2e;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .tbl-auteur{color:#7b8099}
    .tbl-badge{display:inline-block;padding:.18rem .55rem;border-radius:4px;font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
    .b-gratuit{background:rgba(22,101,52,.1);color:#166534}
    .b-premium{background:rgba(200,144,58,.1);color:#c8903a}
    .b-nouveau{background:rgba(184,50,50,.1);color:#b83232}
    .b-actif{background:rgba(22,101,52,.1);color:#166534}
    .b-inactif{background:rgba(184,50,50,.1);color:#b83232}
    .b-admin{background:rgba(124,58,237,.1);color:#7c3aed}
    .b-user{background:rgba(8,145,178,.1);color:#0891b2}
    .tbl-note{color:#c8903a;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.25rem;white-space:nowrap}
    .tbl-actions{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.4rem;-webkit-flex-wrap:nowrap;flex-wrap:nowrap}
    .btn-act{padding:.35rem .65rem;border-radius:5px;font-size:.74rem;font-weight:500;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.3rem;white-space:nowrap;border:1px solid transparent;transition:background .15s,border-color .15s,color .15s}
    .btn-edit{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}
    .btn-edit:hover{background:#1d4ed8;color:#fff}
    .btn-del{background:#fef2f2;color:#b83232;border-color:#fecaca}
    .btn-del:hover{background:#b83232;color:#fff}
    .btn-ok{background:#f0fdf4;color:#166534;border-color:#bbf7d0}
    .btn-ok:hover{background:#166534;color:#fff}
    .btn-tog{background:#f5f2ed;color:#7b8099;border-color:#e0ddd8}
    .btn-tog:hover{background:#7b8099;color:#fff}

    /* -- LAYOUT 2 COLONNES -- */
    .cols2{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem}

    /* -- TOP LIVRES BARRES -- */
    .top-barre{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.85rem;padding:.7rem 1.2rem;border-bottom:1px solid #f5f3f0}
    .top-barre:last-child{border-bottom:none}
    .top-barre-rang{width:22px;height:22px;background:#f0ede8;border-radius:50%;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:.68rem;font-weight:700;color:#7b8099;-webkit-flex-shrink:0;flex-shrink:0}
    .top-barre-info{-webkit-flex:1;flex:1;min-width:0}
    .top-barre-titre{font-size:.82rem;font-weight:600;color:#1a1d2e;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .top-barre-auteur{font-size:.7rem;color:#7b8099}
    .top-barre-dl{font-size:.75rem;color:#b83232;font-weight:600;white-space:nowrap}
    .barre-prog{height:3px;background:#f0ede8;border-radius:2px;margin-top:.35rem;overflow:hidden}
    .barre-fill{height:100%;background:#b83232;border-radius:2px}

    /* -- GRAPHIQUE CATEGORIES -- */
    .cat-row{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.75rem;padding:.65rem 1.2rem;border-bottom:1px solid #f5f3f0}
    .cat-row:last-child{border-bottom:none}
    .cat-row-nom{font-size:.82rem;color:#2c3050;width:120px;-webkit-flex-shrink:0;flex-shrink:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .cat-prog{-webkit-flex:1;flex:1;height:6px;background:#f0ede8;border-radius:3px;overflow:hidden}
    .cat-fill{height:100%;background:#1a1d2e;border-radius:3px}
    .cat-nb{font-size:.75rem;font-weight:600;color:#1a1d2e;width:35px;text-align:right;-webkit-flex-shrink:0;flex-shrink:0}

    /* -- ACTIVITE RECENTE -- */
    .activ-item{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.85rem;padding:.75rem 1.2rem;border-bottom:1px solid #f5f3f0}
    .activ-item:last-child{border-bottom:none}
    .activ-ico{width:32px;height:32px;border-radius:8px;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:.78rem;-webkit-flex-shrink:0;flex-shrink:0}
    .activ-info{-webkit-flex:1;flex:1;min-width:0}
    .activ-txt{font-size:.81rem;color:#2c3050;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .activ-date{font-size:.7rem;color:#b0b4c8;margin-top:.1rem}
    .activ-user{font-weight:600;color:#b83232}

    /* -- COMMENTAIRES EN ATTENTE -- */
    .com-item{padding:1rem 1.2rem;border-bottom:1px solid #f5f3f0}
    .com-item:last-child{border-bottom:none}
    .com-header{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:space-between;justify-content:space-between;margin-bottom:.45rem}
    .com-user{font-size:.8rem;font-weight:600;color:#1a1d2e}
    .com-book{font-size:.75rem;color:#7b8099}
    .com-txt{font-size:.81rem;color:#2c3050;line-height:1.55;margin-bottom:.55rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .com-actions{display:-webkit-flex;display:flex;gap:.4rem}

    /* -- RESPONSIVE -- */
    @media(max-width:1100px){.stats-grille{grid-template-columns:repeat(3,1fr)}}
    @media(max-width:860px){.stats-grille{grid-template-columns:repeat(2,1fr)};.cols2{grid-template-columns:1fr}}
    @media(max-width:680px){
    .sidebar{-webkit-transform:translateX(-100%);transform:translateX(-100%)}
    .contenu{margin-left:0}
    .stats-grille{grid-template-columns:1fr}
    }
    </style>
    </head>
    <body>

    <!-- =========== SIDEBAR =========== -->
    <aside class="sidebar">
    <div class="sb-logo">
        <div class="sb-logo-inner">
        <div class="sb-logo-sq"><i class="fas fa-book-open"></i></div>
        <div>
            <div class="sb-logo-txt">Bibliotheque</div>
            <span class="sb-logo-sub">Administration</span>
        </div>
        </div>
    </div>

    <div class="sb-section">Principal</div>
    <a href="dashboard_admin.php?tab=dashboard" class="sb-link <?php echo $onglet==='dashboard'?'actif':''; ?>"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a>

    <div class="sb-section">Catalogue</div>
    <a href="dashboard_admin.php?tab=livres" class="sb-link <?php echo $onglet==='livres'?'actif':''; ?>"><i class="fas fa-book"></i> Livres <span style="margin-left:auto;background:rgba(255,255,255,.1);border-radius:10px;padding:.08rem .4rem;font-size:.65rem;"><?php echo $stats['livres']; ?></span></a>
    <a href="admin_ajouter_livre.php" class="sb-link"><i class="fas fa-plus-circle"></i> Ajouter un livre</a>
    <a href="dashboard_admin.php?tab=categories_admin" class="sb-link <?php echo $onglet==='categories_admin'?'actif':''; ?>"><i class="fas fa-tags"></i> Categories</a>

    <div class="sb-section">Utilisateurs</div>
    <a href="dashboard_admin.php?tab=users" class="sb-link <?php echo $onglet==='users'?'actif':''; ?>"><i class="fas fa-users"></i> Utilisateurs <span style="margin-left:auto;background:rgba(255,255,255,.1);border-radius:10px;padding:.08rem .4rem;font-size:.65rem;"><?php echo $stats['users']; ?></span></a>
    <a href="dashboard_admin.php?tab=newsletters" class="sb-link <?php echo $onglet==='newsletters'?'actif':''; ?>"><i class="fas fa-envelope"></i> Newsletter</a>

    <div class="sb-section">Moderation</div>
    <a href="dashboard_admin.php?tab=commentaires" class="sb-link <?php echo $onglet==='commentaires'?'actif':''; ?>"><i class="fas fa-comments"></i> Commentaires <?php if(count($comments_att)):?><span style="margin-left:auto;background:#b83232;border-radius:10px;padding:.08rem .4rem;font-size:.65rem;color:#fff;"><?php echo count($comments_att);?></span><?php endif;?></a>
    <a href="dashboard_admin.php?tab=telechargements" class="sb-link <?php echo $onglet==='telechargements'?'actif':''; ?>"><i class="fas fa-download"></i> Telechargements</a>

    <div class="sb-section">Site</div>
    <a href="index.php" class="sb-link" target="_blank"><i class="fas fa-external-link-alt"></i> Voir le site</a>
    <a href="dashboard_admin.php?tab=parametres" class="sb-link <?php echo $onglet==='parametres'?'actif':''; ?>"><i class="fas fa-cog"></i> Parametres</a>

    <div class="sb-bas">
        <div class="sb-user" style="-webkit-flex-direction:column;flex-direction:column;-webkit-align-items:center;align-items:center;text-align:center;padding:.8rem .5rem;">
        <!-- Photo profil admin -->
        <div style="position:relative;width:56px;height:56px;margin-bottom:.6rem;cursor:pointer;" onclick="document.getElementById('adminAvatarInput').click()" title="Changer la photo">
            <?php if (!empty($admin_avatar)): ?>
            <img src="<?php echo htmlspecialchars($admin_avatar); ?>"
                style="width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,.15);" alt="Avatar" id="adminAvatarImg"
                onerror="this.style.display='none';">
            <?php else: ?>
            <div class="sb-av" style="width:56px;height:56px;font-size:1.1rem;" id="adminAvatarImg">
                <?php echo strtoupper(substr($nom_admin,0,1)); ?>
            </div>
            <?php endif; ?>
            <div style="position:absolute;bottom:0;right:0;width:20px;height:20px;background:#b83232;border-radius:50%;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;border:1.5px solid #1a1d2e;">
            <i class="fas fa-camera" style="font-size:.48rem;color:#fff;"></i>
            </div>
        </div>
        <input type="file" id="adminAvatarInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;" onchange="uploadAvatarAdmin(this)">
        <div class="sb-user-nom"><?php echo htmlspecialchars($nom_admin); ?></div>
        <div class="sb-user-role">Administrateur</div>
        <div id="adminAvatarMsg" style="font-size:.65rem;color:rgba(255,255,255,.4);margin-top:.2rem;min-height:.8rem;"></div>
        </div>
        <a href="logout.php" class="sb-deconn"><i class="fas fa-sign-out-alt"></i> Deconnexion</a>
    </div>
    </aside>

    <!-- =========== CONTENU =========== -->
    <div class="contenu">

    <!-- Topbar -->
    <div class="topbar">
        <div class="topbar-titre">
        <?php
        $titres = array('dashboard'=>'Tableau de bord','livres'=>'Gestion des livres','users'=>'Gestion des utilisateurs','commentaires'=>'Moderation des commentaires','telechargements'=>'Historique des telechargements','newsletters'=>'Abonnes newsletter','categories_admin'=>'Gestion des categories','parametres'=>'Parametres du site');
        echo isset($titres[$onglet]) ? $titres[$onglet] : 'Administration';
        ?>
        </div>
        <div class="topbar-droite">
        <form method="GET" action="livres.php" style="display:-webkit-flex;display:flex;overflow:hidden;border-radius:7px;border:1.5px solid #e0ddd8;">
            <input type="text" name="q" placeholder="Rechercher un livre..." style="padding:.48rem .85rem;border:none;outline:none;font-family:Jost,sans-serif;font-size:.8rem;background:#faf8f5;width:200px;">
            <button type="submit" style="padding:.48rem .85rem;background:#b83232;color:#fff;border:none;cursor:pointer;font-size:.78rem;"><i class="fas fa-search"></i></button>
        </form>
        <a href="admin_ajouter_livre.php" class="btn-ajouter"><i class="fas fa-plus"></i> Ajouter un livre</a>
        <a href="index.php" class="btn-site" target="_blank"><i class="fas fa-globe"></i> Site</a>
        </div>
    </div>

    <div class="page-wrap">

    <?php if ($msg): ?>
    <div class="alerte al-<?php echo $msg_type; ?>">
        <i class="fas fa-<?php echo $msg_type==='succes'?'check-circle':($msg_type==='erreur'?'exclamation-circle':'info-circle'); ?>"></i>
        <span><?php echo htmlspecialchars($msg); ?></span>
    </div>
    <?php endif; ?>

    <!-- === ONGLET DASHBOARD === -->
    <?php if ($onglet === 'dashboard'): ?>

    <!-- Stats cartes -->
    <div class="stats-grille">
        <div class="stat-carte">
        <div class="stat-ico ic-rouge"><i class="fas fa-book"></i></div>
        <div class="stat-info">
            <div class="stat-n"><?php echo number_format($stats['livres']); ?></div>
            <div class="stat-l">Livres actifs</div>
        </div>
        </div>
        <div class="stat-carte">
        <div class="stat-ico ic-bleu"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-n"><?php echo number_format($stats['users']); ?></div>
            <div class="stat-l">Utilisateurs</div>
        </div>
        </div>
        <div class="stat-carte">
        <div class="stat-ico ic-vert"><i class="fas fa-download"></i></div>
        <div class="stat-info">
            <div class="stat-n"><?php echo number_format($stats['dl']); ?></div>
            <div class="stat-l">Telechargements</div>
        </div>
        </div>
        <div class="stat-carte">
        <div class="stat-ico ic-or"><i class="fas fa-star"></i></div>
        <div class="stat-info">
            <div class="stat-n"><?php echo number_format($stats['notes']); ?></div>
            <div class="stat-l">Evaluations</div>
        </div>
        </div>
        <div class="stat-carte">
        <div class="stat-ico ic-violet"><i class="fas fa-comments"></i></div>
        <div class="stat-info">
            <div class="stat-n"><?php echo number_format($stats['commentaires']); ?></div>
            <div class="stat-l">Commentaires</div>
        </div>
        </div>
        <div class="stat-carte">
        <div class="stat-ico ic-cyan"><i class="fas fa-envelope"></i></div>
        <div class="stat-info">
            <div class="stat-n"><?php echo number_format($stats['newsletters']); ?></div>
            <div class="stat-l">Abonnes newsletter</div>
        </div>
        </div>
    </div>

    <div class="cols2">
        <!-- Top livres -->
        <div class="section">
        <div class="section-header">
            <div class="section-titre"><i class="fas fa-trophy"></i> Top livres</div>
            <a href="dashboard_admin.php?tab=livres" class="lien-voir">Tout voir</a>
        </div>
        <?php
        $max_dl = !empty($top_livres) ? max(array_column($top_livres,'download_count')) : 1;
        foreach ($top_livres as $i => $l): ?>
        <div class="top-barre">
            <div class="top-barre-rang"><?php echo $i+1; ?></div>
            <div class="top-barre-info">
            <div class="top-barre-titre"><?php echo htmlspecialchars($l['title']); ?></div>
            <div class="top-barre-auteur"><?php echo htmlspecialchars($l['author']); ?></div>
            <div class="barre-prog">
                <div class="barre-fill" style="width:<?php echo $max_dl>0?round(($l['download_count']/$max_dl)*100):0; ?>%"></div>
            </div>
            </div>
            <div class="top-barre-dl"><i class="fas fa-download" style="font-size:.65rem;margin-right:.2rem;"></i><?php echo number_format($l['download_count']); ?></div>
        </div>
        <?php endforeach; ?>
        </div>

        <!-- Categories -->
        <div class="section">
        <div class="section-header">
            <div class="section-titre"><i class="fas fa-chart-bar"></i> Livres par categorie</div>
        </div>
        <?php
        $max_cat = !empty($stats_cat) ? max(array_column($stats_cat,'nb')) : 1;
        foreach ($stats_cat as $cat): ?>
        <div class="cat-row">
            <div class="cat-row-nom"><?php echo htmlspecialchars($cat['name']); ?></div>
            <div class="cat-prog">
            <div class="cat-fill" style="width:<?php echo $max_cat>0?round(($cat['nb']/$max_cat)*100):0; ?>%"></div>
            </div>
            <div class="cat-nb"><?php echo $cat['nb']; ?></div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>

    <!-- Commentaires en attente -->
    <?php if (!empty($comments_att)): ?>
    <div class="section">
        <div class="section-header">
        <div class="section-titre"><i class="fas fa-clock"></i> Commentaires en attente d'approbation</div>
        <a href="dashboard_admin.php?tab=commentaires" class="lien-voir">Tout voir</a>
        </div>
        <?php foreach ($comments_att as $c): ?>
        <div class="com-item">
        <div class="com-header">
            <div>
            <span class="com-user"><?php echo htmlspecialchars($c['username']); ?></span>
            <span class="com-book"> sur "<?php echo htmlspecialchars($c['book_title']); ?>"</span>
            </div>
            <span style="font-size:.7rem;color:#b0b4c8;"><?php echo date('d/m/Y H:i',strtotime($c['created_at'])); ?></span>
        </div>
        <div class="com-txt"><?php echo htmlspecialchars($c['content']); ?></div>
        <div class="com-actions">
            <a href="dashboard_admin.php?action=approve_comment&id=<?php echo $c['id']; ?>&tab=dashboard" class="btn-act btn-ok"><i class="fas fa-check"></i> Approuver</a>
            <a href="dashboard_admin.php?action=delete_comment&id=<?php echo $c['id']; ?>&tab=dashboard" class="btn-act btn-del" onclick="return confirm('Supprimer ce commentaire ?')"><i class="fas fa-trash"></i> Supprimer</a>
        </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Livres recents -->
    <div class="section">
        <div class="section-header">
        <div class="section-titre"><i class="fas fa-book-open"></i> Livres recemment ajoutes</div>
        <a href="dashboard_admin.php?tab=livres" class="lien-voir">Tout voir</a>
        </div>
        <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th>Titre</th><th>Auteur</th><th>Categorie</th><th>Type</th><th>DL</th><th>Note</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($livres_recents,0,5) as $l): ?>
            <tr>
                <td><div class="tbl-titre" title="<?php echo htmlspecialchars($l['title']); ?>"><?php echo htmlspecialchars($l['title']); ?></div></td>
                <td class="tbl-auteur"><?php echo htmlspecialchars($l['author']); ?></td>
                <td><?php echo htmlspecialchars($l['cat_name'] ?: '-'); ?></td>
                <td><span class="tbl-badge <?php echo $l['is_free']?'b-gratuit':'b-premium'; ?>"><?php echo $l['is_free']?'Gratuit':'Premium'; ?></span></td>
                <td><?php echo number_format($l['download_count']); ?></td>
                <td><span class="tbl-note"><i class="fas fa-star" style="font-size:.65rem;"></i><?php echo number_format($l['average_rating'],1); ?></span></td>
                <td>
                <div class="tbl-actions">
                    <a href="admin_ajouter_livre.php?edit=<?php echo urlencode($l['id']); ?>" class="btn-act btn-edit"><i class="fas fa-edit"></i></a>
                    <a href="dashboard_admin.php?action=delete_book&id=<?php echo urlencode($l['id']); ?>&tab=dashboard" class="btn-act btn-del" onclick="return confirm('Desactiver ce livre ?')"><i class="fas fa-eye-slash"></i></a>
                </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <!-- === ONGLET LIVRES === -->
    <?php elseif ($onglet === 'livres'): ?>
    <?php
    // Recherche dans l'onglet livres
    $rech_livre = isset($_GET['rech']) ? trim($_GET['rech']) : '';
    if ($rech_livre !== '') {
        try {
        $ql2 = $db->prepare("SELECT b.*, c.name as cat_name FROM books b LEFT JOIN categories c ON b.category_id=c.id WHERE (b.title LIKE :t OR b.author LIKE :a) ORDER BY b.created_at DESC LIMIT 50");
        $ql2->bindValue(':t', '%'.$rech_livre.'%');
        $ql2->bindValue(':a', '%'.$rech_livre.'%');
        $ql2->execute();
        $livres_recents = $ql2->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
    }
    ?>
    <div class="section">
        <div class="section-header">
        <div class="section-titre"><i class="fas fa-book"></i> Tous les livres (<?php echo $stats['livres']; ?>)</div>
        <div style="display:-webkit-flex;display:flex;gap:.75rem;-webkit-align-items:center;align-items:center;">
            <form method="GET" action="dashboard_admin.php" style="display:-webkit-flex;display:flex;overflow:hidden;border-radius:7px;border:1.5px solid #e0ddd8;">
            <input type="hidden" name="tab" value="livres">
            <input type="text" name="rech" value="<?php echo htmlspecialchars($rech_livre); ?>" placeholder="Titre ou auteur..." style="padding:.44rem .8rem;border:none;outline:none;font-family:Jost,sans-serif;font-size:.8rem;background:#faf8f5;width:180px;">
            <button type="submit" style="padding:.44rem .8rem;background:#b83232;color:#fff;border:none;cursor:pointer;font-size:.78rem;"><i class="fas fa-search"></i></button>
            </form>
            <a href="admin_ajouter_livre.php" class="btn-ajouter" style="font-size:.8rem;"><i class="fas fa-plus"></i> Ajouter</a>
        </div>
        </div>
        <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th>#</th><th>Titre</th><th>Auteur</th><th>Categorie</th><th>Bloc</th><th>Acces</th><th>DL</th><th>Vues</th><th>Note</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($livres_recents as $i => $l): ?>
            <tr>
                <td style="color:#b0b4c8;font-size:.72rem;"><?php echo $i+1; ?></td>
                <td><div class="tbl-titre" title="<?php echo htmlspecialchars($l['title']); ?>"><?php echo htmlspecialchars($l['title']); ?></div></td>
                <td class="tbl-auteur"><?php echo htmlspecialchars($l['author']); ?></td>
                <td style="font-size:.78rem;"><?php echo htmlspecialchars($l['cat_name'] ?: '-'); ?></td>
                <td><span class="tbl-badge b-user"><?php echo htmlspecialchars($l['block_type']); ?></span></td>
                <td><span class="tbl-badge <?php echo $l['is_free']?'b-gratuit':'b-premium'; ?>"><?php echo $l['is_free']?'Gratuit':'Premium'; ?></span></td>
                <td style="font-weight:600;color:#b83232;"><?php echo number_format($l['download_count']); ?></td>
                <td><?php echo number_format($l['view_count']); ?></td>
                <td><span class="tbl-note"><i class="fas fa-star" style="font-size:.65rem;"></i><?php echo number_format($l['average_rating'],1); ?></span></td>
                <td><span class="tbl-badge <?php echo $l['is_active']?'b-actif':'b-inactif'; ?>"><?php echo $l['is_active']?'Actif':'Inactif'; ?></span></td>
                <td>
                <div class="tbl-actions">
                    <a href="admin_ajouter_livre.php?edit=<?php echo urlencode($l['id']); ?>" class="btn-act btn-edit"><i class="fas fa-edit"></i> Modifier</a>
                    <a href="reader.php?id=<?php echo urlencode($l['id']); ?>" class="btn-act btn-ok" target="_blank"><i class="fas fa-eye"></i></a>
                    <a href="dashboard_admin.php?action=delete_book&id=<?php echo urlencode($l['id']); ?>&tab=livres" class="btn-act btn-del" onclick="return confirm('Desactiver ce livre ?')"><i class="fas fa-eye-slash"></i></a>
                </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <!-- === ONGLET USERS === -->
    <?php elseif ($onglet === 'users'): ?>
    <div class="section">
        <div class="section-header">
        <div class="section-titre"><i class="fas fa-users"></i> Utilisateurs (<?php echo $stats['users']; ?>)</div>
        </div>
        <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th>Nom</th><th>Email</th><th>Username</th><th>Role</th><th>Statut</th><th>Inscription</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users_recents as $u): ?>
            <tr>
                <td style="font-weight:600;"><?php echo htmlspecialchars($u['first_name'].' '.$u['last_name']); ?></td>
                <td style="font-size:.78rem;color:#7b8099;"><?php echo htmlspecialchars($u['email']); ?></td>
                <td class="tbl-auteur">@<?php echo htmlspecialchars($u['username']); ?></td>
                <td><span class="tbl-badge <?php echo $u['role']==='admin'?'b-admin':'b-user'; ?>"><?php echo $u['role']; ?></span></td>
                <td><span class="tbl-badge <?php echo $u['is_active']?'b-actif':'b-inactif'; ?>"><?php echo $u['is_active']?'Actif':'Inactif'; ?></span></td>
                <td style="font-size:.75rem;color:#b0b4c8;"><?php echo date('d/m/Y',strtotime($u['created_at'])); ?></td>
                <td>
                <div class="tbl-actions">
                    <?php if ($u['role'] !== 'admin'): ?>
                    <a href="dashboard_admin.php?action=toggle_user&id=<?php echo urlencode($u['id']); ?>&tab=users" class="btn-act btn-tog">
                    <i class="fas fa-<?php echo $u['is_active']?'ban':'check'; ?>"></i> <?php echo $u['is_active']?'Bloquer':'Activer'; ?>
                    </a>
                    <?php else: ?>
                    <span style="font-size:.72rem;color:#b0b4c8;font-style:italic;">Compte protege</span>
                    <?php endif; ?>
                </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <!-- === ONGLET COMMENTAIRES === -->
    <?php elseif ($onglet === 'commentaires'): ?>
    <div class="section">
        <div class="section-header">
        <div class="section-titre"><i class="fas fa-comments"></i> Tous les commentaires</div>
        </div>
        <?php
        $all_comments = array();
        try {
            $q = $db->prepare("SELECT c.*, b.title as book_title, u.username FROM comments c JOIN books b ON c.book_id=b.id JOIN users u ON c.user_id=u.id ORDER BY c.created_at DESC LIMIT 50");
            $q->execute(); $all_comments = $q->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
        ?>
        <?php foreach ($all_comments as $c): ?>
        <div class="com-item">
        <div class="com-header">
            <div>
            <span class="com-user"><?php echo htmlspecialchars($c['username']); ?></span>
            <span class="com-book"> - "<?php echo htmlspecialchars($c['book_title']); ?>"</span>
            <span class="tbl-badge <?php echo $c['is_approved']?'b-actif':'b-nouveau'; ?>" style="margin-left:.5rem;"><?php echo $c['is_approved']?'Approuve':'En attente'; ?></span>
            </div>
            <span style="font-size:.7rem;color:#b0b4c8;"><?php echo date('d/m/Y H:i',strtotime($c['created_at'])); ?></span>
        </div>
        <div class="com-txt"><?php echo htmlspecialchars($c['content']); ?></div>
        <div class="com-actions">
            <?php if (!$c['is_approved']): ?>
            <a href="dashboard_admin.php?action=approve_comment&id=<?php echo $c['id']; ?>&tab=commentaires" class="btn-act btn-ok"><i class="fas fa-check"></i> Approuver</a>
            <?php endif; ?>
            <a href="dashboard_admin.php?action=delete_comment&id=<?php echo $c['id']; ?>&tab=commentaires" class="btn-act btn-del" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash"></i> Supprimer</a>
        </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- === ONGLET TELECHARGEMENTS === -->
    <?php elseif ($onglet === 'telechargements'): ?>
    <div class="section">
        <div class="section-header">
        <div class="section-titre"><i class="fas fa-download"></i> Historique des telechargements</div>
        </div>
        <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th>Livre</th><th>Utilisateur</th><th>Gratuit</th><th>Date</th></tr></thead>
            <tbody>
            <?php
            $all_dl = array();
            try {
                $q = $db->prepare("SELECT d.*, b.title, u.username FROM downloads d JOIN books b ON d.book_id=b.id JOIN users u ON d.user_id=u.id ORDER BY d.downloaded_at DESC LIMIT 50");
                $q->execute(); $all_dl = $q->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {}
            foreach ($all_dl as $d): ?>
            <tr>
                <td><div class="tbl-titre"><?php echo htmlspecialchars($d['title']); ?></div></td>
                <td class="tbl-auteur">@<?php echo htmlspecialchars($d['username']); ?></td>
                <td><span class="tbl-badge <?php echo $d['is_paid']?'b-premium':'b-gratuit'; ?>"><?php echo $d['is_paid']?'Payant':'Gratuit'; ?></span></td>
                <td style="font-size:.75rem;color:#b0b4c8;"><?php echo date('d/m/Y H:i',strtotime($d['downloaded_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <!-- === ONGLET NEWSLETTERS === -->
    <?php elseif ($onglet === 'newsletters'): ?>
    <div class="section">
        <div class="section-header">
        <div class="section-titre"><i class="fas fa-envelope"></i> Abonnes newsletter (<?php echo $stats['newsletters']; ?>)</div>
        </div>
        <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th>Email</th><th>Confirme</th><th>Date inscription</th></tr></thead>
            <tbody>
            <?php
            $nls = array();
            try {
                $q = $db->prepare("SELECT * FROM newsletters ORDER BY created_at DESC LIMIT 50");
                $q->execute(); $nls = $q->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {}
            foreach ($nls as $n): ?>
            <tr>
                <td><?php echo htmlspecialchars($n['email']); ?></td>
                <td><span class="tbl-badge <?php echo $n['is_confirmed']?'b-actif':'b-nouveau'; ?>"><?php echo $n['is_confirmed']?'Oui':'En attente'; ?></span></td>
                <td style="font-size:.75rem;color:#b0b4c8;"><?php echo date('d/m/Y H:i',strtotime($n['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <!-- === ONGLET PARAMETRES === -->
    <?php elseif ($onglet === 'parametres'): ?>
    <div class="section">
        <div class="section-header">
        <div class="section-titre"><i class="fas fa-cog"></i> Parametres du site</div>
        </div>
        <?php
        $settings = array();
        try {
            $q = $db->prepare("SELECT * FROM settings ORDER BY is_public DESC, setting_key ASC");
            $q->execute(); $settings = $q->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
        ?>
        <?php if (!empty($settings)): ?>
        <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr><th>Cle</th><th>Valeur</th><th>Type</th><th>Description</th><th>Public</th></tr></thead>
            <tbody>
            <?php foreach ($settings as $s): ?>
            <tr>
                <td style="font-family:monospace;font-size:.78rem;color:#2c3050;"><?php echo htmlspecialchars($s['setting_key']); ?></td>
                <td style="font-size:.8rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($s['setting_value']); ?></td>
                <td><span class="tbl-badge b-user"><?php echo $s['setting_type']; ?></span></td>
                <td style="font-size:.75rem;color:#7b8099;"><?php echo htmlspecialchars($s['description']); ?></td>
                <td><span class="tbl-badge <?php echo $s['is_public']?'b-actif':'b-inactif'; ?>"><?php echo $s['is_public']?'Oui':'Non'; ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <div style="padding:2rem;text-align:center;color:#b0b4c8;">Aucun parametre configure.</div>
        <?php endif; ?>
    </div>

    <?php endif; ?>

    </div><!-- /page-wrap -->
    </div><!-- /contenu -->
    <script>
    function uploadAvatarAdmin(input) {
        if (!input.files || !input.files[0]) return;
        var file = input.files[0];
        var msgEl = document.getElementById('adminAvatarMsg');

        if (file.size > 2 * 1024 * 1024) {
            msgEl.textContent = 'Max 2 Mo';
            msgEl.style.color = '#b83232';
            return;
        }

        // Preview immediat
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.getElementById('adminAvatarImg');
            if (img.tagName === 'IMG') {
                img.src = e.target.result;
            } else {
                var newImg = document.createElement('img');
                newImg.id = 'adminAvatarImg';
                newImg.style.cssText = 'width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,.15);';
                img.parentNode.replaceChild(newImg, img);
                newImg.src = e.target.result;
            }
        };
        reader.readAsDataURL(file);

        var formData = new FormData();
        formData.append('avatar', file);
        msgEl.textContent = 'Envoi...';

        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'upload_avatar.php', true);
        xhr.onload = function() {
            try {
                var resp = JSON.parse(xhr.responseText);
                msgEl.textContent = resp.success ? 'Photo mise a jour !' : (resp.message || 'Erreur');
                msgEl.style.color = resp.success ? '#4ade80' : '#f87171';
                setTimeout(function(){ msgEl.textContent=''; }, 3000);
            } catch(e) { msgEl.textContent = 'Erreur'; }
        };
        xhr.send(formData);
    }
    </script>
    </body>
    </html>