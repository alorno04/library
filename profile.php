    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE
     * Page Profil Utilisateur - Compatible PHP 5.5+
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/User.php';

    // Verification connexion
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])) {
        header('Location: login.php');
        exit;
    }

    $database = new Database();
    $db       = $database->getConnection();
    $user     = new User($db);
    $user->getById($_SESSION['user_id']);

    $error   = '';
    $success = '';
    $onglet  = isset($_GET['tab']) ? $_GET['tab'] : 'infos';

    // Traitement formulaire infos
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

        if (!isset($_POST['csrf_token']) || !Config::verifyCSRFToken($_POST['csrf_token'])) {
            $error = 'Erreur de securite - Veuillez reessayer';
        } else {

            // Mise a jour infos personnelles
            if ($_POST['action'] === 'update_infos') {
                try {
                    $user->first_name = sanitize_input($_POST['first_name']);
                    $user->last_name  = sanitize_input($_POST['last_name']);
                    $user->username   = sanitize_input($_POST['username']);
                    $user->email      = sanitize_input($_POST['email']);

                    if (empty($user->first_name) || empty($user->last_name) || empty($user->username) || empty($user->email)) {
                        throw new Exception('Veuillez remplir tous les champs');
                    }
                    if (!validate_email($user->email)) {
                        throw new Exception('Adresse email invalide');
                    }
                    if ($user->update()) {
                        $_SESSION['user_name'] = $user->first_name . ' ' . $user->last_name;
                        $_SESSION['username']  = $user->username;
                        $success = 'Profil mis a jour avec succes';
                    } else {
                        throw new Exception('Erreur lors de la mise a jour');
                    }
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }

            // Changement mot de passe
            if ($_POST['action'] === 'update_password') {
                try {
                    $actuel  = isset($_POST['current_password']) ? $_POST['current_password'] : '';
                    $nouveau = isset($_POST['new_password'])     ? $_POST['new_password']     : '';
                    $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

                    if (empty($actuel) || empty($nouveau) || empty($confirm)) {
                        throw new Exception('Veuillez remplir tous les champs');
                    }
                    if (strlen($nouveau) < Config::PASSWORD_MIN_LENGTH) {
                        throw new Exception('Le nouveau mot de passe doit contenir au moins ' . Config::PASSWORD_MIN_LENGTH . ' caracteres');
                    }
                    if ($nouveau !== $confirm) {
                        throw new Exception('Les nouveaux mots de passe ne correspondent pas');
                    }
                    if (!$user->verifyCurrentPassword($actuel)) {
                        throw new Exception('Mot de passe actuel incorrect');
                    }
                    if ($user->updatePassword($nouveau)) {
                        $success = 'Mot de passe modifie avec succes';
                        $onglet  = 'securite';
                    } else {
                        throw new Exception('Erreur lors du changement de mot de passe');
                    }
                } catch (Exception $e) {
                    $error  = $e->getMessage();
                    $onglet = 'securite';
                }
            }
        }
    }

    // Charger avatar - priorite BDD pour etre toujours a jour
    $avatar_url = '';
    if (isset($user->avatar) && !empty($user->avatar)) {
        $avatar_url = $user->avatar;
        $_SESSION['avatar'] = $avatar_url;
    } elseif (isset($_SESSION['avatar']) && !empty($_SESSION['avatar'])) {
        $avatar_url = $_SESSION['avatar'];
    }

    // Stats lecture
    $stats = array('livres_lus' => 0, 'telechargements' => 0, 'favoris' => 0, 'commentaires' => 0);
    try {
        $q = $db->prepare("SELECT COUNT(*) as n FROM reading_progress WHERE user_id = :uid AND is_completed = 1");
        $q->execute(array(':uid' => $_SESSION['user_id']));
        $r = $q->fetch(PDO::FETCH_ASSOC);
        $stats['livres_lus'] = $r ? (int)$r['n'] : 0;

        $q = $db->prepare("SELECT COUNT(*) as n FROM downloads WHERE user_id = :uid");
        $q->execute(array(':uid' => $_SESSION['user_id']));
        $r = $q->fetch(PDO::FETCH_ASSOC);
        $stats['telechargements'] = $r ? (int)$r['n'] : 0;

        $q = $db->prepare("SELECT COUNT(*) as n FROM favorites WHERE user_id = :uid");
        $q->execute(array(':uid' => $_SESSION['user_id']));
        $r = $q->fetch(PDO::FETCH_ASSOC);
        $stats['favoris'] = $r ? (int)$r['n'] : 0;

        $q = $db->prepare("SELECT COUNT(*) as n FROM comments WHERE user_id = :uid");
        $q->execute(array(':uid' => $_SESSION['user_id']));
        $r = $q->fetch(PDO::FETCH_ASSOC);
        $stats['commentaires'] = $r ? (int)$r['n'] : 0;
    } catch (Exception $e) {
        // silencieux si tables absentes
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Bibliotheque Numerique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ── Layout profil ── */
        .profil-page { padding: 7rem 0 4rem; min-height: 100vh; background: #f5f2ed; }
        .profil-conteneur { max-width: 1100px; margin: 0 auto; padding: 0 2rem; display: -webkit-flex; display: flex; gap: 2rem; -webkit-align-items: flex-start; align-items: flex-start; }

        /* Sidebar */
        .profil-sidebar { -webkit-flex: 0 0 280px; flex: 0 0 280px; }
        .profil-carte-user {
        background: #1a1d2e; border-radius: 16px; padding: 2rem;
        text-align: center; margin-bottom: 1rem;
        }
        .profil-avatar {
        cursor: pointer;
        transition: opacity .2s;
    }
    .profil-avatar:hover { opacity: .82; }
    .profil-avatar {
        width: 80px; height: 80px; background: #b83232; border-radius: 50%;
        display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 2rem; font-weight: 600; color: white; margin: 0 auto 1rem;
        }
        .profil-nom { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.3rem; font-weight: 600; color: white; margin-bottom: .25rem; }
        .profil-role { font-size: .7rem; letter-spacing: .12em; text-transform: uppercase; color: rgba(255,255,255,.35); margin-bottom: .75rem; }
        .profil-badge { display: inline-block; padding: .25rem .7rem; background: rgba(184,50,50,.25); border: 1px solid rgba(184,50,50,.4); border-radius: 20px; font-size: .68rem; color: #b83232; }
        .profil-membre { font-size: .75rem; color: rgba(255,255,255,.25); margin-top: .75rem; }

        /* Stats */
        .profil-stats { background: white; border-radius: 12px; padding: 1.2rem; margin-bottom: 1rem; display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; }
        .stat-item { text-align: center; padding: .75rem .5rem; background: #f5f2ed; border-radius: 8px; }
        .stat-n { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.6rem; font-weight: 700; color: #1a1d2e; line-height: 1; }
        .stat-lbl { font-size: .62rem; letter-spacing: .08em; text-transform: uppercase; color: #7b8099; margin-top: .2rem; }

        /* Nav onglets sidebar */
        .profil-nav { background: white; border-radius: 12px; overflow: hidden; }
        .profil-nav a {
        display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center;
        gap: .75rem; padding: .85rem 1.2rem;
        font-size: .85rem; color: #7b8099;
        border-bottom: 1px solid #f0ede8;
        transition: background .15s, color .15s;
        }
        .profil-nav a:last-child { border-bottom: none; }
        .profil-nav a:hover { background: #faf8f5; color: #1a1d2e; }
        .profil-nav a.actif { background: rgba(184,50,50,.06); color: #b83232; font-weight: 600; border-left: 3px solid #b83232; }
        .profil-nav i { width: 16px; text-align: center; font-size: .8rem; }

        /* Contenu principal */
        .profil-contenu { -webkit-flex: 1; flex: 1; }
        .profil-section { background: white; border-radius: 16px; padding: 2rem; margin-bottom: 1.5rem; }
        .profil-section-titre {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 1.4rem; font-weight: 600; color: #1a1d2e;
        margin-bottom: 1.5rem; padding-bottom: .75rem;
        border-bottom: 1px solid #f0ede8;
        display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: .6rem;
        }
        .profil-section-titre i { color: #b83232; font-size: 1rem; }

        /* Alertes */
        .alerte { padding: .85rem 1rem; border-radius: 8px; margin-bottom: 1.4rem; font-size: .84rem; display: -webkit-flex; display: flex; -webkit-align-items: flex-start; align-items: flex-start; gap: .6rem; }
        .alerte-erreur { background: #fef2f2; color: #b83232; border: 1px solid #fecaca; }
        .alerte-succes { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

        /* Formulaire */
        .grille-2 { display: -webkit-flex; display: flex; gap: 1rem; }
        .grille-2 .grp { -webkit-flex: 1; flex: 1; }
        .grp { margin-bottom: 1.1rem; }
        .grp label { display: block; margin-bottom: .38rem; font-size: .79rem; font-weight: 600; letter-spacing: .04em; color: #2c3050; }
        .input-wrap { position: relative; }
        .input-ico { position: absolute; left: .9rem; top: 50%; -webkit-transform: translateY(-50%); transform: translateY(-50%); color: #b0b4c8; font-size: .8rem; pointer-events: none; }
        .champ {
        width: 100%; padding: .8rem 1rem .8rem 2.4rem;
        background: #faf8f5; border: 1.5px solid #e0ddd8; border-radius: 8px;
        font-family: 'Jost', sans-serif; font-size: .87rem; color: #1a1d2e;
        outline: none; -webkit-appearance: none; appearance: none;
        }
        .champ:focus { border-color: #b83232; box-shadow: 0 0 0 3px rgba(184,50,50,.1); background: white; }
        .toggle-mdp { position: absolute; right: .9rem; top: 50%; -webkit-transform: translateY(-50%); transform: translateY(-50%); background: none; border: none; color: #b0b4c8; font-size: .8rem; }

        /* Boutons */
        .btn-sauv { padding: .82rem 2rem; background: #b83232; color: white; border: none; border-radius: 8px; font-family: 'Jost', sans-serif; font-size: .87rem; font-weight: 600; letter-spacing: .04em; transition: background .15s; }
        .btn-sauv:hover { background: #d43c3c; }
        .btn-danger { padding: .82rem 2rem; background: transparent; color: #b83232; border: 1.5px solid #b83232; border-radius: 8px; font-family: 'Jost', sans-serif; font-size: .87rem; font-weight: 600; transition: background .15s, color .15s; }
        .btn-danger:hover { background: #b83232; color: white; }

        /* Section cachee / visible */
        .onglet-contenu { display: none; }
        .onglet-contenu.actif { display: block; }

        @media(max-width: 768px) {
        .profil-conteneur { -webkit-flex-direction: column; flex-direction: column; }
        .profil-sidebar { -webkit-flex: none; flex: none; width: 100%; }
        .grille-2 { -webkit-flex-direction: column; flex-direction: column; }
        }
    </style>
    </head>
    <body>

    <?php include __DIR__ . '/views/header.php'; ?>

    <div class="profil-page">
    <div class="profil-conteneur">

        <!-- ── Sidebar ── -->
        <aside class="profil-sidebar">

        <!-- Carte utilisateur -->
        <div class="profil-carte-user">
            <div class="profil-avatar" id="avatarWrap" onclick="document.getElementById('avatarInput').click()" title="Changer la photo" style="position:relative;cursor:pointer;overflow:hidden;">
            <?php if (!empty($avatar_url)): ?>
                <img src="<?php echo htmlspecialchars($avatar_url); ?>"
                    id="avatarImg" style="width:100%;height:100%;object-fit:cover;border-radius:50%;position:absolute;top:0;left:0;" alt=""
                    onerror="this.style.display='none';document.getElementById('avatarInitiales').style.display='';">
                <span id="avatarInitiales" style="display:none;"><?php echo strtoupper(substr($user->first_name,0,1).substr($user->last_name,0,1)); ?></span>
            <?php else: ?>
                <img id="avatarImg" src="" style="display:none;width:100%;height:100%;object-fit:cover;border-radius:50%;position:absolute;top:0;left:0;" alt="">
                <span id="avatarInitiales"><?php echo strtoupper(substr($user->first_name,0,1).substr($user->last_name,0,1)); ?></span>
            <?php endif; ?>
            <div style="position:absolute;bottom:2px;right:2px;width:24px;height:24px;background:#b83232;border-radius:50%;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;border:2px solid #1a1d2e;z-index:2;">
                <i class="fas fa-camera" style="font-size:.52rem;color:#fff;"></i>
            </div>
            </div>
            <input type="file" id="avatarInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;" onchange="uploadAvatar(this)">
            <div id="avatarMsg" style="font-size:.7rem;color:#7b8099;text-align:center;margin-top:.3rem;min-height:.9rem;"></div>
            <div class="profil-nom"><?php echo htmlspecialchars($user->first_name . ' ' . $user->last_name); ?></div>
            <div class="profil-role"><?php echo htmlspecialchars($user->role); ?></div>
            <span class="profil-badge">
            <?php echo $user->role === 'admin' ? 'Administrateur' : 'Lecteur'; ?>
            </span>
            <div class="profil-membre">Membre depuis <?php echo date('M Y', strtotime($user->created_at)); ?></div>
        </div>

        <!-- Stats -->
        <div class="profil-stats">
            <div class="stat-item">
            <div class="stat-n"><?php echo $stats['livres_lus']; ?></div>
            <div class="stat-lbl">Livres lus</div>
            </div>
            <div class="stat-item">
            <div class="stat-n"><?php echo $stats['telechargements']; ?></div>
            <div class="stat-lbl">T&eacute;l&eacute;charg.</div>
            </div>
            <div class="stat-item">
            <div class="stat-n"><?php echo $stats['favoris']; ?></div>
            <div class="stat-lbl">Favoris</div>
            </div>
            <div class="stat-item">
            <div class="stat-n"><?php echo $stats['commentaires']; ?></div>
            <div class="stat-lbl">Avis</div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="profil-nav">
            <a href="?tab=infos"    class="<?php echo $onglet === 'infos'     ? 'actif' : ''; ?>"><i class="fas fa-user"></i> Informations</a>
            <a href="?tab=securite" class="<?php echo $onglet === 'securite'  ? 'actif' : ''; ?>"><i class="fas fa-lock"></i> S&eacute;curit&eacute;</a>
            <a href="?tab=lecture"  class="<?php echo $onglet === 'lecture'   ? 'actif' : ''; ?>"><i class="fas fa-book-open"></i> Mes lectures</a>
            <a href="?tab=favoris"  class="<?php echo $onglet === 'favoris'   ? 'actif' : ''; ?>"><i class="fas fa-heart"></i> Mes favoris</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> D&eacute;connexion</a>
        </nav>

        </aside>

        <!-- ── Contenu ── -->
        <div class="profil-contenu">

        <?php if (!empty($error)): ?>
        <div class="alerte alerte-erreur"><i class="fas fa-exclamation-circle"></i><span><?php echo htmlspecialchars($error); ?></span></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
        <div class="alerte alerte-succes"><i class="fas fa-check-circle"></i><span><?php echo htmlspecialchars($success); ?></span></div>
        <?php endif; ?>

        <!-- ── ONGLET INFOS ── -->
        <div class="onglet-contenu <?php echo $onglet === 'infos' ? 'actif' : ''; ?>">
            <div class="profil-section">
            <h2 class="profil-section-titre"><i class="fas fa-user"></i> Informations personnelles</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update_infos">
                <div class="grille-2">
                <div class="grp">
                    <label>Pr&eacute;nom</label>
                    <div class="input-wrap">
                    <input type="text" name="first_name" class="champ" value="<?php echo htmlspecialchars($user->first_name); ?>" required>
                    <i class="fas fa-user input-ico"></i>
                    </div>
                </div>
                <div class="grp">
                    <label>Nom</label>
                    <div class="input-wrap">
                    <input type="text" name="last_name" class="champ" value="<?php echo htmlspecialchars($user->last_name); ?>" required>
                    <i class="fas fa-user input-ico"></i>
                    </div>
                </div>
                </div>
                <div class="grp">
                <label>Nom d'utilisateur</label>
                <div class="input-wrap">
                    <input type="text" name="username" class="champ" value="<?php echo htmlspecialchars($user->username); ?>" required>
                    <i class="fas fa-at input-ico"></i>
                </div>
                </div>
                <div class="grp">
                <label>Adresse email</label>
                <div class="input-wrap">
                    <input type="email" name="email" class="champ" value="<?php echo htmlspecialchars($user->email); ?>" required>
                    <i class="fas fa-envelope input-ico"></i>
                </div>
                </div>
                <button type="submit" class="btn-sauv"><i class="fas fa-save"></i> Enregistrer</button>
            </form>
            </div>
        </div>

        <!-- ── ONGLET SECURITE ── -->
        <div class="onglet-contenu <?php echo $onglet === 'securite' ? 'actif' : ''; ?>">
            <div class="profil-section">
            <h2 class="profil-section-titre"><i class="fas fa-lock"></i> Changer le mot de passe</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update_password">
                <div class="grp">
                <label>Mot de passe actuel</label>
                <div class="input-wrap">
                    <input type="password" name="current_password" class="champ" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
                    <i class="fas fa-lock input-ico"></i>
                    <button type="button" class="toggle-mdp" onclick="toggleMdp('current_password', this)"><i class="fas fa-eye"></i></button>
                </div>
                </div>
                <div class="grp">
                <label>Nouveau mot de passe</label>
                <div class="input-wrap">
                    <input type="password" name="new_password" class="champ" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
                    <i class="fas fa-lock input-ico"></i>
                    <button type="button" class="toggle-mdp" onclick="toggleMdp('new_password', this)"><i class="fas fa-eye"></i></button>
                </div>
                </div>
                <div class="grp">
                <label>Confirmer le nouveau mot de passe</label>
                <div class="input-wrap">
                    <input type="password" name="confirm_password" class="champ" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
                    <i class="fas fa-lock input-ico"></i>
                    <button type="button" class="toggle-mdp" onclick="toggleMdp('confirm_password', this)"><i class="fas fa-eye"></i></button>
                </div>
                </div>
                <button type="submit" class="btn-sauv"><i class="fas fa-key"></i> Modifier le mot de passe</button>
            </form>
            </div>

            <div class="profil-section">
            <h2 class="profil-section-titre"><i class="fas fa-shield-alt"></i> S&eacute;curit&eacute; du compte</h2>
            <p style="font-size:.85rem;color:#7b8099;margin-bottom:1rem;">
                Derni&egrave;re connexion : <strong style="color:#1a1d2e;">
                <?php echo $user->last_login ? date('d/m/Y \a\t H:i', strtotime($user->last_login)) : 'Inconnue'; ?></strong>
            </p>
            <p style="font-size:.85rem;color:#7b8099;">
                Email v&eacute;rifi&eacute; :
                <?php if ($user->email_verified): ?>
                <span style="color:#166534;"><i class="fas fa-check-circle"></i> Oui</span>
                <?php else: ?>
                <span style="color:#b83232;"><i class="fas fa-times-circle"></i> Non</span>
                <?php endif; ?>
            </p>
            </div>
        </div>

        <!-- ── ONGLET LECTURE ── -->
        <div class="onglet-contenu <?php echo $onglet === 'lecture' ? 'actif' : ''; ?>">
            <div class="profil-section">
            <h2 class="profil-section-titre"><i class="fas fa-book-open"></i> Mes lectures en cours</h2>
            <?php
            try {
                $q = $db->prepare("
                    SELECT rp.*, b.title, b.author, b.cover_image
                    FROM reading_progress rp
                    JOIN books b ON rp.book_id = b.id
                    WHERE rp.user_id = :uid AND rp.is_completed = 0
                    ORDER BY rp.last_read_at DESC LIMIT 8
                ");
                $q->execute(array(':uid' => $_SESSION['user_id']));
                $lectures = $q->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) { $lectures = array(); }
            ?>
            <?php if (empty($lectures)): ?>
                <p style="color:#7b8099;font-size:.87rem;text-align:center;padding:2rem;">
                <i class="fas fa-book" style="font-size:2rem;opacity:.3;display:block;margin-bottom:.75rem;"></i>
                Aucune lecture en cours. <a href="index.php#collections" style="color:#b83232;">Commencez &agrave; lire</a>
                </p>
            <?php else: ?>
                <div style="display:-webkit-flex;display:flex;-webkit-flex-direction:column;flex-direction:column;gap:.85rem;">
                <?php foreach ($lectures as $l): ?>
                <div style="display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:1rem;padding:.85rem;background:#faf8f5;border-radius:10px;">
                    <div style="width:42px;height:58px;background:#1a1d2e;border-radius:4px;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:1.2rem;-webkit-flex-shrink:0;flex-shrink:0;">&#128218;</div>
                    <div style="-webkit-flex:1;flex:1;">
                    <div style="font-weight:600;font-size:.88rem;color:#1a1d2e;margin-bottom:.15rem;"><?php echo htmlspecialchars($l['title']); ?></div>
                    <div style="font-size:.75rem;color:#7b8099;margin-bottom:.4rem;"><?php echo htmlspecialchars($l['author']); ?></div>
                    <div style="height:4px;background:#e0ddd8;border-radius:2px;overflow:hidden;">
                        <div style="height:100%;background:#b83232;width:<?php echo (int)$l['progress_percentage']; ?>%;border-radius:2px;"></div>
                    </div>
                    </div>
                    <span style="font-size:.8rem;font-weight:600;color:#b83232;white-space:nowrap;"><?php echo (int)$l['progress_percentage']; ?>%</span>
                    <a href="reader.php?id=<?php echo htmlspecialchars($l['book_id']); ?>" style="padding:.45rem .9rem;background:#b83232;color:white;border-radius:6px;font-size:.75rem;font-weight:600;white-space:nowrap;">Continuer</a>
                </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
            </div>
        </div>

        <!-- ── ONGLET FAVORIS ── -->
        <div class="onglet-contenu <?php echo $onglet === 'favoris' ? 'actif' : ''; ?>">
            <div class="profil-section">
            <h2 class="profil-section-titre"><i class="fas fa-heart"></i> Mes livres favoris</h2>
            <?php
            try {
                $q = $db->prepare("
                    SELECT f.*, b.title, b.author, b.average_rating, b.slug
                    FROM favorites f
                    JOIN books b ON f.book_id = b.id
                    WHERE f.user_id = :uid
                    ORDER BY f.created_at DESC LIMIT 12
                ");
                $q->execute(array(':uid' => $_SESSION['user_id']));
                $favoris = $q->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) { $favoris = array(); }
            ?>
            <?php if (empty($favoris)): ?>
                <p style="color:#7b8099;font-size:.87rem;text-align:center;padding:2rem;">
                <i class="fas fa-heart" style="font-size:2rem;opacity:.3;display:block;margin-bottom:.75rem;"></i>
                Aucun favori. <a href="index.php#collections" style="color:#b83232;">Explorer les livres</a>
                </p>
            <?php else: ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem;">
                <?php foreach ($favoris as $f): ?>
                <div style="background:#faf8f5;border-radius:10px;overflow:hidden;border:1px solid #e8e5e0;">
                    <div style="height:120px;background:#1a1d2e;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:2.5rem;">&#128218;</div>
                    <div style="padding:.75rem;">
                    <div style="font-size:.82rem;font-weight:600;color:#1a1d2e;margin-bottom:.2rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($f['title']); ?></div>
                    <div style="font-size:.72rem;color:#7b8099;margin-bottom:.5rem;"><?php echo htmlspecialchars($f['author']); ?></div>
                    <a href="reader.php?id=<?php echo htmlspecialchars($f['book_id']); ?>" style="display:block;text-align:center;padding:.4rem;background:#b83232;color:white;border-radius:5px;font-size:.75rem;font-weight:600;">Lire</a>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
            </div>
        </div>

        </div><!-- /profil-contenu -->
    </div><!-- /profil-conteneur -->
    </div><!-- /profil-page -->

    <?php include __DIR__ . '/views/footer.php'; ?>

    <script>
    function toggleMdp(id, btn) {
    var champ = document.getElementById(id);
    if (!champ) {
        champ = btn.parentNode.querySelector('input');
    }
    var ico = btn.querySelector('i');
    if (champ.type === 'password') {
        champ.type = 'text';
        if (ico) ico.className = 'fas fa-eye-slash';
    } else {
        champ.type = 'password';
        if (ico) ico.className = 'fas fa-eye';
    }
    }

    function uploadAvatar(input) {
        if (!input.files || !input.files[0]) return;
        var file = input.files[0];
        var msgEl = document.getElementById('avatarMsg');

        // Verifier taille cote client
        if (file.size > 2 * 1024 * 1024) {
            msgEl.textContent = 'Fichier trop volumineux (max 2 Mo)';
            msgEl.style.color = '#b83232';
            return;
        }

        // Preview immediat
        var reader = new FileReader();
        reader.onload = function(e) {
            var wrap = document.getElementById('avatarWrap');
            var init = document.getElementById('avatarInitiales');
            var img  = document.getElementById('avatarImg');
            if (init) init.style.display = 'none';
            if (!img) {
                img = document.createElement('img');
                img.id = 'avatarImg';
                img.style.cssText = 'width:100%;height:100%;object-fit:cover;border-radius:50%;';
                wrap.insertBefore(img, wrap.firstChild);
            }
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);

        // Upload AJAX
        var formData = new FormData();
        formData.append('avatar', file);

        msgEl.textContent = 'Envoi en cours...';
        msgEl.style.color = '#7b8099';

        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'upload_avatar.php', true);
        xhr.onload = function() {
            try {
                var resp = JSON.parse(xhr.responseText);
                if (resp.success) {
                    msgEl.textContent = 'Photo mise a jour !';
                    msgEl.style.color = '#166534';
                    setTimeout(function() { msgEl.textContent = ''; }, 3000);
                } else {
                    msgEl.textContent = resp.message || 'Erreur';
                    msgEl.style.color = '#b83232';
                }
            } catch(e) {
                msgEl.textContent = 'Erreur serveur';
                msgEl.style.color = '#b83232';
            }
        };
        xhr.onerror = function() {
            msgEl.textContent = 'Erreur reseau';
            msgEl.style.color = '#b83232';
        };
        xhr.send(formData);
    }
    </script>
    </body>
    </html>