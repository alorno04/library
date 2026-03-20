<?php
/**
 * BIBLIOTHÈQUE NUMÉRIQUE AKANATE
 * Contrôleur de Gestion des Livres
 * Gère les opérations CRUD sur les livres
 */

// Empêcher l'accès direct au fichier
if (!defined('AKANATE_ACCESS')) {
    exit('Accès direct interdit');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Book.php';

class BookController {
    private $book;
    
    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->book = new Book($db);
    }
    
    /**
     * Récupère tous les livres actifs
     * @param int $page Page actuelle
     * @param int $limit Nombre de livres par page
     * @return array
     */
    public function getAllBooks($page = 1, $limit = 12) {
        try {
            $offset = ($page - 1) * $limit;
            // Book::readAll() attend (limit, offset, filters)
            return $this->book->readAll($limit, $offset);
        } catch (Exception $e) {
            error_log("Erreur récupération livres: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la récupération des livres'];
        }
    }
    
    /**
     * Récupère un livre spécifique
     * @param int $id ID du livre
     * @return array
     */
    public function getBook($id) {
        try {
            if (empty($id) || !is_numeric($id)) {
                return ['success' => false, 'message' => 'ID de livre invalide'];
            }
            
            // readOne() hydrate l'objet $book et retourne bool
            $found = $this->book->readOne($id);
            
            if ($found) {
                // Récupérer les propriétés depuis l'objet hydraté
                return ['success' => true, 'book' => [
                    'id'             => $this->book->id,
                    'title'          => $this->book->title,
                    'slug'           => $this->book->slug,
                    'author'         => $this->book->author,
                    'isbn'           => $this->book->isbn,
                    'publisher'      => $this->book->publisher,
                    'description'    => $this->book->description,
                    'excerpt'        => $this->book->excerpt,
                    'cover_image'    => $this->book->cover_image,
                    'file_path'      => $this->book->file_path,
                    'file_size'      => $this->book->file_size,
                    'category_id'    => $this->book->category_id,
                    'is_free'        => $this->book->is_free,
                    'price'          => $this->book->price,
                    'download_count' => $this->book->download_count,
                    'view_count'     => $this->book->view_count,
                    'average_rating' => $this->book->average_rating,
                    'tags'           => $this->book->tags,
                    'created_at'     => $this->book->created_at,
                ]];
            } else {
                return ['success' => false, 'message' => 'Livre non trouvé'];
            }
            
        } catch (Exception $e) {
            error_log("Erreur récupération livre: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la récupération du livre'];
        }
    }
    
    /**
     * Recherche des livres
     * @param string $query Terme de recherche
     * @param string $category Catégorie (optionnel)
     * @return array
     */
    public function searchBooks($query, $category = null) {
        try {
            if (empty($query)) {
                return ['success' => false, 'message' => 'Veuillez entrer un terme de recherche'];
            }
            
            $results = $this->book->search($query, $category);
            return ['success' => true, 'books' => $results];
            
        } catch (Exception $e) {
            error_log("Erreur recherche livres: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la recherche'];
        }
    }
    
    /**
     * Ajoute un nouveau livre (admin seulement)
     * @param array $data Données du livre
     * @return array
     */
    public function addBook($data) {
        try {
            // Validation des données
            $required = ['title', 'author', 'category_id', 'description'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return ['success' => false, 'message' => "Le champ $field est requis"];
                }
            }
            
            // Traitement de l'upload du fichier
            if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = $this->handleFileUpload($_FILES['pdf_file']);
                if (!$uploadResult['success']) {
                    return $uploadResult;
                }
                $data['file_path'] = $uploadResult['file_path'];
                $data['file_size'] = $uploadResult['file_size'];
            }
            
            // Hydrater le modèle Book avec les données (create() lit $this->*)
            $this->book->title            = $data['title'];
            $this->book->author           = $data['author'];
            $this->book->isbn             = $data['isbn'] ?? null;
            $this->book->publisher        = $data['publisher'] ?? null;
            $this->book->publication_date = $data['publication_date'] ?? null;
            $this->book->language         = $data['language'] ?? 'fr';
            $this->book->pages            = $data['pages'] ?? null;
            $this->book->description      = $data['description'];
            $this->book->excerpt          = $data['excerpt'] ?? null;
            $this->book->cover_image      = $data['cover_image'] ?? null;
            $this->book->file_path        = $data['file_path'] ?? null;
            $this->book->file_size        = $data['file_size'] ?? null;
            $this->book->file_type        = $data['file_type'] ?? 'pdf';
            $this->book->category_id      = $data['category_id'];
            $this->book->block_type       = $data['block_type'] ?? null;
            $this->book->is_free          = $data['is_free'] ?? 1;
            $this->book->price            = $data['price'] ?? 0;
            $this->book->is_featured      = $data['is_featured'] ?? 0;
            $this->book->is_active        = $data['is_active'] ?? 1;
            $this->book->tags             = $data['tags'] ?? [];
            
            $result = $this->book->create();
            
            if ($result) {
                return ['success' => true, 'message' => 'Livre ajouté avec succès'];
            } else {
                return ['success' => false, 'message' => 'Erreur lors de l\'ajout du livre'];
            }
            
        } catch (Exception $e) {
            error_log("Erreur ajout livre: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur système - Veuillez réessayer'];
        }
    }
    
    /**
     * Met à jour un livre (admin seulement)
     * @param int $id ID du livre
     * @param array $data Données à mettre à jour
     * @return array
     */
    public function updateBook($id, $data) {
        try {
            if (empty($id) || !is_numeric($id)) {
                return ['success' => false, 'message' => 'ID de livre invalide'];
            }
            
            // Vérifier si le livre existe et hydrater l'objet
            if (!$this->book->readOne($id)) {
                return ['success' => false, 'message' => 'Livre non trouvé'];
            }
            
            // Écraser seulement les champs fournis (update() lit $this->*)
            if (isset($data['title']))            $this->book->title            = $data['title'];
            if (isset($data['author']))           $this->book->author           = $data['author'];
            if (isset($data['isbn']))             $this->book->isbn             = $data['isbn'];
            if (isset($data['publisher']))        $this->book->publisher        = $data['publisher'];
            if (isset($data['publication_date'])) $this->book->publication_date = $data['publication_date'];
            if (isset($data['language']))         $this->book->language         = $data['language'];
            if (isset($data['pages']))            $this->book->pages            = $data['pages'];
            if (isset($data['description']))      $this->book->description      = $data['description'];
            if (isset($data['excerpt']))          $this->book->excerpt          = $data['excerpt'];
            if (isset($data['cover_image']))      $this->book->cover_image      = $data['cover_image'];
            if (isset($data['category_id']))      $this->book->category_id      = $data['category_id'];
            if (isset($data['block_type']))       $this->book->block_type       = $data['block_type'];
            if (isset($data['is_free']))          $this->book->is_free          = $data['is_free'];
            if (isset($data['price']))            $this->book->price            = $data['price'];
            if (isset($data['is_featured']))      $this->book->is_featured      = $data['is_featured'];
            if (isset($data['is_active']))        $this->book->is_active        = $data['is_active'];
            if (isset($data['tags']))             $this->book->tags             = $data['tags'];
            
            $result = $this->book->update();
            
            if ($result) {
                return ['success' => true, 'message' => 'Livre mis à jour avec succès'];
            } else {
                return ['success' => false, 'message' => 'Erreur lors de la mise à jour'];
            }
            
        } catch (Exception $e) {
            error_log("Erreur mise à jour livre: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur système - Veuillez réessayer'];
        }
    }
    
    /**
     * Supprime un livre (admin seulement)
     * @param int $id ID du livre
     * @return array
     */
    public function deleteBook($id) {
        try {
            if (empty($id) || !is_numeric($id)) {
                return ['success' => false, 'message' => 'ID de livre invalide'];
            }
            
            // Récupérer les infos du livre pour supprimer le fichier
            $book = $this->book->readOne($id);
            if ($book && !empty($book['file_path'])) {
                $this->deleteFile($book['file_path']);
            }
            
            $result = $this->book->delete($id);
            
            if ($result) {
                return ['success' => true, 'message' => 'Livre supprimé avec succès'];
            } else {
                return ['success' => false, 'message' => 'Erreur lors de la suppression'];
            }
            
        } catch (Exception $e) {
            error_log("Erreur suppression livre: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur système - Veuillez réessayer'];
        }
    }
    
    /**
     * Gère l'upload de fichiers PDF
     * @param array $file Données du fichier uploadé
     * @return array
     */
    private function handleFileUpload($file) {
        try {
            // Validation du fichier
            $allowedTypes = ['application/pdf'];
            $maxSize = 50 * 1024 * 1024; // 50MB
            
            if (!in_array($file['type'], $allowedTypes)) {
                return ['success' => false, 'message' => 'Seuls les fichiers PDF sont autorisés'];
            }
            
            if ($file['size'] > $maxSize) {
                return ['success' => false, 'message' => 'Le fichier ne doit pas dépasser 50MB'];
            }
            
            // Génération d'un nom de fichier unique
            $fileName = uniqid('book_', true) . '.pdf';
            $uploadPath = '../uploads/' . $fileName;
            
            // Déplacement du fichier
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                return [
                    'success' => true,
                    'file_path' => $fileName,
                    'file_size' => $file['size']
                ];
            } else {
                return ['success' => false, 'message' => 'Erreur lors de l\'upload du fichier'];
            }
            
        } catch (Exception $e) {
            error_log("Erreur upload fichier: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de l\'upload'];
        }
    }
    
    /**
     * Supprime un fichier physique
     * @param string $filePath Chemin du fichier
     */
    private function deleteFile($filePath) {
        $fullPath = '../uploads/' . $filePath;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }
    
    /**
     * Incrémente le compteur de téléchargements
     * @param int $bookId ID du livre
     * @return array
     */
    public function incrementDownload($bookId) {
        try {
            $result = $this->book->incrementDownloadCount($bookId);
            return ['success' => $result];
        } catch (Exception $e) {
            error_log("Erreur incrément téléchargement: " . $e->getMessage());
            return ['success' => false];
        }
    }
}