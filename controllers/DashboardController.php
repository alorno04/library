<?php
/**
 * BIBLIOTHÈQUE NUMÉRIQUE AKANATE
 * Contrôleur de Tableau de Bord
 * Gère les statistiques et données du dashboard
 */

// Empêcher l'accès direct au fichier
if (!defined('AKANATE_ACCESS')) {
    exit('Accès direct interdit');
}

require_once '../config/database.php';
require_once '../models/User.php';
require_once '../models/Book.php';

class DashboardController {
    private $db;
    private $user;
    private $book;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->user = new User($this->db);
        $this->book = new Book($this->db);
    }
    
    /**
     * Récupère les statistiques générales
     * @return array
     */
    public function getStatistics() {
        try {
            $stats = [];
            
            // Statistiques utilisateurs
            $stats['total_users'] = $this->getTotalUsers();
            $stats['active_users'] = $this->getActiveUsers();
            $stats['new_users_today'] = $this->getNewUsersToday();
            $stats['new_users_week'] = $this->getNewUsersWeek();
            
            // Statistiques livres
            $stats['total_books'] = $this->getTotalBooks();
            $stats['active_books'] = $this->getActiveBooks();
            $stats['total_downloads'] = $this->getTotalDownloads();
            $stats['total_ratings'] = $this->getTotalRatings();
            
            // Statistiques système
            $stats['storage_used'] = $this->getStorageUsed();
            $stats['avg_rating'] = $this->getAverageRating();
            
            return ['success' => true, 'stats' => $stats];
            
        } catch (Exception $e) {
            error_log("Erreur statistiques: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la récupération des statistiques'];
        }
    }
    
    /**
     * Récupère les utilisateurs récents
     * @param int $limit Nombre d'utilisateurs à récupérer
     * @return array
     */
    public function getRecentUsers($limit = 5) {
        try {
            $query = "SELECT id, username, email, role, created_at, last_login 
                     FROM users 
                     ORDER BY created_at DESC 
                     LIMIT :limit";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erreur utilisateurs récents: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Récupère les livres populaires
     * @param int $limit Nombre de livres à récupérer
     * @return array
     */
    public function getPopularBooks($limit = 5) {
        try {
            $query = "SELECT id, title, author, category, download_count, average_rating 
                     FROM books 
                     WHERE is_active = 1 
                     ORDER BY download_count DESC, average_rating DESC 
                     LIMIT :limit";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erreur livres populaires: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Récupère les activités récentes
     * @param int $limit Nombre d'activités à récupérer
     * @return array
     */
    public function getRecentActivities($limit = 10) {
        try {
            $query = "SELECT ua.activity_type, ua.description, u.username, ua.created_at 
                     FROM user_activities ua 
                     JOIN users u ON ua.user_id = u.id 
                     ORDER BY ua.created_at DESC 
                     LIMIT :limit";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erreur activités récentes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Récupère les données pour les graphiques
     * @return array
     */
    public function getChartData() {
        try {
            $data = [];
            
            // Données mensuelles des inscriptions
            $data['monthly_registrations'] = $this->getMonthlyRegistrations();
            
            // Données mensuelles des téléchargements
            $data['monthly_downloads'] = $this->getMonthlyDownloads();
            
            // Répartition par catégorie
            $data['category_distribution'] = $this->getCategoryDistribution();
            
            // Données journalières des 30 derniers jours
            $data['daily_activity'] = $this->getDailyActivity();
            
            return ['success' => true, 'data' => $data];
            
        } catch (Exception $e) {
            error_log("Erreur graphiques: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la récupération des données'];
        }
    }
    
    // Méthodes privées pour les statistiques
    
    private function getTotalUsers() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM users");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    private function getActiveUsers() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    private function getNewUsersToday() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    private function getNewUsersWeek() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    private function getTotalBooks() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM books");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    private function getActiveBooks() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM books WHERE is_active = 1");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    private function getTotalDownloads() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM downloads");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    private function getTotalRatings() {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM ratings");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    private function getStorageUsed() {
        $stmt = $this->db->query("SELECT SUM(file_size) as total FROM books WHERE file_size IS NOT NULL");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?: 0;
    }
    
    private function getAverageRating() {
        $stmt = $this->db->query("SELECT AVG(rating) as avg FROM ratings");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return round($result['avg'] ?: 0, 2);
    }
    
    private function getMonthlyRegistrations() {
        $query = "SELECT MONTH(created_at) as month, COUNT(*) as count 
                 FROM users 
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                 GROUP BY MONTH(created_at)
                 ORDER BY month";
        
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getMonthlyDownloads() {
        $query = "SELECT MONTH(created_at) as month, COUNT(*) as count 
                 FROM downloads 
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                 GROUP BY MONTH(created_at)
                 ORDER BY month";
        
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getCategoryDistribution() {
        $query = "SELECT category, COUNT(*) as count 
                 FROM books 
                 WHERE is_active = 1 
                 GROUP BY category 
                 ORDER BY count DESC";
        
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getDailyActivity() {
        $query = "SELECT DATE(created_at) as date, COUNT(*) as count 
                 FROM user_activities 
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                 GROUP BY DATE(created_at)
                 ORDER BY date";
        
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
