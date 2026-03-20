    <?php
    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    $page_title = "Politique de confidentialite - Bibliotheque Numerique";
    $page_courante = 'apropos';
    include __DIR__ . '/views/header.php';
    ?>
    <style>
    .legal-page{padding:7rem 0 5rem;background:#f5f2ed;min-height:100vh}
    .legal-wrap{max-width:860px;margin:0 auto;padding:0 2rem}
    .legal-hero{background:#1a1d2e;border-radius:16px;padding:2.8rem 3rem;margin-bottom:3rem}
    .legal-hero h1{font-family:'Cormorant Garamond',Georgia,serif;font-size:2.2rem;font-weight:600;color:#fff;margin-bottom:.4rem}
    .legal-hero h1 em{font-style:italic;color:#b83232}
    .legal-hero p{font-size:.85rem;color:rgba(255,255,255,.38)}
    .legal-card{background:#fff;border-radius:14px;border:1px solid #e8e5e0;padding:2.2rem;margin-bottom:1.5rem}
    .legal-card h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.3rem;font-weight:600;color:#1a1d2e;margin-bottom:1rem;padding-bottom:.6rem;border-bottom:1px solid #f0ede8;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.55rem}
    .legal-card h2 i{color:#b83232;font-size:.95rem}
    .legal-card p{font-size:.88rem;color:#4a4d5e;line-height:1.82;margin-bottom:.85rem}
    .legal-card ul{margin:.75rem 0 .85rem 1.2rem}
    .legal-card ul li{font-size:.88rem;color:#4a4d5e;line-height:1.75;margin-bottom:.35rem}
    .legal-card strong{color:#1a1d2e;font-weight:600}
    .legal-date{text-align:center;font-size:.78rem;color:#b0b4c8;margin-top:2rem;padding-top:1.5rem;border-top:1px solid #e8e5e0}
    </style>
    <div class="legal-page">
    <div class="legal-wrap">
    <div class="legal-hero">
        <h1>Politique de <em>confidentialite</em></h1>
        <p>Derni&egrave;re mise &agrave; jour : <?php echo date('d/m/Y'); ?></p>
    </div>
    <div class="legal-card">
        <h2><i class="fas fa-user-shield"></i> Donnees collectees</h2>
        <p>Nous collectons uniquement les donn&eacute;es n&eacute;cessaires au fonctionnement du service :</p>
        <ul>
        <li><strong>Compte :</strong> nom, email, mot de passe (chiffre)</li>
        <li><strong>Utilisation :</strong> livres lus, t&eacute;l&eacute;charg&eacute;s, notes et commentaires</li>
        <li><strong>Technique :</strong> adresse IP, navigateur (logs de connexion)</li>
        </ul>
    </div>
    <div class="legal-card">
        <h2><i class="fas fa-lock"></i> Protection des donnees</h2>
        <p>Vos donn&eacute;es sont stock&eacute;es de mani&egrave;re s&eacute;curis&eacute;e. Les mots de passe sont chiffr&eacute;s avec bcrypt. Nous ne vendons ni ne partageons vos donn&eacute;es personnelles avec des tiers.</p>
    </div>
    <div class="legal-card">
        <h2><i class="fas fa-trash-alt"></i> Vos droits</h2>
        <p>Vous disposez d'un droit d'acc&egrave;s, de rectification et de suppression de vos donn&eacute;es. Pour exercer ces droits, contactez-nous &agrave; <strong>contact@bibliotheque.com</strong>.</p>
    </div>
    <p class="legal-date"><a href="terms.php">Conditions d'utilisation</a> &mdash; <a href="cookies.php">Politique cookies</a></p>
    </div>
    </div>
    <?php include __DIR__ . '/views/footer.php'; ?>