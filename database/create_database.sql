    -- ============================================================
    --  BIBLIOTHEQUE NUMERIQUE
    --  Script de creation de la base de donnees
    --  Compatible WAMP / MySQL 5.7+ / MariaDB 10.2+
    -- ============================================================

    SET NAMES utf8mb4;
    SET CHARACTER SET utf8mb4;
    SET FOREIGN_KEY_CHECKS = 0;
    SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

    CREATE DATABASE IF NOT EXISTS akanate_library
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

    USE akanate_library;

    -- ============================================================
    -- TABLE : users
    -- ============================================================
    CREATE TABLE IF NOT EXISTS users (
        id            VARCHAR(36)   NOT NULL,
        username      VARCHAR(50)   NOT NULL,
        email         VARCHAR(191)  NOT NULL,
        password      VARCHAR(255)  NOT NULL,
        first_name    VARCHAR(100)  NOT NULL,
        last_name     VARCHAR(100)  NOT NULL,
        role          ENUM('user','admin','moderator') NOT NULL DEFAULT 'user',
        avatar        VARCHAR(255)  NULL,
        bio           TEXT          NULL,
        is_active     TINYINT(1)    NOT NULL DEFAULT 1,
        email_verified TINYINT(1)  NOT NULL DEFAULT 0,
        last_login    DATETIME      NULL,
        login_attempts INT          NOT NULL DEFAULT 0,
        locked_until  DATETIME      NULL,
        reset_token   VARCHAR(255)  NULL,
        reset_expires DATETIME      NULL,
        created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_users_email    (email),
        UNIQUE KEY uq_users_username (username),
        KEY idx_users_role     (role),
        KEY idx_users_active   (is_active),
        KEY idx_users_created  (created_at)
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : user_preferences
    -- ============================================================
    CREATE TABLE IF NOT EXISTS user_preferences (
        id                    INT          NOT NULL AUTO_INCREMENT,
        user_id               VARCHAR(36)  NOT NULL,
        theme                 ENUM('light','dark','auto') NOT NULL DEFAULT 'light',
        language              VARCHAR(5)   NOT NULL DEFAULT 'fr',
        notifications_enabled TINYINT(1)  NOT NULL DEFAULT 1,
        email_notifications   TINYINT(1)  NOT NULL DEFAULT 1,
        newsletter_subscribed TINYINT(1)  NOT NULL DEFAULT 0,
        reading_font          VARCHAR(50)  NOT NULL DEFAULT 'Cormorant Garamond',
        reading_font_size     INT          NOT NULL DEFAULT 18,
        reading_line_height   DECIMAL(3,2) NOT NULL DEFAULT 1.70,
        auto_save_progress    TINYINT(1)  NOT NULL DEFAULT 1,
        created_at            TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at            TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_prefs_user (user_id),
        CONSTRAINT fk_prefs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : categories
    -- ============================================================
    CREATE TABLE IF NOT EXISTS categories (
        id          INT          NOT NULL AUTO_INCREMENT,
        name        VARCHAR(100) NOT NULL,
        slug        VARCHAR(100) NOT NULL,
        description TEXT         NULL,
        icon        VARCHAR(50)  NULL DEFAULT 'fa-book',
        color       VARCHAR(7)   NULL DEFAULT '#b83232',
        bg_class    VARCHAR(30)  NULL,
        parent_id   INT          NULL,
        sort_order  INT          NOT NULL DEFAULT 0,
        nb_titres   INT          NOT NULL DEFAULT 0,
        is_active   TINYINT(1)  NOT NULL DEFAULT 1,
        created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_cat_slug (slug),
        KEY idx_cat_parent (parent_id),
        KEY idx_cat_sort   (sort_order),
        KEY idx_cat_active (is_active),
        CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : books
    -- ============================================================
    CREATE TABLE IF NOT EXISTS books (
        id               VARCHAR(36)   NOT NULL,
        title            VARCHAR(255)  NOT NULL,
        slug             VARCHAR(191)  NOT NULL,
        author           VARCHAR(255)  NOT NULL,
        isbn             VARCHAR(25)   NULL,
        publisher        VARCHAR(255)  NULL,
        publication_date DATE          NULL,
        language         VARCHAR(10)   NOT NULL DEFAULT 'fr',
        pages            INT           NULL,
        description      TEXT          NULL,
        excerpt          TEXT          NULL,
        cover_image      VARCHAR(255)  NULL,
        file_path        VARCHAR(255)  NULL,
        file_size        BIGINT        NULL,
        file_type        VARCHAR(10)   NULL,
        category_id      INT           NULL,
        block_type       ENUM('educatif','culture','infos') NOT NULL DEFAULT 'educatif',
        is_free          TINYINT(1)   NOT NULL DEFAULT 1,
        is_premium       TINYINT(1)   NOT NULL DEFAULT 0,
        price            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        download_count   INT           NOT NULL DEFAULT 0,
        view_count       INT           NOT NULL DEFAULT 0,
        average_rating   DECIMAL(3,2) NOT NULL DEFAULT 0.00,
        rating_count     INT           NOT NULL DEFAULT 0,
        is_featured      TINYINT(1)   NOT NULL DEFAULT 0,
        is_new           TINYINT(1)   NOT NULL DEFAULT 1,
        is_active        TINYINT(1)   NOT NULL DEFAULT 1,
        created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_book_slug (slug),
        UNIQUE KEY uq_book_isbn (isbn),
        KEY idx_book_title      (title),
        KEY idx_book_author     (author),
        KEY idx_book_category   (category_id),
        KEY idx_book_block      (block_type),
        KEY idx_book_free       (is_free),
        KEY idx_book_featured   (is_featured),
        KEY idx_book_active     (is_active),
        KEY idx_book_rating     (average_rating),
        KEY idx_book_created    (created_at),
        KEY idx_book_cat_active (category_id, is_active),
        KEY idx_book_blk_active (block_type, is_active),
        KEY idx_book_rat_active (average_rating, is_active),
        FULLTEXT KEY idx_book_search (title, author, description),
        CONSTRAINT fk_book_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : tags  +  book_tags
    -- ============================================================
    CREATE TABLE IF NOT EXISTS tags (
        id         INT         NOT NULL AUTO_INCREMENT,
        name       VARCHAR(50) NOT NULL,
        slug       VARCHAR(50) NOT NULL,
        created_at TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_tag_slug (slug)
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS book_tags (
        book_id VARCHAR(36) NOT NULL,
        tag_id  INT         NOT NULL,
        PRIMARY KEY (book_id, tag_id),
        CONSTRAINT fk_btag_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_btag_tag  FOREIGN KEY (tag_id)  REFERENCES tags(id)  ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : favorites
    -- ============================================================
    CREATE TABLE IF NOT EXISTS favorites (
        id         INT         NOT NULL AUTO_INCREMENT,
        user_id    VARCHAR(36) NOT NULL,
        book_id    VARCHAR(36) NOT NULL,
        created_at TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_fav (user_id, book_id),
        KEY idx_fav_user (user_id),
        KEY idx_fav_book (book_id),
        CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_fav_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : ratings
    -- ============================================================
    CREATE TABLE IF NOT EXISTS ratings (
        id                   INT         NOT NULL AUTO_INCREMENT,
        user_id              VARCHAR(36) NOT NULL,
        book_id              VARCHAR(36) NOT NULL,
        rating               TINYINT     NOT NULL,
        review               TEXT        NULL,
        is_verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
        is_approved          TINYINT(1) NOT NULL DEFAULT 1,
        created_at           TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at           TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_rating (user_id, book_id),
        KEY idx_rating_book    (book_id),
        KEY idx_rating_val     (rating),
        KEY idx_rating_created (created_at),
        CONSTRAINT fk_rating_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_rating_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : reading_progress
    -- ============================================================
    CREATE TABLE IF NOT EXISTS reading_progress (
        id                   INT          NOT NULL AUTO_INCREMENT,
        user_id              VARCHAR(36)  NOT NULL,
        book_id              VARCHAR(36)  NOT NULL,
        current_page         INT          NOT NULL DEFAULT 0,
        total_pages          INT          NULL,
        progress_percentage  DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        current_position     TEXT         NULL,
        reading_time_minutes INT          NOT NULL DEFAULT 0,
        is_completed         TINYINT(1)  NOT NULL DEFAULT 0,
        completed_at         DATETIME     NULL,
        last_read_at         TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at           TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_progress (user_id, book_id),
        KEY idx_prog_user      (user_id),
        KEY idx_prog_book      (book_id),
        KEY idx_prog_completed (is_completed),
        CONSTRAINT fk_prog_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_prog_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : downloads
    -- ============================================================
    CREATE TABLE IF NOT EXISTS downloads (
        id             INT          NOT NULL AUTO_INCREMENT,
        user_id        VARCHAR(36)  NOT NULL,
        book_id        VARCHAR(36)  NOT NULL,
        download_token VARCHAR(191) NULL,
        ip_address     VARCHAR(45)  NULL,
        user_agent     TEXT         NULL,
        is_paid        TINYINT(1)  NOT NULL DEFAULT 0,
        payment_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        payment_id     VARCHAR(255) NULL,
        expires_at     DATETIME     NULL,
        downloaded_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_dl_token (download_token),
        KEY idx_dl_user      (user_id),
        KEY idx_dl_book      (book_id),
        KEY idx_dl_paid      (is_paid),
        KEY idx_dl_date      (downloaded_at),
        KEY idx_dl_user_date (user_id, downloaded_at),
        CONSTRAINT fk_dl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_dl_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : reading_sessions
    -- ============================================================
    CREATE TABLE IF NOT EXISTS reading_sessions (
        id               INT         NOT NULL AUTO_INCREMENT,
        user_id          VARCHAR(36) NOT NULL,
        book_id          VARCHAR(36) NOT NULL,
        session_start    TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
        session_end      DATETIME    NULL,
        duration_minutes INT         NULL,
        pages_read       INT         NOT NULL DEFAULT 0,
        start_page       INT         NOT NULL DEFAULT 0,
        end_page         INT         NOT NULL DEFAULT 0,
        device_type      VARCHAR(50) NULL,
        ip_address       VARCHAR(45) NULL,
        PRIMARY KEY (id),
        KEY idx_sess_user  (user_id),
        KEY idx_sess_book  (book_id),
        KEY idx_sess_start (session_start),
        CONSTRAINT fk_sess_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_sess_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : comments
    -- ============================================================
    CREATE TABLE IF NOT EXISTS comments (
        id          INT         NOT NULL AUTO_INCREMENT,
        user_id     VARCHAR(36) NOT NULL,
        book_id     VARCHAR(36) NOT NULL,
        parent_id   INT         NULL,
        content     TEXT        NOT NULL,
        is_approved TINYINT(1) NOT NULL DEFAULT 0,
        likes_count INT         NOT NULL DEFAULT 0,
        created_at  TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_com_user     (user_id),
        KEY idx_com_book     (book_id),
        KEY idx_com_parent   (parent_id),
        KEY idx_com_approved (is_approved),
        KEY idx_com_created  (created_at),
        CONSTRAINT fk_com_user   FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_com_book   FOREIGN KEY (book_id)   REFERENCES books(id)    ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_com_parent FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : comment_likes
    -- ============================================================
    CREATE TABLE IF NOT EXISTS comment_likes (
        id         INT         NOT NULL AUTO_INCREMENT,
        user_id    VARCHAR(36) NOT NULL,
        comment_id INT         NOT NULL,
        created_at TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_cl (user_id, comment_id),
        KEY idx_cl_comment (comment_id),
        CONSTRAINT fk_cl_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_cl_comment FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : notifications
    -- ============================================================
    CREATE TABLE IF NOT EXISTS notifications (
        id         INT          NOT NULL AUTO_INCREMENT,
        user_id    VARCHAR(36)  NOT NULL,
        title      VARCHAR(255) NOT NULL,
        message    TEXT         NOT NULL,
        type       ENUM('info','success','warning','error') NOT NULL DEFAULT 'info',
        link       VARCHAR(255) NULL,
        is_read    TINYINT(1)  NOT NULL DEFAULT 0,
        created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        read_at    DATETIME    NULL,
        PRIMARY KEY (id),
        KEY idx_notif_user    (user_id),
        KEY idx_notif_read    (is_read),
        KEY idx_notif_created (created_at),
        CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : newsletters
    -- ============================================================
    CREATE TABLE IF NOT EXISTS newsletters (
        id           INT          NOT NULL AUTO_INCREMENT,
        email        VARCHAR(191) NOT NULL,
        is_confirmed TINYINT(1)  NOT NULL DEFAULT 0,
        token        VARCHAR(255) NULL,
        created_at   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        confirmed_at DATETIME    NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_nl_email   (email),
        KEY idx_nl_confirmed (is_confirmed)
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : user_activities
    -- ============================================================
    CREATE TABLE IF NOT EXISTS user_activities (
        id            INT          NOT NULL AUTO_INCREMENT,
        user_id       VARCHAR(36)  NOT NULL,
        activity_type VARCHAR(50)  NOT NULL,
        description   TEXT         NULL,
        entity_type   VARCHAR(50)  NULL,
        entity_id     VARCHAR(36)  NULL,
        ip_address    VARCHAR(45)  NULL,
        user_agent    TEXT         NULL,
        created_at    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_act_user    (user_id),
        KEY idx_act_type    (activity_type),
        KEY idx_act_created (created_at),
        KEY idx_act_user_dt (user_id, created_at),
        CONSTRAINT fk_act_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : reports
    -- ============================================================
    CREATE TABLE IF NOT EXISTS reports (
        id            INT          NOT NULL AUTO_INCREMENT,
        reporter_id   VARCHAR(36)  NOT NULL,
        reported_type ENUM('book','comment','user') NOT NULL,
        reported_id   VARCHAR(36)  NOT NULL,
        reason        ENUM('spam','inappropriate','copyright','other') NOT NULL,
        description   TEXT         NULL,
        status        ENUM('pending','reviewed','resolved','dismissed') NOT NULL DEFAULT 'pending',
        admin_notes   TEXT         NULL,
        created_at    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        resolved_at   DATETIME    NULL,
        PRIMARY KEY (id),
        KEY idx_rep_reporter (reporter_id),
        KEY idx_rep_type     (reported_type),
        KEY idx_rep_status   (status),
        KEY idx_rep_created  (created_at),
        CONSTRAINT fk_rep_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- TABLE : settings
    -- ============================================================
    CREATE TABLE IF NOT EXISTS settings (
        id            INT          NOT NULL AUTO_INCREMENT,
        setting_key   VARCHAR(100) NOT NULL,
        setting_value TEXT         NULL,
        setting_type  ENUM('string','integer','boolean','json') NOT NULL DEFAULT 'string',
        description   TEXT         NULL,
        is_public     TINYINT(1)  NOT NULL DEFAULT 0,
        created_at    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_setting_key  (setting_key),
        KEY idx_setting_public (is_public)
    ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- ============================================================
    -- VUES
    -- ============================================================

    CREATE OR REPLACE VIEW book_stats AS
    SELECT
        b.id, b.title, b.slug, b.author, b.cover_image,
        b.block_type, b.is_free, b.is_featured, b.is_new,
        b.download_count, b.view_count, b.average_rating, b.rating_count,
        c.name AS category_name, c.slug AS category_slug,
        COUNT(DISTINCT f.id) AS favorites_count
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN favorites  f ON b.id = f.book_id
    WHERE b.is_active = 1
    GROUP BY b.id, b.title, b.slug, b.author, b.cover_image,
            b.block_type, b.is_free, b.is_featured, b.is_new,
            b.download_count, b.view_count, b.average_rating, b.rating_count,
            c.name, c.slug;

    CREATE OR REPLACE VIEW recent_activities AS
    SELECT
        ua.id, ua.user_id, u.username,
        CONCAT(u.first_name, ' ', u.last_name) AS full_name,
        ua.activity_type, ua.description,
        ua.entity_type, ua.entity_id, ua.ip_address, ua.created_at
    FROM user_activities ua
    JOIN users u ON ua.user_id = u.id
    ORDER BY ua.created_at DESC;

    CREATE OR REPLACE VIEW user_reading_stats AS
    SELECT
        u.id AS user_id, u.username,
        COUNT(DISTINCT rp.book_id)               AS books_started,
        COALESCE(SUM(rp.is_completed), 0)        AS books_completed,
        COALESCE(SUM(rp.reading_time_minutes), 0) AS total_reading_minutes,
        COUNT(DISTINCT d.book_id)                AS books_downloaded,
        COUNT(DISTINCT f.book_id)                AS books_favorited
    FROM users u
    LEFT JOIN reading_progress rp ON u.id = rp.user_id
    LEFT JOIN downloads        d  ON u.id = d.user_id
    LEFT JOIN favorites        f  ON u.id = f.user_id
    WHERE u.is_active = 1
    GROUP BY u.id, u.username;

    -- ============================================================
    -- TRIGGERS
    -- ============================================================

    DELIMITER //

    CREATE TRIGGER trg_rating_after_insert
    AFTER INSERT ON ratings FOR EACH ROW
    BEGIN
        UPDATE books SET
            average_rating = COALESCE((SELECT AVG(rating) FROM ratings WHERE book_id = NEW.book_id AND is_approved = 1), 0.00),
            rating_count   = (SELECT COUNT(*) FROM ratings WHERE book_id = NEW.book_id AND is_approved = 1)
        WHERE id = NEW.book_id;
    END//

    CREATE TRIGGER trg_rating_after_update
    AFTER UPDATE ON ratings FOR EACH ROW
    BEGIN
        UPDATE books SET
            average_rating = COALESCE((SELECT AVG(rating) FROM ratings WHERE book_id = NEW.book_id AND is_approved = 1), 0.00),
            rating_count   = (SELECT COUNT(*) FROM ratings WHERE book_id = NEW.book_id AND is_approved = 1)
        WHERE id = NEW.book_id;
    END//

    CREATE TRIGGER trg_rating_after_delete
    AFTER DELETE ON ratings FOR EACH ROW
    BEGIN
        UPDATE books SET
            average_rating = COALESCE((SELECT AVG(rating) FROM ratings WHERE book_id = OLD.book_id AND is_approved = 1), 0.00),
            rating_count   = (SELECT COUNT(*) FROM ratings WHERE book_id = OLD.book_id AND is_approved = 1)
        WHERE id = OLD.book_id;
    END//

    CREATE TRIGGER trg_book_cat_after_insert
    AFTER INSERT ON books FOR EACH ROW
    BEGIN
        IF NEW.category_id IS NOT NULL AND NEW.is_active = 1 THEN
            UPDATE categories SET nb_titres = nb_titres + 1 WHERE id = NEW.category_id;
        END IF;
    END//

    CREATE TRIGGER trg_book_cat_after_update
    AFTER UPDATE ON books FOR EACH ROW
    BEGIN
        IF OLD.category_id IS NOT NULL AND OLD.category_id != COALESCE(NEW.category_id, -1) THEN
            UPDATE categories SET nb_titres = GREATEST(nb_titres - 1, 0) WHERE id = OLD.category_id;
        END IF;
        IF NEW.category_id IS NOT NULL AND NEW.category_id != COALESCE(OLD.category_id, -1) THEN
            UPDATE categories SET nb_titres = nb_titres + 1 WHERE id = NEW.category_id;
        END IF;
    END//

    CREATE TRIGGER trg_book_cat_after_delete
    AFTER DELETE ON books FOR EACH ROW
    BEGIN
        IF OLD.category_id IS NOT NULL THEN
            UPDATE categories SET nb_titres = GREATEST(nb_titres - 1, 0) WHERE id = OLD.category_id;
        END IF;
    END//

    CREATE TRIGGER trg_download_after_insert
    AFTER INSERT ON downloads FOR EACH ROW
    BEGIN
        UPDATE books SET download_count = download_count + 1 WHERE id = NEW.book_id;
    END//

    CREATE TRIGGER trg_cl_after_insert
    AFTER INSERT ON comment_likes FOR EACH ROW
    BEGIN
        UPDATE comments SET likes_count = likes_count + 1 WHERE id = NEW.comment_id;
    END//

    CREATE TRIGGER trg_cl_after_delete
    AFTER DELETE ON comment_likes FOR EACH ROW
    BEGIN
        UPDATE comments SET likes_count = GREATEST(likes_count - 1, 0) WHERE id = OLD.comment_id;
    END//

    DELIMITER ;

    -- ============================================================
    -- DONNEES INITIALES
    -- ============================================================

    INSERT INTO categories (name, slug, description, icon, color, bg_class, sort_order) VALUES
    ('Education',    'education',  'Ressources educatives et pedagogiques',           'fa-graduation-cap', '#3b82f6', 'bg-education', 1),
    ('Culture',      'culture',    'Litterature, arts, histoire',                     'fa-palette',        '#8b5cf6', 'bg-culture',   2),
    ('Sciences',     'sciences',   'Sciences, technologie et recherche',              'fa-flask',          '#10b981', 'bg-science',   3),
    ('Actualites',   'actualites', 'Journaux, magazines et publications periodiques', 'fa-newspaper',      '#06b6d4', 'bg-actualite', 4),
    ('Business',     'business',   'Management, economie et entrepreneuriat',         'fa-briefcase',      '#f59e0b', 'bg-business',  5),
    ('Sante',        'sante',      'Medecine, bien-etre et nutrition',                'fa-heartbeat',      '#ef4444', 'bg-sante',     6);

    INSERT INTO categories (name, slug, description, icon, color, parent_id, sort_order) VALUES
    ('Mathematiques','mathematiques','Manuels de mathematiques',  'fa-calculator', '#3b82f6', 1, 1),
    ('Physique',     'physique',    'Cours de physique',           'fa-atom',      '#3b82f6', 1, 2),
    ('Informatique', 'informatique','Programmation',               'fa-laptop-code','#3b82f6',1, 3),
    ('Biologie',     'biologie',    'Sciences de la vie',          'fa-leaf',      '#3b82f6', 1, 4),
    ('Litterature',  'litterature', 'Romans, poesie et theatre',   'fa-book',      '#8b5cf6', 2, 1),
    ('Histoire',     'histoire',    'Histoire mondiale et locale', 'fa-landmark',  '#8b5cf6', 2, 2),
    ('Philosophie',  'philosophie', 'Philosophie et pensee',       'fa-brain',     '#8b5cf6', 2, 3),
    ('Arts',         'arts',        'Arts visuels, musique',       'fa-palette',   '#8b5cf6', 2, 4);

    INSERT INTO tags (name, slug) VALUES
    ('gratuit','gratuit'),('populaire','populaire'),('nouveau','nouveau'),
    ('recommande','recommande'),('africain','africain'),('jeunesse','jeunesse'),
    ('classique','classique'),('numerique','numerique');

    INSERT INTO settings (setting_key, setting_value, setting_type, description, is_public) VALUES
    ('site_name',            'Bibliotheque Numerique', 'string',  'Nom du site',                        1),
    ('site_description',     'Bibliotheque numerique moderne : des milliers de livres accessibles partout.', 'string', 'Description', 1),
    ('site_email',           'contact@bibliotheque.com','string', 'Email de contact',                   0),
    ('max_file_size',        '52428800',               'integer', 'Taille max fichiers (octets)',        0),
    ('allowed_file_types',   'pdf,epub,mobi',           'string', 'Extensions autorisees',              0),
    ('registration_enabled', 'true',                   'boolean', 'Autoriser les inscriptions',         0),
    ('email_verification',   'false',                  'boolean', 'Verification email requise',         0),
    ('maintenance_mode',     'false',                  'boolean', 'Mode maintenance',                   0),
    ('books_per_page',       '12',                     'integer', 'Livres par page',                    1),
    ('featured_books_limit', '4',                      'integer', 'Livres en vedette',                  1),
    ('carousel_books_limit', '8',                      'integer', 'Livres dans le carrousel',           1),
    ('allow_comments',       'true',                   'boolean', 'Autoriser les commentaires',         1),
    ('allow_ratings',        'true',                   'boolean', 'Autoriser les notes',                1);

    -- Administrateur par defaut  |  Mot de passe : Admin@2024
    INSERT INTO users (id, username, email, password, first_name, last_name, role, is_active, email_verified) VALUES
    ('aaa00000-0000-0000-0000-000000000001','admin','admin@bibliotheque.com',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Admin','Bibliotheque','admin',1,1);

    INSERT INTO user_preferences (user_id) VALUES ('aaa00000-0000-0000-0000-000000000001');

    INSERT INTO books (id, title, slug, author, language, pages, description, category_id, block_type, is_free, is_featured, is_new, is_active, average_rating, rating_count, download_count, view_count) VALUES
    ('bbb00000-0000-0000-0000-000000000001',"L'Intelligence Artificielle Expliquee",'intelligence-artificielle-expliquee','Dr. Amara Kone','fr',280,"Introduction a l'IA, du machine learning aux reseaux de neurones.",3,'educatif',1,1,0,1,4.80,47,2340,5800),
    ('bbb00000-0000-0000-0000-000000000002',"Contes et Legendes d Afrique",'contes-legendes-afrique','Marie Diallo','fr',192,'Recueil de contes traditionnels africains.',11,'culture',1,1,1,1,4.90,82,4120,9300),
    ('bbb00000-0000-0000-0000-000000000003','Guide Complet du Leadership','guide-complet-leadership','Jean-Pierre Assou','fr',234,'Strategies et methodes des leaders adaptes au contexte africain.',5,'educatif',0,1,0,1,4.70,35,1870,4200),
    ('bbb00000-0000-0000-0000-000000000004','Histoire de la Medecine','histoire-medecine','Prof. Fatima Bah','fr',310,"Evolution de la medecine de l'Antiquite a nos jours.",6,'infos',1,1,0,1,4.60,28,980,2700),
    ('bbb00000-0000-0000-0000-000000000005','Mathematiques Avancees Terminale','mathematiques-avancees-terminale','Prof. Kouassi','fr',418,'Manuel de mathematiques pour les classes terminales.',7,'educatif',1,0,1,1,4.50,19,640,1500),
    ('bbb00000-0000-0000-0000-000000000006','Botanique Tropicale','botanique-tropicale','Dr. Adjobi','fr',256,'Etude des plantes tropicales : classification et usages.',8,'educatif',1,0,1,1,4.30,12,380,890),
    ('bbb00000-0000-0000-0000-000000000007','Theatre Contemporain Africain','theatre-contemporain-africain','A. Mensah','fr',148,'Anthologie des pieces de theatre africaines contemporaines.',2,'culture',1,0,1,1,4.70,23,510,1200),
    ('bbb00000-0000-0000-0000-000000000008','Finance Comportementale','finance-comportementale','B. Traore','fr',298,'Nos biais cognitifs et nos decisions financieres.',5,'educatif',0,0,1,1,4.40,16,290,720),
    ('bbb00000-0000-0000-0000-000000000009','Neurosciences et Apprentissage','neurosciences-apprentissage','Dr. Sow','fr',344,"Les neurosciences appliquees a l'education.",6,'infos',1,0,1,1,4.60,31,760,1900),
    ('bbb00000-0000-0000-0000-000000000010','Histoire Ancienne de l Afrique','histoire-ancienne-afrique','M. Coulibaly','fr',388,"Les grandes civilisations africaines de l'Antiquite.",12,'culture',1,0,1,1,4.80,44,1240,3100),
    ('bbb00000-0000-0000-0000-000000000011','Innovation et Creativite','innovation-creativite','K. Diallo','fr',202,'Methodes pour stimuler la creativite en entreprise.',5,'educatif',0,0,1,1,4.50,21,430,1060),
    ('bbb00000-0000-0000-0000-000000000012','Geographie Humaine d Afrique','geographie-humaine-afrique','Prof. Ndiaye','fr',276,"Populations, migrations, urbanisation en Afrique.",1,'educatif',1,0,1,1,4.40,18,520,1350);

    INSERT INTO book_tags (book_id, tag_id) VALUES
    ('bbb00000-0000-0000-0000-000000000001',3),
    ('bbb00000-0000-0000-0000-000000000001',4),
    ('bbb00000-0000-0000-0000-000000000002',1),
    ('bbb00000-0000-0000-0000-000000000002',2),
    ('bbb00000-0000-0000-0000-000000000002',5),
    ('bbb00000-0000-0000-0000-000000000003',4),
    ('bbb00000-0000-0000-0000-000000000004',1),
    ('bbb00000-0000-0000-0000-000000000010',5),
    ('bbb00000-0000-0000-0000-000000000010',7);

    SET FOREIGN_KEY_CHECKS = 1;

    -- Resume
    SELECT 'Base de donnees creee avec succes !' AS statut;
    SELECT CONCAT(COUNT(*), ' categories')  AS bilan FROM categories;
    SELECT CONCAT(COUNT(*), ' livres')      AS bilan FROM books;
    SELECT CONCAT(COUNT(*), ' parametres')  AS bilan FROM settings;