    <?php
    /**
     * AKANATE - Installateur de base de donnees
     * Compatible PHP 5.5+ / WAMP / XAMPP
     */

    define('INSTALL_MODE', true);
    session_start();

    $step    = isset($_GET['step'])  ? (int)$_GET['step']  : 1;
    $error   = '';

    // Traitement formulaire etape 2
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
        $host    = isset($_POST['host'])     ? trim($_POST['host'])    : 'localhost';
        $port    = isset($_POST['port'])     ? trim($_POST['port'])    : '3306';
        $user    = isset($_POST['db_user'])  ? trim($_POST['db_user']) : 'root';
        $pass    = isset($_POST['db_pass'])  ? $_POST['db_pass']       : '';
        $dbname  = isset($_POST['db_name'])  ? trim($_POST['db_name']) : 'akanate_library';
        $admpwd  = isset($_POST['admin_password'])  ? $_POST['admin_password']  : '';
        $admpwd2 = isset($_POST['admin_password2']) ? $_POST['admin_password2'] : '';
        $admemail = isset($_POST['admin_email'])    ? trim($_POST['admin_email'])    : 'admin@akanate.com';
        $admuser  = isset($_POST['admin_username']) ? trim($_POST['admin_username']) : 'admin';

        if (empty($host) || empty($user) || empty($dbname)) {
            $error = 'Veuillez remplir tous les champs obligatoires.';
        } elseif (strlen($admpwd) < 8) {
            $error = 'Le mot de passe admin doit faire au moins 8 caracteres.';
        } elseif ($admpwd !== $admpwd2) {
            $error = 'Les deux mots de passe ne correspondent pas.';
        } else {
            try {
                $dsn = 'mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4';
                $pdo = new PDO($dsn, $user, $pass, array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ));

                $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $dbname . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $pdo->exec('USE `' . $dbname . '`');

                // Creation des tables
                $tables = array(
    "CREATE TABLE IF NOT EXISTS users (
        id VARCHAR(36) NOT NULL,
        username VARCHAR(50) NOT NULL,
        email VARCHAR(191) NOT NULL,
        password VARCHAR(255) NOT NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        role ENUM('user','admin','moderator') DEFAULT 'user',
        is_active TINYINT(1) DEFAULT 1,
        email_verified TINYINT(1) DEFAULT 0,
        last_login DATETIME NULL,
        login_attempts INT DEFAULT 0,
        locked_until DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_username (username),
        UNIQUE KEY uq_email (email),
        INDEX idx_role (role),
        INDEX idx_is_active (is_active)
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS user_preferences (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        theme ENUM('light','dark','auto') DEFAULT 'light',
        language VARCHAR(5) DEFAULT 'fr',
        notifications_enabled TINYINT(1) DEFAULT 1,
        email_notifications TINYINT(1) DEFAULT 1,
        reading_font VARCHAR(50) DEFAULT 'Inter',
        reading_font_size INT DEFAULT 16,
        auto_save_progress TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_user_pref (user_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(100) NOT NULL,
        description TEXT NULL,
        icon VARCHAR(50) NULL,
        color VARCHAR(7) NULL,
        parent_id INT NULL,
        sort_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_slug (slug),
        INDEX idx_parent (parent_id),
        FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS books (
        id VARCHAR(36) NOT NULL,
        title VARCHAR(191) NOT NULL,
        slug VARCHAR(191) NOT NULL,
        author VARCHAR(191) NOT NULL,
        isbn VARCHAR(20) NULL,
        publisher VARCHAR(191) NULL,
        publication_date DATE NULL,
        language VARCHAR(10) DEFAULT 'fr',
        pages INT NULL,
        description TEXT NULL,
        excerpt TEXT NULL,
        cover_image VARCHAR(255) NULL,
        file_path VARCHAR(255) NULL,
        file_size BIGINT NULL,
        file_type VARCHAR(10) NULL,
        category_id INT NULL,
        block_type ENUM('educatif','culture','infos') NOT NULL,
        is_free TINYINT(1) DEFAULT 0,
        price DECIMAL(10,2) DEFAULT 0.00,
        download_count INT DEFAULT 0,
        view_count INT DEFAULT 0,
        average_rating DECIMAL(3,2) DEFAULT 0.00,
        rating_count INT DEFAULT 0,
        is_featured TINYINT(1) DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        tags TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_slug (slug),
        INDEX idx_author (author),
        INDEX idx_category (category_id),
        INDEX idx_block (block_type),
        INDEX idx_active (is_active),
        INDEX idx_featured (is_featured),
        FULLTEXT idx_search (title, author, description),
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        book_id VARCHAR(36) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_fav (user_id, book_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS ratings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        book_id VARCHAR(36) NOT NULL,
        rating INT NOT NULL,
        review TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_rating (user_id, book_id),
        INDEX idx_book (book_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS reading_progress (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        book_id VARCHAR(36) NOT NULL,
        current_page INT DEFAULT 0,
        total_pages INT NULL,
        progress_percentage DECIMAL(5,2) DEFAULT 0.00,
        reading_time_minutes INT DEFAULT 0,
        is_completed TINYINT(1) DEFAULT 0,
        completed_at DATETIME NULL,
        last_read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_progress (user_id, book_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS downloads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        book_id VARCHAR(36) NOT NULL,
        download_token VARCHAR(191) NULL,
        ip_address VARCHAR(45) NULL,
        is_paid TINYINT(1) DEFAULT 0,
        payment_amount DECIMAL(10,2) DEFAULT 0.00,
        expires_at DATETIME NULL,
        downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_token (download_token),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS reading_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        book_id VARCHAR(36) NOT NULL,
        session_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        session_end TIMESTAMP NULL,
        duration_minutes INT NULL,
        pages_read INT DEFAULT 0,
        device_type VARCHAR(50) NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        book_id VARCHAR(36) NOT NULL,
        parent_id INT NULL,
        content TEXT NOT NULL,
        is_approved TINYINT(1) DEFAULT 0,
        likes_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
        FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        title VARCHAR(191) NOT NULL,
        message TEXT NOT NULL,
        type ENUM('info','success','warning','error') DEFAULT 'info',
        is_read TINYINT(1) DEFAULT 0,
        data TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        read_at TIMESTAMP NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS user_activities (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(36) NOT NULL,
        activity_type VARCHAR(50) NOT NULL,
        description TEXT NULL,
        entity_type VARCHAR(50) NULL,
        entity_id VARCHAR(36) NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL,
        setting_value TEXT NULL,
        setting_type ENUM('string','integer','boolean','json') DEFAULT 'string',
        description TEXT NULL,
        is_public TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_key (setting_key)
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
                );

                foreach ($tables as $sql) {
                    $pdo->exec($sql);
                }

                // Donnees initiales
                $pdo->exec("INSERT IGNORE INTO categories (name, slug, description, icon, color, sort_order) VALUES
                    ('Education','education','Ressources educatives','graduation-cap','#3b82f6',1),
                    ('Culture Generale','culture','Litterature et arts','globe','#8b5cf6',2),
                    ('Actualites','news','Journaux et magazines','newspaper','#06b6d4',3),
                    ('Science','science','Sciences et technologie','flask','#10b981',4),
                    ('Business','business','Management et economie','briefcase','#f59e0b',5),
                    ('Sante','health','Medecine et bien-etre','heart','#ef4444',6)");

                $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, is_public) VALUES
                    ('site_name','Bibliotheque AKANATE','string',1),
                    ('site_description','Bibliotheque numerique moderne','string',1),
                    ('maintenance_mode','false','boolean',0),
                    ('registration_enabled','true','boolean',0)");

                // Hash du mot de passe
                if (defined('PASSWORD_ARGON2ID')) {
                    $hash = password_hash($admpwd, PASSWORD_ARGON2ID, array('memory_cost'=>65536,'time_cost'=>4,'threads'=>3));
                } else {
                    $hash = password_hash($admpwd, PASSWORD_BCRYPT, array('cost'=>12));
                }

                // UUID compatible PHP 5
                $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                    mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff),
                    mt_rand(0,0x0fff)|0x4000, mt_rand(0,0x3fff)|0x8000,
                    mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff)
                );

                $stmt = $pdo->prepare("INSERT INTO users (id, username, email, password, first_name, last_name, role, is_active, email_verified) VALUES (?,?,?,?,'Admin','System','admin',1,1) ON DUPLICATE KEY UPDATE password=?, email=?");
                $stmt->execute(array($uuid, $admuser, $admemail, $hash, $hash, $admemail));

                // Generer config
                $config = '<?php' . "\n" .
                    'if (!defined(\'AKANATE_ACCESS\')) { exit(\'Acces interdit\'); }' . "\n" .
                    'class Database {' . "\n" .
                    '    private $host = \'' . $host . '\';' . "\n" .
                    '    private $port = \'' . $port . '\';' . "\n" .
                    '    private $db_name = \'' . $dbname . '\';' . "\n" .
                    '    private $username = \'' . $user . '\';' . "\n" .
                    '    private $password = \'' . addslashes($pass) . '\';' . "\n" .
                    '    public $conn;' . "\n" .
                    '    public function getConnection() {' . "\n" .
                    '        try {' . "\n" .
                    '            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";' . "\n" .
                    '            $this->conn = new PDO($dsn, $this->username, $this->password, array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC));' . "\n" .
                    '        } catch(PDOException $e) { die("Erreur connexion BDD"); }' . "\n" .
                    '        return $this->conn;' . "\n" .
                    '    }' . "\n" .
                    '}' . "\n";

                file_put_contents(__DIR__ . '/config/database.php', $config);

                $_SESSION['install_ok']    = true;
                $_SESSION['install_db']    = $dbname;
                $_SESSION['install_user']  = $admuser;
                $_SESSION['install_email'] = $admemail;

                header('Location: install.php?step=3');
                exit;

            } catch (PDOException $e) {
                $error = 'Erreur MySQL : ' . htmlspecialchars($e->getMessage());
            }
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation AKANATE</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
    <style>
    *{box-sizing:border-box;margin:0;padding:0}
    :root{--ink:#0d0f14;--paper:#f7f5f0;--accent:#2a5cff;--green:#00c46a;--red:#ff3b4e;--border:#d8d4cc;--muted:#7a7670}
    body{font-family:'DM Sans',sans-serif;background:var(--paper);color:var(--ink);min-height:100vh;display:flex;flex-direction:column;align-items:center;padding:2rem 1rem 4rem}
    .brand{display:flex;align-items:center;gap:.75rem;margin:1.5rem 0 2.5rem}
    .brand-icon{width:44px;height:44px;background:var(--ink);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.4rem}
    .brand-name{font-family:'Syne',sans-serif;font-weight:800;font-size:1.4rem}
    .brand-tag{font-size:.7rem;font-weight:500;color:var(--muted);letter-spacing:.1em;text-transform:uppercase;border:1px solid var(--border);padding:.15rem .5rem;border-radius:4px}
    .steps{display:flex;align-items:center;gap:.5rem;margin-bottom:2.5rem}
    .step-item{display:flex;align-items:center;gap:.5rem;font-size:.8rem;font-weight:500;color:var(--muted)}
    .step-item.active{color:var(--ink)}
    .step-item.done{color:var(--green)}
    .step-num{width:26px;height:26px;border:1.5px solid currentColor;border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-size:.75rem;font-weight:700}
    .step-connector{width:40px;height:1px;background:var(--border)}
    .card{background:white;border:1px solid var(--border);border-radius:20px;padding:2.5rem;width:100%;max-width:560px;box-shadow:0 4px 24px rgba(0,0,0,.06)}
    .card-title{font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:700;margin-bottom:.4rem}
    .card-sub{font-size:.9rem;color:var(--muted);margin-bottom:2rem;line-height:1.5}
    .alert{padding:.9rem 1rem;border-radius:10px;font-size:.875rem;margin-bottom:1.5rem;line-height:1.5}
    .alert-error{background:#fff0f1;border:1px solid #ffd0d4;color:var(--red)}
    .alert-warning{background:#fffbec;border:1px solid #ffe58a;color:#8a6000}
    .alert-success{background:#edfff6;border:1px solid #a3f0cb;color:#006639}
    .section-label{font-family:'Syne',sans-serif;font-size:.7rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:1.75rem 0 1rem;padding-bottom:.5rem;border-bottom:1px solid var(--border)}
    .field{margin-bottom:1.1rem}
    .field-row{display:flex;gap:1rem}
    .field-row .field{flex:1}
    .field label{display:block;font-size:.8rem;font-weight:500;margin-bottom:.35rem}
    .field label span{color:var(--red)}
    .field input{width:100%;padding:.65rem .85rem;border:1.5px solid var(--border);border-radius:10px;font-family:'DM Sans',sans-serif;font-size:.9rem;background:var(--paper);color:var(--ink);outline:none;transition:border-color .2s}
    .field input:focus{border-color:var(--accent);background:white}
    .field-hint{font-size:.75rem;color:var(--muted);margin-top:.3rem}
    .check-list{display:flex;flex-direction:column;gap:.7rem;margin-bottom:.5rem}
    .check-item{display:flex;align-items:center;gap:.75rem;padding:.7rem .9rem;border-radius:10px;font-size:.875rem;border:1px solid var(--border);background:var(--paper)}
    .check-item.ok{border-color:#a3f0cb;background:#f0fff8}
    .check-item.nok{border-color:#ffd0d4;background:#fff5f5}
    .check-name{font-weight:500;flex:1}
    .check-value{font-size:.75rem;color:var(--muted)}
    .btn{display:flex;align-items:center;justify-content:center;gap:.5rem;padding:.95rem 1.5rem;border-radius:10px;font-family:'Syne',sans-serif;font-weight:600;font-size:.95rem;cursor:pointer;border:none;text-decoration:none;width:100%;margin-top:1.5rem;transition:all .2s}
    .btn-primary{background:var(--ink);color:white}
    .btn-primary:hover{background:#1a2040;transform:translateY(-1px)}
    .btn-success{background:var(--green);color:white}
    .success-hero{text-align:center;padding:1rem 0 1.5rem}
    .success-circle{width:72px;height:72px;background:linear-gradient(135deg,#00c46a,#00a857);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2rem;margin:0 auto 1.25rem}
    .success-title{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:.5rem}
    .cred-box{background:var(--ink);color:white;border-radius:12px;padding:1.1rem 1.25rem;margin:1.25rem 0;font-family:monospace;font-size:.85rem;line-height:1.8}
    .cred-box .label{color:#8896b3;font-size:.75rem;margin-bottom:.3rem}
    .delete-warning{border:2px dashed var(--red);border-radius:12px;padding:1rem 1.1rem;background:#fff5f6;font-size:.85rem;color:#9b1c1c;margin-top:1.25rem;line-height:1.6}
    .delete-warning strong{display:block;font-family:'Syne',sans-serif;margin-bottom:.25rem}
    </style>
    </head>
    <body>

    <div class="brand">
    <div class="brand-icon">&#128218;</div>
    <div>
        <div class="brand-name">AKANATE</div>
    </div>
    <div class="brand-tag">Installateur</div>
    </div>

    <div class="steps">
    <div class="step-item <?php echo $step >= 1 ? ($step > 1 ? 'done' : 'active') : ''; ?>">
        <div class="step-num"><?php echo $step > 1 ? '&#10003;' : '1'; ?></div>
        <span>Verification</span>
    </div>
    <div class="step-connector"></div>
    <div class="step-item <?php echo $step >= 2 ? ($step > 2 ? 'done' : 'active') : ''; ?>">
        <div class="step-num"><?php echo $step > 2 ? '&#10003;' : '2'; ?></div>
        <span>Configuration</span>
    </div>
    <div class="step-connector"></div>
    <div class="step-item <?php echo $step >= 3 ? 'done active' : ''; ?>">
        <div class="step-num"><?php echo $step >= 3 ? '&#10003;' : '3'; ?></div>
        <span>Termine</span>
    </div>
    </div>

    <?php if ($step === 1): ?>
    <?php
    $checks = array(
        array('PHP 5.5+',        version_compare(PHP_VERSION,'5.5','>='), 'v'.PHP_VERSION),
        array('Extension PDO',   extension_loaded('pdo'),       extension_loaded('pdo') ? 'OK' : 'Manquante'),
        array('PDO MySQL',       extension_loaded('pdo_mysql'),  extension_loaded('pdo_mysql') ? 'OK' : 'Manquante'),
        array('Dossier config/', is_writable(__DIR__.'/config/'), is_writable(__DIR__.'/config/') ? 'Accessible' : 'Non accessible'),
    );
    $allOk = true;
    foreach ($checks as $c) { if (!$c[1]) $allOk = false; }
    ?>
    <div class="card">
    <div class="card-title">Verification des prerequis</div>
    <div class="card-sub">Verification de votre serveur WAMP avant l'installation.</div>
    <div class="check-list">
        <?php foreach ($checks as $c): ?>
        <div class="check-item <?php echo $c[1] ? 'ok' : 'nok'; ?>">
        <span><?php echo $c[1] ? '&#9989;' : '&#10060;'; ?></span>
        <span class="check-name"><?php echo $c[0]; ?></span>
        <span class="check-value"><?php echo htmlspecialchars($c[2]); ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if (!$allOk): ?>
    <div class="alert alert-warning" style="margin-top:1.25rem">
        Corrigez les elements marques avant de continuer.
        Assurez-vous que WAMP est demarré (icone verte).
    </div>
    <?php endif; ?>
    <?php if ($allOk): ?>
    <a href="install.php?step=2" class="btn btn-primary">Continuer &rarr;</a>
    <?php else: ?>
    <button class="btn btn-primary" onclick="location.reload()">Verifier a nouveau</button>
    <?php endif; ?>
    </div>

    <?php elseif ($step === 2): ?>
    <div class="card">
    <div class="card-title">Configuration</div>
    <div class="card-sub">Entrez vos parametres WAMP. Par defaut : utilisateur <strong>root</strong>, mot de passe <strong>vide</strong>.</div>

    <?php if ($error): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="install.php?step=2">
        <div class="section-label">Base de donnees MySQL</div>
        <div class="field-row">
        <div class="field">
            <label>Hote <span>*</span></label>
            <input type="text" name="host" value="localhost" required>
        </div>
        <div class="field" style="max-width:110px">
            <label>Port <span>*</span></label>
            <input type="text" name="port" value="3306" required>
        </div>
        </div>
        <div class="field-row">
        <div class="field">
            <label>Utilisateur MySQL <span>*</span></label>
            <input type="text" name="db_user" value="root" required>
            <div class="field-hint">WAMP : root</div>
        </div>
        <div class="field">
            <label>Mot de passe MySQL</label>
            <input type="password" name="db_pass" placeholder="Vide par defaut sur WAMP">
        </div>
        </div>
        <div class="field">
        <label>Nom de la base <span>*</span></label>
        <input type="text" name="db_name" value="akanate_library" required>
        <div class="field-hint">Sera creee automatiquement</div>
        </div>

        <div class="section-label">Compte Administrateur</div>
        <div class="field-row">
        <div class="field">
            <label>Nom d'utilisateur <span>*</span></label>
            <input type="text" name="admin_username" value="admin" required>
        </div>
        <div class="field">
            <label>Email admin <span>*</span></label>
            <input type="email" name="admin_email" value="admin@akanate.com" required>
        </div>
        </div>
        <div class="field">
        <label>Mot de passe admin <span>*</span></label>
        <input type="password" name="admin_password" id="pwd" placeholder="Minimum 8 caracteres" required>
        </div>
        <div class="field">
        <label>Confirmer le mot de passe <span>*</span></label>
        <input type="password" name="admin_password2" placeholder="Retapez le mot de passe" required>
        </div>
        <button type="submit" class="btn btn-primary">&#128640; Installer la base de donnees</button>
    </form>
    </div>

    <?php elseif ($step === 3 && isset($_SESSION['install_ok']) && $_SESSION['install_ok']): ?>
    <?php
    $dbName = isset($_SESSION['install_db'])    ? $_SESSION['install_db']    : 'akanate_library';
    $uname  = isset($_SESSION['install_user'])  ? $_SESSION['install_user']  : 'admin';
    $uemail = isset($_SESSION['install_email']) ? $_SESSION['install_email'] : '';
    unset($_SESSION['install_ok'], $_SESSION['install_db'], $_SESSION['install_user'], $_SESSION['install_email']);
    ?>
    <div class="card">
    <div class="success-hero">
        <div class="success-circle">&#10003;</div>
        <div class="success-title">Installation reussie !</div>
        <p style="color:var(--muted);font-size:.9rem">Base de donnees <strong><?php echo htmlspecialchars($dbName); ?></strong> creee et configuree.</p>
    </div>
    <div class="cred-box">
        <div class="label">IDENTIFIANTS ADMINISTRATEUR</div>
        <div>Email : <strong><?php echo htmlspecialchars($uemail); ?></strong></div>
        <div>Login : <strong><?php echo htmlspecialchars($uname); ?></strong></div>
        <div>URL   : <strong>http://localhost/<?php echo basename(__DIR__); ?>/login.php</strong></div>
    </div>
    <a href="login.php" class="btn btn-success">Se connecter &rarr;</a>
    <div class="delete-warning">
        <strong>&#9888; SECURITE - Action requise</strong>
        Supprimez ce fichier <code>install.php</code> maintenant !<br>
        Faites un clic droit dans l'explorateur Windows et supprimez-le.
    </div>
    </div>

    <?php else: ?>
    <div class="card">
    <div class="alert alert-error">Session expiree. <a href="install.php">Recommencer</a>.</div>
    </div>
    <?php endif; ?>

    </body>
    </html>