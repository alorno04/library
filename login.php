    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE
     * Page de Connexion - Compatible PHP 5.5+
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/User.php';

    // Si deja connecte, rediriger
    if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in'])) {
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
            header('Location: dashboard_admin.php');
        } else {
            header('Location: index.php');
        }
        exit;
    }

    $error   = '';
    $success = '';
    $email   = '';

    // Traitement du formulaire
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            // Verification token CSRF
            if (!isset($_POST['csrf_token']) || !Config::verifyCSRFToken($_POST['csrf_token'])) {
                throw new Exception('Erreur de securite - Veuillez reessayer');
            }

            $email    = sanitize_input($_POST['email']);
            $password = $_POST['password'];
            $remember = isset($_POST['remember']);

            if (empty($email) || empty($password)) {
                throw new Exception('Veuillez remplir tous les champs');
            }

            if (!validate_email($email)) {
                throw new Exception('Adresse email invalide');
            }

            $database = new Database();
            $db       = $database->getConnection();
            $user     = new User($db);

            if ($user->login($email, $password)) {
                session_regenerate_id(true);

                $_SESSION['user_id']        = $user->id;
                $_SESSION['username']       = $user->username;
                $_SESSION['email']          = $user->email;
                $_SESSION['first_name']     = $user->first_name;
                $_SESSION['last_name']      = $user->last_name;
                $_SESSION['user_role']      = $user->role;
                $_SESSION['email_verified'] = $user->email_verified;
                $_SESSION['logged_in']      = true;
                $_SESSION['login_time']     = time();
                $_SESSION['last_activity']  = time();
                $_SESSION['user_name']      = $user->first_name . ' ' . $user->last_name;

                // Cookie "Se souvenir de moi" - PHP 5.5 compatible (pas de random_bytes)
                if ($remember) {
                    if (function_exists('openssl_random_pseudo_bytes')) {
                        $remember_token = bin2hex(openssl_random_pseudo_bytes(32));
                    } else {
                        $remember_token = md5(uniqid(mt_rand(), true) . microtime(true));
                    }
                    $expires  = time() + (30 * 24 * 60 * 60);
                    $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
                    setcookie('remember_token', $remember_token, $expires, '/', '', $isSecure, true);
                }

                $_SESSION['flash_message'] = 'Bienvenue, ' . $user->first_name . ' !';
                $_SESSION['flash_type']    = 'succes';

                if ($user->role === 'admin') {
                    header('Location: dashboard_admin.php');
                } else {
                    header('Location: index.php');
                }
                exit;

            } else {
                throw new Exception('Email ou mot de passe incorrect');
            }

        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Bibliotheque Numerique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
        font-family: 'Jost', system-ui, sans-serif;
        background: #1a1d2e;
        min-height: 100vh;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        padding: 1.5rem;
        -webkit-font-smoothing: antialiased;
        cursor: none;
        }
        a { text-decoration: none; color: inherit; }
        button { cursor: pointer; font-family: 'Jost', sans-serif; }

        .curseur {
        position: fixed; width: 9px; height: 9px;
        background: #b83232; border-radius: 50%;
        pointer-events: none; z-index: 9999;
        -webkit-transform: translate(-50%,-50%);
        transform: translate(-50%,-50%);
        }
        .curseur-anneau {
        position: fixed; width: 36px; height: 36px;
        border: 1.5px solid #b83232; border-radius: 50%;
        pointer-events: none; z-index: 9998;
        -webkit-transform: translate(-50%,-50%);
        transform: translate(-50%,-50%);
        opacity: .4;
        }
        .login-bg {
        position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 0;
        background:
            radial-gradient(ellipse 55% 65% at 20% 30%, rgba(184,50,50,.14) 0%, transparent 65%),
            radial-gradient(ellipse 40% 50% at 80% 75%, rgba(200,144,58,.07) 0%, transparent 55%),
            #1a1d2e;
        }
        .carte {
        position: relative; z-index: 1;
        display: -webkit-flex; display: flex;
        width: 100%; max-width: 960px;
        background: #f5f2ed;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 40px 90px rgba(0,0,0,.4);
        opacity: 0;
        -webkit-transform: translateY(24px);
        transform: translateY(24px);
        -webkit-animation: monte .7s ease .1s forwards;
        animation: monte .7s ease .1s forwards;
        }
        @-webkit-keyframes monte { to { opacity: 1; -webkit-transform: translateY(0); } }
        @keyframes monte { to { opacity: 1; transform: translateY(0); } }

        /* Panneau gauche */
        .pg {
        -webkit-flex: 0 0 42%; flex: 0 0 42%;
        background: #1a1d2e;
        padding: 3rem 2.5rem;
        display: -webkit-flex; display: flex;
        -webkit-flex-direction: column; flex-direction: column;
        -webkit-justify-content: space-between; justify-content: space-between;
        position: relative; overflow: hidden;
        }
        .pg::before {
        content: '';
        position: absolute; top: 0; left: 0; right: 0; bottom: 0;
        background: radial-gradient(ellipse 80% 60% at 50% 30%, rgba(184,50,50,.15), transparent 70%);
        pointer-events: none;
        }
        .pg-logo {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .75rem;
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 1.1rem; font-weight: 600; color: #fff;
        position: relative; z-index: 1;
        }
        .pg-logo-carre {
        width: 36px; height: 36px; background: #b83232;
        border-radius: 9px;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        font-size: .9rem; color: white;
        }
        .pg-logo-meta { display: -webkit-flex; display: flex; -webkit-flex-direction: column; flex-direction: column; line-height: 1.1; }
        .pg-logo-sub  { font-size: .45rem; font-weight: 400; font-family: 'Jost', sans-serif; letter-spacing: .18em; text-transform: uppercase; opacity: .4; }
        .pg-corps { position: relative; z-index: 1; }
        .pg-titre {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 2.4rem; font-weight: 300; line-height: 1.15;
        color: #fff; margin-bottom: .9rem;
        }
        .pg-titre em { font-style: italic; color: #b83232; }
        .pg-desc { font-size: .85rem; color: rgba(255,255,255,.38); line-height: 1.75; }
        .pg-liste { list-style: none; margin-top: 1.8rem; }
        .pg-liste li {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .65rem;
        font-size: .82rem; color: rgba(255,255,255,.5);
        margin-bottom: .75rem;
        }
        .pg-liste i { color: #b83232; font-size: .8rem; }
        .pg-bas { position: relative; z-index: 1; font-size: .7rem; color: rgba(255,255,255,.2); }

        /* Panneau droit */
        .pd {
        -webkit-flex: 1; flex: 1;
        padding: 3rem 2.8rem;
        display: -webkit-flex; display: flex;
        -webkit-flex-direction: column; flex-direction: column;
        -webkit-justify-content: center; justify-content: center;
        }
        .pd-titre {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 2rem; font-weight: 600;
        color: #1a1d2e; margin-bottom: .35rem;
        }
        .pd-sous { font-size: .85rem; color: #7b8099; margin-bottom: 2rem; }

        .alerte {
        padding: .85rem 1rem; border-radius: 8px;
        margin-bottom: 1.4rem; font-size: .83rem;
        display: -webkit-flex; display: flex;
        -webkit-align-items: flex-start; align-items: flex-start;
        gap: .6rem;
        }
        .alerte-erreur { background: #fef2f2; color: #b83232; border: 1px solid #fecaca; }
        .alerte-succes  { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

        .grp { margin-bottom: 1.25rem; }
        .grp label {
        display: block; margin-bottom: .4rem;
        font-size: .79rem; font-weight: 600;
        letter-spacing: .04em; color: #2c3050;
        }
        .input-wrap { position: relative; }
        .input-ico {
        position: absolute; left: .9rem; top: 50%;
        -webkit-transform: translateY(-50%); transform: translateY(-50%);
        color: #b0b4c8; font-size: .8rem; pointer-events: none;
        }
        .champ {
        width: 100%; padding: .82rem 1rem .82rem 2.5rem;
        background: #fff; border: 1.5px solid #e0ddd8;
        border-radius: 8px; font-family: 'Jost', sans-serif;
        font-size: .88rem; color: #1a1d2e; outline: none;
        -webkit-appearance: none; appearance: none;
        }
        .champ:focus { border-color: #b83232; box-shadow: 0 0 0 3px rgba(184,50,50,.1); }
        .toggle-mdp {
        position: absolute; right: .9rem; top: 50%;
        -webkit-transform: translateY(-50%); transform: translateY(-50%);
        background: none; border: none; color: #b0b4c8;
        font-size: .8rem; padding: .25rem;
        }
        .ligne-opts {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: space-between; justify-content: space-between;
        margin-bottom: 1.5rem; gap: 1rem; -webkit-flex-wrap: wrap; flex-wrap: wrap;
        }
        .cb-wrap { display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: .45rem; }
        .cb-wrap input[type="checkbox"] { width: 15px; height: 15px; }
        .cb-wrap label { font-size: .79rem; color: #7b8099; cursor: pointer; }
        .lien-mdp { font-size: .79rem; color: #b83232; }
        .btn-cnx {
        width: 100%; padding: .9rem;
        background: #b83232; color: white; border: none;
        border-radius: 8px; font-family: 'Jost', sans-serif;
        font-size: .9rem; font-weight: 600; letter-spacing: .04em;
        margin-bottom: 1.5rem;
        }
        .btn-cnx:hover { background: #d43c3c; }
        .sep {
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        gap: .75rem; margin-bottom: 1.25rem;
        color: #b0b4c8; font-size: .75rem;
        }
        .sep::before, .sep::after { content: ''; -webkit-flex: 1; flex: 1; height: 1px; background: #e0ddd8; }
        .lien-inscr { text-align: center; font-size: .82rem; color: #7b8099; }
        .lien-inscr a { color: #b83232; font-weight: 600; }
        .lien-ret { text-align: center; margin-top: 1rem; font-size: .79rem; }
        .lien-ret a { color: #b0b4c8; }

        @media (max-width: 680px) {
        .pg { display: none; }
        .pd { padding: 2.5rem 1.8rem; }
        }
    </style>
    </head>
    <body>

    <div class="curseur" id="cur"></div>
    <div class="curseur-anneau" id="ring"></div>
    <div class="login-bg"></div>

    <div class="carte">

    <!-- Panneau gauche -->
    <div class="pg">
        <a href="index.php" class="pg-logo">
        <div class="pg-logo-carre"><i class="fas fa-book-open"></i></div>
        <div class="pg-logo-meta">
            <span>Biblioth&egrave;que</span>
            <span class="pg-logo-sub">Num&eacute;rique</span>
        </div>
        </a>
        <div class="pg-corps">
        <h2 class="pg-titre">Bienvenue <em>de retour</em></h2>
        <p class="pg-desc">Connectez-vous pour acc&eacute;der &agrave; votre espace de lecture et continuer votre voyage dans la connaissance.</p>
        <ul class="pg-liste">
            <li><i class="fas fa-check-circle"></i> Plus de 5 000 livres accessibles</li>
            <li><i class="fas fa-check-circle"></i> Lecture en ligne et t&eacute;l&eacute;chargement</li>
            <li><i class="fas fa-check-circle"></i> Progression de lecture sauvegard&eacute;e</li>
            <li><i class="fas fa-check-circle"></i> Recommandations personnalis&eacute;es</li>
            <li><i class="fas fa-check-circle"></i> Interface moderne et rapide</li>
        </ul>
        </div>
        <p class="pg-bas">&copy; <?php echo date('Y'); ?> Biblioth&egrave;que Num&eacute;rique</p>
    </div>

    <!-- Panneau droit -->
    <div class="pd">
        <h1 class="pd-titre">Connexion</h1>
        <p class="pd-sous">Acc&eacute;dez &agrave; votre espace personnel</p>

        <?php if (!empty($error)): ?>
        <div class="alerte alerte-erreur">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
        <div class="alerte alerte-succes">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($success); ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" id="frmCnx">
        <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">

        <div class="grp">
            <label for="email">Adresse email</label>
            <div class="input-wrap">
            <input type="email" id="email" name="email" class="champ"
                    placeholder="exemple@email.com"
                    value="<?php echo htmlspecialchars($email); ?>" required>
            <i class="fas fa-envelope input-ico"></i>
            </div>
        </div>

        <div class="grp">
            <label for="password">Mot de passe</label>
            <div class="input-wrap">
            <input type="password" id="password" name="password" class="champ"
                    placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
            <i class="fas fa-lock input-ico"></i>
            <button type="button" class="toggle-mdp" id="btnMdp">
                <i class="fas fa-eye" id="icoMdp"></i>
            </button>
            </div>
        </div>

        <div class="ligne-opts">
            <label class="cb-wrap">
            <input type="checkbox" name="remember" id="remember">
            <span>Se souvenir de moi</span>
            </label>
            <a href="forgot_password.php" class="lien-mdp">Mot de passe oubli&eacute; ?</a>
        </div>

        <button type="submit" class="btn-cnx" id="btnSubmit">
            <i class="fas fa-sign-in-alt"></i> Se connecter
        </button>
        </form>

        <div class="sep">ou continuer avec</div>

        <div style="display:-webkit-flex;display:flex;gap:.6rem;margin-bottom:1.2rem;">
        <a href="auth_social.php?provider=google"
            style="display:-webkit-flex;display:flex;-webkit-flex:1;flex:1;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;gap:.55rem;padding:.72rem;border:1.5px solid #e0ddd8;border-radius:8px;font-size:.83rem;font-weight:500;color:#2c3050;background:#fff;transition:border-color .15s,box-shadow .15s;"
            onmouseover="this.style.borderColor='#4285f4';this.style.boxShadow='0 2px 8px rgba(66,133,244,.15)';"
            onmouseout="this.style.borderColor='#e0ddd8';this.style.boxShadow='none';">
            <i class="fab fa-google" style="color:#4285f4;font-size:.9rem;"></i> Google
        </a>
        <a href="auth_social.php?provider=apple"
            style="display:-webkit-flex;display:flex;-webkit-flex:1;flex:1;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;gap:.55rem;padding:.72rem;border:1.5px solid #e0ddd8;border-radius:8px;font-size:.83rem;font-weight:500;color:#2c3050;background:#fff;transition:border-color .15s,box-shadow .15s;"
            onmouseover="this.style.borderColor='#000';this.style.boxShadow='0 2px 8px rgba(0,0,0,.1)';"
            onmouseout="this.style.borderColor='#e0ddd8';this.style.boxShadow='none';">
            <i class="fab fa-apple" style="color:#000;font-size:1rem;"></i> Apple
        </a>
        </div>

        <p class="lien-inscr">
        Pas encore de compte ? <a href="register.php">Cr&eacute;er un compte</a>
        </p>
        <p class="lien-ret">
        <a href="index.php"><i class="fas fa-arrow-left"></i> Retour &agrave; l'accueil</a>
        </p>
    </div>

    </div>

    <script>
    (function() {
    var cur  = document.getElementById('cur');
    var ring = document.getElementById('ring');
    var mx = 0, my = 0, rx = 0, ry = 0;
    document.addEventListener('mousemove', function(e) {
        mx = e.clientX; my = e.clientY;
        cur.style.left = mx + 'px';
        cur.style.top  = my + 'px';
    });
    function animRing() {
        rx += (mx - rx) * .12;
        ry += (my - ry) * .12;
        ring.style.left = rx + 'px';
        ring.style.top  = ry + 'px';
        requestAnimationFrame(animRing);
    }
    animRing();

    var btnMdp = document.getElementById('btnMdp');
    var champ  = document.getElementById('password');
    var ico    = document.getElementById('icoMdp');
    if (btnMdp) {
        btnMdp.addEventListener('click', function() {
        if (champ.type === 'password') {
            champ.type = 'text';
            ico.className = 'fas fa-eye-slash';
        } else {
            champ.type = 'password';
            ico.className = 'fas fa-eye';
        }
        });
    }

    var form = document.getElementById('frmCnx');
    var btn  = document.getElementById('btnSubmit');
    if (form && btn) {
        form.addEventListener('submit', function() {
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Connexion...';
        btn.style.opacity = '0.8';
        btn.style.pointerEvents = 'none';
        });
    }

    var emailChamp = document.getElementById('email');
    var mdpChamp   = document.getElementById('password');
    if (emailChamp && !emailChamp.value) {
        emailChamp.focus();
    } else if (mdpChamp) {
        mdpChamp.focus();
    }
    })();
    </script>
    </body>
    </html>