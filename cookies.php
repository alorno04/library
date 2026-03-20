        <?php
        define('AKANATE_ACCESS', true);
        require_once __DIR__ . '/config/database.php';
        $page_title = "Politique cookies - Bibliotheque Numerique";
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
        .legal-card table{width:100%;border-collapse:collapse;margin-top:.75rem}
        .legal-card th{padding:.6rem .85rem;background:#faf8f5;font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#7b8099;text-align:left;border-bottom:2px solid #e8e5e0}
        .legal-card td{padding:.65rem .85rem;font-size:.84rem;color:#4a4d5e;border-bottom:1px solid #f0ede8}
        .legal-date{text-align:center;font-size:.78rem;color:#b0b4c8;margin-top:2rem;padding-top:1.5rem;border-top:1px solid #e8e5e0}
        </style>
        <div class="legal-page">
        <div class="legal-wrap">
        <div class="legal-hero">
            <h1>Politique <em>cookies</em></h1>
            <p>Derni&egrave;re mise &agrave; jour : <?php echo date('d/m/Y'); ?></p>
        </div>
        <div class="legal-card">
            <h2><i class="fas fa-cookie-bite"></i> Cookies utilises</h2>
            <p>Nous utilisons uniquement des cookies essentiels au fonctionnement du site :</p>
            <table>
            <thead><tr><th>Nom</th><th>Duree</th><th>Utilite</th></tr></thead>
            <tbody>
                <tr><td>PHPSESSID</td><td>Session</td><td>Maintien de la connexion</td></tr>
                <tr><td>remember_token</td><td>30 jours</td><td>Option "Se souvenir de moi"</td></tr>
            </tbody>
            </table>
        </div>
        <div class="legal-card">
            <h2><i class="fas fa-ban"></i> Aucun cookie publicitaire</h2>
            <p>Nous n'utilisons aucun cookie publicitaire, de suivi ou analytique tiers. Aucune donn&eacute;e de navigation n'est transmise &agrave; des soci&eacute;t&eacute;s tierces.</p>
        </div>
        <p class="legal-date"><a href="terms.php">Conditions d'utilisation</a> &mdash; <a href="privacy.php">Confidentialite</a></p>
        </div>
        </div>
        <?php include __DIR__ . '/views/footer.php'; ?>