    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Page Contact
     * Compatible PHP 5.5+
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';

    $msg      = '';
    $msg_type = '';
    $sujet_defaut = isset($_GET['sujet']) ? sanitize_input($_GET['sujet']) : '';

    // Sujets predetermines
    $sujets = array(
        ''                    => '-- Choisir un sujet --',
        'info'                => 'Demande d\'information',
        'premium_mensuel'     => 'Abonnement Premium Mensuel',
        'premium_trimestriel' => 'Abonnement Premium Trimestriel',
        'premium_annuel'      => 'Abonnement Premium Annuel',
        'bug'                 => 'Signaler un probleme technique',
        'livre'               => 'Proposer un livre',
        'partenariat'         => 'Partenariat',
        'autre'               => 'Autre',
    );

    // Traitement formulaire
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (!isset($_POST['csrf_token']) || !Config::verifyCSRFToken($_POST['csrf_token'])) {
            $msg = 'Erreur de securite. Veuillez reessayer.';
            $msg_type = 'erreur';
        } else {
            $nom     = isset($_POST['nom'])     ? trim($_POST['nom'])     : '';
            $email   = isset($_POST['email'])   ? trim($_POST['email'])   : '';
            $sujet   = isset($_POST['sujet'])   ? trim($_POST['sujet'])   : '';
            $message = isset($_POST['message']) ? trim($_POST['message']) : '';

            if (empty($nom) || empty($email) || empty($sujet) || empty($message)) {
                $msg = 'Veuillez remplir tous les champs obligatoires.';
                $msg_type = 'erreur';
            } elseif (!validate_email($email)) {
                $msg = 'Adresse email invalide.';
                $msg_type = 'erreur';
            } elseif (strlen($message) < 20) {
                $msg = 'Votre message est trop court (20 caracteres minimum).';
                $msg_type = 'erreur';
            } else {
                // Sauvegarder en base
                try {
                    $database = new Database();
                    $db = $database->getConnection();

                    // Verifier si table contact_messages existe, sinon creer
                    $db->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                        id INT NOT NULL AUTO_INCREMENT,
                        nom VARCHAR(255) NOT NULL,
                        email VARCHAR(191) NOT NULL,
                        sujet VARCHAR(255) NOT NULL,
                        message TEXT NOT NULL,
                        statut ENUM('nouveau','lu','repondu') NOT NULL DEFAULT 'nouveau',
                        user_id VARCHAR(36) NULL,
                        ip VARCHAR(45) NULL,
                        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        PRIMARY KEY (id),
                        KEY idx_statut (statut),
                        KEY idx_email (email)
                    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    $q = $db->prepare("INSERT INTO contact_messages (nom, email, sujet, message, user_id, ip)
                        VALUES (:nom, :email, :sujet, :message, :uid, :ip)");
                    $q->execute(array(
                        ':nom'     => htmlspecialchars($nom),
                        ':email'   => $email,
                        ':sujet'   => htmlspecialchars($sujet),
                        ':message' => htmlspecialchars($message),
                        ':uid'     => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
                        ':ip'      => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
                    ));

                    $msg = 'Votre message a ete envoye avec succes ! Nous vous repondrons sous 48h.';
                    $msg_type = 'succes';

                    // Vider les champs
                    $nom = $email = $sujet = $message = '';

                } catch (Exception $e) {
                    $msg = 'Erreur technique. Veuillez reessayer plus tard.';
                    $msg_type = 'erreur';
                    error_log('Contact error: ' . $e->getMessage());
                }
            }
        }
    }

    $page_title    = 'Contact - Bibliotheque Numerique';
    $page_courante = 'apropos';
    include __DIR__ . '/views/header.php';
    ?>
    <style>
    .contact-page { padding: 7rem 0 5rem; background: #f5f2ed; min-height: 100vh; }
    .contact-wrap { max-width: 1100px; margin: 0 auto; padding: 0 2rem; }

    /* Hero */
    .contact-hero { background: #1a1d2e; border-radius: 16px; padding: 2.8rem 3rem 2.5rem; margin-bottom: 3rem; background-image: radial-gradient(ellipse 60% 80% at 85% 50%, rgba(184,50,50,.16), transparent); }
    .contact-hero h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 2.2rem; font-weight: 600; color: #fff; margin-bottom: .4rem; }
    .contact-hero h1 em { font-style: italic; color: #b83232; }
    .contact-hero p { font-size: .87rem; color: rgba(255,255,255,.38); }

    /* Layout */
    .contact-layout { display: -webkit-flex; display: flex; gap: 2rem; -webkit-align-items: flex-start; align-items: flex-start; }
    .contact-sidebar { -webkit-flex: 0 0 300px; flex: 0 0 300px; }
    .contact-form-wrap { -webkit-flex: 1; flex: 1; }

    /* Infos contact */
    .info-card { background: #fff; border-radius: 14px; border: 1px solid #e8e5e0; overflow: hidden; margin-bottom: 1.2rem; }
    .info-item { display: -webkit-flex; display: flex; -webkit-align-items: flex-start; align-items: flex-start; gap: 1rem; padding: 1.2rem 1.4rem; border-bottom: 1px solid #f5f3f0; }
    .info-item:last-child { border-bottom: none; }
    .info-ico { width: 38px; height: 38px; border-radius: 9px; background: rgba(184,50,50,.08); display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; -webkit-justify-content: center; justify-content: center; color: #b83232; font-size: .88rem; -webkit-flex-shrink: 0; flex-shrink: 0; }
    .info-txt strong { display: block; font-size: .82rem; font-weight: 600; color: #1a1d2e; margin-bottom: .18rem; }
    .info-txt span { font-size: .8rem; color: #7b8099; line-height: 1.55; }

    /* Horaires */
    .horaires-card { background: #1a1d2e; border-radius: 14px; padding: 1.4rem; }
    .horaires-titre { font-size: .68rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: rgba(255,255,255,.35); margin-bottom: .85rem; }
    .horaire-ligne { display: -webkit-flex; display: flex; -webkit-justify-content: space-between; justify-content: space-between; font-size: .82rem; margin-bottom: .4rem; }
    .horaire-ligne .jour { color: rgba(255,255,255,.55); }
    .horaire-ligne .heure { color: rgba(255,255,255,.85); font-weight: 500; }
    .badge-dispo { display: inline-block; padding: .18rem .55rem; background: rgba(22,101,52,.25); color: #4ade80; border-radius: 20px; font-size: .68rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; margin-top: .75rem; }

    /* Formulaire */
    .form-card { background: #fff; border-radius: 14px; border: 1px solid #e8e5e0; padding: 2rem; }
    .form-titre { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.4rem; font-weight: 600; color: #1a1d2e; margin-bottom: 1.5rem; padding-bottom: .75rem; border-bottom: 1px solid #f0ede8; display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: .55rem; }
    .form-titre i { color: #b83232; font-size: 1rem; }

    .alerte { padding: .88rem 1rem; border-radius: 8px; margin-bottom: 1.4rem; font-size: .84rem; display: -webkit-flex; display: flex; -webkit-align-items: flex-start; align-items: flex-start; gap: .6rem; }
    .al-succes { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
    .al-erreur { background: #fef2f2; color: #b83232; border: 1px solid #fecaca; }

    .grille-2 { display: -webkit-flex; display: flex; gap: 1rem; }
    .grille-2 .grp { -webkit-flex: 1; flex: 1; }
    .grp { margin-bottom: 1.1rem; }
    .lbl { display: block; font-size: .79rem; font-weight: 600; letter-spacing: .04em; color: #2c3050; margin-bottom: .38rem; }
    .lbl .req { color: #b83232; }
    .champ { width: 100%; padding: .8rem 1rem; background: #faf8f5; border: 1.5px solid #e0ddd8; border-radius: 8px; font-family: 'Jost', sans-serif; font-size: .87rem; color: #1a1d2e; outline: none; -webkit-appearance: none; appearance: none; transition: border-color .15s, background .15s; }
    .champ:focus { border-color: #b83232; background: #fff; box-shadow: 0 0 0 3px rgba(184,50,50,.08); }
    textarea.champ { resize: vertical; min-height: 130px; line-height: 1.65; }
    select.champ { cursor: pointer; }

    /* Compteur caracteres */
    .char-count { font-size: .72rem; color: #b0b4c8; text-align: right; margin-top: .25rem; }

    /* Bouton */
    .btn-envoyer { display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: .55rem; padding: .9rem 2.2rem; background: #b83232; color: #fff; border: none; border-radius: 8px; font-family: 'Jost', sans-serif; font-size: .9rem; font-weight: 600; cursor: pointer; transition: background .15s, -webkit-transform .15s; transition: background .15s, transform .15s; }
    .btn-envoyer:hover { background: #d43c3c; -webkit-transform: translateY(-2px); transform: translateY(-2px); }

    /* FAQ rapide */
    .faq-card { background: #fff; border-radius: 14px; border: 1px solid #e8e5e0; overflow: hidden; margin-top: 1.5rem; }
    .faq-titre { padding: 1.1rem 1.4rem; font-size: .7rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #b0b4c8; border-bottom: 1px solid #f0ede8; }
    .faq-item { padding: 1rem 1.4rem; border-bottom: 1px solid #f5f3f0; cursor: pointer; }
    .faq-item:last-child { border-bottom: none; }
    .faq-q { font-size: .83rem; font-weight: 600; color: #1a1d2e; display: -webkit-flex; display: flex; -webkit-justify-content: space-between; justify-content: space-between; -webkit-align-items: center; align-items: center; }
    .faq-q i { font-size: .7rem; color: #b0b4c8; transition: -webkit-transform .2s; transition: transform .2s; }
    .faq-r { font-size: .82rem; color: #7b8099; line-height: 1.65; margin-top: .55rem; display: none; }
    .faq-item.ouvert .faq-r { display: block; }
    .faq-item.ouvert .faq-q i { -webkit-transform: rotate(180deg); transform: rotate(180deg); }

    @media(max-width: 860px) {
        .contact-layout { -webkit-flex-direction: column; flex-direction: column; }
        .contact-sidebar { -webkit-flex: none; flex: none; width: 100%; }
        .grille-2 { -webkit-flex-direction: column; flex-direction: column; }
    }
    </style>

    <div class="contact-page">
    <div class="contact-wrap">

    <!-- Hero -->
    <div class="contact-hero">
        <h1>Nous <em>contacter</em></h1>
        <p>Une question, un probl&egrave;me ou une suggestion ? Notre &eacute;quipe vous r&eacute;pond sous 48h.</p>
    </div>

    <div class="contact-layout">

        <!-- Sidebar infos -->
        <aside class="contact-sidebar">
        <div class="info-card">
            <div class="info-item">
            <div class="info-ico"><i class="fas fa-envelope"></i></div>
            <div class="info-txt">
                <strong>Email</strong>
                <span>contact@bibliotheque.com</span>
            </div>
            </div>
            <div class="info-item">
            <div class="info-ico"><i class="fas fa-globe"></i></div>
            <div class="info-txt">
                <strong>Site web</strong>
                <span>bibliotheque.com</span>
            </div>
            </div>
            <div class="info-item">
            <div class="info-ico"><i class="fas fa-clock"></i></div>
            <div class="info-txt">
                <strong>Delai de reponse</strong>
                <span>Sous 24 a 48 heures ouvrables</span>
            </div>
            </div>
            <div class="info-item">
            <div class="info-ico"><i class="fas fa-star"></i></div>
            <div class="info-txt">
                <strong>Abonnement Premium</strong>
                <span>Contactez-nous pour activer votre acces</span>
            </div>
            </div>
        </div>

        <div class="horaires-card">
            <div class="horaires-titre">Disponibilite support</div>
            <div class="horaire-ligne"><span class="jour">Lundi - Vendredi</span><span class="heure">8h - 18h</span></div>
            <div class="horaire-ligne"><span class="jour">Samedi</span><span class="heure">9h - 13h</span></div>
            <div class="horaire-ligne"><span class="jour">Dimanche</span><span class="heure">Ferme</span></div>
            <span class="badge-dispo"><i class="fas fa-circle" style="font-size:.55rem;"></i> En ligne maintenant</span>
        </div>

        <!-- FAQ rapide -->
        <div class="faq-card">
            <div class="faq-titre">Questions frequentes</div>
            <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">Comment activer le Premium ? <i class="fas fa-chevron-down"></i></div>
            <div class="faq-r">Contactez-nous via ce formulaire en choisissant "Abonnement Premium". Nous activons votre acces manuellement sous 24h apres confirmation du paiement.</div>
            </div>
            <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">Mon telechargement ne fonctionne pas <i class="fas fa-chevron-down"></i></div>
            <div class="faq-r">Verifiez que le livre possede un fichier associe. Si le probleme persiste, signalez-le via ce formulaire en indiquant le titre du livre.</div>
            </div>
            <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">Comment proposer un livre ? <i class="fas fa-chevron-down"></i></div>
            <div class="faq-r">Selectionnez "Proposer un livre" dans le formulaire et indiquez le titre, l'auteur et si possible un lien de telechargement ou un fichier PDF.</div>
            </div>
            <div class="faq-item" onclick="toggleFaq(this)">
            <div class="faq-q">J'ai oublie mon mot de passe <i class="fas fa-chevron-down"></i></div>
            <div class="faq-r">Utilisez le lien "Mot de passe oublie" sur la page de connexion, ou contactez-nous avec votre adresse email d'inscription.</div>
            </div>
        </div>
        </aside>

        <!-- Formulaire -->
        <div class="contact-form-wrap">
        <div class="form-card">
            <h2 class="form-titre"><i class="fas fa-paper-plane"></i> Envoyer un message</h2>

            <?php if ($msg): ?>
            <div class="alerte al-<?php echo $msg_type; ?>">
            <i class="fas fa-<?php echo $msg_type==='succes'?'check-circle':'exclamation-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($msg); ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" id="frmContact">
            <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">

            <div class="grille-2">
                <div class="grp">
                <label class="lbl">Nom complet <span class="req">*</span></label>
                <input type="text" name="nom" class="champ"
                        placeholder="Votre nom"
                        value="<?php echo isset($nom)?htmlspecialchars($nom):(isset($_SESSION['user_name'])?htmlspecialchars($_SESSION['user_name']):''); ?>"
                        required>
                </div>
                <div class="grp">
                <label class="lbl">Email <span class="req">*</span></label>
                <input type="email" name="email" class="champ"
                        placeholder="votre@email.com"
                        value="<?php echo isset($email)?htmlspecialchars($email):(isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):''); ?>"
                        required>
                </div>
            </div>

            <div class="grp">
                <label class="lbl">Sujet <span class="req">*</span></label>
                <select name="sujet" class="champ" required>
                <?php foreach ($sujets as $val => $label): ?>
                <option value="<?php echo htmlspecialchars($val); ?>"
                    <?php echo ($sujet_defaut === $val || (isset($sujet) && $sujet === $val)) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($label); ?>
                </option>
                <?php endforeach; ?>
                </select>
            </div>

            <div class="grp">
                <label class="lbl">Message <span class="req">*</span></label>
                <textarea name="message" class="champ" id="msgArea"
                        placeholder="Decrivez votre demande en detail..."
                        oninput="compterChars(this)"
                        required><?php echo isset($message)?htmlspecialchars($message):''; ?></textarea>
                <div class="char-count" id="charCount">0 / 2000 caracteres</div>
            </div>

            <!-- Anti-spam honeypot -->
            <input type="text" name="website" style="display:none;" tabindex="-1">

            <div style="display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:space-between;justify-content:space-between;-webkit-flex-wrap:wrap;flex-wrap:wrap;gap:1rem;">
                <button type="submit" class="btn-envoyer" id="btnEnvoyer">
                <i class="fas fa-paper-plane"></i> Envoyer le message
                </button>
                <span style="font-size:.75rem;color:#b0b4c8;"><i class="fas fa-lock"></i> Message securise</span>
            </div>
            </form>
        </div>
        </div>

    </div>
    </div>
    </div>

    <?php include __DIR__ . '/views/footer.php'; ?>

    <script>
    function compterChars(el) {
        var n = el.value.length;
        var max = 2000;
        var el2 = document.getElementById('charCount');
        if (el2) {
            el2.textContent = n + ' / ' + max + ' caracteres';
            el2.style.color = n > max * 0.9 ? '#b83232' : '#b0b4c8';
        }
        if (n > max) el.value = el.value.substr(0, max);
    }

    function toggleFaq(item) {
        item.classList.toggle('ouvert');
    }

    // Etat chargement bouton
    var frm = document.getElementById('frmContact');
    var btn = document.getElementById('btnEnvoyer');
    if (frm && btn) {
        frm.addEventListener('submit', function() {
            // Anti-spam honeypot
            var hp = frm.querySelector('[name="website"]');
            if (hp && hp.value !== '') { return false; }
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Envoi en cours...';
            btn.style.opacity = '0.8';
            btn.style.pointerEvents = 'none';
        });
    }

    // Initialiser compteur
    var msgArea = document.getElementById('msgArea');
    if (msgArea) compterChars(msgArea);
    </script>