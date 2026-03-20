    <?php
    /**
     * BIBLIOTHÈQUE NUMÉRIQUE AKANATE
     * Modèle Livre - Gestion des livres et fonctionnalités principales
     */

    require_once __DIR__ . '/../config/database.php';

    class Book {
        private $conn;
        private $table_name = "books";
        
        // Propriétés du livre
        public $id;
        public $title;
        public $slug;
        public $author;
        public $isbn;
        public $publisher;
        public $publication_date;
        public $language;
        public $pages;
        public $description;
        public $excerpt;
        public $cover_image;
        public $file_path;
        public $file_size;
        public $file_type;
        public $category_id;
        public $block_type;
        public $is_free;
        public $price;
        public $download_count;
        public $view_count;
        public $average_rating;
        public $rating_count;
        public $is_featured;
        public $is_active;
        public $tags;
        public $created_at;
        public $updated_at;
        
        public function __construct($db) {
            $this->conn = $db;
        }
        
        /**
         * Créer un nouveau livre
         * @return bool
         */
        public function create() {
            try {
                // Générer un UUID si non défini
                if (empty($this->id)) {
                    $this->id = generate_uuid();
                }
                
                // Générer un slug unique
                if (empty($this->slug)) {
                    $this->slug = $this->generateUniqueSlug($this->title);
                }
                
                $query = "INSERT INTO " . $this->table_name . "
                        (id, title, slug, author, isbn, publisher, publication_date, language, 
                        pages, description, excerpt, cover_image, file_path, file_size, file_type,
                        category_id, block_type, is_free, price, is_featured, is_active, tags, created_at)
                        VALUES
                        (:id, :title, :slug, :author, :isbn, :publisher, :publication_date, :language,
                        :pages, :description, :excerpt, :cover_image, :file_path, :file_size, :file_type,
                        :category_id, :block_type, :is_free, :price, :is_featured, :is_active, :tags, NOW())";
                
                $stmt = $this->conn->prepare($query);
                
                // Nettoyer et lier les valeurs
                $this->title = sanitize_input($this->title);
                $this->author = sanitize_input($this->author);
                $this->publisher = sanitize_input($this->publisher);
                $this->description = sanitize_input($this->description);
                $this->excerpt = sanitize_input($this->excerpt);
                
                $stmt->bindParam(":id", $this->id);
                $stmt->bindParam(":title", $this->title);
                $stmt->bindParam(":slug", $this->slug);
                $stmt->bindParam(":author", $this->author);
                $stmt->bindParam(":isbn", $this->isbn);
                $stmt->bindParam(":publisher", $this->publisher);
                $stmt->bindParam(":publication_date", $this->publication_date);
                $stmt->bindParam(":language", $this->language);
                $stmt->bindParam(":pages", $this->pages);
                $stmt->bindParam(":description", $this->description);
                $stmt->bindParam(":excerpt", $this->excerpt);
                $stmt->bindParam(":cover_image", $this->cover_image);
                $stmt->bindParam(":file_path", $this->file_path);
                $stmt->bindParam(":file_size", $this->file_size);
                $stmt->bindParam(":file_type", $this->file_type);
                $stmt->bindParam(":category_id", $this->category_id);
                $stmt->bindParam(":block_type", $this->block_type);
                $stmt->bindParam(":is_free", $this->is_free);
                $stmt->bindParam(":price", $this->price);
                $stmt->bindParam(":is_featured", $this->is_featured);
                $stmt->bindParam(":is_active", $this->is_active);
                
                // Gérer les tags (JSON)
                if (is_array($this->tags)) {
                    $tags_json = json_encode($this->tags);
                    $stmt->bindParam(":tags", $tags_json);
                } else {
                    $stmt->bindParam(":tags", $this->tags);
                }
                
                return $stmt->execute();
                
            } catch (PDOException $e) {
                error_log("Erreur création livre: " . $e->getMessage());
                throw new Exception("Erreur lors de la création du livre");
            }
        }
        
        /**
         * Lire un livre par son ID
         * @param string $id
         * @return bool
         */
        public function readOne($id) {
            $query = "SELECT b.*, c.name as category_name 
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.id = :id AND b.is_active = 1 LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Définir toutes les propriétés
                $this->id = $row['id'];
                $this->title = $row['title'];
                $this->slug = $row['slug'];
                $this->author = $row['author'];
                $this->isbn = $row['isbn'];
                $this->publisher = $row['publisher'];
                $this->publication_date = $row['publication_date'];
                $this->language = $row['language'];
                $this->pages = $row['pages'];
                $this->description = $row['description'];
                $this->excerpt = $row['excerpt'];
                $this->cover_image = $row['cover_image'];
                $this->file_path = $row['file_path'];
                $this->file_size = $row['file_size'];
                $this->file_type = $row['file_type'];
                $this->category_id = $row['category_id'];
                $this->block_type = $row['block_type'];
                $this->is_free = $row['is_free'];
                $this->price = $row['price'];
                $this->download_count = $row['download_count'];
                $this->view_count = $row['view_count'];
                $this->average_rating = $row['average_rating'];
                $this->rating_count = $row['rating_count'];
                $this->is_featured = $row['is_featured'];
                $this->is_active = $row['is_active'];
                $this->tags = json_decode(isset($row['tags']) ? $row['tags'] : '[]', true);
                $this->created_at = $row['created_at'];
                $this->updated_at = $row['updated_at'];
                
                return true;
            }
            
            return false;
        }
        
        /**
         * Lire un livre par son slug
         * @param string $slug
         * @return bool
         */
        public function readBySlug($slug) {
            $query = "SELECT b.*, c.name as category_name 
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.slug = :slug AND b.is_active = 1 LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":slug", $slug);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                // Hydrater directement l'objet sans refaire une requête
                $this->id              = $row['id'];
                $this->title           = $row['title'];
                $this->slug            = $row['slug'];
                $this->author          = $row['author'];
                $this->isbn            = $row['isbn'];
                $this->publisher       = $row['publisher'];
                $this->publication_date = $row['publication_date'];
                $this->language        = $row['language'];
                $this->pages           = $row['pages'];
                $this->description     = $row['description'];
                $this->excerpt         = $row['excerpt'];
                $this->cover_image     = $row['cover_image'];
                $this->file_path       = $row['file_path'];
                $this->file_size       = $row['file_size'];
                $this->file_type       = $row['file_type'];
                $this->category_id     = $row['category_id'];
                $this->block_type      = $row['block_type'];
                $this->is_free         = $row['is_free'];
                $this->price           = $row['price'];
                $this->download_count  = $row['download_count'];
                $this->view_count      = $row['view_count'];
                $this->average_rating  = $row['average_rating'];
                $this->rating_count    = $row['rating_count'];
                $this->is_featured     = $row['is_featured'];
                $this->is_active       = $row['is_active'];
                $this->tags            = json_decode(isset($row['tags']) ? $row['tags'] : '[]', true);
                $this->created_at      = $row['created_at'];
                $this->updated_at      = $row['updated_at'];
                return true;
            }
            
            return false;
        }
        
        /**
         * Lister les livres avec pagination et filtres
         * @param int $limit
         * @param int $offset
         * @param array $filters
         * @return PDOStatement
         */
        public function readAll($limit = 20, $offset = 0, $filters = []) {
            $query = "SELECT b.*, c.name as category_name 
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.is_active = 1";
            
            $params = [];
            
            // Ajouter les filtres
            if (!empty($filters['category_id'])) {
                $query .= " AND b.category_id = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }
            
            if (!empty($filters['block_type'])) {
                $query .= " AND b.block_type = :block_type";
                $params[':block_type'] = $filters['block_type'];
            }
            
            if (!empty($filters['is_free'])) {
                $query .= " AND b.is_free = :is_free";
                $params[':is_free'] = $filters['is_free'];
            }
            
            if (!empty($filters['search'])) {
                $query .= " AND (b.title LIKE :search OR b.author LIKE :search OR b.description LIKE :search)";
                $params[':search'] = '%' . $filters['search'] . '%';
            }
            
            // Ordre — whitelist pour éviter toute injection SQL
            $allowedOrders     = ['created_at', 'title', 'author', 'download_count', 'average_rating', 'view_count'];
            $allowedDirections = ['ASC', 'DESC'];

            $order     = in_array(isset($filters['order'])     ? $filters['order']     : '', $allowedOrders)     ? $filters['order']                    : 'created_at';
            $direction = in_array(strtoupper(isset($filters['direction']) ? $filters['direction'] : ''), $allowedDirections) ? strtoupper($filters['direction']) : 'DESC';
            $query .= " ORDER BY b.{$order} {$direction}";
            
            // Pagination
            $query .= " LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            
            // Lier les paramètres
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            
            return $stmt;
        }
        
        /**
         * Compter le nombre total de livres (avec filtres)
         * @param array $filters
         * @return int
         */
        public function countAll($filters = []) {
            $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE is_active = 1";
            
            $params = [];
            
            if (!empty($filters['category_id'])) {
                $query .= " AND category_id = :category_id";
                $params[':category_id'] = $filters['category_id'];
            }
            
            if (!empty($filters['block_type'])) {
                $query .= " AND block_type = :block_type";
                $params[':block_type'] = $filters['block_type'];
            }
            
            if (!empty($filters['is_free'])) {
                $query .= " AND is_free = :is_free";
                $params[':is_free'] = $filters['is_free'];
            }
            
            if (!empty($filters['search'])) {
                $query .= " AND (title LIKE :search OR author LIKE :search OR description LIKE :search)";
                $params[':search'] = '%' . $filters['search'] . '%';
            }
            
            $stmt = $this->conn->prepare($query);
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            $stmt->execute();
            
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['total'];
        }
        
        /**
         * Mettre à jour un livre
         * @return bool
         */
        public function update() {
            $query = "UPDATE " . $this->table_name . "
                    SET title = :title, slug = :slug, author = :author, isbn = :isbn,
                        publisher = :publisher, publication_date = :publication_date, language = :language,
                        pages = :pages, description = :description, excerpt = :excerpt,
                        cover_image = :cover_image, category_id = :category_id, block_type = :block_type,
                        is_free = :is_free, price = :price, is_featured = :is_featured,
                        is_active = :is_active, tags = :tags, updated_at = NOW()
                    WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            // Nettoyer les valeurs
            $this->title = sanitize_input($this->title);
            $this->author = sanitize_input($this->author);
            $this->publisher = sanitize_input($this->publisher);
            $this->description = sanitize_input($this->description);
            $this->excerpt = sanitize_input($this->excerpt);
            
            $stmt->bindParam(":id", $this->id);
            $stmt->bindParam(":title", $this->title);
            $stmt->bindParam(":slug", $this->slug);
            $stmt->bindParam(":author", $this->author);
            $stmt->bindParam(":isbn", $this->isbn);
            $stmt->bindParam(":publisher", $this->publisher);
            $stmt->bindParam(":publication_date", $this->publication_date);
            $stmt->bindParam(":language", $this->language);
            $stmt->bindParam(":pages", $this->pages);
            $stmt->bindParam(":description", $this->description);
            $stmt->bindParam(":excerpt", $this->excerpt);
            $stmt->bindParam(":cover_image", $this->cover_image);
            $stmt->bindParam(":category_id", $this->category_id);
            $stmt->bindParam(":block_type", $this->block_type);
            $stmt->bindParam(":is_free", $this->is_free);
            $stmt->bindParam(":price", $this->price);
            $stmt->bindParam(":is_featured", $this->is_featured);
            $stmt->bindParam(":is_active", $this->is_active);
            
            // Gérer les tags
            if (is_array($this->tags)) {
                $tags_json = json_encode($this->tags);
                $stmt->bindParam(":tags", $tags_json);
            } else {
                $stmt->bindParam(":tags", $this->tags);
            }
            
            return $stmt->execute();
        }
        
        /**
         * Supprimer un livre
         * @param string $id
         * @return bool
         */
        public function delete($id) {
            $this->conn->beginTransaction();
            
            try {
                // Supprimer les enregistrements associés
                $tables = ['favorites', 'ratings', 'reading_progress', 'downloads', 'reading_sessions', 'comments'];
                
                foreach ($tables as $table) {
                    $query = "DELETE FROM {$table} WHERE book_id = :book_id";
                    $stmt = $this->conn->prepare($query);
                    $stmt->bindParam(":book_id", $id);
                    $stmt->execute();
                }
                
                // Supprimer le livre
                $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":id", $id);
                $stmt->execute();
                
                $this->conn->commit();
                return true;
                
            } catch (Exception $e) {
                $this->conn->rollBack();
                error_log("Erreur suppression livre: " . $e->getMessage());
                return false;
            }
        }
        
        /**
         * Incrémenter le compteur de vues
         * @param string $book_id
         * @return bool
         */
        public function incrementViewCount($book_id) {
            $query = "UPDATE " . $this->table_name . " 
                    SET view_count = view_count + 1 
                    WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $book_id);
            
            return $stmt->execute();
        }
        
        /**
         * Incrémenter le compteur de téléchargements
         * @param string $book_id
         * @return bool
         */
        public function incrementDownloadCount($book_id) {
            $query = "UPDATE " . $this->table_name . " 
                    SET download_count = download_count + 1 
                    WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $book_id);
            
            return $stmt->execute();
        }
        
        /**
         * Obtenir les livres populaires
         * @param int $limit
         * @return PDOStatement
         */
        public function getPopularBooks($limit = 10) {
            $query = "SELECT b.*, c.name as category_name 
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.is_active = 1 
                    ORDER BY b.download_count DESC, b.average_rating DESC
                    LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        }
        
        /**
         * Obtenir les livres récents
         * @param int $limit
         * @return PDOStatement
         */
        public function getRecentBooks($limit = 10) {
            $query = "SELECT b.*, c.name as category_name 
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.is_active = 1 
                    ORDER BY b.created_at DESC
                    LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        }
        
        /**
         * Obtenir les livres vedettes
         * @param int $limit
         * @return PDOStatement
         */
        public function getFeaturedBooks($limit = 6) {
            $query = "SELECT b.*, c.name as category_name 
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.is_active = 1 AND b.is_featured = 1
                    ORDER BY b.created_at DESC
                    LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        }
        
        /**
         * Obtenir les livres par bloc
         * @param string $block_type
         * @param int $limit
         * @return PDOStatement
         */
        public function getBooksByBlock($block_type, $limit = 10) {
            $query = "SELECT b.*, c.name as category_name 
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.is_active = 1 AND b.block_type = :block_type
                    ORDER BY b.created_at DESC
                    LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":block_type", $block_type);
            $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        }
        
        /**
         * Rechercher des livres
         * @param string $search_term
         * @param int $limit
         * @return PDOStatement
         */
        public function searchBooks($search_term, $limit = 20) {
            $query = "SELECT b.*, c.name as category_name,
                    MATCH(b.title, b.author, b.description) AGAINST(:search_term IN NATURAL LANGUAGE MODE) as relevance
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.is_active = 1 AND (
                        MATCH(b.title, b.author, b.description) AGAINST(:search_term IN NATURAL LANGUAGE MODE) OR
                        b.title LIKE :search_like OR
                        b.author LIKE :search_like
                    )
                    ORDER BY relevance DESC, b.average_rating DESC
                    LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $search_like = '%' . $search_term . '%';
            
            $stmt->bindParam(":search_term", $search_term);
            $stmt->bindParam(":search_like", $search_like);
            $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        }
        
        /**
         * Obtenir les suggestions de livres pour un utilisateur
         * @param string $user_id
         * @param int $limit
         * @return PDOStatement
         */
        public function getRecommendations($user_id, $limit = 10) {
            $query = "SELECT DISTINCT b.*, c.name as category_name,
                    (b.average_rating * 0.5 + b.download_count * 0.0001) as score
                    FROM " . $this->table_name . " b
                    LEFT JOIN categories c ON b.category_id = c.id
                    LEFT JOIN favorites f ON b.id = f.book_id AND f.user_id = :user_id
                    WHERE b.is_active = 1 AND f.book_id IS NULL
                    ORDER BY score DESC
                    LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        }
        
        /**
         * Générer un slug unique
         * @param string $title
         * @return string
         */
        private function generateUniqueSlug($title) {
            $base_slug = $this->slugify($title);
            $slug = $base_slug;
            $counter = 1;
            
            while ($this->slugExists($slug)) {
                $slug = $base_slug . '-' . $counter;
                $counter++;
            }
            
            return $slug;
        }
        
        /**
         * Vérifier si un slug existe
         * @param string $slug
         * @return bool
         */
        private function slugExists($slug) {
            $query = "SELECT id FROM " . $this->table_name . " WHERE slug = :slug LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":slug", $slug);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        }
        
        /**
         * Convertir une chaîne en slug
         * @param string $text
         * @return string
         */
        private function slugify($text) {
            // Convertir en minuscules
            $text = strtolower($text);
            
            // Remplacer les caractères accentués
            $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
            
            // Remplacer les caractères non alphanumériques par des tirets
            $text = preg_replace('/[^a-z0-9]+/', '-', $text);
            
            // Supprimer les tirets en début et fin
            $text = trim($text, '-');
            
            return $text;
        }
        
        /**
         * Ajouter/retirer un favori
         * @param string $user_id
         * @param string $book_id
         * @param bool $add
         * @return bool
         */
        public function toggleFavorite($user_id, $book_id, $add = true) {
            if ($add) {
                $query = "INSERT IGNORE INTO favorites (user_id, book_id, created_at) 
                        VALUES (:user_id, :book_id, NOW())";
            } else {
                $query = "DELETE FROM favorites WHERE user_id = :user_id AND book_id = :book_id";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":book_id", $book_id);
            
            return $stmt->execute();
        }
        
        /**
         * Vérifier si un livre est en favori
         * @param string $user_id
         * @param string $book_id
         * @return bool
         */
        public function isFavorite($user_id, $book_id) {
            $query = "SELECT id FROM favorites WHERE user_id = :user_id AND book_id = :book_id LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":book_id", $book_id);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        }
        
        /**
         * Ajouter une évaluation
         * @param string $user_id
         * @param string $book_id
         * @param int $rating
         * @param string $review
         * @return bool
         */
        public function addRating($user_id, $book_id, $rating, $review = '') {
            $query = "INSERT INTO ratings (user_id, book_id, rating, review, created_at)
                    VALUES (:user_id, :book_id, :rating, :review, NOW())
                    ON DUPLICATE KEY UPDATE 
                    rating = :rating, review = :review, updated_at = NOW()";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":book_id", $book_id);
            $stmt->bindParam(":rating", $rating);
            $stmt->bindParam(":review", $review);
            
            return $stmt->execute();
        }
        
        /**
         * Obtenir les évaluations d'un livre
         * @param string $book_id
         * @param int $limit
         * @param int $offset
         * @return PDOStatement
         */
        public function getRatings($book_id, $limit = 20, $offset = 0) {
            $query = "SELECT r.*, u.username, u.first_name, u.last_name
                    FROM ratings r
                    JOIN users u ON r.user_id = u.id
                    WHERE r.book_id = :book_id
                    ORDER BY r.created_at DESC
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":book_id", $book_id);
            $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
            $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        }
    }
    ?>