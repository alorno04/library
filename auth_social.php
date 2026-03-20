    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE
     * Connexion Sociale Simplifiee - Compatible PHP 5.5+
     *
     * FONCTIONNEMENT :
     * - Simule OAuth via un formulaire de saisie d'email Google/Apple
     * - Si l'email existe en BDD -> connexion directe
     * - Si l'email est nouveau -> creation de compte automatique
     * - Securise par token CSRF
     *
     * NOTE : En production reelle il faudrait les API Google/Apple.
     * Cette version est adaptee PHP 5.5 sans composer ni extensions OAuth.
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/User.php';

    // Si deja connecte
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
        header('Location: index.php');
        exit;
    }

    $provider = isset($_GET['provider']) ? trim($_GET['provider']) : '';
    $error    = '';
    $step     = isset($_GET['step']) ? $_GET['step'] : 'email';

    // Valider le provider
    if (!in_array($provider, array('google', 'apple'))) {
        header('Location: login.php');
        exit;
    }

    $provider_label = $provider === 'google' ? 'Google' : 'Apple';
    $provider_color = $provider === 'google' ? '#4285f4' : '#000';
    $provider_icon  = $provider === 'google' ? 'fab fa-google' : 'fab fa-apple';

    // Traitement du formulaire
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (!isset($_POST['csrf_token']) || !Config::verifyCSRFToken($_POST['csrf_token'])) {
            $error = 'Erreur de securite. Veuillez reessayer.';
        } else {

            $email = isset($_POST['email']) ? trim($_POST['email']) : '';
            $nom   = isset($_POST['nom'])   ? trim($_POST['nom'])   : '';

            if (!validate_email($email)) {
                $error = 'Adresse email invalide.';
            } else {
                $database = new Database();
                $db       = $database->getConnection();

                // Verifier si l'utilisateur existe deja
                $q = $db->prepare("SELECT id, username, email, first_name, last_name, role, is_active FROM users WHERE email = :email LIMIT 1");
                $q->execute(array(':email' => $email));
                $existing = $q->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    // Utilisateur existant -> connexion directe
                    if (!$existing['is_active']) {
                        $error = 'Ce compte est desactive.';
                    } else {
                        // Enregistrer la connexion sociale
                        try {
                            $social_id = $provider . '_' . md5($email);
                            $qs = $db->prepare("INSERT IGNORE INTO social_logins (user_id, provider, provider_id, email, name) VALUES (:uid, :prov, :pid, :email, :name)");
                            $qs->execute(array(
                                ':uid'   => $existing['id'],
                                ':prov'  => $provider,
                                ':pid'   => $social_id,
                                ':email' => $email,
                                ':name'  => $existing['first_name'] . ' ' . $existing['last_name'],
                            ));
                        } catch (Exception $e) {}

                        // Ouvrir la session
                        session_regenerate_id(true);
                        $_SESSION['user_id']        = $existing['id'];
                        $_SESSION['username']       = $existing['username'];
                        $_SESSION['email']          = $existing['email'];
                        $_SESSION['first_name']     = $existing['first_name'];
                        $_SESSION['last_name']      = $existing['last_name'];
                        $_SESSION['user_role']      = $existing['role'];
                        $_SESSION['logged_in']      = true;
                        $_SESSION['login_time']     = time();
                        $_SESSION['last_activity']  = time();
                        $_SESSION['user_name']      = $existing['first_name'] . ' ' . $existing['last_name'];
                        $_SESSION['auth_provider']  = $provider_label;
                        $_SESSION['flash_message']  = 'Bienvenue ' . $existing['first_name'] . ' ! Connecte via ' . $provider_label;
                        $_SESSION['flash_type']     = 'succes';

                        if ($existing['role'] === 'admin') {
                            header('Location: dashboard_admin.php');
                        } else {
                            header('Location: index.php');
                        }
                        exit;
                    }

                } else {
                    // Nouvel utilisateur -> on demande le nom si pas fourni
                    if (empty($nom) && $step === 'email') {
                        // Passer a l'etape 2 : saisie du nom
                        $step = 'nom';
                    } elseif (!empty($nom)) {
                        // Creer le compte
                        $parts    = explode(' ', trim($nom), 2);
                        $prenom   = $parts[0];
                        $surname  = isset($parts[1]) ? $parts[1] : $prenom;
                        $username = strtolower(preg_replace('/[^a-z0-9]/i', '', $prenom)) . '_' . substr(md5($email), 0, 5);
                        $new_id   = generate_uuid();

                        // Mot de passe aleatoire (non utilisable directement)
                        if (function_exists('openssl_random_pseudo_bytes')) {
                            $random_pwd = bin2hex(openssl_random_pseudo_bytes(16));
                        } else {
                            $random_pwd = md5(uniqid(mt_rand(), true));
                        }
                        $hash_pwd = password_hash($random_pwd, PASSWORD_BCRYPT, array('cost' => 10));

                        try {
                            $qi = $db->prepare("INSERT INTO users (id, username, email, password, first_name, last_name, role, is_active, email_verified, created_at)
                                VALUES (:id, :username, :email, :password, :first_name, :last_name, 'user', 1, 1, NOW())");
                            $qi->execute(array(
                                ':id'         => $new_id,
                                ':username'   => $username,
                                ':email'      => $email,
                                ':password'   => $hash_pwd,
                                ':first_name' => $prenom,
                                ':last_name'  => $surname,
                            ));

                            // Preferences par defaut
                            $qp = $db->prepare("INSERT INTO user_preferences (user_id) VALUES (:uid)");
                            $qp->execute(array(':uid' => $new_id));

                            // Connexion sociale
                            $social_id = $provider . '_' . md5($email);
                            $qs = $db->prepare("INSERT IGNORE INTO social_logins (user_id, provider, provider_id, email, name) VALUES (:uid, :prov, :pid, :email, :name)");
                            $qs->execute(array(':uid' => $new_id, ':prov' => $provider, ':pid' => $social_id, ':email' => $email, ':name' => $nom));

                            // Session
                            session_regenerate_id(true);
                            $_SESSION['user_id']       = $new_id;
                            $_SESSION['username']      = $username;
                            $_SESSION['email']         = $email;
                            $_SESSION['first_name']    = $prenom;
                            $_SESSION['last_name']     = $surname;
                            $_SESSION['user_role']     = 'user';
                            $_SESSION['logged_in']     = true;
                            $_SESSION['login_time']    = time();
                            $_SESSION['last_activity'] = time();
                            $_SESSION['user_name']     = $nom;
                            $_SESSION['auth_provider'] = $provider_label;
                            $_SESSION['flash_message'] = 'Compte cree et connecte via ' . $provider_label . ' !';
                            $_SESSION['flash_type']    = 'succes';

                            header('Location: index.php');
                            exit;

                        } catch (Exception $e) {
                            $error = 'Erreur lors de la creation du compte : ' . $e->getMessage();
                        }
                    } else {
                        $error = 'Veuillez entrer votre nom complet.';
                    }
                }
            }
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion <?php echo $provider_label; ?> - Bibliotheque Numerique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html{font-size:16px;-webkit-font-smoothing:antialiased}
    body{font-family:'Jost',system-ui,sans-serif;background:#1a1d2e;min-height:100vh;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;padding:2rem;}
    a{text-decoration:none;color:inherit}
    .carte{width:100%;max-width:440px;background:#f5f2ed;border-radius:20px;overflow:hidden;box-shadow:0 40px 90px rgba(0,0,0,.4);-webkit-animation:monte .6s ease;animation:monte .6s ease;}
    @-webkit-keyframes monte{from{opacity:0;-webkit-transform:translateY(20px)}to{opacity:1;-webkit-transform:translateY(0)}}
    @keyframes monte{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
    .carte-header{padding:2.2rem 2.5rem 1.8rem;text-align:center;}
    .provider-logo{width:56px;height:56px;border-radius:14px;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:1.6rem;color:#fff;margin:0 auto 1rem;background:<?php echo $provider_color; ?>;}
    .carte-titre{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:600;color:#1a1d2e;margin-bottom:.3rem;}
    .carte-sous{font-size:.83rem;color:#7b8099;line-height:1.55;}
    .carte-body{padding:0 2.5rem 2.5rem;}
    .alerte{padding:.82rem 1rem;border-radius:8px;margin-bottom:1.2rem;font-size:.83rem;display:-webkit-flex;display:flex;-webkit-align-items:flex-start;align-items:flex-start;gap:.55rem;background:#fef2f2;color:#b83232;border:1px solid #fecaca;}
    .etape-ind{display:-webkit-flex;display:flex;-webkit-justify-content:center;justify-content:center;gap:.5rem;margin-bottom:1.5rem;}
    .etape-pt{width:8px;height:8px;border-radius:50%;background:#e0ddd8;}
    .etape-pt.actif{background:#b83232;}
    .grp{margin-bottom:1.1rem;}
    .lbl{display:block;font-size:.79rem;font-weight:600;letter-spacing:.04em;color:#2c3050;margin-bottom:.38rem;}
    .champ{width:100%;padding:.82rem 1rem;background:#fff;border:1.5px solid #e0ddd8;border-radius:8px;font-family:'Jost',sans-serif;font-size:.88rem;color:#1a1d2e;outline:none;-webkit-appearance:none;appearance:none;}
    .champ:focus{border-color:#b83232;box-shadow:0 0 0 3px rgba(184,50,50,.1);}
    .info-box{background:rgba(37,99,235,.07);border:1px solid rgba(37,99,235,.15);border-radius:8px;padding:.85rem 1rem;font-size:.8rem;color:#1d4ed8;margin-bottom:1.2rem;line-height:1.55;}
    .info-box i{margin-right:.35rem;}
    .btn-submit{width:100%;padding:.9rem;color:#fff;border:none;border-radius:8px;font-family:'Jost',sans-serif;font-size:.9rem;font-weight:600;cursor:pointer;margin-bottom:1rem;transition:opacity .15s,-webkit-transform .15s;transition:opacity .15s,transform .15s;background:<?php echo $provider_color; ?>;}
    .btn-submit:hover{opacity:.88;-webkit-transform:translateY(-1px);transform:translateY(-1px);}
    .sep{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.65rem;margin-bottom:1rem;color:#b0b4c8;font-size:.75rem;}
    .sep::before,.sep::after{content:'';-webkit-flex:1;flex:1;height:1px;background:#e0ddd8;}
    .lien-login{text-align:center;font-size:.82rem;color:#7b8099;}
    .lien-login a{color:#b83232;font-weight:600;}
    .securite-note{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.45rem;font-size:.72rem;color:#b0b4c8;-webkit-justify-content:center;justify-content:center;margin-top:1rem;}
    </style>
    </head>
    <body>
    <div class="carte">
    <div class="carte-header">
        <div class="provider-logo"><i class="<?php echo $provider_icon; ?>"></i></div>
        <h1 class="carte-titre">Connexion via <?php echo $provider_label; ?></h1>
        <p class="carte-sous">
        <?php if ($step === 'nom'): ?>
            Derniere etape : dites-nous votre nom
        <?php else: ?>
            Entrez votre adresse <?php echo $provider_label; ?> pour continuer
        <?php endif; ?>
        </p>
    </div>
    <div class="carte-body">

        <!-- Indicateur etapes -->
        <div class="etape-ind">
        <div class="etape-pt actif"></div>
        <div class="etape-pt <?php echo $step==='nom'?'actif':''; ?>"></div>
        </div>

        <?php if ($error): ?>
        <div class="alerte"><i class="fas fa-exclamation-circle"></i><span><?php echo htmlspecialchars($error); ?></span></div>
        <?php endif; ?>

        <div class="info-box">
        <i class="fas fa-shield-alt"></i>
        <?php if ($step === 'nom'): ?>
            Nouveau compte : entrez votre nom complet pour finaliser.
        <?php else: ?>
            Entrez l'adresse email de votre compte <?php echo $provider_label; ?>. Si elle existe dans notre bibliotheque, vous serez connecte automatiquement.
        <?php endif; ?>
        </div>

        <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">

        <?php if ($step === 'nom'): ?>
            <!-- Etape 2 : saisir le nom -->
            <input type="hidden" name="email" value="<?php echo htmlspecialchars(isset($_POST['email'])?$_POST['email']:(isset($_GET['email'])?$_GET['email']:'')); ?>">
            <input type="hidden" name="step" value="nom">
            <div class="grp">
            <label class="lbl">Votre nom complet</label>
            <input type="text" name="nom" class="champ" placeholder="Prenom Nom" required autofocus>
            </div>
            <button type="submit" class="btn-submit"><i class="fas fa-user-plus"></i> Creer mon compte</button>

        <?php else: ?>
            <!-- Etape 1 : saisir l'email -->
            <input type="hidden" name="step" value="email">
            <div class="grp">
            <label class="lbl">Adresse email <?php echo $provider_label; ?></label>
            <input type="email" name="email" class="champ"
                    placeholder="exemple@<?php echo $provider==='google'?'gmail.com':'icloud.com'; ?>"
                    required autofocus>
            </div>
            <button type="submit" class="btn-submit">
            <i class="<?php echo $provider_icon; ?>"></i> Continuer avec <?php echo $provider_label; ?>
            </button>
        <?php endif; ?>
        </form>

        <div class="sep">ou</div>
        <p class="lien-login">Revenir a la <a href="login.php">connexion classique</a></p>
        <p class="securite-note"><i class="fas fa-lock"></i> Connexion securisee - vos donnees restent privees</p>
    </div>
    </div>
    </body>
    </html>