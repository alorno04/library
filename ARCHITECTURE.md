# 📁 Architecture du Projet Bibliothèque AKANATE

## 🏗️ Structure MVC (Modèle-Vue-Contrôleur)

Ce projet suit une architecture MVC pour une meilleure organisation et maintenabilité du code.

### 📊 Diagramme d'Architecture

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│                 │    │                 │    │                 │
│   VIEWS         │    │  CONTROLLERS    │    │    MODELS       │
│                 │    │                 │    │                 │
│ header.php      │◄──►│ AuthController  │◄──►│ User.php        │
│ footer.php      │    │ BookController  │    │ Book.php        │
│ home.php        │    │ DashboardCtrl   │    │                 │
│ ...             │    │ ...             │    │                 │
│                 │    │                 │    │                 │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│                 │    │                 │    │                 │
│   UTILISATEUR   │    │   LOGIQUE       │    │   DONNÉES       │
│                 │    │                 │    │                 │
│ • Interface     │    │ • Traitement    │    │ • Base de       │
│ • Navigation    │    │ • Validation    │    │   données       │
│ • Affichage     │    │ • Sécurité      │    │ • Requêtes SQL  │
│                 │    │                 │    │                 │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

## 🗂️ Organisation des Fichiers

### 📄 Fichiers Principaux
- **index.php** - Point d'entrée principal (utilise les templates)
- **login.php** - Page d'authentification
- **dashboard_admin.php** - Tableau de bord administrateur
- **reader.php** - Lecteur PDF intégré
- **logout.php** - Déconnexion des utilisateurs

### 🧩 Contrôleurs (`controllers/`)
- **AuthController.php** - Gestion authentification et sessions
- **BookController.php** - Gestion CRUD des livres
- **DashboardController.php** - Statistiques et données du dashboard

### 🎨 Vues (`views/`)
- **header.php** - Template d'en-tête avec navigation
- **footer.php** - Template de pied de page
- **home.php** - Contenu de la page d'accueil

### 🗄️ Modèles (`models/`)
- **User.php** - Modèle utilisateur (authentification, profil)
- **Book.php** - Modèle livre (CRUD, recherche, téléchargements)

### ⚙️ Configuration (`config/`)
- **database.php** - Connexion et configuration base de données

### 🎨 Assets (`assets/`)
- **css/** - Feuilles de style (style.css, animations.css, responsive.css)
- **js/** - Scripts JavaScript (main.js)
- **images/** - Images et icônes
- **animations/** - Fichiers d'animations web

### 📊 Base de données (`database/`)
- **create_database.sql** - Script de création des tables

### 📤 Uploads (`uploads/`)
- **PDFs** - Fichiers PDF des livres uploadés

## 🔄 Flux de Données

### 1. Navigation Utilisateur
```
Utilisateur → index.php → views/home.php
                ↓
         views/header.php
                ↓
         views/footer.php
```

### 2. Processus de Connexion
```
login.php → AuthController → User.php → Database
     ↓              ↓              ↓           ↓
Session ← Token CSRF ← Validation ← MySQL
```

### 3. Gestion des Livres
```
Dashboard → BookController → Book.php → Database
    ↓            ↓              ↓          ↓
Affichage ← Traitement ← Requêtes SQL ← MySQL
```

## 🔐 Sécurité

### Mesures Implémentées
- **Tokens CSRF** sur tous les formulaires
- **Hashage Argon2ID** des mots de passe
- **Validation stricte** des entrées utilisateur
- **Sessions sécurisées** HTTP-only
- **Protection XSS** automatique
- **Upload sécurisé** avec validation MIME

### Bonnes Pratiques
- Utilisation de **PDO** pour prévenir les injections SQL
- **Constantes de sécurité** pour empêcher l'accès direct
- **Gestion des erreurs** sécurisée
- **Logs d'activité** pour audit

## 🎯 Fonctionnalités Clés

### 📚 Gestion des Livres
- CRUD complet (Créer, Lire, Mettre à jour, Supprimer)
- Recherche avancée avec filtres
- Upload sécurisé de fichiers PDF
- Système de notation et commentaires
- Gestion des catégories

### 👥 Gestion des Utilisateurs
- Authentification sécurisée
- Rôles et permissions (admin/utilisateur)
- Profils personnalisés
- Historique d'activité
- Favoris et collections

### 📊 Tableau de Bord
- Statistiques en temps réel
- Graphiques interactifs (Chart.js)
- Gestion administrative
- Monitoring système
- Export de données

### 📖 Lecteur PDF
- Visionneuse intégrée (PDF.js)
- Mode sombre/clair
- Zoom et navigation
- Sauvegarde progression
- Mode lecture focus

## 🚀 Performance

### Optimisations
- **Lazy loading** des images
- **Minification** CSS/JS
- **Compression Gzip**
- **Cache navigateur**
- **Requêtes SQL optimisées**
- **Pagination** des données

### Monitoring
- Logs d'erreur détaillés
- Métriques de performance
- Surveillance du temps de chargement
- Alertes automatiques

## 📱 Compatibilité

### Navigateurs Supportés
- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Edge 90+
- ✅ Opera 76+

### Appareils
- ✅ Desktop (Windows, macOS, Linux)
- ✅ Mobile (iOS 14+, Android 10+)
- ✅ Tablettes (iPad, Android)
- ✅ Responsive design adaptatif

## 🔧 Développement

### Standards de Code
- **PSR-12** pour PHP
- **ESLint** pour JavaScript
- **Stylelint** pour CSS
- **Commentaires** détaillés
- **Tests** unitaires recommandés

### Outils Recommandés
- **VS Code** avec extensions PHP/JS
- **PHPStorm** pour développement avancé
- **Chrome DevTools** pour debugging
- **Postman** pour API testing

## 🚀 Déploiement

### Prérequis
- **PHP 8.0+** avec extensions PDO, MySQL, GD
- **MySQL/MariaDB** 5.7+
- **Apache/Nginx** avec mod_rewrite
- **SSL/TLS** obligatoire en production

### Étapes
1. Configurer la base de données
2. Importer le script SQL
3. Configurer les permissions
4. Mettre à jour la configuration
5. Activer HTTPS
6. Configurer le domaine

## 📝 Maintenance

### Tâches Régulières
- Mise à jour des dépendances
- Sauvegarde de la base de données
- Nettoyage des logs
- Monitoring des performances
- Audit de sécurité

### Surveillance
- Logs d'erreurs
- Métriques d'utilisation
- Performance des requêtes
- Espace disque
- Trafic réseau

---

**📚 AKANATE - Architecture Moderne et Évolutive**

*Conçue pour la performance, la sécurité et l'évolutivité*
