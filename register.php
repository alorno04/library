    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE
     * Page d'inscription - Compatible PHP 5.5+
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/User.php';

    // Si deja connecte, rediriger
    if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in'])) {
        header('Location: index.php');
        exit;
    }

    $error    = '';
    $success  = '';
    $prenom   = '';
    $nom      = '';
    $username = '';
    $email    = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            // CSRF
            if (!isset($_POST['csrf_token']) || !Config::verifyCSRFToken($_POST['csrf_token'])) {
                throw new Exception('Erreur de securite - Veuillez reessayer');
            }

            $prenom   = sanitize_input(isset($_POST['first_name']) ? $_POST['first_name'] : '');
            $nom      = sanitize_input(isset($_POST['last_name'])  ? $_POST['last_name']  : '');
            $username = sanitize_input(isset($_POST['username'])   ? $_POST['username']   : '');
            $email    = sanitize_input(isset($_POST['email'])      ? $_POST['email']      : '');
            $password = isset($_POST['password'])  ? $_POST['password']  : '';
            $confirm  = isset($_POST['confirm'])   ? $_POST['confirm']   : '';
            $cgu      = isset($_POST['cgu']);

            // Validations
            if (empty($prenom) || empty($nom) || empty($username) || empty($email) || empty($password)) {
                throw new Exception('Veuillez remplir tous les champs obligatoires');
            }
            if (!validate_email($email)) {
                throw new Exception('Adresse email invalide');
            }
            if (strlen($password) < Config::PASSWORD_MIN_LENGTH) {
                throw new Exception('Le mot de passe doit contenir au moins ' . Config::PASSWORD_MIN_LENGTH . ' caracteres');
            }
            if ($password !== $confirm) {
                throw new Exception('Les mots de passe ne correspondent pas');
            }
            if (!$cgu) {
                throw new Exception("Vous devez accepter les conditions d'utilisation");
            }

            $database = new Database();
            $db       = $database->getConnection();
            $user     = new User($db);

            $user->first_name     = $prenom;
            $user->last_name      = $nom;
            $user->username       = $username;
            $user->email          = $email;
            $user->password       = $password;
            $user->role           = 'user';
            $user->is_active      = 1;
            $user->email_verified = 0;

            if ($user->create()) {
                $_SESSION['flash_message'] = 'Compte cree avec succes ! Vous pouvez maintenant vous connecter.';
                $_SESSION['flash_type']    = 'succes';
                header('Location: login.php');
                exit;
            } else {
                throw new Exception('Erreur lors de la creation du compte');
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
    <title>Inscription - Bibliotheque Numerique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
        font-family: 'Jost', system-ui, sans-serif;
        background: #1a1d2e; min-height: 100vh;
        display: -webkit-flex; display: flex;
        -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center;
        padding: 1.5rem; -webkit-font-smoothing: antialiased; cursor: none;
        }
        a { text-decoration: none; color: inherit; }
        button { cursor: pointer; font-family: 'Jost', sans-serif; }

        .curseur {
        position: fixed; width: 9px; height: 9px;
        background: #b83232; border-radius: 50%;
        pointer-events: none; z-index: 9999;
        -webkit-transform: translate(-50%,-50%); transform: translate(-50%,-50%);
        }
        .curseur-anneau {
        position: fixed; width: 36px; height: 36px;
        border: 1.5px solid #b83232; border-radius: 50%;
        pointer-events: none; z-index: 9998;
        -webkit-transform: translate(-50%,-50%); transform: translate(-50%,-50%); opacity: .4;
        }
        .login-bg {
        position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 0;
        background:
            radial-gradient(ellipse 55% 65% at 20% 30%, rgba(184,50,50,.14) 0%, transparent 65%),
            radial-gradient(ellipse 40% 50% at 80% 75%, rgba(200,144,58,.07) 0%, transparent 55%),
            #1a1d2e;
        }

        /* Carte */
        .carte {
        position: relative; z-index: 1;
        display: -webkit-flex; display: flex;
        width: 100%; max-width: 1020px;
        background: #f5f2ed; border-radius: 20px;
        overflow: hidden; box-shadow: 0 40px 90px rgba(0,0,0,.4);
        opacity: 0; -webkit-transform: translateY(24px); transform: translateY(24px);
        -webkit-animation: monte .7s ease .1s forwards; animation: monte .7s ease .1s forwards;
        }
        @-webkit-keyframes monte { to { opacity: 1; -webkit-transform: translateY(0); } }
        @keyframes monte { to { opacity: 1; transform: translateY(0); } }

        /* Panneau gauche */
        .pg {
        -webkit-flex: 0 0 38%; flex: 0 0 38%;
        background: #1a1d2e; padding: 3rem 2.5rem;
        display: -webkit-flex; display: flex;
        -webkit-flex-direction: column; flex-direction: column;
        -webkit-justify-content: space-between; justify-content: space-between;
        position: relative; overflow: hidden;
        }
        .pg::before {
        content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
        background: radial-gradient(ellipse 80% 60% at 50% 30%, rgba(184,50,50,.15), transparent 70%);
        pointer-events: none;
        }
        .pg-logo {
        display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center;
        gap: .75rem; font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 1.1rem; font-weight: 600; color: #fff; position: relative; z-index: 1;
        }
        .pg-logo-carre {
        width: 36px; height: 36px; background: #b83232; border-radius: 9px;
        display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center;
        -webkit-justify-content: center; justify-content: center; font-size: .9rem; color: white;
        }
        .pg-logo-meta { display: -webkit-flex; display: flex; -webkit-flex-direction: column; flex-direction: column; line-height: 1.1; }
        .pg-logo-sub { font-size: .45rem; font-weight: 400; font-family: 'Jost', sans-serif; letter-spacing: .18em; text-transform: uppercase; opacity: .4; }
        .pg-corps { position: relative; z-index: 1; }
        .pg-titre { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 2.2rem; font-weight: 300; line-height: 1.15; color: #fff; margin-bottom: .9rem; }
        .pg-titre em { font-style: italic; color: #b83232; }
        .pg-desc { font-size: .85rem; color: rgba(255,255,255,.38); line-height: 1.75; }
        .pg-etapes { margin-top: 2rem; }
        .etape { display: -webkit-flex; display: flex; -webkit-align-items: flex-start; align-items: flex-start; gap: .85rem; margin-bottom: 1.2rem; }
        .etape-num { width: 28px; height: 28px; background: rgba(184,50,50,.25); border: 1px solid rgba(184,50,50,.4); border-radius: 50%; display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; -webkit-justify-content: center; justify-content: center; font-size: .72rem; font-weight: 600; color: #b83232; -webkit-flex-shrink: 0; flex-shrink: 0; }
        .etape-texte { padding-top: .25rem; }
        .etape-texte strong { display: block; font-size: .83rem; color: rgba(255,255,255,.75); margin-bottom: .15rem; }
        .etape-texte span { font-size: .75rem; color: rgba(255,255,255,.35); }
        .pg-bas { position: relative; z-index: 1; font-size: .7rem; color: rgba(255,255,255,.2); }

        /* Panneau droit */
        .pd { -webkit-flex: 1; flex: 1; padding: 2.5rem 2.8rem; overflow-y: auto; }
        .pd-titre { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.9rem; font-weight: 600; color: #1a1d2e; margin-bottom: .3rem; }
        .pd-sous { font-size: .85rem; color: #7b8099; margin-bottom: 1.8rem; }

        .alerte {
        padding: .85rem 1rem; border-radius: 8px; margin-bottom: 1.4rem;
        font-size: .83rem; display: -webkit-flex; display: flex;
        -webkit-align-items: flex-start; align-items: flex-start; gap: .6rem;
        }
        .alerte-erreur { background: #fef2f2; color: #b83232; border: 1px solid #fecaca; }
        .alerte-succes { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

        /* Grille 2 colonnes */
        .grille-2 { display: -webkit-flex; display: flex; gap: 1rem; }
        .grille-2 .grp { -webkit-flex: 1; flex: 1; }

        .grp { margin-bottom: 1.1rem; }
        .grp label { display: block; margin-bottom: .38rem; font-size: .78rem; font-weight: 600; letter-spacing: .04em; color: #2c3050; }
        .input-wrap { position: relative; }
        .input-ico { position: absolute; left: .9rem; top: 50%; -webkit-transform: translateY(-50%); transform: translateY(-50%); color: #b0b4c8; font-size: .78rem; pointer-events: none; }
        .champ {
        width: 100%; padding: .78rem 1rem .78rem 2.4rem;
        background: #fff; border: 1.5px solid #e0ddd8; border-radius: 8px;
        font-family: 'Jost', sans-serif; font-size: .87rem; color: #1a1d2e;
        outline: none; -webkit-appearance: none; appearance: none;
        }
        .champ:focus { border-color: #b83232; box-shadow: 0 0 0 3px rgba(184,50,50,.1); }
        .toggle-mdp { position: absolute; right: .9rem; top: 50%; -webkit-transform: translateY(-50%); transform: translateY(-50%); background: none; border: none; color: #b0b4c8; font-size: .78rem; padding: .25rem; }

        /* Force mot de passe */
        .force-wrap { margin-top: .4rem; }
        .force-barres { display: -webkit-flex; display: flex; gap: 3px; }
        .force-barre { height: 3px; -webkit-flex: 1; flex: 1; background: #e0ddd8; border-radius: 2px; transition: background .3s; }
        .force-label { font-size: .7rem; color: #7b8099; margin-top: .25rem; }

        /* CGU */
        .cgu-wrap { display: -webkit-flex; display: flex; -webkit-align-items: flex-start; align-items: flex-start; gap: .55rem; margin-bottom: 1.3rem; padding: .75rem; background: rgba(184,50,50,.04); border-radius: 8px; border: 1px solid rgba(184,50,50,.1); }
        .cgu-wrap input[type="checkbox"] { width: 16px; height: 16px; margin-top: 2px; -webkit-flex-shrink: 0; flex-shrink: 0; }
        .cgu-wrap label { font-size: .79rem; color: #7b8099; line-height: 1.5; cursor: pointer; }
        .cgu-wrap a { color: #b83232; }

        /* Bouton */
        .btn-inscr { width: 100%; padding: .9rem; background: #b83232; color: white; border: none; border-radius: 8px; font-family: 'Jost', sans-serif; font-size: .9rem; font-weight: 600; letter-spacing: .04em; margin-bottom: 1.4rem; }
        .btn-inscr:hover { background: #d43c3c; }

        /* Lien connexion */
        .lien-cnx { text-align: center; font-size: .82rem; color: #7b8099; }
        .lien-cnx a { color: #b83232; font-weight: 600; }
        .lien-ret { text-align: center; margin-top: .9rem; font-size: .79rem; }
        .lien-ret a { color: #b0b4c8; }

        @media (max-width: 720px) {
        .pg { display: none; }
        .pd { padding: 2rem 1.6rem; }
        .grille-2 { -webkit-flex-direction: column; flex-direction: column; }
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
        <h2 class="pg-titre">Rejoignez la <em>communaut&eacute;</em></h2>
        <p class="pg-desc">Cr&eacute;ez votre compte en quelques secondes et acc&eacute;dez &agrave; des milliers de livres.</p>
        <div class="pg-etapes">
            <div class="etape">
            <div class="etape-num">1</div>
            <div class="etape-texte">
                <strong>Cr&eacute;ez votre compte</strong>
                <span>Remplissez le formulaire en 30 secondes</span>
            </div>
            </div>
            <div class="etape">
            <div class="etape-num">2</div>
            <div class="etape-texte">
                <strong>Explorez la biblioth&egrave;que</strong>
                <span>5 000+ livres &agrave; votre disposition</span>
            </div>
            </div>
            <div class="etape">
            <div class="etape-num">3</div>
            <div class="etape-texte">
                <strong>Lisez o&ugrave; vous voulez</strong>
                <span>En ligne ou en t&eacute;l&eacute;chargement</span>
            </div>
            </div>
        </div>
        </div>
        <p class="pg-bas">&copy; <?php echo date('Y'); ?> Biblioth&egrave;que Num&eacute;rique</p>
    </div>

    <!-- Panneau droit -->
    <div class="pd">
        <h1 class="pd-titre">Cr&eacute;er un compte</h1>
        <p class="pd-sous">Inscription gratuite &mdash; acc&egrave;s imm&eacute;diat</p>

        <?php if (!empty($error)): ?>
        <div class="alerte alerte-erreur">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" id="frmInscr">
        <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">

        <!-- Prenom + Nom -->
        <div class="grille-2">
            <div class="grp">
            <label for="first_name">Pr&eacute;nom <span style="color:#b83232">*</span></label>
            <div class="input-wrap">
                <input type="text" id="first_name" name="first_name" class="champ"
                    placeholder="Jean" value="<?php echo htmlspecialchars($prenom); ?>" required>
                <i class="fas fa-user input-ico"></i>
            </div>
            </div>
            <div class="grp">
            <label for="last_name">Nom <span style="color:#b83232">*</span></label>
            <div class="input-wrap">
                <input type="text" id="last_name" name="last_name" class="champ"
                    placeholder="Dupont" value="<?php echo htmlspecialchars($nom); ?>" required>
                <i class="fas fa-user input-ico"></i>
            </div>
            </div>
        </div>

        <!-- Nom d'utilisateur -->
        <div class="grp">
            <label for="username">Nom d'utilisateur <span style="color:#b83232">*</span></label>
            <div class="input-wrap">
            <input type="text" id="username" name="username" class="champ"
                    placeholder="jean_dupont" value="<?php echo htmlspecialchars($username); ?>" required>
            <i class="fas fa-at input-ico"></i>
            </div>
        </div>

        <!-- Email -->
        <div class="grp">
            <label for="email">Adresse email <span style="color:#b83232">*</span></label>
            <div class="input-wrap">
            <input type="email" id="email" name="email" class="champ"
                    placeholder="exemple@email.com" value="<?php echo htmlspecialchars($email); ?>" required>
            <i class="fas fa-envelope input-ico"></i>
            </div>
        </div>

        <!-- Mot de passe -->
        <div class="grp">
            <label for="password">Mot de passe <span style="color:#b83232">*</span></label>
            <div class="input-wrap">
            <input type="password" id="password" name="password" class="champ"
                    placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                    oninput="evaluerForce(this.value)" required>
            <i class="fas fa-lock input-ico"></i>
            <button type="button" class="toggle-mdp" id="btnMdp1">
                <i class="fas fa-eye" id="icoMdp1"></i>
            </button>
            </div>
            <div class="force-wrap">
            <div class="force-barres">
                <div class="force-barre" id="fb1"></div>
                <div class="force-barre" id="fb2"></div>
                <div class="force-barre" id="fb3"></div>
                <div class="force-barre" id="fb4"></div>
            </div>
            <div class="force-label" id="forceLbl">Entrez un mot de passe</div>
            </div>
        </div>

        <!-- Confirmation -->
        <div class="grp">
            <label for="confirm">Confirmer le mot de passe <span style="color:#b83232">*</span></label>
            <div class="input-wrap">
            <input type="password" id="confirm" name="confirm" class="champ"
                    placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
            <i class="fas fa-lock input-ico"></i>
            <button type="button" class="toggle-mdp" id="btnMdp2">
                <i class="fas fa-eye" id="icoMdp2"></i>
            </button>
            </div>
        </div>

        <!-- CGU -->
        <div class="cgu-wrap">
            <input type="checkbox" id="cgu" name="cgu" required>
            <label for="cgu">
            J'accepte les <a href="terms.php">conditions d'utilisation</a>
            et la <a href="privacy.php">politique de confidentialit&eacute;</a> de la Biblioth&egrave;que Num&eacute;rique.
            </label>
        </div>

        <button type="submit" class="btn-inscr" id="btnSubmit">
            <i class="fas fa-user-plus"></i> Cr&eacute;er mon compte
        </button>
        </form>

        <p class="lien-cnx">
        D&eacute;j&agrave; inscrit ? <a href="login.php">Se connecter</a>
        </p>
        <p class="lien-ret">
        <a href="index.php"><i class="fas fa-arrow-left"></i> Retour &agrave; l'accueil</a>
        </p>
    </div>

    </div>

    <script>
    (function() {
    // Curseur
    var cur = document.getElementById('cur');
    var ring = document.getElementById('ring');
    var mx = 0, my = 0, rx = 0, ry = 0;
    document.addEventListener('mousemove', function(e) {
        mx = e.clientX; my = e.clientY;
        cur.style.left = mx + 'px'; cur.style.top = my + 'px';
    });
    function animRing() {
        rx += (mx - rx) * .12; ry += (my - ry) * .12;
        ring.style.left = rx + 'px'; ring.style.top = ry + 'px';
        requestAnimationFrame(animRing);
    }
    animRing();

    // Toggle mdp 1
    var btn1 = document.getElementById('btnMdp1');
    var c1   = document.getElementById('password');
    var i1   = document.getElementById('icoMdp1');
    if (btn1) btn1.addEventListener('click', function() {
        if (c1.type === 'password') { c1.type = 'text'; i1.className = 'fas fa-eye-slash'; }
        else { c1.type = 'password'; i1.className = 'fas fa-eye'; }
    });

    // Toggle mdp 2
    var btn2 = document.getElementById('btnMdp2');
    var c2   = document.getElementById('confirm');
    var i2   = document.getElementById('icoMdp2');
    if (btn2) btn2.addEventListener('click', function() {
        if (c2.type === 'password') { c2.type = 'text'; i2.className = 'fas fa-eye-slash'; }
        else { c2.type = 'password'; i2.className = 'fas fa-eye'; }
    });

    // Bouton chargement
    var form = document.getElementById('frmInscr');
    var btn  = document.getElementById('btnSubmit');
    if (form && btn) {
        form.addEventListener('submit', function() {
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Cr&eacute;ation...';
        btn.style.opacity = '0.8';
        btn.style.pointerEvents = 'none';
        });
    }
    })();

    // Evaluation force mot de passe (globale pour oninput)
    function evaluerForce(val) {
    var score = 0;
    if (val.length >= 8)  score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    var couleurs = ['', '#ef4444', '#f97316', '#eab308', '#22c55e'];
    var labels   = ['', 'Trop court', 'Faible', 'Moyen', 'Fort'];
    var barres = [
        document.getElementById('fb1'),
        document.getElementById('fb2'),
        document.getElementById('fb3'),
        document.getElementById('fb4')
    ];
    var lbl = document.getElementById('forceLbl');

    for (var i = 0; i < 4; i++) {
        if (barres[i]) {
        barres[i].style.background = (i < score) ? couleurs[score] : '#e0ddd8';
        }
    }
    if (lbl) lbl.textContent = val.length === 0 ? 'Entrez un mot de passe' : labels[score];
    }
    </script>
    </body>
    </html>a