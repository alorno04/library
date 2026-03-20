    <?php
    /**
     * BIBLIOTHÈQUE NUMÉRIQUE
     * Template Footer
     */
    ?>
    </main>

    <!-- ═══ NEWSLETTER ════════════════════════════════ -->
    <section class="section-newsletter">
    <div class="newsletter-bg"></div>
    <div class="conteneur">
        <div class="newsletter-interieur revele">
        <p class="etiquette-section">Restez informé</p>
        <h2 class="newsletter-titre">Ne manquez aucune <em>nouveauté</em></h2>
        <p class="newsletter-sous">Recevez chaque semaine nos meilleures sélections, les nouveaux titres et les actualités littéraires.</p>
        <form class="newsletter-formulaire" id="frmNewsletter" onsubmit="envoyerNewsletter(event)">
            <input type="email" name="email" id="newsletterEmail" class="newsletter-input" placeholder="Votre adresse e-mail" required>
            <button type="submit" class="newsletter-btn" id="btnNewsletter">
            <i class="fas fa-paper-plane"></i> S'abonner
            </button>
        </form>
        <div id="newsletterMsg" style="margin-top:.85rem;font-size:.85rem;min-height:1.1rem;text-align:center;"></div>

        <script>
        function envoyerNewsletter(e) {
            e.preventDefault();
            var email  = document.getElementById('newsletterEmail').value;
            var btn    = document.getElementById('btnNewsletter');
            var msgEl  = document.getElementById('newsletterMsg');

            if (!email) return;

            // Etat chargement
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Envoi...';
            btn.disabled  = true;
            msgEl.textContent = '';

            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'newsletter.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                btn.disabled = false;
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.success) {
                        msgEl.textContent = resp.message;
                        msgEl.style.color = '#4ade80';
                        document.getElementById('newsletterEmail').value = '';
                        btn.innerHTML = '<i class="fas fa-check"></i> Inscrit !';
                        btn.style.background = '#166534';
                        setTimeout(function() {
                            btn.innerHTML = '<i class="fas fa-paper-plane"></i> S'abonner';
                            btn.style.background = '';
                            msgEl.textContent = '';
                        }, 4000);
                    } else {
                        msgEl.textContent = resp.message || 'Erreur. Veuillez reessayer.';
                        msgEl.style.color = '#f87171';
                        btn.innerHTML = '<i class="fas fa-paper-plane"></i> S'abonner';
                    }
                } catch(err) {
                    msgEl.textContent = 'Erreur serveur.';
                    msgEl.style.color = '#f87171';
                    btn.innerHTML = '<i class="fas fa-paper-plane"></i> S'abonner';
                }
            };
            xhr.onerror = function() {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> S'abonner';
                msgEl.textContent = 'Erreur reseau.';
                msgEl.style.color = '#f87171';
            };
            xhr.send('email=' + encodeURIComponent(email));
        }
        </script>
        </div>
    </div>
    </section>

    <!-- ═══ FOOTER ════════════════════════════════════ -->
    <footer class="footer" role="contentinfo">
    <div class="conteneur">
        <div class="footer-grille">

        <!-- Colonne marque -->
        <div>
            <div class="footer-logo">
            <div class="footer-logo-carre"><i class="fas fa-book-open"></i></div>
            <div>
                <span>Bibliothèque</span><br>
                <span style="font-size:.5rem;font-weight:300;letter-spacing:.18em;text-transform:uppercase;opacity:.4;font-family:'Jost',sans-serif;">Numérique</span>
            </div>
            </div>
            <p class="footer-desc">Bibliothèque numérique dédiée à la diffusion du savoir, de la culture et de la connaissance.</p>
            <div class="footer-reseaux">
            <a href="#" class="footer-reseau" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="#" class="footer-reseau" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
            <a href="#" class="footer-reseau" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
            <a href="#" class="footer-reseau" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
            </div>
        </div>

        <!-- Navigation -->
        <div class="footer-col">
            <h4>Navigation</h4>
            <ul>
            <li><a href="index.php">Accueil</a></li>
            <li><a href="#collections">Collections</a></li>
            <li><a href="#categories">Catégories</a></li>
            <li><a href="#a-propos">À propos</a></li>
            </ul>
        </div>

        <!-- Ressources -->
        <div class="footer-col">
            <h4>Ressources</h4>
            <ul>
            <li><a href="help.php">Aide</a></li>
            <li><a href="faq.php">FAQ</a></li>
            <li><a href="contact.php">Contact</a></li>
            </ul>
        </div>

        <!-- Légal -->
        <div class="footer-col">
            <h4>Légal</h4>
            <ul>
            <li><a href="terms.php">Conditions d'utilisation</a></li>
            <li><a href="privacy.php">Confidentialité</a></li>
            <li><a href="cookies.php">Cookies</a></li>
            <li><a href="copyright.php">Droits d'auteur</a></li>
            </ul>
        </div>

        </div>

        <!-- Bas de page -->
        <div class="footer-bas">
        <span>&copy; <?php echo date('Y'); ?> Bibliothèque Numérique. Tous droits réservés.</span>
        <span>Conçu avec <i class="fas fa-heart" style="color:#b83232;"></i> pour la connaissance</span>
        </div>
    </div>
    </footer>

    <!-- Bouton retour en haut -->
    <button id="retour-haut" aria-label="Retour en haut de la page">
    <i class="fas fa-arrow-up"></i>
    </button>

    <!-- JavaScript principal -->
    <script src="assets/js/main.js"></script>

    <?php if (isset($js_page)): ?>
    <script><?php echo $js_page; ?></script>
    <?php endif; ?>

    </body>
    </html>