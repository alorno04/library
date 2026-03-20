# 📚 Bibliothèque Numérique AKANATE

Une plateforme web moderne et immersive pour la lecture et le partage de connaissances, développée avec des technologies web natives et des animations avancées.

## 🌟 Fonctionnalités Principales

### 🎨 Vitrine Professionnelle
- **Landing Page Premium** avec animations modernes
- **Effets visuels avancés** (after effects web)
- **Transitions fluides** et animations dynamiques
- **Design responsive** mobile-first
- **Loader animé** et micro-interactions

### 🔐 Authentification Sécurisée
- **Double authentification** administrateur
- **Validation en temps réel** côté client et serveur
- **Protection CSRF** et XSS
- **Sessions sécurisées** avec timeout
- **Système de verrouillage** après tentatives échouées

### 📖 Lecture Immersive
- **Visionneuse PDF intégrée** avec PDF.js
- **Mode sombre/clair** animé
- **Zoom dynamique** et navigation fluide
- **Sauvegarde automatique** de la progression
- **Mode focus** pour lecture sans distraction

### 💳 Téléchargement Payant
- **Simulation de paiement** sécurisée
- **Historique des téléchargements**
- **Gestion des tokens** de téléchargement
- **Limitation par utilisateur**

### ⭐ Système d'Évaluation
- **Étoiles interactives** (1-5)
- **Commentaires** avec validation
- **Mise à jour en temps réel** sans rechargement
- **Classement automatique** des livres

### ❤️ Favoris Personnalisés
- **Icône cœur animée**
- **Ajout instantané** via AJAX
- **Notifications toast** animées
- **Gestion des collections**

### 📊 Tableau de Bord Admin
- **Design moderne** avec sidebar animée
- **Statistiques en temps réel** avec Chart.js
- **Graphiques interactifs** et animations
- **Gestion des utilisateurs** et livres
- **Notifications en temps réel**

## 🛠 Technologies Utilisées

### Frontend
- **HTML5** sémantique et accessible
- **CSS3** avec animations avancées
- **JavaScript Vanilla** (ES6+)
- **PDF.js** pour la lecture de PDF
- **Chart.js** pour les graphiques
- **Font Awesome** pour les icônes

### Backend
- **PHP 8+** natif (sans framework)
- **MySQL/MariaDB** avec PDO
- **Architecture MVC** personnalisée
- **Sessions sécurisées** PHP
- **Upload de fichiers** sécurisé

### Design & UX
- **Mobile-First** responsive design
- **Glassmorphism** effets modernes
- **Animations CSS3** avancées
- **Micro-interactions** UX
- **Accessibilité** WCAG 2.1

## 📁 Structure du Projet

```
akanate/
├── 📁 config/
│   └── database.php          # Configuration DB et sécurité
├── 📁 models/
│   ├── User.php              # Modèle utilisateur
│   └── Book.php              # Modèle livre
├── 📁 controllers/
│   └── (contrôleurs PHP)
├── 📁 views/
│   └── (templates PHP)
├── 📁 assets/
│   ├── 📁 css/
│   │   ├── style.css         # Style principal
│   │   ├── animations.css    # Animations avancées
│   │   └── responsive.css    # Design responsive
│   ├── 📁 js/
│   │   └── main.js           # JavaScript principal
│   ├── 📁 animations/
│   └── 📁 images/
├── 📁 uploads/
│   └── (fichiers uploadés)
├── 📁 database/
│   └── create_database.sql   # Script SQL
├── 📄 index.php              # Landing page
├── 📄 login.php              # Connexion
├── 📄 dashboard_admin.php   # Dashboard admin
├── 📄 reader.php             # Lecteur PDF
└── 📄 README.md              # Documentation
```

## 🚀 Installation

### Prérequis
- **PHP 8.0+** avec extensions PDO, MySQL, GD
- **MySQL/MariaDB** 5.7+
- **Apache/Nginx** avec mod_rewrite
- **Composer** (optionnel)

### Étapes d'Installation

1. **Cloner le projet**
```bash
git clone https://github.com/votre-repo/akanate.git
cd akanate
```

2. **Configurer la base de données**
```sql
-- Créer la base de données
CREATE DATABASE akanate_library;

-- Importer le script
mysql -u root -p akanate_library < database/create_database.sql
```

3. **Configurer la connexion**
```php
// config/database.php
private $host = 'localhost';
private $db_name = 'akanate_library';
private $username = 'root';
private $password = 'votre_mot_de_passe';
```

4. **Configurer les permissions**
```bash
chmod -R 755 uploads/
chmod -R 755 assets/
```

5. **Configurer le serveur web**
```apache
# .htaccess pour Apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

6. **Accéder à l'application**
```
http://localhost/akanate
```

## 🎯 Utilisation

### Connexion Administrateur
- **URL**: `/login.php`
- **Identifiants par défaut**:
  - Email: `admin@akanate.com`
  - Mot de passe: `admin123`

### Navigation Principale
1. **Landing Page** (`index.php`) - Vitrine publique
2. **Connexion** (`login.php`) - Accès utilisateur/admin
3. **Dashboard Admin** (`dashboard_admin.php`) - Administration
4. **Lecteur** (`reader.php?id=BOOK_ID`) - Lecture en ligne

### Fonctionnalités Clés

#### 📚 Gestion des Livres
- Ajout/Modification/Suppression de livres
- Upload de fichiers PDF sécurisé
- Catégorisation et tags
- Statistiques de consultation

#### 👥 Gestion des Utilisateurs
- Inscription avec validation email
- Rôles et permissions
- Historique d'activité
- Préférences personnelles

#### 📊 Statistiques et Rapports
- Tableaux de bord en temps réel
- Graphiques interactifs
- Export de données
- Analytics personnalisés

## 🎨 Personnalisation

### Thème et Couleurs
```css
:root {
  --primary-color: #2563eb;
  --secondary-color: #7c3aed;
  --accent-color: #ec4899;
  /* Modifier les variables pour personnaliser */
}
```

### Animations
```css
/* Utiliser les classes d'animation */
<div class="animate-fadeInUp">
  <!-- Contenu animé -->
</div>
```

### Responsive Design
```css
/* Points de rupture personnalisables */
:root {
  --breakpoint-sm: 640px;
  --breakpoint-md: 768px;
  --breakpoint-lg: 1024px;
}
```

## 🔒 Sécurité

### Mesures Implémentées
- **Hashage Argon2ID** des mots de passe
- **Tokens CSRF** sur tous les formulaires
- **Validation stricte** des entrées
- **Protection XSS** automatique
- **Sessions sécurisées** HTTP-only
- **Upload sécurisé** avec validation MIME
- **Rate limiting** connexion
- **SQL injection** prevention avec PDO

### Bonnes Pratiques
- Utiliser **HTTPS** en production
- Mettre à jour régulièrement les dépendances
- Surveiller les logs d'erreur
- Effectuer des audits de sécurité réguliers

## 🚀 Performance

### Optimisations
- **Lazy loading** des images
- **Minification** CSS/JS
- **Compression Gzip**
- **Cache navigateur**
- **Requêtes SQL optimisées**
- **Pagination** des données
- **CDN** pour les assets

### Monitoring
- **Logs d'erreur** détaillés
- **Métriques de performance**
- **Surveillance** du temps de chargement
- **Alertes** automatiques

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

## 🤝 Contribution

### Guidelines
1. **Forker** le projet
2. **Créer une branche** feature/nom-feature
3. **Commiter** les changements
4. **Pusher** vers la branche
5. **Créer une Pull Request**

### Standards de Code
- **PSR-12** pour PHP
- **ESLint** pour JavaScript
- **Stylelint** pour CSS
- **Commentaires** détaillés
- **Tests** unitaires

## 📝 Licence

Ce projet est sous licence **MIT** - voir le fichier [LICENSE](LICENSE) pour plus de détails.

## 🆘 Support

### Documentation
- 📖 [Guide d'installation](#installation)
- 🎨 [Guide de personnalisation](#personnalisation)
- 🔒 [Guide de sécurité](#sécurité)

### Contact
- 📧 Email: `support@akanate.com`
- 🐛 Issues: [GitHub Issues](https://github.com/votre-repo/akanate/issues)
- 💬 Discussions: [GitHub Discussions](https://github.com/votre-repo/akanate/discussions)

## 🗺 Roadmap

### Version 1.1 (Prochaine)
- [ ] API REST complète
- [ ] Application mobile PWA
- [ ] Système de notifications push
- [ ] Intégration paiement réel

### Version 1.2
- [ ] Multilinguisme complet
- [ ] Thèmes personnalisables
- [ ] Mode hors-ligne
- [ ] Synchronisation cloud

### Version 2.0
- [ ] Intelligence artificielle
- [ ] Recommandations personnalisées
- [ ] Lecteur audio pour livres
- [ ] Communauté intégrée

## 🏆 Crédits

### Développement
- **Architecture & Backend**: [Votre Nom]
- **Frontend & Design**: [Votre Nom]
- **UX/UI Design**: [Votre Nom]

### Technologies
- **PDF.js**: Mozilla Foundation
- **Chart.js**: Chart.js Contributors
- **Font Awesome**: Dave Gandy

### Inspiration
- Design inspiré des meilleures pratiques UX modernes
- Architecture basée sur les standards du web
- Sécurité selon les recommandations OWASP

---

**📚 AKANATE - Votre Bibliothèque Numérique Moderne**

*Faite avec ❤️ et des technologies web natives*
