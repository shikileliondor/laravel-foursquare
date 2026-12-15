/*
 * Site public Foursquare : animations et interactions, sans dépendance.
 * Tout passe par une seule boucle de scroll (requestAnimationFrame).
 * Sans `.motion` (mouvements réduits), seules les interactions utiles
 * restent : menu, carrousel, diaporama manuel, retour en haut.
 */
(() => {
    const root = document.documentElement;
    const motion = root.classList.contains('motion');
    const $ = (selector, scope = document) => scope.querySelector(selector);
    const $$ = (selector, scope = document) => [
        ...scope.querySelectorAll(selector),
    ];
    const clamp = (value, min = 0, max = 1) =>
        Math.min(max, Math.max(min, value));
    const wide = window.matchMedia('(min-width: 900px)');
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

    /* ------------------------------------------------------------------
       Découpage du texte en mots (les balises comme <em> sont conservées)
       ------------------------------------------------------------------ */
    function splitWords(element, wrap) {
        const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);

        const words = [];
        nodes.forEach((node) => {
            if (!node.nodeValue.trim()) return;
            const fragment = document.createDocumentFragment();
            node.nodeValue.split(/(\s+)/).forEach((part) => {
                if (!part) return;
                if (!part.trim()) {
                    fragment.appendChild(document.createTextNode(part));
                    return;
                }
                const word = wrap(part, words.length);
                words.push(word.inner || word.outer);
                fragment.appendChild(word.outer);
            });
            node.parentNode.replaceChild(fragment, node);
        });
        return words;
    }

    /* ------------------------------------------------------------------
       Apparitions au scroll
       ------------------------------------------------------------------ */
    function initReveals() {
        $$('[data-stagger]').forEach((group) => {
            [...group.children].forEach((child, index) => {
                if (!child.hasAttribute('data-reveal')) {
                    child.setAttribute('data-reveal', '');
                }
                child.style.setProperty('--d', `${(index % 6) * 0.09}s`);
            });
        });

        $$('[data-split]').forEach((element) => {
            element.setAttribute(
                'aria-label',
                element.textContent.replace(/\s+/g, ' ').trim(),
            );
            splitWords(element, (text, index) => {
                const outer = document.createElement('span');
                const inner = document.createElement('span');
                outer.className = 'w';
                outer.setAttribute('aria-hidden', 'true');
                inner.className = 'wi';
                inner.style.setProperty('--i', index);
                inner.textContent = text;
                outer.appendChild(inner);
                return { outer, inner };
            });
        });

        if (!('IntersectionObserver' in window)) {
            $$('[data-reveal], [data-split]').forEach((el) =>
                el.classList.add('is-in'),
            );
            return;
        }
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-in');
                    observer.unobserve(entry.target);
                });
            },
            { rootMargin: '0px 0px -10% 0px', threshold: 0.01 },
        );
        $$('[data-reveal], [data-split]').forEach((el) => observer.observe(el));
    }

    /* ------------------------------------------------------------------
       Paragraphe révélé mot à mot (gris → encre)
       ------------------------------------------------------------------ */
    const scrubs = [];
    function initScrubs() {
        $$('[data-scrub]').forEach((element) => {
            const words = splitWords(element, (text) => {
                const span = document.createElement('span');
                span.className = 'sw';
                span.textContent = text;
                return { outer: span };
            });
            scrubs.push({ element, words, last: [] });
        });
    }
    function updateScrubs() {
        const vh = window.innerHeight;
        scrubs.forEach((scrub) => {
            const rect = scrub.element.getBoundingClientRect();
            if (rect.bottom < -vh || rect.top > vh * 2) return;
            const progress = clamp(
                (vh * 0.85 - rect.top) / (rect.height + vh * 0.3),
            );
            const count = scrub.words.length;
            const front = progress * (count + 6);
            scrub.words.forEach((word, index) => {
                const value =
                    Math.round(clamp((front - index) / 6) * 100) / 100;
                if (scrub.last[index] === value) return;
                scrub.last[index] = value;
                word.style.opacity = String(0.16 + value * 0.84);
            });
        });
    }

    /* ------------------------------------------------------------------
       En-tête : fond au scroll, masqué en descendant
       ------------------------------------------------------------------ */
    const header = $('[data-header]');
    const hero = $('[data-hero]');
    let lastY = window.scrollY;
    let menuOpen = false;
    function updateHeader(y) {
        if (!header) return;
        const limit = hero ? hero.offsetHeight - header.offsetHeight - 10 : 10;
        header.classList.toggle('is-solid', y > limit);
        if (menuOpen || y < 160) {
            header.classList.remove('is-hidden');
        } else if (y > lastY + 6) {
            header.classList.add('is-hidden');
        } else if (y < lastY - 6) {
            header.classList.remove('is-hidden');
        }
        lastY = y;
    }

    /* ------------------------------------------------------------------
       Menu plein écran
       ------------------------------------------------------------------ */
    function initMenu() {
        const menu = $('[data-menu]');
        const toggles = $$('[data-menu-toggle]');
        if (!menu || !toggles.length) return;
        const main = $('main');
        const footer = $('footer');
        menu.setAttribute('aria-hidden', 'true');
        menu.inert = true;

        const setOpen = (open) => {
            menuOpen = open;
            menu.hidden = !open;
            menu.classList.toggle('is-open', open);
            menu.setAttribute('aria-hidden', String(!open));
            menu.inert = !open;
            root.classList.toggle('menu-open', open);
            if (main) main.inert = open;
            if (footer) footer.inert = open;
            toggles.forEach((toggle) => {
                toggle.setAttribute('aria-expanded', String(open));
                toggle.setAttribute(
                    'aria-label',
                    open ? 'Fermer le menu' : 'Ouvrir le menu',
                );
            });
            if (open) {
                header?.classList.remove('is-hidden');
                window.setTimeout(() => $('a', menu)?.focus(), 450);
            } else if (menu.contains(document.activeElement)) {
                toggles[0].focus();
            }
        };

        toggles.forEach((toggle) =>
            toggle.addEventListener('click', (event) => {
                event.preventDefault();
                setOpen(!menuOpen);
            }),
        );
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuOpen) setOpen(false);
        });
        // Le bouton menu disparaît sur grand écran : un menu resté ouvert
        // pendant l'agrandissement de la fenêtre se referme.
        window
            .matchMedia('(min-width: 1180px)')
            .addEventListener?.('change', (event) => {
                if (event.matches && menuOpen) setOpen(false);
            });
        $$('a', menu).forEach((link) =>
            link.addEventListener('click', () => setOpen(false)),
        );
        $$('[data-menu-close]', menu).forEach((button) =>
            button.addEventListener('click', () => setOpen(false)),
        );
        if (window.location.hash === '#menu') {
            history.replaceState(null, '', window.location.pathname);
        }
    }

    function initSearch() {
        const panel = $('[data-search]');
        const open = $('[data-search-open]');
        const close = $('[data-search-close]');
        if (!panel || !open || !close) return;
        const setOpen = (visible) => {
            panel.hidden = !visible;
            root.classList.toggle('menu-open', visible);
            if (visible) window.setTimeout(() => $('input', panel)?.focus(), 0);
            else open.focus();
        };
        open.addEventListener('click', () => setOpen(true));
        close.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.hidden) setOpen(false);
        });
    }

    function initShare() {
        $$('[data-share-text]').forEach((button) => {
            button.addEventListener('click', async () => {
                const text = button.dataset.shareText || document.title;
                if (navigator.share)
                    await navigator.share({
                        title: document.title,
                        text,
                        url: window.location.href,
                    });
                else
                    await navigator.clipboard?.writeText(
                        `${text} ${window.location.href}`,
                    );
            });
        });
    }

    function initEditorialMotion() {
        if (!motion) return;
        const elements = $$(
            [
                '.rev-headline',
                '.rev-feature-story',
                '.rev-latest article',
                '.rev-story',
                '.rev-agenda article',
                '.rev-faith-grid',
                '.rev-tv-feature',
                '.rev-church',
                '.portal-series-card',
                '.page-body > .cards > article',
            ].join(','),
        );
        elements.forEach((element, index) => {
            element.classList.add('rev-reveal');
            element.style.setProperty(
                '--rev-delay',
                `${Math.min(index % 4, 3) * 55}ms`,
            );
        });
        if (!('IntersectionObserver' in window)) {
            elements.forEach((element) => element.classList.add('is-visible'));
            return;
        }
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                });
            },
            { rootMargin: '0px 0px -6% 0px', threshold: 0.06 },
        );
        elements.forEach((element) => observer.observe(element));
    }

    /* ------------------------------------------------------------------
       Hero : diaporama, compteur, parallaxe
       ------------------------------------------------------------------ */
    function initHero() {
        if (!hero) return;
        const slides = $$('[data-slide]', hero);
        const captions = $$('[data-caption]', hero);
        const dots = $$('[data-dot]', hero);
        const counter = $('[data-count-current]', hero);
        const duration = 6500;
        let current = 0;
        let timer = 0;

        hero.style.setProperty('--slide-dur', `${duration}ms`);
        window.requestAnimationFrame(() =>
            window.requestAnimationFrame(() => hero.classList.add('is-ready')),
        );

        const schedule = () => {
            window.clearTimeout(timer);
            if (slides.length > 1 && motion && !document.hidden) {
                timer = window.setTimeout(() => go(current + 1), duration);
            }
        };
        const go = (index) => {
            current = (index + slides.length) % slides.length;
            slides.forEach((slide, i) =>
                slide.classList.toggle('is-active', i === current),
            );
            captions.forEach((caption, i) =>
                caption.classList.toggle('is-active', i === current),
            );
            dots.forEach((dot, i) => {
                dot.classList.toggle('is-done', i < current);
                dot.classList.remove('is-active');
                if (i === current) {
                    void dot.offsetWidth;
                    dot.classList.add('is-active');
                }
                dot.setAttribute('aria-current', String(i === current));
            });
            if (counter)
                counter.textContent = String(current + 1).padStart(2, '0');
            schedule();
        };

        dots.forEach((dot, index) =>
            dot.addEventListener('click', () => go(index)),
        );
        document.addEventListener('visibilitychange', schedule);
        if (slides.length > 1) go(0);
    }
    function updateHero(y) {
        if (!hero || !motion) return;
        const height = hero.offsetHeight || 1;
        if (y > height * 1.2) return;
        hero.style.setProperty('--hp', clamp(y / height).toFixed(4));
    }

    /* ------------------------------------------------------------------
       Sections épinglées : progression 0 → 1 pendant le scroll
       ------------------------------------------------------------------ */
    const pins = [];
    function pinProgress(element) {
        const rect = element.getBoundingClientRect();
        const distance = rect.height - window.innerHeight;
        if (distance <= 0) return rect.top < 0 ? 1 : 0;
        return clamp(-rect.top / distance);
    }
    function animateCount(element) {
        const target = Number(element.dataset.countTo);
        if (!Number.isFinite(target) || element.dataset.counted) return;
        element.dataset.counted = '1';
        const start = performance.now();
        const step = (now) => {
            const t = clamp((now - start) / 1400);
            const eased = 1 - Math.pow(1 - t, 3);
            element.textContent = String(Math.round(target * eased));
            if (t < 1) window.requestAnimationFrame(step);
        };
        window.requestAnimationFrame(step);
    }

    function initFigures(element) {
        const states = $$('.figure-state', element);
        const ticks = $$('.figures-ticks i', element);
        // pathLength="1" : tracé normalisé, quelle que soit la taille.
        const paths = $$('[data-draw]', element);
        paths.forEach((path) => {
            path.style.strokeDasharray = '1';
            path.style.strokeDashoffset = '1';
        });
        const pills = $$('[data-words]', element).map((pill) => ({
            pill,
            word: $('.pill-word', pill),
            list: pill.dataset.words.split('|'),
            index: 0,
        }));
        let active = -1;
        let live = false;

        window.setInterval(() => {
            if (!live || document.hidden) return;
            pills.forEach((item, order) => {
                window.setTimeout(() => {
                    item.word.classList.add('is-out');
                    window.setTimeout(() => {
                        item.index = (item.index + 1) % item.list.length;
                        item.word.textContent = item.list[item.index];
                        item.word.classList.remove('is-out');
                    }, 360);
                }, order * 110);
            });
        }, 4200);

        return (progress, enabled) => {
            const rect = element.getBoundingClientRect();
            const middle = window.innerHeight / 2;
            live = enabled && progress > 0.02 && rect.bottom > middle;
            element.classList.toggle('is-live', live);
            if (!enabled) return;
            const index = Math.min(
                states.length - 1,
                Math.floor(progress * states.length),
            );
            if (index !== active) {
                active = index;
                states.forEach((state, i) => {
                    state.classList.toggle('is-active', i === index);
                    state.classList.toggle('is-past', i < index);
                });
                ticks.forEach((tick, i) =>
                    tick.classList.toggle('is-active', i === index),
                );
                const count = $('[data-count-to]', states[index]);
                if (count) animateCount(count);
            }
            paths.forEach((path, i) => {
                const local = clamp(progress * 1.25 - i * 0.08);
                path.style.strokeDashoffset = (1 - local).toFixed(4);
            });
        };
    }

    function initPlace(element) {
        const stage = $('.place-stage', element);
        return (progress, enabled) => {
            if (enabled) stage.style.setProperty('--p', progress.toFixed(4));
        };
    }

    function initStack(element) {
        const cards = $$('.life-card', element);
        let active = -1;
        return (progress, enabled) => {
            if (!enabled) return;
            const index = Math.min(
                cards.length - 1,
                Math.floor(progress * cards.length * 0.999),
            );
            if (index === active) return;
            active = index;
            cards.forEach((card, i) => {
                card.classList.toggle('is-active', i === index);
                card.classList.toggle('is-past', i < index);
                card.style.setProperty('--k', String(Math.max(0, index - i)));
            });
        };
    }

    function initPins() {
        const factories = {
            figures: initFigures,
            place: initPlace,
            stack: initStack,
        };
        $$('[data-pin]').forEach((element) => {
            const factory = factories[element.dataset.pin];
            if (factory) pins.push({ element, update: factory(element) });
        });
    }
    function updatePins() {
        const enabled = motion && wide.matches;
        pins.forEach(({ element, update }) =>
            update(enabled ? pinProgress(element) : 0, enabled),
        );
    }

    /* ------------------------------------------------------------------
       Parallaxe légère des images
       ------------------------------------------------------------------ */
    const parallaxes = [];
    function initParallax() {
        $$('[data-parallax]').forEach((element) =>
            parallaxes.push({
                element,
                speed: Number(element.dataset.parallax) || 0.1,
            }),
        );
    }
    function updateParallax() {
        if (!motion) return;
        const vh = window.innerHeight;
        parallaxes.forEach(({ element, speed }) => {
            const rect = element.parentElement.getBoundingClientRect();
            if (rect.bottom < 0 || rect.top > vh) return;
            const offset = (rect.top + rect.height / 2 - vh / 2) * -speed;
            element.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
        });
    }

    /* ------------------------------------------------------------------
       Carrousel : boutons, glisser à la souris, barre de progression
       ------------------------------------------------------------------ */
    function initCarousels() {
        $$('[data-carousel]').forEach((carousel) => {
            const track = $('[data-track]', carousel);
            if (!track) return;
            const prev = $('[data-prev]', carousel);
            const next = $('[data-next]', carousel);
            const bar = $('[data-progress]', carousel);

            const update = () => {
                const max = track.scrollWidth - track.clientWidth;
                const ratio = max > 0 ? track.scrollLeft / max : 1;
                const visible =
                    max > 0 ? track.clientWidth / track.scrollWidth : 1;
                bar?.style.setProperty(
                    '--r',
                    String(visible + (1 - visible) * ratio),
                );
                if (prev) prev.disabled = track.scrollLeft <= 2;
                if (next) next.disabled = track.scrollLeft >= max - 2;
            };
            const step = () => {
                const card = track.firstElementChild;
                const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
                return card ? card.getBoundingClientRect().width + gap : 300;
            };
            prev?.addEventListener('click', () =>
                track.scrollBy({ left: -step(), behavior: 'smooth' }),
            );
            next?.addEventListener('click', () =>
                track.scrollBy({ left: step(), behavior: 'smooth' }),
            );
            track.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
            update();

            let startX = 0;
            let startScroll = 0;
            let dragging = false;
            let moved = false;
            track.addEventListener('pointerdown', (event) => {
                if (event.pointerType !== 'mouse' || event.button !== 0) return;
                dragging = true;
                moved = false;
                startX = event.clientX;
                startScroll = track.scrollLeft;
            });
            window.addEventListener('pointermove', (event) => {
                if (!dragging) return;
                const delta = event.clientX - startX;
                if (!moved && Math.abs(delta) > 6) {
                    moved = true;
                    track.classList.add('is-drag');
                }
                if (moved) track.scrollLeft = startScroll - delta;
            });
            window.addEventListener('pointerup', () => {
                if (!dragging) return;
                dragging = false;
                // Le magnétisme (scroll-snap) recale la carte au relâché.
                if (moved) track.classList.remove('is-drag');
            });
            track.addEventListener(
                'click',
                (event) => {
                    if (moved) {
                        event.preventDefault();
                        moved = false;
                    }
                },
                true,
            );
            track.addEventListener('dragstart', (event) =>
                event.preventDefault(),
            );
        });
    }

    /* ------------------------------------------------------------------
       Agenda : aperçu de l'image qui suit la souris
       ------------------------------------------------------------------ */
    function initPreview() {
        const list = $('[data-preview]');
        const preview = $('.agenda-preview');
        if (!list || !preview || !finePointer.matches || !motion) return;
        const image = $('img', preview);
        let x = 0;
        let y = 0;
        let currentX = 0;
        let currentY = 0;
        let running = false;

        const follow = () => {
            currentX += (x - currentX) * 0.16;
            currentY += (y - currentY) * 0.16;
            preview.style.transform = `translate3d(${currentX - 150}px, ${currentY - 190}px, 0)`;
            if (preview.classList.contains('is-on')) {
                window.requestAnimationFrame(follow);
            } else {
                running = false;
            }
        };
        $$('.agenda-row', list).forEach((row) => {
            row.addEventListener('mouseenter', (event) => {
                if (!row.dataset.img) {
                    preview.classList.remove('is-on');
                    return;
                }
                if (image.getAttribute('src') !== row.dataset.img) {
                    image.src = row.dataset.img;
                }
                if (!preview.classList.contains('is-on')) {
                    currentX = x = event.clientX;
                    currentY = y = event.clientY;
                }
                preview.classList.add('is-on');
                if (!running) {
                    running = true;
                    window.requestAnimationFrame(follow);
                }
            });
        });
        list.addEventListener('mousemove', (event) => {
            x = event.clientX;
            y = event.clientY;
        });
        list.addEventListener('mouseleave', () =>
            preview.classList.remove('is-on'),
        );
    }

    /* ------------------------------------------------------------------
       Boucle de scroll unique
       ------------------------------------------------------------------ */
    let ticking = false;
    function frame() {
        ticking = false;
        const y = window.scrollY;
        updateHeader(y);
        updateHero(y);
        if (motion) {
            updateScrubs();
            updatePins();
            updateParallax();
        }
    }
    function requestFrame() {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(frame);
    }

    function init() {
        initMenu();
        initSearch();
        initShare();
        initEditorialMotion();
        if (motion) {
            initReveals();
            initScrubs();
            initParallax();
        }
        initHero();
        initPins();
        initCarousels();
        initPreview();
        $$('[data-to-top]').forEach((button) =>
            button.addEventListener('click', () =>
                window.scrollTo({
                    top: 0,
                    behavior: motion ? 'smooth' : 'auto',
                }),
            ),
        );
        window.addEventListener('scroll', requestFrame, { passive: true });
        window.addEventListener('resize', requestFrame);
        wide.addEventListener?.('change', requestFrame);
        frame();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
