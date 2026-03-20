<?php
define('AKANATE_ACCESS', true);
/**
 * BIBLIOTHÈQUE NUMÉRIQUE AKANATE
 * Page de Lecture en Ligne Immersive
 */

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}

// Inclure les fichiers nécessaires
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Book.php';

// Récupérer l'ID du livre
$book_id = isset($_GET['id']) ? $_GET['id'] : '';
if (empty($book_id)) {
    header('Location: index.php');
    exit;
}

// Connexion à la base de données
$database = new Database();
$db = $database->getConnection();

// Initialiser le modèle Book
$book = new Book($db);

// Récupérer les informations du livre
if (!$book->readOne($book_id)) {
    header('Location: index.php');
    exit;
}

// Incrementer le compteur de vues
$book->incrementViewCount($book_id);

// -- CONTROLE ACCES PREMIUM --------------------------
// Verifier si le livre est premium et si l'utilisateur y a acces
$acces_premium = false;
$est_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

if (!$book->is_free && !$est_admin) {
    // Verifier si l'utilisateur a un abonnement premium actif
    try {
        $qp = $db->prepare("SELECT is_premium, premium_until FROM users WHERE id = :uid LIMIT 1");
        $qp->execute(array(':uid' => $_SESSION['user_id']));
        $u = $qp->fetch(PDO::FETCH_ASSOC);
        if ($u && $u['is_premium'] == 1) {
            // Verifier si l'abonnement est encore valide
            if (empty($u['premium_until']) || strtotime($u['premium_until']) > time()) {
                $acces_premium = true;
            }
        }
    } catch (Exception $e) {
        // Si la colonne n'existe pas encore, autoriser l'acces
        $acces_premium = true;
    }

    if (!$acces_premium) {
        // Pas d'acces -> rediriger vers page d'upgrade
        $_SESSION['flash_message'] = 'Ce livre est reserve aux membres Premium.';
        $_SESSION['flash_type']    = 'info';
        header('Location: premium.php?book=' . urlencode($book_id));
        exit;
    }
}
// -- FIN CONTROLE PREMIUM ----------------------------

// Verifier si le livre est en favori
$is_favorite = $book->isFavorite($_SESSION['user_id'], $book_id);

// Récupérer la progression de lecture
$progress = 0;
$current_page = 1;

try {
    $stmt = $db->prepare("SELECT current_page, progress_percentage FROM reading_progress WHERE user_id = :user_id AND book_id = :book_id");
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":book_id", $book_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $current_page = $row['current_page'];
        $progress = $row['progress_percentage'];
    }
} catch (PDOException $e) {
    error_log("Erreur progression lecture: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book->title); ?> - Bibliotheque Numerique</title>
    <meta name="description" content="Lisez <?php echo htmlspecialchars($book->title); ?> en ligne sur la Bibliothèque Numérique">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Merriweather:wght@300;400;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- PDF.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf_viewer.min.css">
    

    
    <!-- CSS additionnel pour le lecteur -->
    <style>
        :root {
            --reader-bg: #1a1a1a;
            --reader-text: #e5e5e5;
            --reader-accent: #3b82f6;
            --reader-sidebar: #2a2a2a;
            --reader-controls: rgba(0, 0, 0, 0.8);
            --font-reading: 'Merriweather', serif;
            --font-ui: 'Inter', sans-serif;
        }

        body {
            margin: 0;
            padding: 0;
            background: var(--reader-bg);
            color: var(--reader-text);
            font-family: var(--font-ui);
            overflow: hidden;
            height: 100vh;
        }

        /* Reader Layout */
        .reader-container {
            display: flex;
            height: 100vh;
            position: relative;
        }

        /* Sidebar */
        .reader-sidebar {
            width: 320px;
            background: var(--reader-sidebar);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
            z-index: 100;
        }

        .reader-sidebar.collapsed {
            transform: translateX(-100%);
        }

        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .book-info {
            flex: 1;
        }

        .book-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .book-author {
            color: #9ca3af;
            font-size: 0.9rem;
        }

        .close-sidebar {
            background: none;
            border: none;
            color: var(--reader-text);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: background 0.3s ease;
        }

        .close-sidebar:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        /* Table of Contents */
        .table-of-contents {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
        }

        .toc-title {
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #9ca3af;
        }

        .toc-item {
            display: block;
            padding: 0.75rem 1rem;
            color: var(--reader-text);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }

        .toc-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(4px);
        }

        .toc-item.active {
            background: var(--reader-accent);
            color: white;
        }

        .toc-item.level-2 {
            padding-left: 2rem;
            font-size: 0.85rem;
        }

        .toc-item.level-3 {
            padding-left: 3rem;
            font-size: 0.8rem;
        }

        /* Main Reading Area */
        .reading-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        /* Reading Controls */
        .reading-controls {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            background: var(--reader-controls);
            backdrop-filter: blur(10px);
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 50;
            transition: transform 0.3s ease, opacity 0.3s ease;
        }

        .reading-controls.hidden {
            transform: translateY(-100%);
            opacity: 0;
        }

        .controls-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .controls-center {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .controls-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .control-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--reader-text);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .control-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .control-btn.active {
            background: var(--reader-accent);
            border-color: var(--reader-accent);
        }

        /* PDF Viewer */
        .pdf-viewer {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4rem 2rem;
            overflow: auto;
            background: var(--reader-bg);
        }

        .pdf-canvas {
            max-width: 100%;
            height: auto;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            border-radius: 8px;
        }

        /* Progress Bar */
        .progress-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--reader-accent), #8b5cf6);
            transition: width 0.3s ease;
            border-radius: 2px;
        }

        /* Page Navigation */
        .page-navigation {
            position: absolute;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            background: var(--reader-controls);
            backdrop-filter: blur(10px);
            padding: 1rem 2rem;
            border-radius: 50px;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            z-index: 50;
        }

        .page-info {
            font-size: 0.9rem;
            min-width: 100px;
            text-align: center;
        }

        .page-input {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--reader-text);
            padding: 0.5rem;
            border-radius: 6px;
            width: 60px;
            text-align: center;
            font-size: 0.9rem;
        }

        /* Settings Panel */
        .settings-panel {
            position: absolute;
            top: 5rem;
            right: 2rem;
            background: var(--reader-controls);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            min-width: 300px;
            z-index: 60;
            display: none;
        }

        .settings-panel.active {
            display: block;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .settings-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .setting-group {
            margin-bottom: 1.5rem;
        }

        .setting-label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: #9ca3af;
        }

        .setting-control {
            width: 100%;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            color: var(--reader-text);
        }

        .font-size-controls {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .font-size-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--reader-text);
            width: 32px;
            height: 32px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .font-size-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .font-size-display {
            min-width: 50px;
            text-align: center;
            font-size: 0.9rem;
        }

        /* Loading Screen */
        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--reader-bg);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(255, 255, 255, 0.1);
            border-top: 3px solid var(--reader-accent);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-text {
            font-size: 1.1rem;
            color: var(--reader-text);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .reader-sidebar {
                position: absolute;
                width: 280px;
            }
            
            .reading-controls {
                padding: 0.75rem 1rem;
            }
            
            .control-btn span {
                display: none;
            }
            
            .pdf-viewer {
                padding: 4rem 1rem;
            }
            
            .page-navigation {
                bottom: 1rem;
                padding: 0.75rem 1rem;
                gap: 1rem;
            }
            
            .settings-panel {
                right: 1rem;
                left: 1rem;
                min-width: auto;
            }
        }

        /* Dark/Light Theme */
        body.light-theme {
            --reader-bg: #f8fafc;
            --reader-text: #1e293b;
            --reader-sidebar: #ffffff;
            --reader-controls: rgba(255, 255, 255, 0.9);
        }

        body.light-theme .control-btn {
            background: rgba(0, 0, 0, 0.05);
            border-color: rgba(0, 0, 0, 0.1);
            color: var(--reader-text);
        }

        body.light-theme .control-btn:hover {
            background: rgba(0, 0, 0, 0.1);
        }

        /* Focus Mode */
        body.focus-mode .reader-sidebar,
        body.focus-mode .reading-controls {
            transform: translateX(-100%);
            opacity: 0;
        }

        body.focus-mode .page-navigation {
            opacity: 0;
            pointer-events: none;
        }

        body.focus-mode .pdf-viewer {
            padding: 1rem;
        }
    </style>
</head>
<body>
    <!-- Loading Screen -->
    <div class="loading-screen" id="loadingScreen">
        <div class="loading-spinner"></div>
        <div class="loading-text">Chargement du livre...</div>
    </div>

    <!-- Reader Container -->
    <div class="reader-container">
        <!-- Sidebar -->
        <aside class="reader-sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="book-info">
                    <div class="book-title"><?php echo htmlspecialchars($book->title); ?></div>
                    <div class="book-author"><?php echo htmlspecialchars($book->author); ?></div>
                </div>
                <button class="close-sidebar" onclick="toggleSidebar()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="table-of-contents">
                <div class="toc-title">Table des matières</div>
                <div id="tocContent">
                    <!-- La table des matières sera générée dynamiquement -->
                </div>
            </div>
        </aside>

        <!-- Main Reading Area -->
        <main class="reading-area">
            <!-- Reading Controls -->
            <div class="reading-controls" id="readingControls">
                <div class="controls-left">
                    <button class="control-btn" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                        <span>Sommaire</span>
                    </button>
                    <button class="control-btn" onclick="toggleBookmark()">
                        <i class="fas fa-bookmark" id="bookmarkIcon"></i>
                        <span>Signet</span>
                    </button>
                </div>
                
                <div class="controls-center">
                    <button class="control-btn" onclick="previousPage()">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="control-btn" onclick="toggleFullscreen()">
                        <i class="fas fa-expand" id="fullscreenIcon"></i>
                    </button>
                    <button class="control-btn" onclick="nextPage()">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                
                <div class="controls-right">
                    <button class="control-btn" onclick="toggleTheme()">
                        <i class="fas fa-moon" id="themeIcon"></i>
                    </button>
                    <button class="control-btn" onclick="toggleSettings()">
                        <i class="fas fa-cog"></i>
                    </button>
                    <button class="control-btn" onclick="toggleFocusMode()">
                        <i class="fas fa-eye-slash"></i>
                    </button>
                    <a class="control-btn" href="download.php?id=<?php echo htmlspecialchars($book_id); ?>" title="Telecharger">
                        <i class="fas fa-download"></i>
                        <span>Telecharger</span>
                    </a>
                    <button class="control-btn" onclick="window.location.href='index.php'">
                        <i class="fas fa-home"></i>
                    </button>
                    <button class="control-btn" onclick="closeReader()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <!-- PDF Viewer -->
            <div class="pdf-viewer" id="pdfViewer">
                <canvas id="pdfCanvas" class="pdf-canvas"></canvas>
            </div>

            <!-- Progress Bar -->
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill" style="width: <?php echo $progress; ?>%"></div>
            </div>

            <!-- Page Navigation -->
            <div class="page-navigation">
                <button class="control-btn" onclick="previousPage()">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="page-info">
                    Page 
                    <input type="number" class="page-input" id="currentPageInput" value="<?php echo $current_page; ?>" min="1">
                    sur <span id="totalPages">1</span>
                </div>
                <button class="control-btn" onclick="nextPage()">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>

            <!-- Settings Panel -->
            <div class="settings-panel" id="settingsPanel">
                <h3 class="settings-title">Paramètres de lecture</h3>
                
                <div class="setting-group">
                    <label class="setting-label">Taille de la police</label>
                    <div class="font-size-controls">
                        <button class="font-size-btn" onclick="decreaseFontSize()">
                            <i class="fas fa-minus"></i>
                        </button>
                        <span class="font-size-display" id="fontSizeDisplay">100%</span>
                        <button class="font-size-btn" onclick="increaseFontSize()">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>
                
                <div class="setting-group">
                    <label class="setting-label">Type de police</label>
                    <select class="setting-control" id="fontFamily" onchange="changeFontFamily()">
                        <option value="Inter">Inter</option>
                        <option value="Merriweather">Merriweather</option>
                        <option value="Georgia">Georgia</option>
                        <option value="Arial">Arial</option>
                    </select>
                </div>
                
                <div class="setting-group">
                    <label class="setting-label">Espacement des lignes</label>
                    <select class="setting-control" id="lineHeight" onchange="changeLineHeight()">
                        <option value="1.4">Serré</option>
                        <option value="1.6" selected>Normal</option>
                        <option value="1.8">Large</option>
                        <option value="2.0">Très large</option>
                    </select>
                </div>
                
                <div class="setting-group">
                    <label class="setting-label">
                        <input type="checkbox" id="autoSave" checked> Sauvegarder automatiquement la progression
                    </label>
                </div>
            </div>
        </main>
    </div>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    <script>
        // Configuration PDF.js
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        // Variables globales
        let pdfDoc = null;
        let currentPage = <?php echo $current_page; ?>;
        let totalPages = 0;
        let scale = 1.5;
        let isFullscreen = false;
        let isFocusMode = false;
        let controlsTimeout = null;

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            loadPDF();
            setupEventListeners();
            hideControlsOnInactivity();
        });

        // Charger le PDF
        async function loadPDF() {
            try {
                const url = '<?php echo htmlspecialchars($book->file_path); ?>';
                const loadingTask = pdfjsLib.getDocument(url);
                
                loadingTask.onProgress = function(progress) {
                    const percent = Math.round((progress.loaded / progress.total) * 100);
                    document.querySelector('.loading-text').textContent = `Chargement: ${percent}%`;
                };
                
                pdfDoc = await loadingTask.promise;
                totalPages = pdfDoc.numPages;
                
                document.getElementById('totalPages').textContent = totalPages;
                document.getElementById('currentPageInput').max = totalPages;
                
                // Masquer l'écran de chargement
                document.getElementById('loadingScreen').style.display = 'none';
                
                // Charger la page actuelle
                await renderPage(currentPage);
                
                // Générer la table des matières simplifiée
                generateTableOfContents();
                
            } catch (error) {
                console.error('Erreur chargement PDF:', error);
                showNotification('Erreur lors du chargement du livre', 'error');
                document.getElementById('loadingScreen').style.display = 'none';
            }
        }

        // Rendre une page
        async function renderPage(pageNum) {
            try {
                const page = await pdfDoc.getPage(pageNum);
                const viewport = page.getViewport({ scale: scale });
                
                const canvas = document.getElementById('pdfCanvas');
                const context = canvas.getContext('2d');
                
                canvas.height = viewport.height;
                canvas.width = viewport.width;
                
                const renderContext = {
                    canvasContext: context,
                    viewport: viewport
                };
                
                await page.render(renderContext).promise;
                
                // Mettre à jour les contrôles
                document.getElementById('currentPageInput').value = pageNum;
                
                // Mettre à jour la progression
                updateProgress();
                
                // Sauvegarder la progression
                saveProgress(pageNum);
                
            } catch (error) {
                console.error('Erreur rendu page:', error);
            }
        }

        // Navigation entre les pages
        function nextPage() {
            if (currentPage < totalPages) {
                currentPage++;
                renderPage(currentPage);
            }
        }

        function previousPage() {
            if (currentPage > 1) {
                currentPage--;
                renderPage(currentPage);
            }
        }

        // Aller à une page spécifique
        function goToPage(pageNum) {
            const page = parseInt(pageNum);
            if (page >= 1 && page <= totalPages) {
                currentPage = page;
                renderPage(currentPage);
            }
        }

        // Mettre à jour la barre de progression
        function updateProgress() {
            const progress = (currentPage / totalPages) * 100;
            document.getElementById('progressFill').style.width = progress + '%';
        }

        // Sauvegarder la progression
        function saveProgress(pageNum) {
            if (!document.getElementById('autoSave').checked) return;
            
            const progress = (pageNum / totalPages) * 100;
            
            fetch('api/save_progress.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    book_id: '<?php echo $book_id; ?>',
                    current_page: pageNum,
                    progress_percentage: progress
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Progression sauvegardée');
                }
            })
            .catch(error => {
                console.error('Erreur sauvegarde progression:', error);
            });
        }

        // Générer la table des matières
        function generateTableOfContents() {
            const tocContent = document.getElementById('tocContent');
            
            // Pour l'instant, créer une table des matières simple
            // En production, cela devrait extraire les signets du PDF
            let tocHTML = '';
            for (let i = 1; i <= Math.min(totalPages, 10); i++) {
                tocHTML += `<a href="#" class="toc-item" onclick="goToPage(${i}); return false;">Page ${i}</a>`;
            }
            
            if (totalPages > 10) {
                tocHTML += `<div style="padding: 1rem; text-align: center; color: #9ca3af;">... et ${totalPages - 10} autres pages</div>`;
            }
            
            tocContent.innerHTML = tocHTML;
        }

        // Configuration des événements
        function setupEventListeners() {
            // Navigation au clavier
            document.addEventListener('keydown', function(e) {
                switch(e.key) {
                    case 'ArrowLeft':
                        previousPage();
                        break;
                    case 'ArrowRight':
                        nextPage();
                        break;
                    case 'Escape':
                        if (isFullscreen) {
                            toggleFullscreen();
                        }
                        break;
                }
            });
            
            // Input de page
            document.getElementById('currentPageInput').addEventListener('change', function(e) {
                goToPage(e.target.value);
            });
            
            // Clic sur le PDF pour afficher/masquer les contrôles
            document.getElementById('pdfViewer').addEventListener('click', function() {
                toggleControls();
            });
        }

        // Masquer les contrôles en cas d'inactivité
        function hideControlsOnInactivity() {
            document.addEventListener('mousemove', resetControlsTimeout);
            document.addEventListener('keypress', resetControlsTimeout);
            
            resetControlsTimeout();
        }

        function resetControlsTimeout() {
            clearTimeout(controlsTimeout);
            
            // Afficher les contrôles
            document.getElementById('readingControls').classList.remove('hidden');
            document.querySelector('.page-navigation').style.opacity = '1';
            
            // Masquer après 3 secondes
            controlsTimeout = setTimeout(() => {
                if (!isFocusMode) {
                    document.getElementById('readingControls').classList.add('hidden');
                    document.querySelector('.page-navigation').style.opacity = '0';
                }
            }, 3000);
        }

        function toggleControls() {
            const controls = document.getElementById('readingControls');
            const nav = document.querySelector('.page-navigation');
            
            if (controls.classList.contains('hidden')) {
                controls.classList.remove('hidden');
                nav.style.opacity = '1';
                resetControlsTimeout();
            } else {
                controls.classList.add('hidden');
                nav.style.opacity = '0';
            }
        }

        // Fonctions de l'interface
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('collapsed');
        }

        function toggleTheme() {
            document.body.classList.toggle('light-theme');
            const icon = document.getElementById('themeIcon');
            icon.className = document.body.classList.contains('light-theme') ? 'fas fa-sun' : 'fas fa-moon';
        }

        function toggleFullscreen() {
            if (!isFullscreen) {
                if (document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen();
                }
                document.getElementById('fullscreenIcon').className = 'fas fa-compress';
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
                document.getElementById('fullscreenIcon').className = 'fas fa-expand';
            }
            isFullscreen = !isFullscreen;
        }

        function toggleFocusMode() {
            document.body.classList.toggle('focus-mode');
            isFocusMode = !isFocusMode;
            
            if (isFocusMode) {
                showNotification('Mode focus activé', 'info');
            } else {
                showNotification('Mode focus désactivé', 'info');
                resetControlsTimeout();
            }
        }

        function toggleSettings() {
            document.getElementById('settingsPanel').classList.toggle('active');
        }

        function toggleBookmark() {
            const icon = document.getElementById('bookmarkIcon');
            icon.classList.toggle('fas');
            icon.classList.toggle('far');
            
            const isBookmarked = icon.classList.contains('fas');
            showNotification(isBookmarked ? 'Signet ajouté' : 'Signet retiré', isBookmarked ? 'success' : 'info');
            
            // Sauvegarder le signet en base de données
            // ...
        }

        function closeReader() {
            if (confirm('Êtes-vous sûr de vouloir fermer le lecteur ? Votre progression sera sauvegardée.')) {
                saveProgress(currentPage);
                window.close();
                // Si la fenêtre ne peut pas être fermée, rediriger
                window.location.href = 'index.php';
            }
        }

        // Fonctions de paramètres
        function increaseFontSize() {
            scale = Math.min(scale + 0.1, 3);
            updateFontSize();
        }

        function decreaseFontSize() {
            scale = Math.max(scale - 0.1, 0.5);
            updateFontSize();
        }

        function updateFontSize() {
            renderPage(currentPage);
            const percent = Math.round((scale / 1.5) * 100);
            document.getElementById('fontSizeDisplay').textContent = percent + '%';
        }

        function changeFontFamily() {
            const fontFamily = document.getElementById('fontFamily').value;
            document.body.style.fontFamily = fontFamily;
        }

        function changeLineHeight() {
            const lineHeight = document.getElementById('lineHeight').value;
            // Appliquer l'espacement des lignes (nécessite une implémentation plus complexe pour PDF)
            console.log('Line height changed to:', lineHeight);
        }

        // Gestion du fullscreen
        document.addEventListener('fullscreenchange', function() {
            if (!document.fullscreenElement) {
                isFullscreen = false;
                document.getElementById('fullscreenIcon').className = 'fas fa-expand';
            }
        });

        // Sauvegarder la progression avant de quitter
        window.addEventListener('beforeunload', function() {
            saveProgress(currentPage);
        });
    </script>
</body>
</html>