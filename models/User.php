    <?php
    /**
     * BIBLIOTHÈQUE NUMÉRIQUE AKANATE
     * Modèle Utilisateur - Gestion de l'authentification et des utilisateurs
     */

    require_once __DIR__ . '/../config/database.php';

    class User {
        private $conn;
        private $table_name = "users";
        
        // Propriétés de l'utilisateur
        public $id;
        public $username;
        public $email;
        public $password;
        public $first_name;
        public $last_name;
        public $role;
        public $is_active;
        public $email_verified;
        public $last_login;
        public $login_attempts;
        public $locked_until;
        public $created_at;
        public $updated_at;
        
        public function __construct($db) {
            $this->conn = $db;
        }
        
        /**
         * Créer un nouvel utilisateur
         * @return bool
         */
        public function create() {
            try {
                // Vérifier si l'email existe déjà
                if ($this->emailExists()) {
                    throw new Exception("Cet email est déjà utilisé");
                }
                
                // Vérifier si le username existe déjà
                if ($this->usernameExists()) {
                    throw new Exception("Ce nom d'utilisateur est déjà utilisé");
                }
                
                // Hasher le mot de passe
                $this->password = Config::hashPassword($this->password);
                
                // Générer un UUID
                $this->id = generate_uuid();
                
                $query = "INSERT INTO " . $this->table_name . "
                        (id, username, email, password, first_name, last_name, role, is_active, email_verified, created_at)
                        VALUES
                        (:id, :username, :email, :password, :first_name, :last_name, :role, :is_active, :email_verified, NOW())";
                
                $stmt = $this->conn->prepare($query);
                
                // Nettoyer et lier les valeurs
                $this->username = sanitize_input($this->username);
                $this->email = sanitize_input($this->email);
                $this->first_name = sanitize_input($this->first_name);
                $this->last_name = sanitize_input($this->last_name);
                
                $stmt->bindParam(":id", $this->id);
                $stmt->bindParam(":username", $this->username);
                $stmt->bindParam(":email", $this->email);
                $stmt->bindParam(":password", $this->password);
                $stmt->bindParam(":first_name", $this->first_name);
                $stmt->bindParam(":last_name", $this->last_name);
                $stmt->bindParam(":role", $this->role);
                $stmt->bindParam(":is_active", $this->is_active);
                $stmt->bindParam(":email_verified", $this->email_verified);
                
                if ($stmt->execute()) {
                    // Créer les préférences par défaut
                    $this->createDefaultPreferences();
                    return true;
                }
                
                return false;
                
            } catch (PDOException $e) {
                error_log("Erreur création utilisateur: " . $e->getMessage());
                throw new Exception("Erreur lors de la création du compte");
            }
        }
        
        /**
         * Authentifier un utilisateur
         * @param string $email
         * @param string $password
         * @return bool
         */
        public function login($email, $password) {
            try {
                // Vérifier si le compte est verrouillé
                if ($this->isAccountLocked($email)) {
                    throw new Exception("Ce compte est temporairement verrouillé. Veuillez réessayer plus tard.");
                }
                
                $query = "SELECT id, username, email, password, first_name, last_name, role, is_active, 
                        email_verified, login_attempts, locked_until 
                        FROM " . $this->table_name . " 
                        WHERE email = :email LIMIT 1";
                
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":email", $email);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Vérifier si le compte est actif
                    if (!$row['is_active']) {
                        throw new Exception("Ce compte n'est pas actif");
                    }
                    
                    // Vérifier le mot de passe
                    if (Config::verifyPassword($password, $row['password'])) {
                        // Réinitialiser les tentatives de connexion
                        $this->resetLoginAttempts($email);
                        
                        // Mettre à jour la dernière connexion
                        $this->updateLastLogin($row['id']);
                        
                        // Définir les propriétés de l'utilisateur
                        $this->id = $row['id'];
                        $this->username = $row['username'];
                        $this->email = $row['email'];
                        $this->first_name = $row['first_name'];
                        $this->last_name = $row['last_name'];
                        $this->role = $row['role'];
                        $this->is_active = $row['is_active'];
                        $this->email_verified = $row['email_verified'];
                        
                        return true;
                    } else {
                        // Incrémenter les tentatives de connexion
                        $this->incrementLoginAttempts($email);
                        throw new Exception("Email ou mot de passe incorrect");
                    }
                } else {
                    throw new Exception("Email ou mot de passe incorrect");
                }
                
            } catch (PDOException $e) {
                error_log("Erreur connexion: " . $e->getMessage());
                throw new Exception("Erreur lors de la connexion");
            }
        }
        
        /**
         * Vérifier si un email existe déjà
         * @return bool
         */
        public function emailExists() {
            $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $this->email);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        }
        
        /**
         * Vérifier si un nom d'utilisateur existe déjà
         * @return bool
         */
        public function usernameExists() {
            $query = "SELECT id FROM " . $this->table_name . " WHERE username = :username LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":username", $this->username);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        }
        
        /**
         * Vérifier si un compte est verrouillé
         * @param string $email
         * @return bool
         */
        public function isAccountLocked($email) {
            $query = "SELECT login_attempts, locked_until FROM " . $this->table_name . " 
                    WHERE email = :email LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Vérifier si le nombre de tentatives est dépassé
                if ($row['login_attempts'] >= Config::MAX_LOGIN_ATTEMPTS) {
                    // Vérifier si le verrouillage est encore actif
                    if ($row['locked_until'] && strtotime($row['locked_until']) > time()) {
                        return true;
                    }
                }
            }
            
            return false;
        }
        
        /**
         * Incrémenter les tentatives de connexion
         * @param string $email
         */
        public function incrementLoginAttempts($email) {
            $query = "UPDATE " . $this->table_name . " 
                    SET login_attempts = login_attempts + 1,
                        locked_until = CASE 
                            WHEN login_attempts + 1 >= :max_attempts THEN DATE_ADD(NOW(), INTERVAL 30 MINUTE)
                            ELSE locked_until 
                        END
                    WHERE email = :email";
            
            $stmt = $this->conn->prepare($query);
            $max_attempts = Config::MAX_LOGIN_ATTEMPTS;
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":max_attempts", $max_attempts);
            $stmt->execute();
        }
        
        /**
         * Réinitialiser les tentatives de connexion
         * @param string $email
         */
        public function resetLoginAttempts($email) {
            $query = "UPDATE " . $this->table_name . " 
                    SET login_attempts = 0, locked_until = NULL 
                    WHERE email = :email";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
        }
        
        /**
         * Mettre à jour la dernière connexion
         * @param string $user_id
         */
        public function updateLastLogin($user_id) {
            $query = "UPDATE " . $this->table_name . " 
                    SET last_login = NOW() 
                    WHERE id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
        }
        
        /**
         * Obtenir les informations d'un utilisateur par son ID
         * @param string $user_id
         * @return bool
         */
        public function getById($user_id) {
            $query = "SELECT id, username, email, first_name, last_name, role, is_active, 
                    email_verified, last_login, created_at, updated_at, avatar
                    FROM " . $this->table_name . " 
                    WHERE id = :user_id LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $this->id = $row['id'];
                $this->username = $row['username'];
                $this->email = $row['email'];
                $this->first_name = $row['first_name'];
                $this->last_name = $row['last_name'];
                $this->role = $row['role'];
                $this->is_active = $row['is_active'];
                $this->email_verified = $row['email_verified'];
                $this->last_login = $row['last_login'];
                $this->created_at = $row['created_at'];
                $this->updated_at = $row['updated_at'];
                $this->avatar = isset($row['avatar']) ? $row['avatar'] : '';
                
                return true;
            }
            
            return false;
        }
        
        /**
         * Mettre à jour les informations de l'utilisateur
         * @return bool
         */
        public function update() {
            $query = "UPDATE " . $this->table_name . "
                    SET username = :username, email = :email, first_name = :first_name, 
                        last_name = :last_name, updated_at = NOW()
                    WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            // Nettoyer les valeurs
            $this->username = sanitize_input($this->username);
            $this->email = sanitize_input($this->email);
            $this->first_name = sanitize_input($this->first_name);
            $this->last_name = sanitize_input($this->last_name);
            
            $stmt->bindParam(":id", $this->id);
            $stmt->bindParam(":username", $this->username);
            $stmt->bindParam(":email", $this->email);
            $stmt->bindParam(":first_name", $this->first_name);
            $stmt->bindParam(":last_name", $this->last_name);
            
            return $stmt->execute();
        }
        
        /**
         * Mettre à jour le mot de passe
         * @param string $new_password
         * @return bool
         */
        public function updatePassword($new_password) {
            $hashed_password = Config::hashPassword($new_password);
            
            $query = "UPDATE " . $this->table_name . "
                    SET password = :password, updated_at = NOW()
                    WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $this->id);
            $stmt->bindParam(":password", $hashed_password);
            
            return $stmt->execute();
        }
        
        /**
         * Vérifier le mot de passe actuel
         * @param string $current_password
         * @return bool
         */
        public function verifyCurrentPassword($current_password) {
            $query = "SELECT password FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $this->id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                return Config::verifyPassword($current_password, $row['password']);
            }
            
            return false;
        }
        
        /**
         * Créer les préférences par défaut pour l'utilisateur
         */
        private function createDefaultPreferences() {
            $query = "INSERT INTO user_preferences (user_id, theme, language, notifications_enabled, 
                    email_notifications, created_at)
                    VALUES (:user_id, 'light', 'fr', 1, 1, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $this->id);
            $stmt->execute();
        }
        
        /**
         * Obtenir tous les utilisateurs (pour l'admin)
         * @param int $limit
         * @param int $offset
         * @return PDOStatement
         */
        public function getAll($limit = 50, $offset = 0) {
            $query = "SELECT id, username, email, first_name, last_name, role, is_active, 
                    email_verified, last_login, created_at
                    FROM " . $this->table_name . "
                    ORDER BY created_at DESC
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            $limit = (int)$limit; $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $offset = (int)$offset; $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        }
        
        /**
         * Compter le nombre total d'utilisateurs
         * @return int
         */
        public function countAll() {
            $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['total'];
        }
        
        /**
         * Activer/Désactiver un utilisateur
         * @param string $user_id
         * @param bool $is_active
         * @return bool
         */
        public function setActive($user_id, $is_active) {
            $query = "UPDATE " . $this->table_name . "
                    SET is_active = :is_active, updated_at = NOW()
                    WHERE id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $is_active = (int)$is_active; $stmt->bindValue(":is_active", $is_active, PDO::PARAM_INT);
            
            return $stmt->execute();
        }
        
        /**
         * Supprimer un utilisateur
         * @param string $user_id
         * @return bool
         */
        public function delete($user_id) {
            // Démarrer une transaction pour la suppression en cascade
            $this->conn->beginTransaction();
            
            try {
                // Supprimer les préférences
                $query = "DELETE FROM user_preferences WHERE user_id = :user_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":user_id", $user_id);
                $stmt->execute();
                
                // Supprimer les favoris
                $query = "DELETE FROM favorites WHERE user_id = :user_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":user_id", $user_id);
                $stmt->execute();
                
                // Supprimer l'utilisateur
                $query = "DELETE FROM " . $this->table_name . " WHERE id = :user_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":user_id", $user_id);
                $stmt->execute();
                
                $this->conn->commit();
                return true;
                
            } catch (Exception $e) {
                $this->conn->rollBack();
                error_log("Erreur suppression utilisateur: " . $e->getMessage());
                return false;
            }
        }
    }
    ?>