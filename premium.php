    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Page Premium
     * Compatible PHP 5.5+
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/Book.php';

    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header('Location: login.php');
        exit;
    }

    $database = new Database();
    $db       = $database->getConnection();

    // Livre concerne
    $book_id = isset($_GET['book']) ? trim($_GET['book']) : '';
    $book    = null;
    if (!empty($book_id)) {
        try {
            $q = $db->prepare("SELECT id, title, author, cover_image, description FROM books WHERE id = :id AND is_active = 1 LIMIT 1");
            $q->execute(array(':id' => $book_id));
            $book = $q->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
    }

    // Action admin : activer premium pour un utilisateur
    $msg = ''; $msg_type = '';
    $est_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

    if ($est_admin && isset($_GET['activate_user']) && !empty($_GET['activate_user'])) {
        try {
            $duree = isset($_GET['duree']) ? (int)$_GET['duree'] : 30;
            $until = date('Y-m-d H:i:s', strtotime('+' . $duree . ' days'));
            $q = $db->prepare("UPDATE users SET is_premium=1, premium_until=:until WHERE id=:id");
            $q->execute(array(':until' => $until, ':id' => $_GET['activate_user']));
            $msg = 'Premium active pour ' . $duree . ' jours.';
            $msg_type = 'succes';
        } catch (Exception $e) {
            $msg = 'Erreur : ' . $e->getMessage();
            $msg_type = 'erreur';
        }
    }

    $nom_user = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Lecteur';
    $connecte  = true;
    $nom_user_nav = $nom_user;
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acces Premium - Bibliotheque Numerique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html{font-size:16px;-webkit-font-smoothing:antialiased}
    body{font-family:'Jost',system-ui,sans-serif;background:#f5f2ed;color:#1a1d2e;min-height:100vh;}
    a{text-decoration:none;color:inherit}
    /* Nav */
    .nav{position:fixed;top:0;left:0;right:0;z-index:100;background:rgba(245,242,237,.96);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);box-shadow:0 1px 0 rgba(0,0,0,.07);padding:.7rem 0;}
    .nav-in{max-width:1200px;margin:0 auto;padding:0 2rem;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:space-between;justify-content:space-between;}
    .logo{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.65rem;font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1a1d2e;}
    .logo-sq{width:32px;height:32px;background:#b83232;border-radius:8px;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:.85rem;color:#fff;}
    .logo-meta{display:-webkit-flex;display:flex;-webkit-flex-direction:column;flex-direction:column;line-height:1.1;}
    .logo-sub{font-size:.42rem;letter-spacing:.18em;text-transform:uppercase;opacity:.42;font-family:'Jost',sans-serif;}
    .nav-lien{font-size:.82rem;font-weight:500;color:#7b8099;padding:.44rem .82rem;border-radius:6px;transition:background .15s,color .15s;}
    .nav-lien:hover{background:#f0ede8;color:#1a1d2e;}
    /* Page */
    .page{padding:5.5rem 2rem 4rem;max-width:900px;margin:0 auto;}
    .alerte{padding:.82rem 1rem;border-radius:8px;margin-bottom:1.5rem;font-size:.83rem;display:-webkit-flex;display:flex;gap:.55rem;background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;}
    .alerte.err{background:#fef2f2;color:#b83232;border-color:#fecaca;}
    /* Carte livre bloque */
    .livre-bloque{display:-webkit-flex;display:flex;gap:2rem;background:#fff;border-radius:16px;padding:2rem;border:1px solid #e8e5e0;margin-bottom:2rem;-webkit-align-items:center;align-items:center;}
    .livre-couv{width:100px;height:140px;background:#1a1d2e;border-radius:10px;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:2.5rem;-webkit-flex-shrink:0;flex-shrink:0;position:relative;}
    .verrou{position:absolute;bottom:.5rem;right:.5rem;width:26px;height:26px;background:#c8903a;border-radius:50%;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:.7rem;color:#fff;}
    .livre-info h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:600;margin-bottom:.3rem;}
    .livre-info p{font-size:.85rem;color:#7b8099;margin-bottom:.75rem;}
    .badge-premium{display:inline-block;padding:.22rem .7rem;background:rgba(200,144,58,.12);color:#c8903a;border:1px solid rgba(200,144,58,.3);border-radius:20px;font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;}
    /* Options premium */
    .premium-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.2rem;margin-bottom:2rem;}
    .plan{background:#fff;border-radius:14px;border:2px solid #e8e5e0;padding:1.8rem 1.5rem;text-align:center;transition:border-color .15s,box-shadow .15s;position:relative;}
    .plan:hover{border-color:#c8903a;box-shadow:0 6px 20px rgba(200,144,58,.12);}
    .plan.recommande{border-color:#c8903a;}
    .plan-badge{position:absolute;top:-12px;left:50%;-webkit-transform:translateX(-50%);transform:translateX(-50%);padding:.22rem .85rem;background:#c8903a;color:#fff;border-radius:20px;font-size:.68rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;white-space:nowrap;}
    .plan-nom{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;margin-bottom:.4rem;}
    .plan-prix{font-family:'Cormorant Garamond',Georgia,serif;font-size:2.5rem;font-weight:700;color:#1a1d2e;line-height:1;}
    .plan-prix span{font-size:.8rem;font-weight:400;color:#7b8099;}
    .plan-liste{list-style:none;margin:1rem 0 1.5rem;text-align:left;}
    .plan-liste li{font-size:.8rem;color:#7b8099;padding:.28rem 0;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem;}
    .plan-liste i{color:#c8903a;font-size:.72rem;width:14px;}
    .btn-plan{display:block;width:100%;padding:.78rem;background:#c8903a;color:#fff;border:none;border-radius:8px;font-family:'Jost',sans-serif;font-size:.85rem;font-weight:600;cursor:pointer;transition:background .15s;}
    .btn-plan:hover{background:#b07830;}
    .btn-plan.outline{background:transparent;color:#c8903a;border:2px solid #c8903a;}
    .btn-plan.outline:hover{background:#c8903a;color:#fff;}
    /* Section admin */
    .admin-section{background:#1a1d2e;border-radius:14px;padding:1.8rem;margin-top:2rem;}
    .admin-titre{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#fff;margin-bottom:1rem;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.55rem;}
    .admin-titre i{color:#c8903a;}
    .admin-form{display:-webkit-flex;display:flex;gap:.75rem;-webkit-flex-wrap:wrap;flex-wrap:wrap;-webkit-align-items:flex-end;align-items:flex-end;}
    .admin-grp{display:-webkit-flex;display:flex;-webkit-flex-direction:column;flex-direction:column;gap:.35rem;}
    .admin-lbl{font-size:.72rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.45);}
    .admin-champ{padding:.62rem .85rem;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);border-radius:7px;font-family:'Jost',sans-serif;font-size:.83rem;color:#fff;outline:none;-webkit-appearance:none;appearance:none;}
    .admin-champ::placeholder{color:rgba(255,255,255,.3);}
    .btn-admin{padding:.62rem 1.2rem;background:#c8903a;color:#fff;border:none;border-radius:7px;font-family:'Jost',sans-serif;font-size:.83rem;font-weight:600;cursor:pointer;transition:background .15s;}
    .btn-admin:hover{background:#b07830;}
    .retour{display:-webkit-inline-flex;display:inline-flex;-webkit-align-items:center;align-items:center;gap:.45rem;font-size:.83rem;color:#7b8099;margin-bottom:1.5rem;transition:color .15s;}
    .retour:hover{color:#1a1d2e;}
    @media(max-width:680px){.premium-grid{grid-template-columns:1fr}.livre-bloque{-webkit-flex-direction:column;flex-direction:column;text-align:center}}
    </style>
    </head>
    <body>

    <nav class="nav">
    <div class="nav-in">
        <a href="index.php" class="logo">
        <div class="logo-sq"><i class="fas fa-book-open"></i></div>
        <div class="logo-meta">
            <span>Biblioth&egrave;que</span>
            <span class="logo-sub">Num&eacute;rique</span>
        </div>
        </a>
        <a href="index.php" class="nav-lien"><i class="fas fa-home"></i> Accueil</a>
    </div>
    </nav>

    <div class="page">

    <?php if ($msg): ?>
    <div class="alerte <?php echo $msg_type==='erreur'?'err':''; ?>">
        <i class="fas fa-<?php echo $msg_type==='succes'?'check-circle':'exclamation-circle'; ?>"></i>
        <span><?php echo htmlspecialchars($msg); ?></span>
    </div>
    <?php endif; ?>

    <a href="livres.php" class="retour"><i class="fas fa-arrow-left"></i> Retour au catalogue</a>

    <!-- Livre bloque -->
    <?php if ($book): ?>
    <div class="livre-bloque">
        <div class="livre-couv">
        <i class="fas fa-book" style="color:rgba(255,255,255,.35);font-size:2.2rem;"></i>
        <div class="verrou"><i class="fas fa-lock"></i></div>
        </div>
        <div class="livre-info">
        <h2><?php echo htmlspecialchars($book['title']); ?></h2>
        <p><?php echo htmlspecialchars($book['author']); ?></p>
        <span class="badge-premium"><i class="fas fa-star"></i> Contenu Premium</span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Titre -->
    <div style="text-align:center;margin-bottom:2.2rem;">
        <p style="font-size:.72rem;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:#c8903a;margin-bottom:.6rem;">Acces Restreint</p>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:600;margin-bottom:.6rem;">Passez a <em style="font-style:italic;color:#c8903a;">Premium</em></h1>
        <p style="font-size:.9rem;color:#7b8099;max-width:46ch;margin:0 auto;">Debloquez l'acces a tous les livres premium et profitez d'une experience de lecture sans limites.</p>
    </div>

    <!-- Plans -->
    <div class="premium-grid">
        <div class="plan">
        <div class="plan-nom">Mensuel</div>
        <div class="plan-prix">2<span>000 FCFA/mois</span></div>
        <ul class="plan-liste">
            <li><i class="fas fa-check"></i> Acces a tous les livres</li>
            <li><i class="fas fa-check"></i> Telechargements illimites</li>
            <li><i class="fas fa-check"></i> Sans engagement</li>
        </ul>
        <a href="contact.php?sujet=premium_mensuel" class="btn-plan outline">Choisir</a>
        </div>
        <div class="plan recommande">
        <div class="plan-badge">Populaire</div>
        <div class="plan-nom">Trimestriel</div>
        <div class="plan-prix">5<span>000 FCFA/3 mois</span></div>
        <ul class="plan-liste">
            <li><i class="fas fa-check"></i> Acces a tous les livres</li>
            <li><i class="fas fa-check"></i> Telechargements illimites</li>
            <li><i class="fas fa-check"></i> Economisez 17%</li>
            <li><i class="fas fa-check"></i> Priorite support</li>
        </ul>
        <a href="contact.php?sujet=premium_trimestriel" class="btn-plan">Choisir</a>
        </div>
        <div class="plan">
        <div class="plan-nom">Annuel</div>
        <div class="plan-prix">15<span>000 FCFA/an</span></div>
        <ul class="plan-liste">
            <li><i class="fas fa-check"></i> Acces a tous les livres</li>
            <li><i class="fas fa-check"></i> Telechargements illimites</li>
            <li><i class="fas fa-check"></i> Economisez 38%</li>
            <li><i class="fas fa-check"></i> Acces anticipé nouveautes</li>
        </ul>
        <a href="contact.php?sujet=premium_annuel" class="btn-plan outline">Choisir</a>
        </div>
    </div>

    <!-- Section admin : activer premium manuellement -->
    <?php if ($est_admin): ?>
    <div class="admin-section">
        <div class="admin-titre"><i class="fas fa-crown"></i> Activer Premium (Admin)</div>
        <form method="GET">
        <input type="hidden" name="book" value="<?php echo htmlspecialchars($book_id); ?>">
        <div class="admin-form">
            <div class="admin-grp">
            <label class="admin-lbl">ID Utilisateur</label>
            <input type="text" name="activate_user" class="admin-champ" placeholder="ID ou UUID de l'utilisateur" style="width:280px;">
            </div>
            <div class="admin-grp">
            <label class="admin-lbl">Duree (jours)</label>
            <select name="duree" class="admin-champ">
                <option value="30">30 jours</option>
                <option value="90">90 jours</option>
                <option value="365">1 an</option>
                <option value="3650">10 ans (illimite)</option>
            </select>
            </div>
            <button type="submit" class="btn-admin"><i class="fas fa-crown"></i> Activer Premium</button>
        </div>
        </form>
        <p style="font-size:.75rem;color:rgba(255,255,255,.3);margin-top:.85rem;">
        <i class="fas fa-info-circle"></i>
        Retrouvez les IDs utilisateurs dans <a href="dashboard_admin.php?tab=users" style="color:rgba(255,255,255,.5);">le tableau de bord</a>.
        </p>
    </div>
    <?php endif; ?>

    </div>
    </body>
    </html>