    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE
     * Mes Livres - Compatible PHP 5.5+
     */

    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/Book.php';

    if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])) {
        header('Location: login.php');
        exit;
    }

    $uid    = $_SESSION['user_id'];
    $onglet = isset($_GET['tab']) ? $_GET['tab'] : 'lectures';

    $database = new Database();
    $db       = $database->getConnection();

    // Données selon onglet
    $lectures  = array();
    $termines  = array();
    $favoris   = array();
    $telecharg = array();

    try {
        // Lectures en cours
        $q = $db->prepare("
            SELECT rp.*, b.title, b.author, b.id AS book_id, b.is_free
            FROM reading_progress rp
            JOIN books b ON rp.book_id = b.id
            WHERE rp.user_id = :uid AND rp.is_completed = 0
            ORDER BY rp.last_read_at DESC
        ");
        $q->execute(array(':uid' => $uid));
        $lectures = $q->fetchAll(PDO::FETCH_ASSOC);

        // Livres termines
        $q = $db->prepare("
            SELECT rp.*, b.title, b.author, b.id AS book_id
            FROM reading_progress rp
            JOIN books b ON rp.book_id = b.id
            WHERE rp.user_id = :uid AND rp.is_completed = 1
            ORDER BY rp.completed_at DESC
        ");
        $q->execute(array(':uid' => $uid));
        $termines = $q->fetchAll(PDO::FETCH_ASSOC);

        // Favoris
        $q = $db->prepare("
            SELECT f.*, b.title, b.author, b.id AS book_id, b.average_rating, b.is_free
            FROM favorites f
            JOIN books b ON f.book_id = b.id
            WHERE f.user_id = :uid
            ORDER BY f.created_at DESC
        ");
        $q->execute(array(':uid' => $uid));
        $favoris = $q->fetchAll(PDO::FETCH_ASSOC);

        // Téléchargements
        $q = $db->prepare("
            SELECT d.*, b.title, b.author, b.id AS book_id, b.file_type
            FROM downloads d
            JOIN books b ON d.book_id = b.id
            WHERE d.user_id = :uid
            ORDER BY d.downloaded_at DESC
        ");
        $q->execute(array(':uid' => $uid));
        $telecharg = $q->fetchAll(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        // silencieux
    }

    $page_title    = 'Mes Livres - Bibliotheque Numerique';
    $page_courante = 'mes-livres';
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .ml-page { padding: 7rem 0 4rem; min-height: 100vh; background: #f5f2ed; }
        .ml-conteneur { max-width: 1100px; margin: 0 auto; padding: 0 2rem; }

        /* En-tête page */
        .ml-entete { margin-bottom: 2rem; }
        .ml-titre { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 2.2rem; font-weight: 600; color: #1a1d2e; margin-bottom: .3rem; }
        .ml-titre em { font-style: italic; color: #b83232; }
        .ml-sous { font-size: .87rem; color: #7b8099; }

        /* Onglets */
        .ml-onglets {
        display: -webkit-flex; display: flex; gap: .5rem;
        margin-bottom: 2rem; -webkit-flex-wrap: wrap; flex-wrap: wrap;
        background: white; padding: .5rem; border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }
        .ml-onglet {
        display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center;
        gap: .5rem; padding: .65rem 1.2rem; border-radius: 8px;
        font-size: .83rem; font-weight: 500; color: #7b8099;
        transition: background .15s, color .15s; border: none; background: transparent;
        font-family: 'Jost', sans-serif; cursor: pointer;
        }
        .ml-onglet:hover { background: #f5f2ed; color: #1a1d2e; }
        .ml-onglet.actif { background: #b83232; color: white; }
        .ml-onglet .badge {
        background: rgba(255,255,255,.25); color: inherit;
        border-radius: 20px; padding: .1rem .45rem;
        font-size: .68rem; font-weight: 600;
        }
        .ml-onglet:not(.actif) .badge { background: #f0ede8; color: #7b8099; }

        /* Panneau vide */
        .vide {
        text-align: center; padding: 4rem 2rem;
        background: white; border-radius: 16px;
        color: #7b8099; font-size: .88rem;
        }
        .vide i { font-size: 3rem; opacity: .2; display: block; margin-bottom: 1rem; }
        .vide a { color: #b83232; font-weight: 600; }

        /* Grille livres */
        .ml-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1.2rem; }

        /* Carte livre */
        .ml-carte { background: white; border-radius: 12px; overflow: hidden; border: 1px solid #e8e5e0; transition: box-shadow .2s, -webkit-transform .2s; transition: box-shadow .2s, transform .2s; }
        .ml-carte:hover { box-shadow: 0 8px 30px rgba(0,0,0,.1); -webkit-transform: translateY(-4px); transform: translateY(-4px); }
        .ml-couv { height: 130px; background: #1a1d2e; display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; -webkit-justify-content: center; justify-content: center; font-size: 2.8rem; position: relative; }
        .ml-badge-type { position: absolute; top: .5rem; left: .5rem; padding: .18rem .5rem; border-radius: 4px; font-size: .6rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .badge-gratuit { background: #166534; color: white; }
        .badge-premium { background: #c8903a; color: white; }
        .ml-infos { padding: .85rem; }
        .ml-livre-titre { font-size: .85rem; font-weight: 600; color: #1a1d2e; margin-bottom: .18rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ml-livre-auteur { font-size: .73rem; color: #7b8099; margin-bottom: .6rem; }

        /* Barre progression */
        .prog-wrap { margin-bottom: .6rem; }
        .prog-barre { height: 4px; background: #e0ddd8; border-radius: 2px; overflow: hidden; }
        .prog-fill { height: 100%; background: #b83232; border-radius: 2px; }
        .prog-pct { font-size: .7rem; color: #b83232; font-weight: 600; margin-top: .2rem; }

        /* Boutons carte */
        .ml-actions { display: -webkit-flex; display: flex; gap: .4rem; }
        .btn-lire-sm { -webkit-flex: 1; flex: 1; padding: .45rem; background: #b83232; color: white; border: none; border-radius: 6px; font-size: .75rem; font-weight: 600; font-family: 'Jost', sans-serif; text-align: center; }
        .btn-lire-sm:hover { background: #d43c3c; }
        .btn-ico { width: 30px; height: 30px; border: 1.5px solid #e0ddd8; border-radius: 6px; background: transparent; color: #7b8099; font-size: .75rem; display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; -webkit-justify-content: center; justify-content: center; transition: border-color .15s, color .15s; }
        .btn-ico:hover { border-color: #b83232; color: #b83232; }

        /* Terminés — badge */
        .badge-termine { display: inline-block; padding: .2rem .55rem; background: rgba(22,101,52,.1); color: #166534; border-radius: 4px; font-size: .65rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; margin-bottom: .5rem; }

        /* Liste téléchargements */
        .ml-liste { display: -webkit-flex; display: flex; -webkit-flex-direction: column; flex-direction: column; gap: .75rem; }
        .ml-ligne {
        display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center;
        gap: 1rem; padding: 1rem 1.2rem; background: white; border-radius: 12px;
        border: 1px solid #e8e5e0; transition: box-shadow .15s;
        }
        .ml-ligne:hover { box-shadow: 0 4px 16px rgba(0,0,0,.07); }
        .ml-ligne-ico { width: 44px; height: 44px; background: #1a1d2e; border-radius: 8px; display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; -webkit-justify-content: center; justify-content: center; font-size: 1.2rem; -webkit-flex-shrink: 0; flex-shrink: 0; }
        .ml-ligne-texte { -webkit-flex: 1; flex: 1; }
        .ml-ligne-titre { font-size: .88rem; font-weight: 600; color: #1a1d2e; margin-bottom: .15rem; }
        .ml-ligne-meta { font-size: .75rem; color: #7b8099; }
        .ml-ligne-date { font-size: .72rem; color: #b0b4c8; white-space: nowrap; }

        @media(max-width: 680px) {
        .ml-grille { grid-template-columns: repeat(2, 1fr); }
        .ml-onglets { gap: .3rem; }
        .ml-onglet { padding: .55rem .8rem; font-size: .78rem; }
        }
    </style>
    </head>
    <body>

    <?php include __DIR__ . '/views/header.php'; ?>

    <div class="ml-page">
    <div class="ml-conteneur">

        <!-- En-tête -->
        <div class="ml-entete revele">
        <h1 class="ml-titre">Mes <em>livres</em></h1>
        <p class="ml-sous">Retrouvez toutes vos lectures, favoris et t&eacute;l&eacute;chargements</p>
        </div>

        <!-- Onglets -->
        <div class="ml-onglets">
        <button class="ml-onglet <?php echo $onglet === 'lectures'   ? 'actif' : ''; ?>" onclick="changerOnglet('lectures')">
            <i class="fas fa-book-open"></i> En cours
            <span class="badge"><?php echo count($lectures); ?></span>
        </button>
        <button class="ml-onglet <?php echo $onglet === 'termines'   ? 'actif' : ''; ?>" onclick="changerOnglet('termines')">
            <i class="fas fa-check-circle"></i> Termin&eacute;s
            <span class="badge"><?php echo count($termines); ?></span>
        </button>
        <button class="ml-onglet <?php echo $onglet === 'favoris'    ? 'actif' : ''; ?>" onclick="changerOnglet('favoris')">
            <i class="fas fa-heart"></i> Favoris
            <span class="badge"><?php echo count($favoris); ?></span>
        </button>
        <button class="ml-onglet <?php echo $onglet === 'telecharg'  ? 'actif' : ''; ?>" onclick="changerOnglet('telecharg')">
            <i class="fas fa-download"></i> T&eacute;l&eacute;charg&eacute;s
            <span class="badge"><?php echo count($telecharg); ?></span>
        </button>
        </div>

        <!-- ── LECTURES EN COURS ── -->
        <div class="onglet-panel" id="panel-lectures" style="display:<?php echo $onglet === 'lectures' ? 'block' : 'none'; ?>">
        <?php if (empty($lectures)): ?>
            <div class="vide">
            <i class="fas fa-book-open"></i>
            Aucune lecture en cours.<br>
            <a href="index.php#collections">Commencez &agrave; lire maintenant</a>
            </div>
        <?php else: ?>
            <div class="ml-grille">
            <?php foreach ($lectures as $l): ?>
            <div class="ml-carte">
                <div class="ml-couv">
                &#128218;
                <span class="ml-badge-type <?php echo $l['is_free'] ? 'badge-gratuit' : 'badge-premium'; ?>">
                    <?php echo $l['is_free'] ? 'Gratuit' : 'Premium'; ?>
                </span>
                </div>
                <div class="ml-infos">
                <div class="ml-livre-titre" title="<?php echo htmlspecialchars($l['title']); ?>"><?php echo htmlspecialchars($l['title']); ?></div>
                <div class="ml-livre-auteur"><?php echo htmlspecialchars($l['author']); ?></div>
                <div class="prog-wrap">
                    <div class="prog-barre"><div class="prog-fill" style="width:<?php echo (int)$l['progress_percentage']; ?>%"></div></div>
                    <div class="prog-pct"><?php echo (int)$l['progress_percentage']; ?>% lu</div>
                </div>
                <div class="ml-actions">
                    <a href="reader.php?id=<?php echo htmlspecialchars($l['book_id']); ?>" class="btn-lire-sm">Continuer</a>
                </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>

        <!-- ── TERMINÉS ── -->
        <div class="onglet-panel" id="panel-termines" style="display:<?php echo $onglet === 'termines' ? 'block' : 'none'; ?>">
        <?php if (empty($termines)): ?>
            <div class="vide">
            <i class="fas fa-check-circle"></i>
            Aucun livre termin&eacute; pour l'instant.
            </div>
        <?php else: ?>
            <div class="ml-grille">
            <?php foreach ($termines as $l): ?>
            <div class="ml-carte">
                <div class="ml-couv" style="background:#236b52;">&#128218;</div>
                <div class="ml-infos">
                <span class="badge-termine"><i class="fas fa-check"></i> Termin&eacute;</span>
                <div class="ml-livre-titre" title="<?php echo htmlspecialchars($l['title']); ?>"><?php echo htmlspecialchars($l['title']); ?></div>
                <div class="ml-livre-auteur"><?php echo htmlspecialchars($l['author']); ?></div>
                <div class="ml-actions">
                    <a href="reader.php?id=<?php echo htmlspecialchars($l['book_id']); ?>" class="btn-lire-sm">Relire</a>
                </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>

        <!-- ── FAVORIS ── -->
        <div class="onglet-panel" id="panel-favoris" style="display:<?php echo $onglet === 'favoris' ? 'block' : 'none'; ?>">
        <?php if (empty($favoris)): ?>
            <div class="vide">
            <i class="fas fa-heart"></i>
            Aucun favori.<br>
            <a href="index.php#collections">Parcourir les livres</a>
            </div>
        <?php else: ?>
            <div class="ml-grille">
            <?php foreach ($favoris as $f): ?>
            <div class="ml-carte">
                <div class="ml-couv">
                &#128218;
                <span class="ml-badge-type <?php echo $f['is_free'] ? 'badge-gratuit' : 'badge-premium'; ?>">
                    <?php echo $f['is_free'] ? 'Gratuit' : 'Premium'; ?>
                </span>
                </div>
                <div class="ml-infos">
                <div class="ml-livre-titre" title="<?php echo htmlspecialchars($f['title']); ?>"><?php echo htmlspecialchars($f['title']); ?></div>
                <div class="ml-livre-auteur"><?php echo htmlspecialchars($f['author']); ?></div>
                <div style="font-size:.72rem;color:#c8903a;margin-bottom:.6rem;">
                    <i class="fas fa-star"></i> <?php echo number_format((float)$f['average_rating'], 1); ?>
                </div>
                <div class="ml-actions">
                    <a href="reader.php?id=<?php echo htmlspecialchars($f['book_id']); ?>" class="btn-lire-sm">Lire</a>
                    <button class="btn-ico" title="Retirer des favoris" onclick="retirerFavori('<?php echo htmlspecialchars($f['book_id']); ?>', this)">
                    <i class="fas fa-heart" style="color:#b83232;"></i>
                    </button>
                </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>

        <!-- ── TÉLÉCHARGEMENTS ── -->
        <div class="onglet-panel" id="panel-telecharg" style="display:<?php echo $onglet === 'telecharg' ? 'block' : 'none'; ?>">
        <?php if (empty($telecharg)): ?>
            <div class="vide">
            <i class="fas fa-download"></i>
            Aucun t&eacute;l&eacute;chargement.
            </div>
        <?php else: ?>
            <div class="ml-liste">
            <?php foreach ($telecharg as $t): ?>
            <div class="ml-ligne">
                <div class="ml-ligne-ico">&#128218;</div>
                <div class="ml-ligne-texte">
                <div class="ml-ligne-titre"><?php echo htmlspecialchars($t['title']); ?></div>
                <div class="ml-ligne-meta">
                    <?php echo htmlspecialchars($t['author']); ?>
                    <?php if (!empty($t['file_type'])): ?> &mdash; <?php echo strtoupper(htmlspecialchars($t['file_type'])); ?><?php endif; ?>
                </div>
                </div>
                <div class="ml-ligne-date">
                <?php echo date('d/m/Y', strtotime($t['downloaded_at'])); ?>
                </div>
                <a href="reader.php?id=<?php echo htmlspecialchars($t['book_id']); ?>" class="btn-lire-sm" style="white-space:nowrap;">Lire</a>
            </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>

    </div>
    </div>

    <?php include __DIR__ . '/views/footer.php'; ?>

    <script>
    function changerOnglet(id) {
    var panels = document.querySelectorAll('.onglet-panel');
    for (var i = 0; i < panels.length; i++) {
        panels[i].style.display = 'none';
    }
    var cible = document.getElementById('panel-' + id);
    if (cible) cible.style.display = 'block';

    var btns = document.querySelectorAll('.ml-onglet');
    for (var j = 0; j < btns.length; j++) {
        btns[j].classList.remove('actif');
    }
    event.currentTarget.classList.add('actif');
    }

    function retirerFavori(bookId, btn) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'ajax_favori.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (xhr.status === 200) {
        var carte = btn.closest('.ml-carte');
        if (carte) {
            carte.style.opacity = '0';
            setTimeout(function() { carte.parentNode.removeChild(carte); }, 300);
        }
        }
    };
    xhr.send('book_id=' + encodeURIComponent(bookId) + '&action=remove');
    }
    </script>
    </body>
    </html>