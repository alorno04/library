    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE - Ajouter / Modifier un livre
     * Compatible PHP 5.5+ / WAMP
     */

    define('AKANATE_ACCESS', true);

    // Augmenter les limites PHP pour l'upload de fichiers volumineux
    @ini_set('upload_max_filesize', '50M');
    @ini_set('post_max_size', '55M');
    @ini_set('max_execution_time', '300');
    @ini_set('memory_limit', '128M');

    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/Book.php';

    // Securite : admin uniquement
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] ||
        !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header('Location: login.php');
        exit;
    }

    $database = new Database();
    $db = $database->getConnection();

    $mode    = 'ajouter'; // ajouter ou modifier
    $book_id = '';
    $msg     = ''; $msg_type = '';

    // Donnees du formulaire (vides par defaut)
    $f = array(
        'title'            => '',
        'author'           => '',
        'isbn'             => '',
        'publisher'        => '',
        'publication_date' => '',
        'language'         => 'fr',
        'pages'            => '',
        'description'      => '',
        'excerpt'          => '',
        'cover_image'      => '',
        'file_path'        => '',
        'file_type'        => 'pdf',
        'category_id'      => '',
        'block_type'       => 'educatif',
        'is_free'          => 1,
        'is_premium'       => 0,
        'price'            => '0.00',
        'is_featured'      => 0,
        'is_new'           => 1,
        'is_active'        => 1,
    );

    // Categories
    $categories = array();
    try {
        $q = $db->prepare("SELECT * FROM categories WHERE is_active=1 ORDER BY parent_id IS NULL DESC, sort_order ASC");
        $q->execute();
        $categories = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    // Mode modification : charger les donnees existantes
    if (isset($_GET['edit']) && !empty($_GET['edit'])) {
        $mode    = 'modifier';
        $book_id = $_GET['edit'];
        try {
            $q = $db->prepare("SELECT * FROM books WHERE id=:id LIMIT 1");
            $q->execute(array(':id' => $book_id));
            $b = $q->fetch(PDO::FETCH_ASSOC);
            if ($b) {
                foreach ($f as $k => $v) {
                    if (isset($b[$k])) $f[$k] = $b[$k];
                }
            } else {
                header('Location: dashboard_admin.php?tab=livres');
                exit;
            }
        } catch (Exception $e) {}
    }

    // Traitement formulaire
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Debug : verifier que $_POST est bien recu
        if (empty($_POST)) {
            $msg = 'ERREUR TECHNIQUE : Les donnees du formulaire sont vides. '
                . 'Verifiez que post_max_size dans php.ini est suffisant (actuellement : '
                . ini_get('post_max_size') . '). '
                . 'Ajoutez le fichier .htaccess fourni a la racine du projet.';
            $msg_type = 'erreur';
        } else {

        // Lire chaque champ individuellement - plus robuste sur PHP 5.5
        $f['title']            = isset($_POST['title'])            ? trim($_POST['title'])            : '';
        $f['author']           = isset($_POST['author'])           ? trim($_POST['author'])           : '';
        $f['isbn']             = isset($_POST['isbn'])             ? trim($_POST['isbn'])             : '';
        $f['publisher']        = isset($_POST['publisher'])        ? trim($_POST['publisher'])        : '';
        $f['publication_date'] = isset($_POST['publication_date']) ? trim($_POST['publication_date']) : '';
        $f['language']         = isset($_POST['language'])         ? trim($_POST['language'])         : 'fr';
        $f['pages']            = isset($_POST['pages'])            ? trim($_POST['pages'])            : '';
        $f['description']      = isset($_POST['description'])      ? trim($_POST['description'])      : '';
        $f['excerpt']          = isset($_POST['excerpt'])          ? trim($_POST['excerpt'])          : '';
        $f['cover_image']      = isset($_POST['cover_image'])      ? trim($_POST['cover_image'])      : '';
        $f['file_path']        = isset($_POST['file_path'])        ? trim($_POST['file_path'])        : '';
        $f['file_type']        = isset($_POST['file_type'])        ? trim($_POST['file_type'])        : 'pdf';
        $f['category_id']      = isset($_POST['category_id'])      ? trim($_POST['category_id'])      : '';
        $f['block_type']       = isset($_POST['block_type'])       ? trim($_POST['block_type'])       : 'educatif';
        $f['price']            = isset($_POST['price'])            ? trim($_POST['price'])            : '0.00';

        // Si block_type est vide, mettre la valeur par defaut
        if (empty($f['block_type'])) { $f['block_type'] = 'educatif'; }

        // Cases a cocher
        $f['is_free']     = isset($_POST['is_free'])     ? 1 : 0;
        $f['is_premium']  = isset($_POST['is_premium'])  ? 1 : 0;
        $f['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
        $f['is_new']      = isset($_POST['is_new'])      ? 1 : 0;
        $f['is_active']   = isset($_POST['is_active'])   ? 1 : 0;

        // Upload couverture
        if (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
            $allowed_img = array('image/jpeg','image/png','image/webp','image/gif');
            $finfo = $_FILES['cover_file'];
            $ext   = strtolower(pathinfo($finfo['name'], PATHINFO_EXTENSION));
            $exts  = array('jpg','jpeg','png','webp','gif');
            if (in_array($finfo['type'], $allowed_img) && in_array($ext, $exts)) {
                $dest_dir = 'uploads/covers/';
                if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);
                $fname = uniqid('cover_', true) . '.' . $ext;
                if (move_uploaded_file($finfo['tmp_name'], $dest_dir . $fname)) {
                    $f['cover_image'] = $dest_dir . $fname;
                }
            }
        }

        // Upload fichier livre
        if (isset($_FILES['book_file']) && $_FILES['book_file']['error'] === UPLOAD_ERR_OK) {
            $allowed_book = array('application/pdf','application/epub+zip');
            $finfo = $_FILES['book_file'];
            $ext   = strtolower(pathinfo($finfo['name'], PATHINFO_EXTENSION));
            $exts  = array('pdf','epub','mobi');
            if (in_array($ext, $exts)) {
                $dest_dir = 'uploads/livres/';
                if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);
                $fname = uniqid('livre_', true) . '.' . $ext;
                if (move_uploaded_file($finfo['tmp_name'], $dest_dir . $fname)) {
                    $f['file_path'] = $dest_dir . $fname;
                    $f['file_type'] = $ext;
                }
            }
        }

        // Validation
        $errors = array();
        if (empty(trim($f['title'])))      $errors[] = 'Le titre est obligatoire';
        if (empty(trim($f['author'])))     $errors[] = "L'auteur est obligatoire";
        if (empty(trim($f['block_type']))) $errors[] = 'Le type de bloc est obligatoire';

        if (empty($errors)) {
            try {
                if ($mode === 'ajouter') {
                    // Generer UUID
                    $new_id = generate_uuid();
                    // Generer slug
                    $slug_base = preg_replace('/[^a-z0-9]+/','-',strtolower(iconv('UTF-8','ASCII//TRANSLIT',$f['title'])));
                    $slug_base = trim($slug_base,'-');
                    $slug = $slug_base; $cnt = 1;
                    while (true) {
                        $qs = $db->prepare("SELECT id FROM books WHERE slug=:s LIMIT 1");
                        $qs->execute(array(':s' => $slug));
                        if (!$qs->fetch()) break;
                        $slug = $slug_base . '-' . $cnt++;
                    }
                    $q = $db->prepare("INSERT INTO books
                        (id,title,slug,author,isbn,publisher,publication_date,language,pages,
                        description,excerpt,cover_image,file_path,file_type,category_id,
                        block_type,is_free,is_premium,price,is_featured,is_new,is_active,
                        download_count,view_count,average_rating,rating_count,created_at)
                        VALUES
                        (:id,:title,:slug,:author,:isbn,:publisher,:publication_date,:language,:pages,
                        :description,:excerpt,:cover_image,:file_path,:file_type,:category_id,
                        :block_type,:is_free,:is_premium,:price,:is_featured,:is_new,:is_active,
                        0,0,0,0,NOW())");
                    $q->execute(array(
                        ':id'               => $new_id,
                        ':title'            => $f['title'],
                        ':slug'             => $slug,
                        ':author'           => $f['author'],
                        ':isbn'             => $f['isbn'] ?: null,
                        ':publisher'        => $f['publisher'],
                        ':publication_date' => $f['publication_date'] ?: null,
                        ':language'         => $f['language'],
                        ':pages'            => $f['pages'] ? (int)$f['pages'] : null,
                        ':description'      => $f['description'],
                        ':excerpt'          => $f['excerpt'],
                        ':cover_image'      => $f['cover_image'],
                        ':file_path'        => $f['file_path'],
                        ':file_type'        => $f['file_type'],
                        ':category_id'      => $f['category_id'] ? (int)$f['category_id'] : null,
                        ':block_type'       => $f['block_type'],
                        ':is_free'          => $f['is_free'],
                        ':is_premium'       => $f['is_premium'],
                        ':price'            => (float)$f['price'],
                        ':is_featured'      => $f['is_featured'],
                        ':is_new'           => $f['is_new'],
                        ':is_active'        => $f['is_active'],
                    ));
                    header('Location: dashboard_admin.php?tab=livres&msg=' . urlencode('Livre ajoute avec succes !') . '&type=succes');
                    exit;
                } else {
                    // Mise a jour
                    $q = $db->prepare("UPDATE books SET
                        title=:title, author=:author, isbn=:isbn, publisher=:publisher,
                        publication_date=:publication_date, language=:language, pages=:pages,
                        description=:description, excerpt=:excerpt,
                        cover_image=:cover_image, file_path=:file_path, file_type=:file_type,
                        category_id=:category_id, block_type=:block_type,
                        is_free=:is_free, is_premium=:is_premium, price=:price,
                        is_featured=:is_featured, is_new=:is_new, is_active=:is_active,
                        updated_at=NOW()
                        WHERE id=:id");
                    $q->execute(array(
                        ':title'            => $f['title'],
                        ':author'           => $f['author'],
                        ':isbn'             => $f['isbn'] ?: null,
                        ':publisher'        => $f['publisher'],
                        ':publication_date' => $f['publication_date'] ?: null,
                        ':language'         => $f['language'],
                        ':pages'            => $f['pages'] ? (int)$f['pages'] : null,
                        ':description'      => $f['description'],
                        ':excerpt'          => $f['excerpt'],
                        ':cover_image'      => $f['cover_image'],
                        ':file_path'        => $f['file_path'],
                        ':file_type'        => $f['file_type'],
                        ':category_id'      => $f['category_id'] ? (int)$f['category_id'] : null,
                        ':block_type'       => $f['block_type'],
                        ':is_free'          => $f['is_free'],
                        ':is_premium'       => $f['is_premium'],
                        ':price'            => (float)$f['price'],
                        ':is_featured'      => $f['is_featured'],
                        ':is_new'           => $f['is_new'],
                        ':is_active'        => $f['is_active'],
                        ':id'               => $book_id,
                    ));
                    header('Location: dashboard_admin.php?tab=livres&msg=' . urlencode('Livre modifie avec succes !') . '&type=succes');
                    exit;
                }
            } catch (Exception $e) {
                $msg = 'Erreur : ' . $e->getMessage();
                $msg_type = 'erreur';
            }
        } else {
            $msg = implode(' / ', $errors);
            $msg_type = 'erreur';
        }
        } // fin else (POST non vide)
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $mode==='ajouter'?'Ajouter':'Modifier'; ?> un livre - Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html{font-size:15px;-webkit-font-smoothing:antialiased}
    body{font-family:'Jost',system-ui,sans-serif;background:#f0f0f5;color:#1a1d2e;display:-webkit-flex;display:flex;min-height:100vh}
    a{text-decoration:none;color:inherit}
    button{font-family:'Jost',sans-serif;border:none;background:none;cursor:pointer}

    /* Sidebar (meme que dashboard) */
    .sidebar{width:240px;-webkit-flex-shrink:0;flex-shrink:0;background:#1a1d2e;min-height:100vh;display:-webkit-flex;display:flex;-webkit-flex-direction:column;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:100;overflow-y:auto}
    .sb-logo{padding:1.6rem 1.4rem 1.2rem;border-bottom:1px solid rgba(255,255,255,.07)}
    .sb-logo-inner{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.7rem}
    .sb-logo-sq{width:34px;height:34px;background:#b83232;border-radius:8px;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;font-size:.9rem;color:#fff}
    .sb-logo-txt{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:600;color:#fff}
    .sb-logo-sub{font-size:.55rem;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.3);font-family:'Jost',sans-serif;display:block;margin-top:1px}
    .sb-section{padding:.9rem .9rem .3rem;font-size:.6rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.22)}
    .sb-link{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.75rem;padding:.7rem 1.2rem;margin:0 .5rem .1rem;border-radius:8px;font-size:.83rem;color:rgba(255,255,255,.55);transition:background .15s,color .15s}
    .sb-link i{width:16px;text-align:center;font-size:.8rem}
    .sb-link:hover{background:rgba(255,255,255,.06);color:rgba(255,255,255,.85)}
    .sb-link.actif{background:rgba(184,50,50,.25);color:#fff;font-weight:600}
    .sb-link.actif i{color:#b83232}
    .sb-bas{margin-top:auto;padding:1rem;border-top:1px solid rgba(255,255,255,.07)}
    .sb-deconn{display:block;text-align:center;margin:.5rem;padding:.55rem;background:rgba(184,50,50,.2);color:rgba(255,255,255,.6);border-radius:7px;font-size:.78rem;transition:background .15s,color .15s}
    .sb-deconn:hover{background:rgba(184,50,50,.45);color:#fff}

    /* Contenu */
    .contenu{margin-left:240px;-webkit-flex:1;flex:1}
    .topbar{background:#fff;padding:.85rem 2rem;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:space-between;justify-content:space-between;border-bottom:1px solid #e8e5e0;position:sticky;top:0;z-index:50}
    .topbar-titre{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.4rem;font-weight:600;color:#1a1d2e}
    .btn-retour{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem;padding:.55rem 1rem;background:#f0f0f5;color:#7b8099;border-radius:7px;font-size:.82rem;transition:background .15s,color .15s}
    .btn-retour:hover{background:#e0ddd8;color:#1a1d2e}
    .page-wrap{padding:2rem;max-width:1000px}

    /* Alertes */
    .alerte{padding:.82rem 1rem;border-radius:8px;margin-bottom:1.5rem;font-size:.83rem;display:-webkit-flex;display:flex;-webkit-align-items:flex-start;align-items:flex-start;gap:.6rem}
    .al-succes{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
    .al-erreur{background:#fef2f2;color:#b83232;border:1px solid #fecaca}

    /* Formulaire */
    .form-card{background:#fff;border-radius:12px;border:1px solid #e8e5e0;overflow:hidden;margin-bottom:1.5rem}
    .form-card-header{padding:1.1rem 1.4rem;border-bottom:1px solid #f0ede8;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.55rem;font-family:'Cormorant Garamond',Georgia,serif;font-size:1.1rem;font-weight:600;color:#1a1d2e}
    .form-card-header i{color:#b83232;font-size:.9rem}
    .form-card-body{padding:1.4rem}

    .grille-2{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
    .grille-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem}
    .grp{margin-bottom:1rem}
    .grp:last-child{margin-bottom:0}
    .lbl{display:block;font-size:.78rem;font-weight:600;letter-spacing:.04em;color:#2c3050;margin-bottom:.38rem}
    .lbl .req{color:#b83232}
    .champ{width:100%;padding:.76rem .9rem;background:#faf8f5;border:1.5px solid #e0ddd8;border-radius:8px;font-family:'Jost',sans-serif;font-size:.87rem;color:#1a1d2e;outline:none;-webkit-appearance:none;appearance:none;transition:border-color .15s,background .15s}
    .champ:focus{border-color:#b83232;background:#fff;box-shadow:0 0 0 3px rgba(184,50,50,.08)}
    textarea.champ{resize:vertical;min-height:100px;line-height:1.6}
    select.champ{cursor:pointer}

    /* Checkboxes */
    .checks-grille{display:-webkit-flex;display:flex;gap:1.2rem;-webkit-flex-wrap:wrap;flex-wrap:wrap;padding:.5rem 0}
    .check-item{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.5rem;cursor:pointer}
    .check-item input{width:16px;height:16px;cursor:pointer;accent-color:#b83232}
    .check-item span{font-size:.83rem;color:#2c3050}

    /* Upload zone */
    .upload-zone{border:2px dashed #e0ddd8;border-radius:8px;padding:1.5rem;text-align:center;background:#faf8f5;transition:border-color .15s,background .15s;cursor:pointer;position:relative}
    .upload-zone:hover{border-color:#b83232;background:#fff}
    .upload-zone input[type="file"]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
    .upload-ico{font-size:1.8rem;color:#b0b4c8;margin-bottom:.5rem}
    .upload-txt{font-size:.82rem;color:#7b8099}
    .upload-sous{font-size:.72rem;color:#b0b4c8;margin-top:.25rem}
    .upload-apercu{margin-top:.75rem}
    .upload-apercu img{max-height:120px;border-radius:6px;border:1px solid #e0ddd8}
    .upload-nom{font-size:.75rem;color:#7b8099;margin-top:.35rem}

    /* Preview couverture */
    .couv-preview{width:120px;height:170px;border-radius:10px;border:2px solid #e0ddd8;overflow:hidden;background:#1a1d2e;display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;-webkit-justify-content:center;justify-content:center;-webkit-flex-shrink:0;flex-shrink:0}
    .couv-preview img{width:100%;height:100%;object-fit:cover}
    .couv-placeholder{color:rgba(255,255,255,.3);font-size:2rem}

    /* Boutons submit */
    .submit-bar{display:-webkit-flex;display:flex;gap:.85rem;-webkit-align-items:center;align-items:center;-webkit-flex-wrap:wrap;flex-wrap:wrap}
    .btn-submit{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;gap:.55rem;padding:.85rem 2rem;background:#b83232;color:#fff;border:none;border-radius:8px;font-family:'Jost',sans-serif;font-size:.9rem;font-weight:600;cursor:pointer;transition:background .15s,-webkit-transform .15s;transition:background .15s,transform .15s}
    .btn-submit:hover{background:#d43c3c;-webkit-transform:translateY(-1px);transform:translateY(-1px)}
    .btn-annuler{padding:.85rem 1.5rem;background:#f0f0f5;color:#7b8099;border:1.5px solid #e0ddd8;border-radius:8px;font-family:'Jost',sans-serif;font-size:.87rem;font-weight:500;transition:background .15s,color .15s}
    .btn-annuler:hover{background:#e0ddd8;color:#1a1d2e}

    @media(max-width:700px){.grille-2,.grille-3{grid-template-columns:1fr}}
    </style>
    </head>
    <body>

    <!-- SIDEBAR -->
    <aside class="sidebar">
    <div class="sb-logo">
        <div class="sb-logo-inner">
        <div class="sb-logo-sq"><i class="fas fa-book-open"></i></div>
        <div>
            <div class="sb-logo-txt">Bibliotheque</div>
            <span class="sb-logo-sub">Administration</span>
        </div>
        </div>
    </div>
    <div class="sb-section">Catalogue</div>
    <a href="dashboard_admin.php?tab=livres" class="sb-link"><i class="fas fa-book"></i> Livres</a>
    <a href="admin_ajouter_livre.php" class="sb-link actif"><i class="fas fa-plus-circle"></i> Ajouter un livre</a>
    <div class="sb-section">Navigation</div>
    <a href="dashboard_admin.php" class="sb-link"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a>
    <a href="index.php" class="sb-link" target="_blank"><i class="fas fa-globe"></i> Voir le site</a>
    <div class="sb-bas">
        <a href="logout.php" class="sb-deconn"><i class="fas fa-sign-out-alt"></i> Deconnexion</a>
    </div>
    </aside>

    <!-- CONTENU -->
    <div class="contenu">
    <div class="topbar">
        <div class="topbar-titre">
        <?php echo $mode==='ajouter'?'Ajouter un nouveau livre':'Modifier le livre'; ?>
        </div>
        <a href="dashboard_admin.php?tab=livres" class="btn-retour"><i class="fas fa-arrow-left"></i> Retour aux livres</a>
    </div>

    <div class="page-wrap">
    <?php if ($msg): ?>
    <div class="alerte al-<?php echo $msg_type; ?>">
        <i class="fas fa-<?php echo $msg_type==='succes'?'check-circle':'exclamation-circle'; ?>"></i>
        <span><?php echo htmlspecialchars($msg); ?></span>
    </div>
    <?php endif; ?>

    <form method="POST" id="frm">

        <!-- Informations principales -->
        <div class="form-card">
        <div class="form-card-header"><i class="fas fa-info-circle"></i> Informations principales</div>
        <div class="form-card-body">
            <div class="grp">
            <label class="lbl">Titre <span class="req">*</span></label>
            <input type="text" name="title" class="champ" value="<?php echo htmlspecialchars($f['title']); ?>" placeholder="Titre du livre" required>
            </div>
            <div class="grille-2">
            <div class="grp">
                <label class="lbl">Auteur <span class="req">*</span></label>
                <input type="text" name="author" class="champ" value="<?php echo htmlspecialchars($f['author']); ?>" placeholder="Nom de l'auteur" required>
            </div>
            <div class="grp">
                <label class="lbl">ISBN</label>
                <input type="text" name="isbn" class="champ" value="<?php echo htmlspecialchars($f['isbn']); ?>" placeholder="978-x-xxx-xxxxx-x">
            </div>
            </div>
            <div class="grille-3">
            <div class="grp">
                <label class="lbl">Editeur</label>
                <input type="text" name="publisher" class="champ" value="<?php echo htmlspecialchars($f['publisher']); ?>" placeholder="Maison d'edition">
            </div>
            <div class="grp">
                <label class="lbl">Date de publication</label>
                <input type="date" name="publication_date" class="champ" value="<?php echo htmlspecialchars($f['publication_date']); ?>">
            </div>
            <div class="grp">
                <label class="lbl">Nombre de pages</label>
                <input type="number" name="pages" class="champ" value="<?php echo htmlspecialchars($f['pages']); ?>" placeholder="Ex: 280" min="1">
            </div>
            </div>
            <div class="grp">
            <label class="lbl">Description</label>
            <textarea name="description" class="champ" rows="4" placeholder="Description complete du livre..."><?php echo htmlspecialchars($f['description']); ?></textarea>
            </div>
            <div class="grp">
            <label class="lbl">Extrait / Resume court</label>
            <textarea name="excerpt" class="champ" rows="2" placeholder="Courte accroche pour la page d'accueil..."><?php echo htmlspecialchars($f['excerpt']); ?></textarea>
            </div>
        </div>
        </div>

        <!-- Classification -->
        <div class="form-card">
        <div class="form-card-header"><i class="fas fa-tags"></i> Classification</div>
        <div class="form-card-body">
            <div class="grille-3">
            <div class="grp">
                <label class="lbl">Categorie</label>
                <select name="category_id" class="champ">
                <option value="">-- Aucune --</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo (string)$f['category_id']===(string)$cat['id']?'selected':''; ?>>
                    <?php echo $cat['parent_id']?'-- ':''; ?><?php echo htmlspecialchars($cat['name']); ?>
                </option>
                <?php endforeach; ?>
                </select>
            </div>
            <div class="grp">
                <label class="lbl">Bloc <span class="req">*</span></label>
                <select name="block_type" class="champ" required>
                <option value="educatif" <?php echo $f['block_type']==='educatif'?'selected':''; ?>>Educatif</option>
                <option value="culture"  <?php echo $f['block_type']==='culture' ?'selected':''; ?>>Culture</option>
                <option value="infos"    <?php echo $f['block_type']==='infos'   ?'selected':''; ?>>Infos</option>
                </select>
            </div>
            <div class="grp">
                <label class="lbl">Langue</label>
                <select name="language" class="champ">
                <option value="fr" <?php echo $f['language']==='fr'?'selected':''; ?>>Francais</option>
                <option value="en" <?php echo $f['language']==='en'?'selected':''; ?>>Anglais</option>
                <option value="ar" <?php echo $f['language']==='ar'?'selected':''; ?>>Arabe</option>
                <option value="es" <?php echo $f['language']==='es'?'selected':''; ?>>Espagnol</option>
                <option value="pt" <?php echo $f['language']==='pt'?'selected':''; ?>>Portugais</option>
                </select>
            </div>
            </div>
            <div class="grp">
            <label class="lbl">Options de visibilite</label>
            <div class="checks-grille">
                <label class="check-item"><input type="checkbox" name="is_active"   <?php echo $f['is_active']  ?'checked':''; ?>><span>Actif (visible)</span></label>
                <label class="check-item"><input type="checkbox" name="is_free"     <?php echo $f['is_free']    ?'checked':''; ?>><span>Gratuit</span></label>
                <label class="check-item"><input type="checkbox" name="is_premium"  <?php echo $f['is_premium'] ?'checked':''; ?>><span>Premium</span></label>
                <label class="check-item"><input type="checkbox" name="is_featured" <?php echo $f['is_featured']?'checked':''; ?>><span>En vedette (accueil)</span></label>
                <label class="check-item"><input type="checkbox" name="is_new"      <?php echo $f['is_new']     ?'checked':''; ?>><span>Badge "Nouveau"</span></label>
            </div>
            </div>
            <div class="grp" id="prix-grp" style="<?php echo $f['is_free']?'display:none':''; ?>">
            <label class="lbl">Prix (si non gratuit)</label>
            <input type="number" name="price" class="champ" value="<?php echo htmlspecialchars($f['price']); ?>" step="0.01" min="0" style="max-width:180px;" placeholder="0.00">
            </div>
        </div>
        </div>

        <!-- Fichiers -->
        <div class="form-card">
        <div class="form-card-header"><i class="fas fa-file-upload"></i> Fichiers</div>
        <div class="form-card-body">
            <div class="grille-2">

            <!-- Couverture -->
            <div class="grp">
                <label class="lbl">Image de couverture</label>
                <div style="display:-webkit-flex;display:flex;gap:1rem;-webkit-align-items:flex-start;align-items:flex-start;">
                <div class="couv-preview" id="couvPreview">
                    <?php if (!empty($f['cover_image'])): ?>
                    <img src="<?php echo htmlspecialchars($f['cover_image']); ?>" alt="" id="couvImg">
                    <?php else: ?>
                    <i class="fas fa-image couv-placeholder" id="couvIco"></i>
                    <?php endif; ?>
                </div>
                <div style="-webkit-flex:1;flex:1">
                    <div class="upload-zone">
                    <input type="file" name="cover_file" accept="image/*" onchange="previewCouv(this)">
                    <div class="upload-ico"><i class="fas fa-cloud-upload-alt"></i></div>
                    <div class="upload-txt">Cliquer pour choisir une image</div>
                    <div class="upload-sous">JPG, PNG, WEBP - max 5 Mo</div>
                    </div>
                    <div class="grp" style="margin-top:.75rem">
                    <label class="lbl">Ou saisir l'URL de la couverture</label>
                    <input type="text" name="cover_image" id="couvUrl" class="champ" value="<?php echo htmlspecialchars($f['cover_image']); ?>" placeholder="https://... ou uploads/covers/...">
                    </div>
                </div>
                </div>
            </div>

            <!-- Fichier livre -->
            <div class="grp">
                <label class="lbl">Fichier du livre (PDF / EPUB)</label>
                <div class="upload-zone" style="margin-bottom:.75rem">
                <input type="file" name="book_file" accept=".pdf,.epub,.mobi" onchange="showNom(this,'nomFichier')">
                <div class="upload-ico"><i class="fas fa-file-pdf"></i></div>
                <div class="upload-txt">Cliquer pour choisir un fichier</div>
                <div class="upload-sous">PDF, EPUB, MOBI</div>
                <div id="nomFichier" class="upload-nom"></div>
                </div>
                <?php if (!empty($f['file_path'])): ?>
                <div style="font-size:.77rem;color:#7b8099;margin-bottom:.5rem;">
                <i class="fas fa-file"></i> Fichier actuel : <strong><?php echo htmlspecialchars($f['file_path']); ?></strong>
                </div>
                <?php endif; ?>
                <label class="lbl">Ou saisir le chemin du fichier</label>
                <input type="text" name="file_path" class="champ" value="<?php echo htmlspecialchars($f['file_path']); ?>" placeholder="uploads/livres/mon-livre.pdf">
            </div>

            </div>
        </div>
        </div>

        <!-- Boutons -->
        <div class="submit-bar">
        <button type="submit" class="btn-submit">
            <i class="fas fa-<?php echo $mode==='ajouter'?'plus-circle':'save'; ?>"></i>
            <?php echo $mode==='ajouter'?'Ajouter le livre':'Enregistrer les modifications'; ?>
        </button>
        <a href="dashboard_admin.php?tab=livres" class="btn-annuler">Annuler</a>
        <?php if ($mode==='modifier' && !empty($book_id)): ?>
        <a href="reader.php?id=<?php echo urlencode($book_id); ?>" target="_blank" class="btn-annuler" style="margin-left:auto;">
            <i class="fas fa-eye"></i> Voir le livre
        </a>
        <?php endif; ?>
        </div>

    </form>
    </div>
    </div>

    <script>
    // Preview couverture
    function previewCouv(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var preview = document.getElementById('couvPreview');
                var ico = document.getElementById('couvIco');
                var img = document.getElementById('couvImg');
                if (!img) {
                    img = document.createElement('img');
                    img.id = 'couvImg';
                    img.style.width = '100%';
                    img.style.height = '100%';
                    img.style.objectFit = 'cover';
                    preview.appendChild(img);
                    if (ico) ico.style.display = 'none';
                }
                img.src = e.target.result;
                img.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Afficher nom fichier
    function showNom(input, id) {
        var el = document.getElementById(id);
        if (el && input.files && input.files[0]) {
            el.textContent = input.files[0].name;
        }
    }

    // Afficher/masquer prix selon case gratuit
    var cbGratuit = document.querySelector('input[name="is_free"]');
    var prixGrp   = document.getElementById('prix-grp');
    if (cbGratuit && prixGrp) {
        cbGratuit.addEventListener('change', function() {
            prixGrp.style.display = this.checked ? 'none' : '';
        });
    }

    // Ajouter enctype multipart seulement si un fichier est selectionne
    var fileInputs = document.querySelectorAll('input[type="file"]');
    for (var i = 0; i < fileInputs.length; i++) {
        fileInputs[i].addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                document.getElementById('frm').enctype = 'multipart/form-data';
                document.getElementById('frm').encoding = 'multipart/form-data';
            }
        });
    }
    </script>
    </body>
    </html>