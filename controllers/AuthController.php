<?php
/**
 * BIBLIOTHÈQUE NUMÉRIQUE AKANATE
 * Contrôleur d'Authentification
 * Gère la connexion, déconnexion et sessions utilisateurs
 */

// Empêcher l'accès direct au fichier
if (!defined('AKANATE_ACCESS')) {
    exit('Accès direct interdit');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $user;
    
    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->user = new User($db);
    }
    
    /**
     * Traite la tentative de connexion
     * @param string $email Email de l'utilisateur
     * @param string $password Mot de passe
     * @return array Résultat de la connexion
     */
    public function login($email, $password) {
        try {
            // Validation des entrées
            if (empty($email) || empty($password)) {
                return ['success' => false, 'message' => 'Veuillez remplir tous les champs'];
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Email invalide'];
            }
            
            // Tentative de connexion — User::login() retourne bool et hydrate l'objet
            $loginSuccess = $this->user->login($email, $password);
            
            if ($loginSuccess) {
                // La session est déjà démarrée dans database.php ; on régénère juste l'ID
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                session_regenerate_id(true);

                // Clés de session homogènes avec login.php
                $_SESSION['user_id']       = $this->user->id;
                $_SESSION['user_email']    = $this->user->email;
                $_SESSION['username']      = $this->user->username;
                $_SESSION['first_name']    = $this->user->first_name;
                $_SESSION['last_name']     = $this->user->last_name;
                $_SESSION['user_role']     = $this->user->role;
                $_SESSION['logged_in']     = true;
                $_SESSION['login_time']    = time();
                $_SESSION['last_activity'] = time();
                
                return ['success' => true, 'redirect' => $this->getRedirectUrl()];
            }
            
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
            
        } catch (Exception $e) {
            error_log("Erreur connexion: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Déconnecte l'utilisateur
     */
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Détruire toutes les variables de session
        $_SESSION = array();
        
        // Détruire le cookie de session
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Détruire la session
        session_destroy();
        
        return ['success' => true, 'redirect' => '../index.php'];
    }
    
    /**
     * Vérifie si l'utilisateur est connecté
     * @return bool
     */
    public function isLoggedIn() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Vérifie si l'utilisateur est administrateur
     * @return bool
     */
    public function isAdmin() {
        return $this->isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }
    
    /**
     * Obtient l'URL de redirection selon le rôle
     * @return string
     */
    private function getRedirectUrl() {
        if ($this->isAdmin()) {
            return '../dashboard_admin.php';
        } else {
            return '../index.php'; // Rediriger vers l'accueil pour les utilisateurs normaux
        }
    }
    
    /**
     * Protège une page - redirige si non connecté
     * @param string $role Rôle requis (optionnel)
     */
    public function protectPage($role = null) {
        if (!$this->isLoggedIn()) {
            header('Location: ../login.php');
            exit;
        }
        
        if ($role && !$this->hasRole($role)) {
            header('Location: ../index.php');
            exit;
        }
    }
    
    /**
     * Vérifie si l'utilisateur a un rôle spécifique
     * @param string $role
     * @return bool
     */
    private function hasRole($role) {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
    }
}