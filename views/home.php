    <?php
    /**
     * BIBLIOTHÈQUE NUMÉRIQUE
     * Vue - Page d'accueil
     */

    $page_title    = 'Bibliothèque Numérique - Lire, Découvrir, Partager';
    $page_courante = 'accueil';
    ?>

    <!-- === HERO ====================================== -->
    <section class="hero" aria-label="Présentation">

    <div class="hero-interieur">

        <!-- Texte gauche -->
        <div class="hero-texte">
        <p class="hero-surtitre">Votre espace de lecture</p>

        <h1 class="hero-h1">
            La <span class="italique">connaissance</span><br>
            à portée <span class="accent">de lecture</span>
        </h1>

        <p class="hero-desc">
            Des milliers d'ouvrages éducatifs, culturels et informatifs disponibles en ligne. Lisez, téléchargez, partagez - sans frontières.
        </p>

        <!-- Barre de recherche -->
        <form method="GET" action="livres.php" class="hero-recherche">
            <input type="text" name="q" placeholder="Titre, auteur, theme..." aria-label="Rechercher un livre">
            <button type="submit" class="btn-recherche" aria-label="Lancer la recherche">
            <i class="fas fa-search"></i>
            </button>
        </form>

        <!-- Boutons d'action -->
        <div class="hero-actions">
            <a href="#collections" class="btn-primaire">
            <i class="fas fa-book-open"></i> Explorer
            </a>
            <a href="login.php" class="btn-secondaire">
            <i class="fas fa-user-plus"></i> S'inscrire
            </a>
        </div>
        </div>

        <!-- Visuel livres -->
        <div class="hero-visuel">
        <div class="pile-livres">
            <div class="livre-3d">
            <div class="livre-3d-interieur">
                <p class="livre-3d-titre">L'Art de la Pensée Critique</p>
                <p class="livre-3d-auteur">Philosophie - Éducation</p>
            </div>
            </div>
            <div class="livre-3d">
            <div class="livre-3d-interieur">
                <p class="livre-3d-titre">Voyage au Cœur de l'Afrique</p>
                <p class="livre-3d-auteur">Littérature - Culture</p>
            </div>
            </div>
            <div class="livre-3d">
            <div class="livre-3d-interieur">
                <p class="livre-3d-titre">Sciences et Avenir</p>
                <p class="livre-3d-auteur">Sciences - Recherche</p>
            </div>
            </div>

            <!-- Badges flottants -->
            <div class="badge-flottant haut">
            <div class="badge-icone"><i class="fas fa-book"></i></div>
            <div>
                <div class="badge-num" data-compteur="50" data-suffixe="+">0</div>
                <div class="badge-label">Livres disponibles</div>
            </div>
            </div>
            <div class="badge-flottant bas">
            <div class="badge-num" data-compteur="4.8" data-suffixe="★" data-decimal="true">0</div>
            <div class="badge-label">Note moyenne</div>
            </div>
        </div>
        </div>

    </div><!-- /hero-interieur -->

    <!-- Indicateur scroll -->
    <div class="hero-scroll" aria-hidden="true">
        <div class="scroll-fil"></div>
        <span>Défiler</span>
    </div>

    </section><!-- /hero -->

    <!-- === TICKER DÉFILANT ============================ -->
    <div class="ticker" aria-hidden="true">
    <div class="ticker-piste">
        <?php
        $items = ['Éducation', 'Culture', 'Sciences', 'Littérature', 'Histoire', 'Art & Design', 'Économie', 'Philosophie', 'Technologie', 'Santé & Bien-être', 'Actualités', 'Jeunesse'];
        // Double pour boucle infinie
        $tous = array_merge($items, $items);
        foreach ($tous as $item): ?>
        <span class="ticker-item">
            <span class="ticker-sep"></span>
            <?php echo htmlspecialchars($item); ?>
        </span>
        <?php endforeach; ?>
    </div>
    </div>

    <!-- === CATÉGORIES ================================ -->
    <section class="section-categories" id="categories" aria-label="Catégories de livres">
    <div class="conteneur">
        <div class="section-entete">
        <div>
            <p class="etiquette-section revele">Nos collections</p>
            <h2 class="titre-section revele d1">Explorez par <em>thématique</em></h2>
        </div>
        <a href="categories.php" class="lien-voir-tout revele d2">
            Toutes les catégories <i class="fas fa-arrow-right"></i>
        </a>
        </div>

        <div class="grille-categories">
        <?php
        $categories = [
            ['icone'=>'fa-graduation-cap', 'nom'=>'Éducation',   'nb'=>'1 240', 'bg'=>'bg-education',  'slug'=>'education'],
            ['icone'=>'fa-palette',        'nom'=>'Culture',      'nb'=>'980',   'bg'=>'bg-culture',    'slug'=>'culture'],
            ['icone'=>'fa-flask',          'nom'=>'Sciences',     'nb'=>'756',   'bg'=>'bg-science',    'slug'=>'sciences'],
            ['icone'=>'fa-newspaper',      'nom'=>'Actualités',   'nb'=>'620',   'bg'=>'bg-actualite',  'slug'=>'actualites'],
            ['icone'=>'fa-briefcase',      'nom'=>'Business',     'nb'=>'540',   'bg'=>'bg-business',   'slug'=>'business'],
            ['icone'=>'fa-heartbeat',      'nom'=>'Santé',        'nb'=>'430',   'bg'=>'bg-sante',      'slug'=>'sante'],
        ];
        foreach ($categories as $i => $cat): ?>
        <a href="livres.php?categorie=<?php echo $cat['slug']; ?>"
            class="carte-categorie revele d<?php echo $i + 1; ?>"
            aria-label="Catégorie <?php echo $cat['nom']; ?>">
            <div class="cat-fond <?php echo $cat['bg']; ?>"></div>
            <div class="cat-ombre"></div>
            <div class="cat-contenu">
            <div class="cat-icone"><i class="fas <?php echo $cat['icone']; ?>"></i></div>
            <span class="cat-nom"><?php echo $cat['nom']; ?></span>
            <span class="cat-nb"><?php echo $cat['nb']; ?> titres</span>
            </div>
        </a>
        <?php endforeach; ?>
        </div>
    </div>
    </section>

    <!-- === LIVRES EN VEDETTE ========================== -->
    <section class="section-vedettes" id="collections" aria-label="Livres en vedette">
    <div class="conteneur">
        <div class="section-entete">
        <div>
            <p class="etiquette-section revele">Sélection du moment</p>
            <h2 class="titre-section revele d1">Livres <em>à la une</em></h2>
        </div>
        <a href="livres.php" class="lien-voir-tout revele d2">
            Voir tout <i class="fas fa-arrow-right"></i>
        </a>
        </div>

        <div class="grille-livres">
        <?php
        $livres_vedettes = [
            ['titre'=>"L'Intelligence Artificielle Expliquée", 'auteur'=>'Dr. Amara Koné', 'cat'=>'Sciences', 'note'=>'4.8', 'dl'=>'2 340', 'emoji'=>'', 'type'=>'gratuit', 'bg'=>'#1a2a42'],
            ['titre'=>"Contes et Légendes d'Afrique", 'auteur'=>'Marie Diallo', 'cat'=>'Culture', 'note'=>'4.9', 'dl'=>'4 120', 'emoji'=>'', 'type'=>'nouveau', 'bg'=>'#2a1520'],
            ['titre'=>'Guide Complet du Leadership', 'auteur'=>'Jean-Pierre Assou', 'cat'=>'Business', 'note'=>'4.7', 'dl'=>'1 870', 'emoji'=>'', 'type'=>'premium', 'bg'=>'#1a200a'],
            ['titre'=>'Histoire de la Médecine', 'auteur'=>'Prof. Fatima Bah', 'cat'=>'Santé', 'note'=>'4.6', 'dl'=>'980', 'emoji'=>'', 'type'=>'gratuit', 'bg'=>'#201020'],
        ];
        foreach ($livres_vedettes as $i => $livre): ?>
        <article class="carte-livre revele d<?php echo $i + 1; ?>">
            <div class="couverture">
            <div class="couverture-defaut" style="background:<?php echo $livre['bg']; ?>;">
                <?php echo $livre['emoji']; ?>
            </div>
            <span class="pastille pastille-<?php echo $livre['type']; ?>">
                <?php
                if ($livre['type'] === 'gratuit') echo 'Gratuit';
                elseif ($livre['type'] === 'nouveau') echo 'Nouveau';
                else echo 'Premium';
                ?>
            </span>
            <div class="overlay-livre">
                <a href="reader.php?id=<?php echo $i+1; ?>" class="btn-lire">
                <i class="fas fa-book-open"></i> Lire
                </a>
                <a href="download.php?id=<?php echo $i+1; ?>" class="btn-lire" style="background:rgba(255,255,255,.15);margin-top:.25rem;">
                <i class="fas fa-download"></i> Telecharger
                </a>
                <button class="btn-favori" aria-label="Ajouter aux favoris">
                <i class="far fa-heart"></i>
                </button>
            </div>
            </div>
            <div class="infos-livre">
            <p class="tag-categorie"><?php echo htmlspecialchars($livre['cat']); ?></p>
            <h3 class="titre-livre"><?php echo htmlspecialchars($livre['titre']); ?></h3>
            <p class="auteur-livre"><?php echo htmlspecialchars($livre['auteur']); ?></p>
            <div class="bas-carte">
                <span class="note-livre">
                <i class="fas fa-star"></i>
                <span><?php echo $livre['note']; ?></span>
                </span>
                <span class="dl-livre"><i class="fas fa-download"></i> <?php echo $livre['dl']; ?></span>
            </div>
            </div>
        </article>
        <?php endforeach; ?>
        </div>
    </div>
    </section>

    <!-- === SECTION SOMBRE - MISE EN AVANT ============ -->
    <section class="section-sombre" aria-label="À la une">
    <div class="conteneur">
        <div class="sombre-interieur">

        <div class="revele-gauche">
            <p class="sombre-surtitre">Coup de cœur</p>
            <h2 class="sombre-titre">
            Plongez dans <em>l'art de lire</em><br>sans jamais s'arrêter
            </h2>
            <p class="sombre-desc">
            Notre sélection éditoriale réunit les textes les plus marquants de la littérature africaine contemporaine, des essais philosophiques aux récits de voyage qui changent les perspectives.
            </p>
            <div class="sombre-actions">
            <a href="livres.php" class="btn-primaire">
                <i class="fas fa-compass"></i> Découvrir
            </a>
            <a href="#a-propos" class="sombre-lien">
                En savoir plus <i class="fas fa-chevron-right" style="font-size:.7rem;"></i>
            </a>
            </div>
        </div>

        <div class="sombre-visuel revele-droite">
            <div class="grand-livre">
            <div class="grand-livre-lueur"></div>
            <div class="grand-livre-interieur">
                <div class="gl-titre">Les Chemins de la Sagesse Africaine</div>
                <div class="gl-auteur">Compilation - Édition 2024</div>
            </div>
            </div>
        </div>

        </div>
    </div>
    </section>

    <!-- === CHIFFRES CLÉS ============================== -->
    <section class="section-chiffres" aria-label="Chiffres clés">
    <div class="conteneur">
        <div class="grille-chiffres">
        <div class="chiffre-item revele">
            <div class="chiffre-n" data-compteur="50" data-suffixe="">0</div>
            <p class="chiffre-label">Livres disponibles</p>
        </div>
        <div class="chiffre-item revele d1">
            <div class="chiffre-n" data-compteur="120" data-suffixe="">0</div>
            <p class="chiffre-label">Lecteurs actifs</p>
        </div>
        <div class="chiffre-item revele d2">
            <div class="chiffre-n" data-compteur="58" data-suffixe="">0</div>
            <p class="chiffre-label">Téléchargements</p>
        </div>
        <div class="chiffre-item revele d3">
            <div class="chiffre-n" data-compteur="4.8" data-suffixe="" data-decimal="true">0</div>
            <p class="chiffre-label">Note moyenne<sup>★</sup></p>
        </div>
        </div>
    </div>
    </section>

    <!-- === RÉCENTS - CARROUSEL ======================== -->
    <section class="section-recents" aria-label="Ajouts récents">
    <div class="conteneur">
        <div class="section-entete">
        <div>
            <p class="etiquette-section revele">Fraîchement ajoutés</p>
            <h2 class="titre-section revele d1">Nouveautés <em>de la semaine</em></h2>
        </div>
        <div class="nav-carrousel">
            <button class="btn-carrousel btn-prev" aria-label="Précédent"><i class="fas fa-arrow-left"></i></button>
            <button class="btn-carrousel btn-next" aria-label="Suivant"><i class="fas fa-arrow-right"></i></button>
        </div>
        </div>

        <div class="carrousel-conteneur">
        <div class="carrousel-piste">
            <?php
            $recents = [
            ['emoji'=>'','titre'=>'Mathématiques Avancées','auteur'=>'Prof. Kouassi','cat'=>'Éducation','bg'=>'#12203a'],
            ['emoji'=>'','titre'=>'Botanique Tropicale','auteur'=>'Dr. Adjobi','cat'=>'Sciences','bg'=>'#0a2015'],
            ['emoji'=>'','titre'=>'Théâtre Contemporain','auteur'=>'A. Mensah','cat'=>'Culture','bg'=>'#2a0f1a'],
            ['emoji'=>'','titre'=>'Finance Comportementale','auteur'=>'B. Traoré','cat'=>'Business','bg'=>'#1a1500'],
            ['emoji'=>'','titre'=>'Neurosciences','auteur'=>'Dr. Sow','cat'=>'Santé','bg'=>'#1a0a20'],
            ['emoji'=>'','titre'=>'Histoire Ancienne','auteur'=>'M. Coulibaly','cat'=>'Culture','bg'=>'#1a1210'],
            ['emoji'=>'','titre'=>'Innovation & Créativité','auteur'=>'K. Diallo','cat'=>'Business','bg'=>'#0a1520'],
            ['emoji'=>'','titre'=>'Géographie Humaine','auteur'=>'Prof. Ndiaye','cat'=>'Éducation','bg'=>'#152010'],
            ];
            foreach ($recents as $i => $l): ?>
            <div class="carrousel-item">
            <article class="carte-livre">
                <div class="couverture">
                <div class="couverture-defaut" style="background:<?php echo $l['bg']; ?>;"><?php echo $l['emoji']; ?></div>
                <div class="overlay-livre">
                    <a href="reader.php?id=<?php echo $i+10; ?>" class="btn-lire"><i class="fas fa-book-open"></i> Lire</a>
                    <a href="download.php?id=<?php echo $i+10; ?>" class="btn-lire" style="background:rgba(255,255,255,.15);margin-top:.2rem;font-size:.72rem;"><i class="fas fa-download"></i></a>
                    <button class="btn-favori"><i class="far fa-heart"></i></button>
                </div>
                </div>
                <div class="infos-livre">
                <p class="tag-categorie"><?php echo $l['cat']; ?></p>
                <h3 class="titre-livre" style="font-size:.88rem;"><?php echo htmlspecialchars($l['titre']); ?></h3>
                <p class="auteur-livre"><?php echo htmlspecialchars($l['auteur']); ?></p>
                </div>
            </article>
            </div>
            <?php endforeach; ?>
        </div>
        </div>
    </div>
    </section>