    <?php
    /**
     * BIBLIOTHEQUE NUMERIQUE AKANATE
     * Configuration de la base de donnees
     * Compatible PHP 5.5+ / WAMP
     */

    // Empecher l'acces direct au fichier
    if (!defined('AKANATE_ACCESS')) {
        exit('Acces direct interdit');
    }

    /* ============================================================
    CLASSE DATABASE
    ============================================================ */
    class Database {
        private $host     = 'localhost';
        private $db_name  = 'akanate_library';
        private $username = 'root';
        private $password = '';
        private $charset  = 'utf8mb4';

        public $conn;

        /**
         * Connexion a la base de donnees
         * @return PDO
         */
        public function getConnection() {
            $this->conn = null;

            try {
                $dsn = 'mysql:host=' . $this->host
                    . ';dbname=' . $this->db_name
                    . ';charset=' . $this->charset;

                // PHP 5.5 : setAttribute() au lieu du tableau dans le constructeur
                $this->conn = new PDO($dsn, $this->username, $this->password);
                $this->conn->setAttribute(PDO::ATTR_ERRMODE,            PDO::ERRMODE_EXCEPTION);
                $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES,   false);
                $this->conn->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

            } catch (PDOException $exception) {
                error_log('Erreur de connexion: ' . $exception->getMessage());

                if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
                    die('Erreur de connexion a la base de donnees. Veuillez reessayer plus tard.');
                } else {
                    die('Erreur de connexion: ' . $exception->getMessage());
                }
            }

            return $this->conn;
        }

        /**
         * Executer une requete preparee
         * @param string $sql
         * @param array  $params
         * @return PDOStatement
         */
        public function prepareAndExecute($sql, $params = array()) {
            try {
                $stmt = $this->conn->prepare($sql);
                $stmt->execute($params);
                return $stmt;
            } catch (PDOException $exception) {
                error_log('Erreur SQL: ' . $exception->getMessage());
                throw new Exception("Erreur lors de l'execution de la requete");
            }
        }

        /** Demarrer une transaction */
        public function beginTransaction() {
            return $this->conn->beginTransaction();
        }

        /** Valider une transaction */
        public function commit() {
            return $this->conn->commit();
        }

        /** Annuler une transaction */
        public function rollBack() {
            return $this->conn->rollBack();
        }

        /** Obtenir le dernier ID insere */
        public function lastInsertId() {
            return $this->conn->lastInsertId();
        }
    }

    /* ============================================================
    CLASSE CONFIG
    ============================================================ */
    class Config {

        // Base de donnees
        const DB_HOST    = 'localhost';
        const DB_NAME    = 'akanate_library';
        const DB_USER    = 'root';
        const DB_PASS    = '';
        const DB_CHARSET = 'utf8mb4';

        // Application
        const APP_NAME    = 'Bibliotheque Numerique';
        const APP_URL     = 'http://localhost/bibliotheque';
        const APP_VERSION = '1.0.0';

        // Securite
        const SESSION_LIFETIME    = 3600;
        const MAX_LOGIN_ATTEMPTS  = 5;
        const PASSWORD_MIN_LENGTH = 8;

        // Fichiers
        const MAX_FILE_SIZE = 52428800; // 50 MB - PHP 5.5 : pas d'expression arithmetique dans const
        const UPLOAD_PATH   = 'uploads/';

        // Email
        const SMTP_HOST    = 'localhost';
        const SMTP_PORT    = 587;
        const SMTP_USERNAME = '';
        const SMTP_PASSWORD = '';
        const FROM_EMAIL   = 'noreply@bibliotheque.com';
        const FROM_NAME    = 'Bibliotheque Numerique';

        // Token
        const TOKEN_SECRET = 'bib-secret-key-2024-secure';
        const TOKEN_EXPIRY = 3600;

        /**
         * Types de fichiers autorises
         * PHP 5.5 : const ne peut pas contenir un tableau -> methode statique
         */
        public static function getAllowedFileTypes() {
            return array('pdf', 'epub', 'mobi');
        }

        /**
         * Generer un token CSRF
         * PHP 5.5 : random_bytes() n'existe pas -> openssl_random_pseudo_bytes()
         */
        public static function generateCSRFToken() {
            if (!isset($_SESSION['csrf_token'])) {
                if (function_exists('openssl_random_pseudo_bytes')) {
                    $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
                } else {
                    $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true) . microtime(true));
                }
            }
            return $_SESSION['csrf_token'];
        }

        /**
         * Verifier un token CSRF
         * PHP 5.5 : hash_equals() existe a partir de 5.6 -> comparaison manuelle
         */
        public static function verifyCSRFToken($token) {
            if (!isset($_SESSION['csrf_token'])) {
                return false;
            }
            $a = $_SESSION['csrf_token'];
            $b = (string)$token;
            if (strlen($a) !== strlen($b)) {
                return false;
            }
            if (function_exists('hash_equals')) {
                return hash_equals($a, $b);
            }
            // Comparaison a temps constant pour PHP 5.5
            $result = 0;
            for ($i = 0; $i < strlen($a); $i++) {
                $result |= ord($a[$i]) ^ ord($b[$i]);
            }
            return $result === 0;
        }

        /**
         * Hasher un mot de passe
         * PHP 5.5 : PASSWORD_ARGON2ID n'existe pas -> PASSWORD_BCRYPT
         */
        public static function hashPassword($password) {
            return password_hash($password, PASSWORD_BCRYPT, array('cost' => 12));
        }

        /**
         * Verifier un mot de passe
         */
        public static function verifyPassword($password, $hash) {
            return password_verify($password, $hash);
        }

        /**
         * Generer un token JWT simplifie
         * PHP 5.5 : pas de syntaxe courte [] dans json_encode -> array()
         */
        public static function generateToken($payload) {
            $header  = json_encode(array('typ' => 'JWT', 'alg' => 'HS256'));
            $payload = json_encode($payload);

            $headerEncoded  = self::base64url_encode($header);
            $payloadEncoded = self::base64url_encode($payload);

            $signature        = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, self::TOKEN_SECRET, true);
            $signatureEncoded = self::base64url_encode($signature);

            return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
        }

        /**
         * Verifier un token JWT
         */
        public static function verifyToken($token) {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return false;
            }

            list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;

            $signature         = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, self::TOKEN_SECRET, true);
            $expectedSignature = self::base64url_encode($signature);

            if (function_exists('hash_equals')) {
                if (!hash_equals($expectedSignature, $signatureEncoded)) {
                    return false;
                }
            } else {
                if ($expectedSignature !== $signatureEncoded) {
                    return false;
                }
            }

            $payload = json_decode(self::base64url_decode($payloadEncoded), true);

            if (isset($payload['exp']) && $payload['exp'] < time()) {
                return false;
            }

            return $payload;
        }

        private static function base64url_encode($data) {
            return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
        }

        private static function base64url_decode($data) {
            return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
        }
    }

    /* ============================================================
    FONCTIONS UTILITAIRES
    ============================================================ */

    if (!function_exists('base64url_encode')) {
        function base64url_encode($data) {
            return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
        }
    }

    if (!function_exists('base64url_decode')) {
        function base64url_decode($data) {
            return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
        }
    }

    if (!function_exists('sanitize_input')) {
        function sanitize_input($input) {
            if (is_array($input)) {
                return array_map('sanitize_input', $input);
            }
            return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
        }
    }

    if (!function_exists('validate_email')) {
        function validate_email($email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        }
    }

    /**
     * Generer un UUID v4
     * PHP 5.5 : random_bytes() n'existe pas -> openssl_random_pseudo_bytes()
     */
    if (!function_exists('generate_uuid')) {
        function generate_uuid() {
            if (function_exists('openssl_random_pseudo_bytes')) {
                $data = openssl_random_pseudo_bytes(16);
            } else {
                $data = '';
                for ($i = 0; $i < 16; $i++) {
                    $data .= chr(mt_rand(0, 255));
                }
            }
            $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
            $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        }
    }

    /* ============================================================
    DEMARRAGE SESSION - PHP 5.5 compatible
    ============================================================ */
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        // Pas de cookie_samesite (PHP 7.3+)
        // Pas de use_strict_mode problematique
        // Pas de cookie_secure automatique (casse la session sur HTTP/WAMP)
        session_start();
    }

    // Constante d'acces
    if (!defined('AKANATE_ACCESS')) {
        define('AKANATE_ACCESS', true);
    }

    // Environnement
    if (!defined('ENVIRONMENT')) {
        define('ENVIRONMENT', 'development');
    }

    // Rapport d'erreurs
    if (ENVIRONMENT === 'development') {
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
    } else {
        error_reporting(0);
        ini_set('display_errors', 0);
    }