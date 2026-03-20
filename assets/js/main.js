    /**
     * BIBLIOTHÈQUE NUMÉRIQUE
     * JavaScript principal — effets, animations, interactions
     */

    (function() {
    'use strict';

    /* ── CURSEUR PERSONNALISÉ ─────────────────── */
    const dot  = document.createElement('div');
    const ring = document.createElement('div');
    dot.className  = 'curseur';
    ring.className = 'curseur-anneau';
    document.body.appendChild(dot);
    document.body.appendChild(ring);

    let mx = 0, my = 0, rx = 0, ry = 0;

    document.addEventListener('mousemove', e => {
        mx = e.clientX; my = e.clientY;
        dot.style.left  = mx + 'px';
        dot.style.top   = my + 'px';
    });

    // Anneau lerp (suivi doux)
    function animRing() {
        rx += (mx - rx) * .12;
        ry += (my - ry) * .12;
        ring.style.left = rx + 'px';
        ring.style.top  = ry + 'px';
        requestAnimationFrame(animRing);
    }
    animRing();

    // Survol éléments interactifs
    document.querySelectorAll('a, button, .carte-livre, .carte-categorie').forEach(el => {
        el.addEventListener('mouseenter', () => { dot.classList.add('survol'); ring.classList.add('survol'); });
        el.addEventListener('mouseleave', () => { dot.classList.remove('survol'); ring.classList.remove('survol'); });
    });

    /* ── LOADER ───────────────────────────────── */
    const loader = document.getElementById('loader');
    if (loader) {
        // Délai des lettres
        const titre = loader.querySelector('.loader-titre');
        if (titre) {
        const texte = titre.textContent;
        titre.innerHTML = '';
        texte.split('').forEach((ch, i) => {
            const s = document.createElement('span');
            s.className = 'l-ch';
            s.style.animationDelay = (i * .04) + 's';
            s.textContent = ch === ' ' ? '\u00a0' : ch;
            titre.appendChild(s);
        });
        }
        window.addEventListener('load', () => {
        setTimeout(() => loader.classList.add('sorti'), 1200);
        });
    }

    /* ── BARRE PROGRESSION SCROLL ─────────────── */
    const barreScroll = document.getElementById('barre-scroll');
    if (barreScroll) {
        window.addEventListener('scroll', () => {
        const tot = document.documentElement.scrollHeight - window.innerHeight;
        barreScroll.style.width = ((window.pageYOffset / tot) * 100) + '%';
        }, { passive: true });
    }

    /* ── NAVBAR ───────────────────────────────── */
    const nav = document.querySelector('.nav');
    if (nav) {
        const handler = () => {
        nav.classList.toggle('collant', window.pageYOffset > 60);
        };
        window.addEventListener('scroll', handler, { passive: true });
        handler();
    }

    /* ── MENU MOBILE ──────────────────────────── */
    const burger    = document.querySelector('.hamburger');
    const navLiens  = document.querySelector('.nav-liens');
    if (burger && navLiens) {
        burger.addEventListener('click', () => {
        burger.classList.toggle('ouvert');
        navLiens.classList.toggle('ouvert');
        document.body.style.overflow = navLiens.classList.contains('ouvert') ? 'hidden' : '';
        });
        navLiens.querySelectorAll('a').forEach(a => {
        a.addEventListener('click', () => {
            burger.classList.remove('ouvert');
            navLiens.classList.remove('ouvert');
            document.body.style.overflow = '';
        });
        });
    }

    /* ── ANIMATIONS AU SCROLL (IntersectionObserver) ── */
    const io = new IntersectionObserver((entries) => {
        entries.forEach(e => {
        if (e.isIntersecting) {
            e.target.classList.add('visible');
            io.unobserve(e.target);
        }
        });
    }, { threshold: .12 });

    document.querySelectorAll('.revele, .revele-gauche, .revele-droite').forEach(el => io.observe(el));

    /* ── COMPTEURS ANIMÉS ─────────────────────── */
    const ioCompteur = new IntersectionObserver((entries) => {
        entries.forEach(e => {
        if (e.isIntersecting) {
            animerCompteur(e.target);
            ioCompteur.unobserve(e.target);
        }
        });
    }, { threshold: .5 });

    document.querySelectorAll('[data-compteur]').forEach(el => ioCompteur.observe(el));

    function animerCompteur(el) {
        const cible   = parseFloat(el.dataset.compteur);
        const suffixe = el.dataset.suffixe || '';
        const decimal = el.dataset.decimal === 'true';
        const duree   = 1800;
        const debut   = performance.now();

        function step(now) {
        const t = Math.min((now - debut) / duree, 1);
        const ease = 1 - Math.pow(1 - t, 3);
        const val  = cible * ease;
        el.textContent = (decimal ? val.toFixed(1) : Math.floor(val).toLocaleString('fr-FR')) + suffixe;
        if (t < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    /* ── TEXTE DÉFILANT HERO ──────────────────── */
    const typo = document.querySelector('.hero-typo');
    if (typo) {
        const phrases = [
        'Explorez des milliers de livres',
        'Lisez, apprenez, partagez',
        'La connaissance sans frontières',
        'Votre bibliothèque numérique'
        ];
        let idx = 0, chr = 0, supprime = false;

        function typeEffect() {
        const ph = phrases[idx];
        if (!supprime) {
            typo.textContent = ph.slice(0, ++chr);
            if (chr === ph.length) { supprime = true; setTimeout(typeEffect, 2200); return; }
        } else {
            typo.textContent = ph.slice(0, --chr);
            if (chr === 0) { supprime = false; idx = (idx + 1) % phrases.length; setTimeout(typeEffect, 400); return; }
        }
        setTimeout(typeEffect, supprime ? 42 : 88);
        }
        typeEffect();
    }

    /* ── PARALLAX HERO LÉGER ──────────────────── */
    const heroEl = document.querySelector('.hero');
    const pileLivres = document.querySelector('.pile-livres');
    if (heroEl && pileLivres) {
        window.addEventListener('scroll', () => {
        const s = window.pageYOffset;
        if (s < window.innerHeight) {
            pileLivres.style.transform = `translateY(${s * .08}px)`;
        }
        }, { passive: true });
    }

    /* ── CARROUSEL ────────────────────────────── */
    document.querySelectorAll('.carrousel-conteneur').forEach(cont => {
        const piste = cont.querySelector('.carrousel-piste');
        const btnP  = cont.parentElement.querySelector('.btn-prev');
        const btnN  = cont.parentElement.querySelector('.btn-next');
        if (!piste) return;

        let pos = 0;
        const largeurItem = () => {
        const item = piste.querySelector('.carrousel-item');
        return item ? item.offsetWidth + 16 : 216; // 16 = gap
        };
        const visibles = () => Math.floor(cont.offsetWidth / largeurItem());
        const maxPos   = () => piste.children.length - visibles();

        function aller(dir) {
        pos = Math.max(0, Math.min(pos + dir, maxPos()));
        piste.style.transform = `translateX(-${pos * largeurItem()}px)`;
        }
        if (btnP) btnP.addEventListener('click', () => aller(-1));
        if (btnN) btnN.addEventListener('click', () => aller(1));

        // Swipe tactile
        let touchX = 0;
        cont.addEventListener('touchstart', e => { touchX = e.touches[0].clientX; }, { passive: true });
        cont.addEventListener('touchend',   e => {
        const diff = touchX - e.changedTouches[0].clientX;
        if (Math.abs(diff) > 40) aller(diff > 0 ? 1 : -1);
        }, { passive: true });
    });

    /* ── FAVORIS (toggle UI) ──────────────────── */
    document.addEventListener('click', e => {
        const btn = e.target.closest('.btn-favori');
        if (!btn) return;
        btn.classList.toggle('actif');
        const ico = btn.querySelector('i');
        if (ico) {
        ico.classList.toggle('fas');
        ico.classList.toggle('far');
        }
    });

    /* ── BOUTON RETOUR EN HAUT ────────────────── */
    const backTop = document.getElementById('retour-haut');
    if (backTop) {
        window.addEventListener('scroll', () => {
        backTop.classList.toggle('visible', window.pageYOffset > 400);
        }, { passive: true });
        backTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    /* ── FLASH MESSAGES ───────────────────────── */
    document.querySelectorAll('.flash').forEach(flash => {
        const fermer = flash.querySelector('.flash-fermer');
        if (fermer) fermer.addEventListener('click', () => { flash.style.opacity = '0'; setTimeout(() => flash.remove(), 300); });
        setTimeout(() => { flash.style.opacity = '0'; setTimeout(() => flash.remove(), 300); }, 5000);
    });

    /* ── SMOOTH SCROLL ancres ─────────────────── */
    document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', e => {
        const cible = document.querySelector(a.getAttribute('href'));
        if (cible) {
            e.preventDefault();
            cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        });
    });

    /* ── NOTIFICATION GLOBALE ─────────────────── */
    window.notifier = function(msg, type = 'succes') {
        const d = document.createElement('div');
        d.className = 'flash ' + type;
        d.innerHTML = `<i class="flash-icone fas fa-${type === 'succes' ? 'check-circle' : type === 'erreur' ? 'exclamation-circle' : 'info-circle'}"></i>
                    <span class="flash-texte">${msg}</span>
                    <button class="flash-fermer"><i class="fas fa-times"></i></button>`;
        document.body.appendChild(d);
        d.querySelector('.flash-fermer').addEventListener('click', () => { d.style.opacity='0'; setTimeout(()=>d.remove(),300); });
        setTimeout(() => { d.style.opacity='0'; setTimeout(()=>d.remove(),300); }, 4500);
    };

    })();