    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Conditions d'utilisation
     * Compatible PHP 5.5+
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';

    $page_title    = "Conditions d'utilisation - Bibliotheque Numerique";
    $page_courante = 'apropos';
    include __DIR__ . '/views/header.php';
    ?>
    <style>
    .legal-page { padding: 7rem 0 5rem; background: #f5f2ed; min-height: 100vh; }
    .legal-wrap { max-width: 860px; margin: 0 auto; padding: 0 2rem; }
    .legal-hero { background: #1a1d2e; border-radius: 16px; padding: 2.8rem 3rem; margin-bottom: 3rem; }
    .legal-hero h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 2.2rem; font-weight: 600; color: #fff; margin-bottom: .4rem; }
    .legal-hero h1 em { font-style: italic; color: #b83232; }
    .legal-hero p { font-size: .85rem; color: rgba(255,255,255,.38); }
    .legal-card { background: #fff; border-radius: 14px; border: 1px solid #e8e5e0; padding: 2.2rem; margin-bottom: 1.5rem; }
    .legal-card h2 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.3rem; font-weight: 600; color: #1a1d2e; margin-bottom: 1rem; padding-bottom: .6rem; border-bottom: 1px solid #f0ede8; display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: .55rem; }
    .legal-card h2 i { color: #b83232; font-size: .95rem; }
    .legal-card p { font-size: .88rem; color: #4a4d5e; line-height: 1.82; margin-bottom: .85rem; }
    .legal-card p:last-child { margin-bottom: 0; }
    .legal-card ul { margin: .75rem 0 .85rem 1.2rem; }
    .legal-card ul li { font-size: .88rem; color: #4a4d5e; line-height: 1.75; margin-bottom: .35rem; }
    .legal-card strong { color: #1a1d2e; font-weight: 600; }
    .legal-card .info { background: rgba(37,99,235,.06); border: 1px solid rgba(37,99,235,.15); border-radius: 8px; padding: .85rem 1rem; font-size: .83rem; color: #1d4ed8; margin-top: .85rem; }
    .legal-card .info i { margin-right: .4rem; }
    .legal-nav { background: #fff; border-radius: 12px; border: 1px solid #e8e5e0; padding: 1.2rem 1.5rem; margin-bottom: 2rem; }
    .legal-nav p { font-size: .75rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #b0b4c8; margin-bottom: .65rem; }
    .legal-nav ul { list-style: none; }
    .legal-nav ul li { margin-bottom: .3rem; }
    .legal-nav ul li a { font-size: .83rem; color: #7b8099; transition: color .15s; }
    .legal-nav ul li a:hover { color: #b83232; }
    .legal-date { text-align: center; font-size: .78rem; color: #b0b4c8; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #e8e5e0; }
    </style>

    <div class="legal-page">
    <div class="legal-wrap">

    <div class="legal-hero">
        <h1>Conditions <em>d'utilisation</em></h1>
        <p>Derni&egrave;re mise &agrave; jour : <?php echo date('d/m/Y'); ?> &mdash; Version 1.0</p>
    </div>

    <!-- Navigation rapide -->
    <div class="legal-nav">
        <p>Sommaire</p>
        <ul>
        <li><a href="#acceptation">1. Acceptation des conditions</a></li>
        <li><a href="#services">2. Description des services</a></li>
        <li><a href="#compte">3. Compte utilisateur</a></li>
        <li><a href="#utilisation">4. Utilisation du contenu</a></li>
        <li><a href="#premium">5. Abonnement Premium</a></li>
        <li><a href="#propriete">6. Propriete intellectuelle</a></li>
        <li><a href="#responsabilite">7. Limitation de responsabilite</a></li>
        <li><a href="#resiliation">8. Resiliation</a></li>
        <li><a href="#contact">9. Contact</a></li>
        </ul>
    </div>

    <div class="legal-card" id="acceptation">
        <h2><i class="fas fa-file-contract"></i> 1. Acceptation des conditions</h2>
        <p>En acc&eacute;dant &agrave; la <strong>Biblioth&egrave;que Num&eacute;rique</strong> et en utilisant nos services, vous acceptez pleinement et sans r&eacute;serve les pr&eacute;sentes conditions g&eacute;n&eacute;rales d'utilisation.</p>
        <p>Si vous n'acceptez pas ces conditions, veuillez ne pas utiliser notre plateforme. Nous nous r&eacute;servons le droit de modifier ces conditions &agrave; tout moment. Les modifications prennent effet d&egrave;s leur publication sur le site.</p>
        <div class="info"><i class="fas fa-info-circle"></i> En vous inscrivant, vous confirmez avoir lu, compris et accept&eacute; l'int&eacute;gralit&eacute; de ces conditions.</div>
    </div>

    <div class="legal-card" id="services">
        <h2><i class="fas fa-book-open"></i> 2. Description des services</h2>
        <p>La Biblioth&egrave;que Num&eacute;rique est une plateforme de lecture et de t&eacute;l&eacute;chargement de livres num&eacute;riques proposant :</p>
        <ul>
        <li>L'acc&egrave;s &agrave; une biblioth&egrave;que de livres gratuits et premium</li>
        <li>La lecture en ligne via notre lecteur int&eacute;gr&eacute;</li>
        <li>Le t&eacute;l&eacute;chargement de livres aux formats PDF, EPUB et MOBI</li>
        <li>La sauvegarde de la progression de lecture</li>
        <li>La gestion d'une liste de favoris personnelle</li>
        <li>Un syst&egrave;me de notation et de commentaires</li>
        </ul>
        <p>Nous nous r&eacute;servons le droit de modifier, suspendre ou interrompre tout ou partie des services sans pr&eacute;avis.</p>
    </div>

    <div class="legal-card" id="compte">
        <h2><i class="fas fa-user-circle"></i> 3. Compte utilisateur</h2>
        <p>Pour acc&eacute;der &agrave; l'ensemble des fonctionnalit&eacute;s, vous devez cr&eacute;er un compte. Vous vous engagez &agrave; :</p>
        <ul>
        <li>Fournir des informations exactes et &agrave; jour</li>
        <li>Maintenir la confidentialit&eacute; de votre mot de passe</li>
        <li>Ne pas partager votre compte avec des tiers</li>
        <li>Notifier imm&eacute;diatement toute utilisation non autoris&eacute;e</li>
        <li>Etre responsable de toute activit&eacute; effectu&eacute;e depuis votre compte</li>
        </ul>
        <p>Un seul compte par personne est autoris&eacute;. La cr&eacute;ation de comptes multiples est interdite et peut entra&icirc;ner la suspension de tous vos comptes.</p>
    </div>

    <div class="legal-card" id="utilisation">
        <h2><i class="fas fa-shield-alt"></i> 4. Utilisation du contenu</h2>
        <p>Les livres et contenus disponibles sur la plateforme sont prot&eacute;g&eacute;s par le droit d'auteur. Vous &ecirc;tes autoris&eacute; &agrave; :</p>
        <ul>
        <li>Lire les livres en ligne pour un usage personnel</li>
        <li>T&eacute;l&eacute;charger les livres gratuits pour un usage priv&eacute;</li>
        <li>T&eacute;l&eacute;charger les livres premium si vous &ecirc;tes abonn&eacute;</li>
        </ul>
        <p>Il est <strong>formellement interdit</strong> de :</p>
        <ul>
        <li>Reproduire, distribuer ou vendre les contenus t&eacute;l&eacute;charg&eacute;s</li>
        <li>Partager vos t&eacute;l&eacute;chargements sur des plateformes tierces</li>
        <li>Contourner les mesures de protection technique</li>
        <li>Utiliser les contenus &agrave; des fins commerciales</li>
        </ul>
    </div>

    <div class="legal-card" id="premium">
        <h2><i class="fas fa-star"></i> 5. Abonnement Premium</h2>
        <p>L'abonnement Premium donne acc&egrave;s &agrave; l'int&eacute;gralit&eacute; du catalogue incluant les contenus payants. Plusieurs formules sont disponibles (mensuelle, trimestrielle, annuelle).</p>
        <p>L'activation de l'abonnement se fait manuellement apr&egrave;s confirmation du paiement aupr&egrave;s de notre &eacute;quipe. En cas de non-paiement ou de violation des pr&eacute;sentes conditions, l'acc&egrave;s Premium peut &ecirc;tre suspendu sans pr&eacute;avis.</p>
        <div class="info"><i class="fas fa-info-circle"></i> Pour souscrire, contactez-nous via la page <a href="contact.php" style="color:#1d4ed8;">Contact</a>.</div>
    </div>

    <div class="legal-card" id="propriete">
        <h2><i class="fas fa-copyright"></i> 6. Propriete intellectuelle</h2>
        <p>L'ensemble du site (design, code, logo, textes) est la propri&eacute;t&eacute; exclusive de la Biblioth&egrave;que Num&eacute;rique. Toute reproduction partielle ou totale sans autorisation est interdite.</p>
        <p>Les livres disponibles sur la plateforme appartiennent &agrave; leurs auteurs et &eacute;diteurs respectifs. La Biblioth&egrave;que Num&eacute;rique agit en tant que distributeur et ne revendique aucun droit de propri&eacute;t&eacute; sur ces oeuvres.</p>
    </div>

    <div class="legal-card" id="responsabilite">
        <h2><i class="fas fa-exclamation-triangle"></i> 7. Limitation de responsabilite</h2>
        <p>La Biblioth&egrave;que Num&eacute;rique met tout en oeuvre pour assurer la disponibilit&eacute; et la qualit&eacute; du service, mais ne peut garantir un acc&egrave;s ininterrompu.</p>
        <p>Nous ne saurions &ecirc;tre tenus responsables des dommages directs ou indirects r&eacute;sultant de l'utilisation ou de l'impossibilit&eacute; d'utiliser le service, de la perte de donn&eacute;es, ou de l'acc&egrave;s non autoris&eacute; &agrave; vos donn&eacute;es.</p>
    </div>

    <div class="legal-card" id="resiliation">
        <h2><i class="fas fa-times-circle"></i> 8. Resiliation</h2>
        <p>Vous pouvez supprimer votre compte &agrave; tout moment depuis la page <a href="profile.php" style="color:#b83232;">Profil</a> ou en nous contactant.</p>
        <p>Nous nous r&eacute;servons le droit de suspendre ou supprimer tout compte en cas de violation des pr&eacute;sentes conditions, sans pr&eacute;avis ni indemnit&eacute;.</p>
    </div>

    <div class="legal-card" id="contact">
        <h2><i class="fas fa-envelope"></i> 9. Contact</h2>
        <p>Pour toute question relative aux pr&eacute;sentes conditions d'utilisation, vous pouvez nous contacter :</p>
        <ul>
        <li><strong>Email :</strong> contact@bibliotheque.com</li>
        <li><strong>Formulaire :</strong> <a href="contact.php" style="color:#b83232;">Page Contact</a></li>
        </ul>
    </div>

    <p class="legal-date">
        <i class="fas fa-calendar-alt"></i>
        Conditions en vigueur depuis le <?php echo date('d/m/Y'); ?> &mdash;
        <a href="privacy.php">Politique de confidentialite</a> &mdash;
        <a href="cookies.php">Politique cookies</a>
    </p>

    </div>
    </div>

    <?php include __DIR__ . '/views/footer.php'; ?>