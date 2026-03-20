    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Page d'un livre
     * Commentaires, notes, likes - Compatible PHP 5.5+
     */
    define('AKANATE_ACCESS', true);
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/Book.php';

    $database = new Database();
    $db       = $database->getConnection();
    $book     = new Book($db);

    $book_id = isset($_GET['id']) ? trim($_GET['id']) : '';
    if (empty($book_id) || !$book->readOne($book_id)) {
        header('Location: livres.php');
        exit;
    }

    $connecte  = isset($_SESSION['logged_in']) && $_SESSION['logged_in'];
    $user_id   = $connecte ? $_SESSION['user_id'] : '';
    $est_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

    // Note de l'utilisateur connecte
    $user_rating = 0;
    if ($connecte) {
        try {
            $q = $db->prepare("SELECT rating FROM ratings WHERE user_id=:uid AND book_id=:bid LIMIT 1");
            $q->execute(array(':uid'=>$user_id,':bid'=>$book_id));
            $r = $q->fetch(PDO::FETCH_ASSOC);
            if ($r) $user_rating = (int)$r['rating'];
        } catch (Exception $e) {}
    }

    // Commentaires
    $comments = array();
    try {
        $q = $db->prepare("
            SELECT c.id, c.content, c.created_at, c.likes_count,
                u.username, u.first_name, u.last_name, u.avatar,
                " . ($connecte ? "(SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id=c.id AND cl.user_id=:uid) as user_liked" : "0 as user_liked") . "
            FROM comments c
            JOIN users u ON c.user_id = u.id
            WHERE c.book_id = :bid AND c.is_approved = 1 AND c.parent_id IS NULL
            ORDER BY c.created_at DESC
            LIMIT 50
        ");
        $q->bindValue(':bid', $book_id);
        if ($connecte) $q->bindValue(':uid', $user_id);
        $q->execute();
        $comments = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    // Incrementer vues
    $book->incrementViewCount($book_id);

    $page_title    = htmlspecialchars($book->title) . ' - Bibliotheque Numerique';
    $page_courante = 'collections';
    include __DIR__ . '/views/header.php';
    ?>
    <style>
    .livre-page{padding:6.5rem 0 4rem;background:#f5f2ed;min-height:100vh;}
    .livre-wrap{max-width:1100px;margin:0 auto;padding:0 2rem;}

    /* Hero livre */
    .livre-hero{display:-webkit-flex;display:flex;gap:2.5rem;background:#1a1d2e;border-radius:16px;padding:2.4rem;margin-bottom:2.5rem;-webkit-align-items:flex-start;align-items:flex-start;}
    .livre-couv-wrap{-webkit-flex-shrink:0;flex-shrink:0;width:160px;}
    .livre-couv{width:160px;height:230px;border-radius:12px;background:#0f1117;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;overflow:hidden;box-shadow:0 16px 40px rgba(0,0,0,.5);}
    .livre-couv img{width:100%;height:100%;object-fit:cover;}
    .livre-couv-ico{font-size:3rem;color:rgba(255,255,255,.25);}
    .livre-meta{-webkit-flex:1;flex:1;min-width:0;}
    .livre-cat{font-size:.65rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#b83232;margin-bottom:.5rem;}
    .livre-titre{font-family:'Cormorant Garamond',Georgia,serif;font-size:2rem;font-weight:600;color:#fff;line-height:1.15;margin-bottom:.4rem;}
    .livre-auteur{font-size:.9rem;color:rgba(255,255,255,.5);margin-bottom:1.1rem;}
    .livre-badges{display:-webkit-flex;display:flex;gap:.5rem;-webkit-flex-wrap:wrap;flex-wrap:wrap;margin-bottom:1.2rem;}
    .badge{display:inline-block;padding:.2rem .65rem;border-radius:20px;font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;}
    .b-gratuit{background:rgba(22,101,52,.2);color:#4ade80;border:1px solid rgba(22,101,52,.3);}
    .b-premium{background:rgba(200,144,58,.18);color:#c8903a;border:1px solid rgba(200,144,58,.25);}
    .b-nouveau{background:rgba(184,50,50,.2);color:#f87171;border:1px solid rgba(184,50,50,.25);}

    /* Etoiles affichage */
    .etoiles-moy{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.65rem;margin-bottom:1.4rem;}
    .etoiles-ico{display:-webkit-flex;display:flex;gap:.15rem;}
    .etoile{font-size:1.1rem;color:#e8e5e0;}
    .etoile.pleine{color:#c8903a;}
    .etoile.demi{color:#c8903a;opacity:.6;}
    .etoiles-txt{font-size:.9rem;color:rgba(255,255,255,.6);}
    .etoiles-txt strong{color:#fff;font-size:1.1rem;}

    /* Etoiles interactives */
    .noter-wrap{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:1rem 1.2rem;margin-bottom:1.4rem;}
    .noter-label{font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.35);margin-bottom:.6rem;}
    .noter-etoiles{display:-webkit-flex;display:flex;gap:.3rem;}
    .noter-etoile{font-size:1.6rem;color:rgba(255,255,255,.2);cursor:pointer;transition:color .15s,-webkit-transform .1s;transition:color .15s,transform .1s;-webkit-user-select:none;user-select:none;}
    .noter-etoile:hover,.noter-etoile.survol,.noter-etoile.active{color:#c8903a;-webkit-transform:scale(1.15);transform:scale(1.15);}
    .noter-msg{font-size:.75rem;color:rgba(255,255,255,.4);margin-top:.45rem;min-height:.9rem;}

    /* Actions */
    .livre-actions{display:-webkit-flex;display:flex;gap:.75rem;-webkit-flex-wrap:wrap;flex-wrap:wrap;}
    .btn-lire{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem;padding:.78rem 1.6rem;background:#b83232;color:#fff;border-radius:8px;font-family:'Jost',sans-serif;font-size:.88rem;font-weight:600;border:none;cursor:pointer;transition:background .15s;}
    .btn-lire:hover{background:#d43c3c;}
    .btn-dl{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem;padding:.78rem 1.3rem;background:rgba(255,255,255,.09);color:#fff;border-radius:8px;font-family:'Jost',sans-serif;font-size:.88rem;border:1px solid rgba(255,255,255,.15);transition:background .15s;}
    .btn-dl:hover{background:rgba(255,255,255,.16);}
    .btn-fav{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem;padding:.78rem 1.1rem;background:rgba(255,255,255,.06);color:rgba(255,255,255,.6);border-radius:8px;font-size:.88rem;border:1px solid rgba(255,255,255,.12);cursor:pointer;transition:background .15s,color .15s;font-family:'Jost',sans-serif;}
    .btn-fav:hover{background:rgba(184,50,50,.2);color:#f87171;}

    /* Description */
    .livre-infos{display:grid;grid-template-columns:1fr 280px;gap:1.5rem;margin-bottom:2rem;}
    .desc-card{background:#fff;border-radius:14px;border:1px solid #e8e5e0;padding:1.8rem;}
    .desc-card h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:600;color:#1a1d2e;margin-bottom:.9rem;padding-bottom:.6rem;border-bottom:1px solid #f0ede8;}
    .desc-card p{font-size:.88rem;color:#4a4d5e;line-height:1.82;}
    .details-card{background:#fff;border-radius:14px;border:1px solid #e8e5e0;padding:1.4rem;}
    .detail-ligne{display:-webkit-flex;display:flex;-webkit-justify-content:space-between;justify-content:space-between;-webkit-align-items:center;align-items:center;padding:.55rem 0;border-bottom:1px solid #f5f3f0;font-size:.83rem;}
    .detail-ligne:last-child{border-bottom:none;}
    .detail-cle{color:#7b8099;}
    .detail-val{color:#1a1d2e;font-weight:500;text-align:right;}

    /* Section commentaires */
    .com-section{background:#fff;border-radius:14px;border:1px solid #e8e5e0;overflow:hidden;}
    .com-header{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:space-between;justify-content:space-between;padding:1.2rem 1.6rem;border-bottom:1px solid #f0ede8;}
    .com-titre{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1a1d2e;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem;}
    .com-titre i{color:#b83232;font-size:.9rem;}
    .com-nb{font-size:.75rem;color:#b0b4c8;font-family:'Jost',sans-serif;}

    /* Formulaire commentaire */
    .com-form{padding:1.4rem 1.6rem;border-bottom:1px solid #f0ede8;background:#faf8f5;}
    .com-textarea{width:100%;padding:.8rem 1rem;background:#fff;border:1.5px solid #e0ddd8;border-radius:8px;font-family:'Jost',sans-serif;font-size:.87rem;color:#1a1d2e;resize:vertical;min-height:90px;outline:none;line-height:1.6;}
    .com-textarea:focus{border-color:#b83232;box-shadow:0 0 0 3px rgba(184,50,50,.07);}
    .com-form-bas{display:-webkit-flex;display:flex;-webkit-justify-content:space-between;justify-content:space-between;-webkit-align-items:center;align-items:center;margin-top:.65rem;gap:1rem;}
    .com-chars{font-size:.72rem;color:#b0b4c8;}
    .btn-com{padding:.62rem 1.4rem;background:#b83232;color:#fff;border:none;border-radius:7px;font-family:'Jost',sans-serif;font-size:.83rem;font-weight:600;cursor:pointer;transition:background .15s;}
    .btn-com:hover{background:#d43c3c;}
    .btn-com:disabled{opacity:.6;cursor:not-allowed;}
    .com-non-connecte{padding:1rem 1.6rem;font-size:.85rem;color:#7b8099;background:#faf8f5;border-bottom:1px solid #f0ede8;}
    .com-non-connecte a{color:#b83232;font-weight:600;}

    /* Liste commentaires */
    .com-liste{padding:.5rem 0;}
    .com-item{padding:1.1rem 1.6rem;border-bottom:1px solid #f5f3f0;}
    .com-item:last-child{border-bottom:none;}
    .com-item-header{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:space-between;justify-content:space-between;margin-bottom:.5rem;}
    .com-user{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.65rem;}
    .com-av{width:32px;height:32px;border-radius:50%;background:#1a1d2e;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:.75rem;color:#fff;font-weight:600;overflow:hidden;-webkit-flex-shrink:0;flex-shrink:0;}
    .com-av img{width:100%;height:100%;object-fit:cover;}
    .com-user-nom{font-size:.84rem;font-weight:600;color:#1a1d2e;}
    .com-date{font-size:.72rem;color:#b0b4c8;}
    .com-content{font-size:.86rem;color:#4a4d5e;line-height:1.72;margin-bottom:.6rem;}
    .com-actions{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.85rem;}
    .btn-like{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.35rem;font-size:.78rem;color:#7b8099;background:none;border:none;cursor:pointer;padding:.3rem .6rem;border-radius:5px;transition:background .12s,color .12s;font-family:'Jost',sans-serif;}
    .btn-like:hover{background:#fef2f2;color:#b83232;}
    .btn-like.liked{color:#b83232;font-weight:600;}
    .btn-like.liked i{color:#b83232;}
    .btn-del-com{font-size:.72rem;color:#b0b4c8;background:none;border:none;cursor:pointer;padding:.3rem .5rem;border-radius:5px;transition:background .12s,color .12s;font-family:'Jost',sans-serif;}
    .btn-del-com:hover{background:#fef2f2;color:#b83232;}
    .com-vide{padding:2.5rem;text-align:center;color:#b0b4c8;font-size:.86rem;}
    .com-vide i{display:block;font-size:2rem;margin-bottom:.6rem;opacity:.25;}
    .alerte-com{padding:.7rem 1rem;border-radius:7px;font-size:.8rem;margin-top:.5rem;display:none;}
    .al-ok{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;}
    .al-err{background:#fef2f2;color:#b83232;border:1px solid #fecaca;}

    @media(max-width:768px){
        .livre-hero{-webkit-flex-direction:column;flex-direction:column;}
        .livre-couv-wrap{width:100%;display:-webkit-flex;display:flex;-webkit-justify-content:center;justify-content:center;}
        .livre-infos{grid-template-columns:1fr;}
    }
    </style>

    <div class="livre-page">
    <div class="livre-wrap">

    <!-- Hero -->
    <div class="livre-hero">
        <div class="livre-couv-wrap">
        <div class="livre-couv">
            <?php if (!empty($book->cover_image)): ?>
            <img src="<?php echo htmlspecialchars($book->cover_image); ?>" alt="">
            <?php else: ?>
            <i class="fas fa-book livre-couv-ico"></i>
            <?php endif; ?>
        </div>
        </div>

        <div class="livre-meta">
        <?php if (!empty($book->category_id)): ?>
        <p class="livre-cat"><i class="fas fa-tag"></i> Categorie</p>
        <?php endif; ?>
        <h1 class="livre-titre"><?php echo htmlspecialchars($book->title); ?></h1>
        <p class="livre-auteur">par <strong style="color:rgba(255,255,255,.75);"><?php echo htmlspecialchars($book->author); ?></strong></p>

        <div class="livre-badges">
            <?php if (!empty($book->is_free)):  ?><span class="badge b-gratuit">Gratuit</span><?php endif; ?>
            <?php if (!empty($book->is_premium)):?><span class="badge b-premium">Premium</span><?php endif; ?>
            <?php if (!empty($book->is_new)):   ?><span class="badge b-nouveau">Nouveau</span><?php endif; ?>
        </div>

        <!-- Note moyenne -->
        <div class="etoiles-moy" id="moyenneWrap">
            <div class="etoiles-ico" id="etoilesMoy">
            <?php
            $avg = (float)$book->average_rating;
            for ($i=1;$i<=5;$i++) {
                if ($avg >= $i)       echo '<i class="fas fa-star etoile pleine"></i>';
                elseif ($avg >= $i-0.5) echo '<i class="fas fa-star-half-alt etoile demi"></i>';
                else                  echo '<i class="far fa-star etoile"></i>';
            }
            ?>
            </div>
            <span class="etoiles-txt"><strong id="avgNote"><?php echo number_format($avg,1); ?></strong>/5 (<span id="nbNotes"><?php echo (int)$book->rating_count; ?></span> avis)</span>
        </div>

        <!-- Noter -->
        <?php if ($connecte): ?>
        <div class="noter-wrap">
            <div class="noter-label">Votre note</div>
            <div class="noter-etoiles" id="noterEtoiles">
            <?php for ($i=1;$i<=5;$i++): ?>
            <i class="fas fa-star noter-etoile <?php echo $user_rating>=$i?'active':''; ?>"
                data-note="<?php echo $i; ?>"
                onmouseover="survolEtoile(<?php echo $i; ?>)"
                onmouseout="quitterEtoile()"
                onclick="voterNote(<?php echo $i; ?>, '<?php echo htmlspecialchars($book_id); ?>')">
            </i>
            <?php endfor; ?>
            </div>
            <div class="noter-msg" id="noterMsg">
            <?php echo $user_rating>0 ? 'Votre note : '.$user_rating.'/5' : 'Cliquez pour noter'; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Actions -->
        <div class="livre-actions">
            <a href="reader.php?id=<?php echo htmlspecialchars($book_id); ?>" class="btn-lire">
            <i class="fas fa-book-open"></i> Lire maintenant
            </a>
            <a href="download.php?id=<?php echo htmlspecialchars($book_id); ?>" class="btn-dl">
            <i class="fas fa-download"></i> Telecharger
            </a>
        </div>
        </div>
    </div>

    <!-- Description + Details -->
    <div class="livre-infos">
        <div class="desc-card">
        <h2>Description</h2>
        <p><?php echo !empty($book->description) ? nl2br(htmlspecialchars($book->description)) : 'Aucune description disponible pour ce livre.'; ?></p>
        </div>
        <div class="details-card">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1a1d2e;margin-bottom:.85rem;padding-bottom:.5rem;border-bottom:1px solid #f0ede8;">Informations</h2>
        <?php if (!empty($book->pages)):         ?><div class="detail-ligne"><span class="detail-cle">Pages</span><span class="detail-val"><?php echo $book->pages; ?></span></div><?php endif; ?>
        <?php if (!empty($book->language)):      ?><div class="detail-ligne"><span class="detail-cle">Langue</span><span class="detail-val"><?php echo strtoupper($book->language); ?></span></div><?php endif; ?>
        <?php if (!empty($book->publisher)):     ?><div class="detail-ligne"><span class="detail-cle">Editeur</span><span class="detail-val"><?php echo htmlspecialchars($book->publisher); ?></span></div><?php endif; ?>
        <?php if (!empty($book->publication_date)):?><div class="detail-ligne"><span class="detail-cle">Publication</span><span class="detail-val"><?php echo date('Y', strtotime($book->publication_date)); ?></span></div><?php endif; ?>
        <div class="detail-ligne"><span class="detail-cle">Telechargements</span><span class="detail-val"><?php echo number_format($book->download_count); ?></span></div>
        <div class="detail-ligne"><span class="detail-cle">Vues</span><span class="detail-val"><?php echo number_format($book->view_count); ?></span></div>
        <div class="detail-ligne"><span class="detail-cle">Format</span><span class="detail-val"><?php echo strtoupper($book->file_type ?: 'PDF'); ?></span></div>
        </div>
    </div>

    <!-- Section commentaires -->
    <div class="com-section">
        <div class="com-header">
        <div class="com-titre"><i class="fas fa-comments"></i> Commentaires</div>
        <span class="com-nb" id="comNb"><?php echo count($comments); ?> commentaire<?php echo count($comments)>1?'s':''; ?></span>
        </div>

        <?php if ($connecte): ?>
        <div class="com-form">
        <textarea class="com-textarea" id="comTexte" placeholder="Partagez votre avis sur ce livre..."
                    oninput="compterCom(this)" maxlength="1000"></textarea>
        <div class="com-form-bas">
            <span class="com-chars" id="comChars">0 / 1000</span>
            <button class="btn-com" id="btnCom"
                    onclick="ajouterCom('<?php echo htmlspecialchars($book_id); ?>')">
            <i class="fas fa-paper-plane"></i> Publier
            </button>
        </div>
        <div class="alerte-com" id="comAlerte"></div>
        </div>
        <?php else: ?>
        <div class="com-non-connecte">
        <i class="fas fa-lock" style="margin-right:.4rem;color:#b0b4c8;"></i>
        <a href="login.php">Connectez-vous</a> pour laisser un commentaire.
        </div>
        <?php endif; ?>

        <div class="com-liste" id="comListe">
        <?php if (empty($comments)): ?>
        <div class="com-vide" id="comVide">
            <i class="far fa-comment-dots"></i>
            Soyez le premier a commenter ce livre !
        </div>
        <?php else: ?>
        <?php foreach ($comments as $c): ?>
        <div class="com-item" id="com-<?php echo $c['id']; ?>">
            <div class="com-item-header">
            <div class="com-user">
                <div class="com-av">
                <?php if (!empty($c['avatar'])): ?>
                    <img src="<?php echo htmlspecialchars($c['avatar']); ?>" alt="">
                <?php else: ?>
                    <?php echo strtoupper(substr($c['first_name'],0,1)); ?>
                <?php endif; ?>
                </div>
                <div>
                <div class="com-user-nom"><?php echo htmlspecialchars($c['first_name'].' '.$c['last_name']); ?></div>
                <div class="com-date"><?php echo date('d/m/Y H:i', strtotime($c['created_at'])); ?></div>
                </div>
            </div>
            </div>
            <div class="com-content"><?php echo nl2br(htmlspecialchars($c['content'])); ?></div>
            <div class="com-actions">
            <button class="btn-like <?php echo $c['user_liked']?'liked':''; ?>"
                    id="like-btn-<?php echo $c['id']; ?>"
                    onclick="likerCom(<?php echo $c['id']; ?>)">
                <i class="<?php echo $c['user_liked']?'fas':'far'; ?> fa-heart"></i>
                <span id="like-count-<?php echo $c['id']; ?>"><?php echo (int)$c['likes_count']; ?></span>
            </button>
            <?php if ($connecte && (!empty($c['user_id']) && $user_id === $c['user_id'] || $est_admin)): ?>
            <button class="btn-del-com" onclick="supprimerCom(<?php echo $c['id']; ?>)">
                <i class="fas fa-trash"></i> Supprimer
            </button>
            <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>

    </div>
    </div>

    <?php include __DIR__ . '/views/footer.php'; ?>

    <script>
    var bookId = '<?php echo htmlspecialchars($book_id); ?>';
    var connecte = <?php echo $connecte ? 'true' : 'false'; ?>;

    /* ── NOTES ── */
    function survolEtoile(n) {
        var stars = document.querySelectorAll('.noter-etoile');
        for (var i=0;i<stars.length;i++) {
            stars[i].classList.toggle('survol', i < n);
        }
    }
    function quitterEtoile() {
        document.querySelectorAll('.noter-etoile').forEach(function(s){
            s.classList.remove('survol');
        });
    }
    function voterNote(note, bid) {
        var msgEl = document.getElementById('noterMsg');
        msgEl.textContent = 'Envoi...';
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'api/rating.php', true);
        xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
        xhr.onload = function() {
            try {
                var r = JSON.parse(xhr.responseText);
                if (r.success) {
                    // Mettre a jour etoiles actives
                    document.querySelectorAll('.noter-etoile').forEach(function(s,i){
                        s.classList.toggle('active', i < note);
                    });
                    msgEl.textContent = 'Note ' + note + '/5 enregistree !';
                    msgEl.style.color = '#4ade80';
                    // Mettre a jour moyenne affichee
                    document.getElementById('avgNote').textContent = r.average_rating;
                    document.getElementById('nbNotes').textContent = r.rating_count;
                    mettreAJourEtoilesMoy(r.average_rating);
                    setTimeout(function(){ msgEl.style.color=''; }, 3000);
                } else {
                    msgEl.textContent = r.message || 'Erreur';
                    msgEl.style.color = '#f87171';
                }
            } catch(e) { msgEl.textContent = 'Erreur'; }
        };
        xhr.send('book_id='+encodeURIComponent(bid)+'&rating='+note);
    }
    function mettreAJourEtoilesMoy(avg) {
        var wrap = document.getElementById('etoilesMoy');
        if (!wrap) return;
        var html = '';
        for (var i=1;i<=5;i++) {
            if (avg >= i)          html += '<i class="fas fa-star etoile pleine"></i>';
            else if (avg >= i-0.5) html += '<i class="fas fa-star-half-alt etoile demi"></i>';
            else                   html += '<i class="far fa-star etoile"></i>';
        }
        wrap.innerHTML = html;
    }

    /* ── COMMENTAIRES ── */
    function compterCom(el) {
        var n = el.value.length;
        var el2 = document.getElementById('comChars');
        if (el2) el2.textContent = n + ' / 1000';
    }
    function afficherAlerte(msg, type) {
        var el = document.getElementById('comAlerte');
        if (!el) return;
        el.textContent = msg;
        el.className = 'alerte-com ' + (type==='ok'?'al-ok':'al-err');
        el.style.display = 'block';
        setTimeout(function(){ el.style.display='none'; }, 4000);
    }
    function ajouterCom(bid) {
        var txt  = document.getElementById('comTexte').value;
        var btn  = document.getElementById('btnCom');
        if (!txt.trim()) { afficherAlerte('Ecrivez un commentaire avant de publier.','err'); return; }
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Envoi...';
        var xhr = new XMLHttpRequest();
        xhr.open('POST','api/comment.php',true);
        xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
        xhr.onload = function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Publier';
            try {
                var r = JSON.parse(xhr.responseText);
                if (r.success && r.comment) {
                    document.getElementById('comTexte').value = '';
                    document.getElementById('comChars').textContent = '0 / 1000';
                    afficherAlerte(r.message,'ok');
                    // Supprimer message "vide"
                    var vide = document.getElementById('comVide');
                    if (vide) vide.remove();
                    // Ajouter le commentaire en haut
                    var c = r.comment;
                    var init = (c.first_name||'?').substring(0,1).toUpperCase();
                    var av = c.avatar ? '<img src="'+c.avatar+'" alt="" style="width:100%;height:100%;object-fit:cover;">' : init;
                    var html = '<div class="com-item" id="com-'+c.id+'">'
                        +'<div class="com-item-header"><div class="com-user">'
                        +'<div class="com-av">'+av+'</div>'
                        +'<div><div class="com-user-nom">'+(c.first_name||'')+' '+(c.last_name||'')+'</div>'
                        +'<div class="com-date">A l\'instant</div></div></div></div>'
                        +'<div class="com-content">'+escHtml(c.content)+'</div>'
                        +'<div class="com-actions">'
                        +'<button class="btn-like" id="like-btn-'+c.id+'" onclick="likerCom('+c.id+')">'
                        +'<i class="far fa-heart"></i> <span id="like-count-'+c.id+'">0</span></button>'
                        +'<button class="btn-del-com" onclick="supprimerCom('+c.id+')">'
                        +'<i class="fas fa-trash"></i> Supprimer</button>'
                        +'</div></div>';
                    var liste = document.getElementById('comListe');
                    liste.insertAdjacentHTML('afterbegin', html);
                    // Mettre a jour compteur
                    var nb = document.querySelectorAll('.com-item').length;
                    document.getElementById('comNb').textContent = nb + ' commentaire' + (nb>1?'s':'');
                } else {
                    afficherAlerte(r.message||'Erreur','err');
                }
            } catch(e) { afficherAlerte('Erreur serveur','err'); }
        };
        xhr.send('action=add&book_id='+encodeURIComponent(bid)+'&content='+encodeURIComponent(txt));
    }
    function likerCom(cid) {
        if (!connecte) { window.location.href='login.php'; return; }
        var btn   = document.getElementById('like-btn-'+cid);
        var count = document.getElementById('like-count-'+cid);
        var xhr = new XMLHttpRequest();
        xhr.open('POST','api/like.php',true);
        xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
        xhr.onload = function() {
            try {
                var r = JSON.parse(xhr.responseText);
                if (r.success) {
                    count.textContent = r.likes_count;
                    if (r.liked) {
                        btn.classList.add('liked');
                        btn.querySelector('i').className = 'fas fa-heart';
                    } else {
                        btn.classList.remove('liked');
                        btn.querySelector('i').className = 'far fa-heart';
                    }
                }
            } catch(e) {}
        };
        xhr.send('comment_id='+cid);
    }
    function supprimerCom(cid) {
        if (!confirm('Supprimer ce commentaire ?')) return;
        var xhr = new XMLHttpRequest();
        xhr.open('POST','api/comment.php',true);
        xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
        xhr.onload = function() {
            try {
                var r = JSON.parse(xhr.responseText);
                if (r.success) {
                    var el = document.getElementById('com-'+cid);
                    if (el) el.remove();
                    var nb = document.querySelectorAll('.com-item').length;
                    document.getElementById('comNb').textContent = nb + ' commentaire' + (nb>1?'s':'');
                    if (nb===0) {
                        document.getElementById('comListe').innerHTML =
                            '<div class="com-vide" id="comVide"><i class="far fa-comment-dots"></i>Aucun commentaire.</div>';
                    }
                }
            } catch(e) {}
        };
        xhr.send('action=delete&comment_id='+cid);
    }
    function escHtml(t) {
        return t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
                .replace(/"/g,'&quot;').replace(/\n/g,'<br>');
    }
    </script>