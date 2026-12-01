'use strict';

(function () {
    var header = document.getElementById('masthead');
    var hero = document.querySelector('.front-page__hero');

    if (!header || !hero) return;

    var ticking = false;
    // dead zone around the threshold: sub-pixel jitter when the scroll stops
    // right at the hero's edge would otherwise flip the colour back and forth
    var HYSTERESIS = 8;

    // live rect: a cached threshold goes stale on layout shifts
    function apply() {
        ticking = false;
        var bottom = hero.getBoundingClientRect().bottom;
        var line = header.offsetHeight;
        var scrolled = header.classList.contains('is-scrolled');

        if (!scrolled && bottom <= line - HYSTERESIS) header.classList.add('is-scrolled');
        else if (scrolled && bottom > line + HYSTERESIS) header.classList.remove('is-scrolled');
    }

    function onScroll() {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(apply);
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);

    // no transition on first paint
    header.classList.add('is-init');
    apply();
    window.requestAnimationFrame(function () {
        header.classList.remove('is-init');
    });
})();

(function () {
    var timer = null;

    window.addEventListener('resize', function () {
        document.body.classList.add('is-resizing');
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            document.body.classList.remove('is-resizing');
        }, 200);
    });
})();

(function () {
    var header = document.getElementById('masthead');
    var toggle = header ? header.querySelector('.menu-toggle') : null;
    var navigation = header ? header.querySelector('.main-navigation') : null;

    if (!header || !toggle || !navigation) return;

    function closeMenu() {
        header.classList.remove('menu-is-open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function () {
        var isOpen = header.classList.toggle('menu-is-open');
        toggle.setAttribute('aria-expanded', String(isOpen));
    });

    navigation.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('click', function (event) {
        if (!header.contains(event.target)) closeMenu();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMenu();
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) closeMenu();
    });
})();

(function () {
    var testoSections = document.querySelectorAll('.front-page__testo');

    if (!testoSections.length || !('IntersectionObserver' in window)) return;

    testoSections.forEach(function (testo) {
        var prev = testo.previousElementSibling;
        if (prev && prev.classList.contains('front-page__divider')) {
            prev.classList.add('front-page__divider--down');
        }

        var next = testo.nextElementSibling;
        if (next && next.classList.contains('front-page__divider')) {
            next.classList.add('front-page__divider--up');
        }
    });

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;

            var testo = entry.target;
            var prev = testo.previousElementSibling;
            var next = testo.nextElementSibling;

            if (prev && prev.classList.contains('front-page__divider')) prev.classList.add('is-visible');
            if (next && next.classList.contains('front-page__divider')) next.classList.add('is-visible');

            observer.unobserve(testo);
        });
    }, { threshold: 0 });

    testoSections.forEach(function (testo) {
        observer.observe(testo);
    });
})();

(function () {
    var stickies = document.querySelectorAll('.sp-sticky');
    var header = document.getElementById('masthead');

    if (!stickies.length || !header) return;

    var mq = window.matchMedia('(min-width: 992px)');

    function updateStickyState() {
        var readableHeight = window.innerHeight - (2 * header.offsetHeight);

        stickies.forEach(function (el) {
            el.classList.toggle('no-sticky', mq.matches && el.getBoundingClientRect().height > readableHeight);
        });
    }

    window.addEventListener('resize', updateStickyState);
    mq.addEventListener('change', updateStickyState);

    updateStickyState();
})();

(function () {
    var root = document.getElementById('sp-lightbox');
    var triggers = document.querySelectorAll('a[data-lightbox]');

    if (!root || !triggers.length) return;

    var imgEls    = root.querySelectorAll('.lightbox__img');
    var counterEl = root.querySelector('.lightbox__counter');
    var prevBtn   = root.querySelector('[data-lightbox-prev]');
    var nextBtn   = root.querySelector('[data-lightbox-next]');
    var container = root.querySelector('.lightbox__container');
    var track     = root.querySelector('.lightbox__track');

    // md+: arrow crossfade; below md: infinite drag scroller
    var mqMobile = window.matchMedia('(max-width: 767.98px)');

    var groups = {};
    var counts = {};

    triggers.forEach(function (a) {
        var group = a.dataset.lightbox;
        if (!groups[group]) { groups[group] = []; counts[group] = 0; }

        var img = a.querySelector('img');
        groups[group].push({ href: a.href, alt: img ? img.alt : '' });

        var index = counts[group]++;
        a.addEventListener('click', function (e) {
            e.preventDefault();
            open(group, index, a);
        });
    });

    var currentGroup = null;
    var currentIndex = 0;
    var activePos    = 0;
    var scrollTimer  = null;

    function items() {
        return currentGroup === null ? [] : groups[currentGroup];
    }

    function setCounter() {
        counterEl.textContent = (currentIndex + 1) + ' / ' + items().length;
    }

    function preload(index) {
        var item = items()[index];
        if (item) (new Image()).src = item.href;
    }

    // --- crossfade, da md in su ---

    function renderFade() {
        var list = items();
        var item = list[currentIndex];

        var outgoing = imgEls[activePos];
        var incoming = imgEls[1 - activePos];

        incoming.onload = function () {
            outgoing.classList.remove('is-active');
            incoming.classList.add('is-active');
        };
        incoming.src = item.href;
        incoming.alt = item.alt;
        activePos = 1 - activePos;

        preload((currentIndex + 1) % list.length);
        preload((currentIndex - 1 + list.length) % list.length);
    }

    // --- scroller infinito, sotto md ---

    // [...all, ...all, ...all]: the middle copy is the real one; once a swipe settles in an
    // outer copy it jumps back to the middle, so a swipe never ends at the scroller's edge
    // (at the edge iOS's bounce swallowed the jump and the loop stopped going backwards)
    function buildTrack() {
        var list = items();
        var slides = list.length > 1
            ? list.concat(list, list)
            : list;

        track.innerHTML = '';

        slides.forEach(function (item) {
            var slide = document.createElement('div');
            var img   = document.createElement('img');

            slide.className = 'lightbox__slide';
            img.src = item.href;
            img.alt = item.alt;
            img.loading = 'lazy';

            slide.appendChild(img);
            track.appendChild(slide);
        });
    }

    function positionTrack() {
        var n = items().length;
        shownPos = currentIndex + (n > 1 ? n : 0);
        track.scrollLeft = shownPos * track.clientWidth;
    }

    // track position (clones included) -> photo index
    function posToIndex(pos) {
        var n = items().length;
        if (n < 2) return 0;
        return ((pos % n) + n) % n;
    }

    // counter follows the swipe: switches once the next photo fills 60% of the screen
    var COUNTER_SWITCH = 0.6;
    var shownPos = 0;

    function updateLiveCounter() {
        var width = track.clientWidth;
        if (!width) return;

        var x = track.scrollLeft / width;
        while (x - shownPos >= COUNTER_SWITCH) shownPos++;
        while (shownPos - x >= COUNTER_SWITCH) shownPos--;

        currentIndex = posToIndex(shownPos);
        setCounter();
    }

    // CSS snap stops on one photo per swipe; once still, an outer copy is swapped for the middle one
    function onTrackSettled() {
        var n     = items().length;
        var width = track.clientWidth;

        if (n < 2 || !width || dragging) return;

        var pos = Math.round(track.scrollLeft / width);
        var real = posToIndex(pos) + n;

        if (real !== pos) track.scrollLeft = real * width;

        shownPos = real;
        currentIndex = real - n;
        setCounter();
    }

    function slideTo(pos) {
        track.scrollTo({ left: pos * track.clientWidth, behavior: 'smooth' });
    }

    track.addEventListener('scroll', function () {
        updateLiveCounter();
        window.clearTimeout(scrollTimer);
        scrollTimer = window.setTimeout(onTrackSettled, 140);
    });

    // touch scrolls natively; this adds mouse/pen drag
    var dragging   = false;
    var dragStartX = 0;
    var dragStartL = 0;

    track.addEventListener('pointerdown', function (e) {
        if (e.pointerType === 'touch' || !mqMobile.matches) return;

        dragging   = true;
        dragStartX = e.clientX;
        dragStartL = track.scrollLeft;
        track.classList.add('is-dragging');
        track.setPointerCapture(e.pointerId);
    });

    track.addEventListener('pointermove', function (e) {
        if (!dragging) return;

        track.scrollLeft = dragStartL - (e.clientX - dragStartX);
    });

    // a short drag is enough to change photo, like a swipe
    function endDrag() {
        if (!dragging) return;

        var width = track.clientWidth;
        var from  = Math.round(dragStartL / width);
        var moved = track.scrollLeft - dragStartL;
        var dir   = Math.abs(moved) > width * 0.12 ? Math.sign(moved) : 0;

        dragging = false;
        track.classList.remove('is-dragging'); // snap back on
        slideTo(from + dir);
    }

    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);

    // --- comune ---

    function render() {
        if (mqMobile.matches) {
            buildTrack();
            positionTrack();
        } else {
            renderFade();
        }

        setCounter();

        var loopable = items().length > 1;
        prevBtn.hidden = !loopable;
        nextBtn.hidden = !loopable;
    }

    function step(delta) {
        var list = items();

        if (mqMobile.matches) {
            slideTo(Math.round(track.scrollLeft / track.clientWidth) + delta);
            return;
        }

        currentIndex = (currentIndex + delta + list.length) % list.length;
        renderFade();
        setCounter();
    }

    var closeBtn = root.querySelector('.lightbox__close');
    var opener = null; // focus goes back here on close

    function open(group, index, trigger) {
        currentGroup = group;
        currentIndex = index;
        opener = trigger || null;
        render();

        root.classList.add('is-open');
        root.setAttribute('aria-hidden', 'false');
        document.body.classList.add('lightbox-open');
        if (closeBtn) closeBtn.focus({ preventScroll: true });
    }

    function close() {
        if (!root.classList.contains('is-open')) return;
        root.classList.remove('is-open');
        root.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('lightbox-open');
        if (opener) opener.focus({ preventScroll: true });
        opener = null;
    }

    root.querySelectorAll('[data-lightbox-close]').forEach(function (el) {
        el.addEventListener('click', close);
    });

    // the container covers the viewport: close on clicks outside the photo
    container.addEventListener('click', function (e) {
        if (e.target.closest('.lightbox__header, .lightbox__nav, .lightbox__content')) return;
        close();
    });

    prevBtn.addEventListener('click', function () { step(-1); });
    nextBtn.addEventListener('click', function () { step(1); });

    document.addEventListener('keydown', function (e) {
        if (!root.classList.contains('is-open')) return;

        if (e.key === 'Escape')     close();
        if (e.key === 'ArrowLeft')  step(-1);
        if (e.key === 'ArrowRight') step(1);

        // focus stays inside the dialog
        if (e.key === 'Tab') {
            var focusable = Array.prototype.filter.call(root.querySelectorAll('button'), function (b) {
                return !b.hidden && b.offsetParent !== null;
            });
            if (!focusable.length) return;
            var first = focusable[0];
            var last = focusable[focusable.length - 1];
            var inside = root.contains(document.activeElement);

            if (e.shiftKey && (document.activeElement === first || !inside)) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && (document.activeElement === last || !inside)) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    // breakpoint crossed: rebuild in the other mode at the same photo
    mqMobile.addEventListener('change', function () {
        if (root.classList.contains('is-open')) render();
    });
})();

(function () {
    document.querySelectorAll('.js-protected-email').forEach(function (el) {
        var email = atob(el.dataset.protectedEmail);
        el.href = 'mailto:' + email;
        el.textContent = email;
    });

    document.querySelectorAll('.js-protected-tel').forEach(function (el) {
        var tel = atob(el.dataset.protectedTel);
        el.href = 'tel:' + tel.replace(/[^0-9+]/g, '');
        el.textContent = tel;
    });
})();

// Servizi index: lines grow in sequence as they scroll in (classes added here only)
(function () {
    var nav = document.querySelector('.servizi__indice');
    if (!nav || !('IntersectionObserver' in window)) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var STEP = 120; // ms between one line and the next
    var items = Array.prototype.slice.call(nav.querySelectorAll('.servizi__indice-line'));
    if (!items.length) return;
    var seenUpTo = -1; // highest index that has been in view
    var next = 0;      // next index to reveal
    var lastReveal = 0;
    var timer = null;

    items.forEach(function (item) { item.classList.add('is-growing'); });

    function pump() {
        if (timer || next > seenUpTo || next >= items.length) return;

        timer = window.setTimeout(function () {
            timer = null;
            items[next].classList.add('is-revealed');
            lastReveal = Date.now();
            next++;
            pump();
        }, Math.max(0, lastReveal + STEP - Date.now()));
    }

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            seenUpTo = Math.max(seenUpTo, items.indexOf(entry.target));
            observer.unobserve(entry.target);
        });
        pump();
    }, { threshold: 0.1 });

    items.forEach(function (item) { observer.observe(item); });
})();

// mouse/pen drag for carousels; a drag doesn't click the card
(function () {
    var carousels = document.querySelectorAll('.servizi__esempi');

    carousels.forEach(function (el) {
        var startX = 0;
        var startScroll = 0;
        var moved = false;
        var dragging = false;

        el.addEventListener('pointerdown', function (e) {
            if (e.pointerType === 'touch' || el.scrollWidth <= el.clientWidth) return;
            dragging = true;
            moved = false;
            startX = e.clientX;
            startScroll = el.scrollLeft;
        });

        el.addEventListener('pointermove', function (e) {
            if (!dragging) return;
            var dx = e.clientX - startX;
            if (!moved && Math.abs(dx) > 5) {
                moved = true;
                el.classList.add('is-dragging');
                el.setPointerCapture(e.pointerId);
            }
            if (moved) el.scrollLeft = startScroll - dx;
        });

        function end() {
            if (!dragging) return;
            dragging = false;
            if (moved) el.classList.remove('is-dragging');
        }

        el.addEventListener('pointerup', end);
        el.addEventListener('pointercancel', end);

        el.addEventListener('click', function (e) {
            if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; }
        }, true);

        // the browser's native image/link drag would hijack the gesture
        el.addEventListener('dragstart', function (e) { e.preventDefault(); });
    });
})();

// staggered fade-in for card grids, delay per intersection batch
(function () {
    var selectors = [
        '.front-page__interventi .row > .col',
        '.interventi-archive .interventi-grid > .col',
        '.intervento__galleria .row > .col',
        '.servizi__esempi > .col'
    ];

    if (!('IntersectionObserver' in window)) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var items = [];
    selectors.forEach(function (selector) {
        items = items.concat(Array.prototype.slice.call(document.querySelectorAll(selector)));
    });

    if (!items.length) return;

    var observer = new IntersectionObserver(function (entries) {
        var i = 0;

        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;

            entry.target.style.transitionDelay = (i++ * 70) + 'ms';
            entry.target.classList.add('is-revealed');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.05 });

    items.forEach(function (item) {
        item.classList.add('sp-reveal');
        observer.observe(item);
    });
})();

(function () {
    var filters  = document.querySelectorAll('.interventi-filter');
    var resetBtn = document.querySelector('.interventi-filters__reset');

    if (!filters.length) return;

    // click-to-open only on devices that can't hover
    var mqHover = window.matchMedia('(hover: hover)');
    var mqDesktop = window.matchMedia('(min-width: 992px)');

    // aria-expanded mirrors what opens the menu in CSS: focus, hover or .is-open
    function syncExpanded(filter) {
        var toggle = filter.querySelector('.interventi-filter__toggle');
        if (!toggle) return;
        var open = filter.classList.contains('is-open')
            || filter.matches(':focus-within')
            || (mqHover.matches && filter.matches(':hover'));
        toggle.setAttribute('aria-expanded', String(open));
    }

    function closeAllMenus() {
        filters.forEach(function (f) {
            f.classList.remove('is-open');
            syncExpanded(f);
        });
    }

    mqDesktop.addEventListener('change', closeAllMenus);

    document.addEventListener('click', function (event) {
        if (mqHover.matches) return;
        if (!event.target.closest('.interventi-filter')) closeAllMenus();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeAllMenus();
    });

    function updateFilterState(filter) {
        var selectedOption = filter.querySelector('.interventi-filter__option.is-selected');
        filter.classList.toggle('has-selection', !!selectedOption);
        filter.querySelectorAll('.interventi-filter__option').forEach(function (o) {
            o.setAttribute('aria-pressed', String(o.classList.contains('is-selected')));
        });

        var anySelection = false;
        filters.forEach(function (f) {
            if (f.classList.contains('has-selection')) anySelection = true;
        });
        if (resetBtn) resetBtn.classList.toggle('is-hidden', !anySelection);

        document.dispatchEvent(new CustomEvent('interventi-filter:change', {
            detail: {
                filter: filter.dataset.filter,
                value: selectedOption ? selectedOption.dataset.value : null
            }
        }));
    }

    filters.forEach(function (filter) {
        var options = filter.querySelectorAll('.interventi-filter__option');
        var toggleClear = filter.querySelector('.interventi-filter__toggle-clear');
        var toggle = filter.querySelector('.interventi-filter__toggle');

        if (toggle) {
            toggle.addEventListener('click', function () {
                if (mqHover.matches) return;

                var wasOpen = filter.classList.contains('is-open');
                closeAllMenus();
                if (!wasOpen) filter.classList.add('is-open');
                syncExpanded(filter);
            });
        }

        ['focusin', 'mouseenter', 'mouseleave'].forEach(function (type) {
            filter.addEventListener(type, function () { syncExpanded(filter); });
        });
        // focus has moved on only after focusout
        filter.addEventListener('focusout', function () {
            window.setTimeout(function () { syncExpanded(filter); }, 0);
        });

        options.forEach(function (option) {
            option.addEventListener('click', function (event) {
                if (!mqHover.matches) {
                    filter.classList.remove('is-open');
                    syncExpanded(filter);
                    // blur on tap so :focus-within doesn't hold the menu open (keyboard keeps focus)
                    if (event.detail > 0) option.blur();
                }

                var wasSelected = option.classList.contains('is-selected');

                options.forEach(function (o) { o.classList.remove('is-selected'); });
                if (!wasSelected) option.classList.add('is-selected');

                updateFilterState(filter);
            });
        });

        if (toggleClear) {
            toggleClear.addEventListener('click', function (e) {
                e.stopPropagation();
                options.forEach(function (o) { o.classList.remove('is-selected'); });
                updateFilterState(filter);
            });
        }

        filter.addEventListener('mouseleave', function () {
            if (filter.contains(document.activeElement)) {
                document.activeElement.blur();
            }
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            filters.forEach(function (filter) {
                filter.querySelectorAll('.interventi-filter__option.is-selected').forEach(function (o) {
                    o.classList.remove('is-selected');
                });
                updateFilterState(filter);
            });
        });
    }
})();

(function () {
    var cols = Array.prototype.slice.call(document.querySelectorAll('.interventi-archive .row > .col'));
    if (!cols.length) return;

    var gridWrap = document.querySelector('.interventi-grid-wrap');
    var emptyState = document.querySelector('.interventi-grid__empty');
    var statusEl = document.querySelector('.interventi-grid__status');
    var moreWrap = document.querySelector('.interventi-more');
    var moreBtn = moreWrap ? moreWrap.querySelector('.interventi-more__btn') : null;

    var FADE_MS = 250;
    var EMPTY_HEIGHT = 64;
    var PAGE_SIZE = 9; // 3 rows on desktop; same cut-off as archive-interventi.php
    var limit = PAGE_SIZE;
    var filterTimer = null;

    var DATASET_KEYS = {
        servizio: 'servizi',
        destinazione_uso: 'destinazioneUso',
        posizione: 'posizione'
    };

    var activeFilters = {
        servizio: null,
        destinazione_uso: null,
        posizione: null
    };

    function matches(col) {
        return Object.keys(activeFilters).every(function (filterKey) {
            var value = activeFilters[filterKey];
            if (!value) return true;

            var raw = col.dataset[DATASET_KEYS[filterKey]] || '';
            return raw.split(',').indexOf(value) !== -1;
        });
    }

    function applyFilters() {
        var firstRects = new Map();
        var startHeight = gridWrap ? gridWrap.offsetHeight : 0;
        var matching = cols.filter(matches);
        var hasMatchingCols = matching.length > 0;
        var visible = matching.slice(0, limit);

        if (moreWrap) moreWrap.hidden = matching.length <= limit;

        if (filterTimer) window.clearTimeout(filterTimer);
        if (hasMatchingCols) setEmptyState(false);
        if (gridWrap) gridWrap.style.height = startHeight + 'px';

        cols.forEach(function (col) {
            if (col.style.display !== 'none') firstRects.set(col, col.getBoundingClientRect());
        });

        var toHide = [];
        var toShow = [];

        cols.forEach(function (col) {
            var shouldShow = visible.indexOf(col) !== -1;
            var isVisible = col.style.display !== 'none' && !col.classList.contains('is-fading');

            if (shouldShow && !isVisible) toShow.push(col);
            if (!shouldShow && isVisible) toHide.push(col);
        });

        toHide.forEach(function (col) {
            col.classList.add('is-fading');
        });

        filterTimer = window.setTimeout(function () {
            toHide.forEach(function (col) {
                col.style.display = 'none';
            });

            toShow.forEach(function (col) {
                col.style.display = '';
                col.classList.add('is-fading');
            });

            cols.forEach(function (col) {
                if (col.style.display === 'none') return;

                var first = firstRects.get(col);
                if (first && toShow.indexOf(col) === -1) {
                    var last = col.getBoundingClientRect();
                    var dx = first.left - last.left;
                    var dy = first.top - last.top;

                    if (dx || dy) {
                        col.style.transition = 'none';
                        col.style.transform = 'translate(' + dx + 'px, ' + dy + 'px)';
                    }
                }
            });

            // force layout so the transform paints before it's cleared
            void document.body.offsetHeight;

            cols.forEach(function (col) {
                if (col.style.display === 'none') return;
                col.style.transition = '';
                col.style.transform = '';
                col.classList.remove('is-fading');
            });

            setEmptyState(!hasMatchingCols);

            if (gridWrap) {
                var endHeight = EMPTY_HEIGHT;

                if (hasMatchingCols) {
                    gridWrap.style.height = 'auto';
                    void gridWrap.offsetHeight;
                    endHeight = gridWrap.scrollHeight;
                    gridWrap.style.height = startHeight + 'px';
                    void gridWrap.offsetHeight;
                }

                window.requestAnimationFrame(function () {
                    gridWrap.style.height = endHeight + 'px';
                });
            }
        }, FADE_MS);
    }

    function setEmptyState(isVisible) {
        if (!emptyState) return;

        if (gridWrap) gridWrap.classList.toggle('is-empty', isVisible);
        emptyState.classList.toggle('is-visible', isVisible);
    }

    // screen readers: number of results, or the empty message
    function announceResults() {
        if (!statusEl) return;
        var count = cols.filter(matches).length;
        var text = count
            ? (statusEl.dataset.template || '%d').replace('%d', count)
            : (emptyState ? emptyState.textContent.trim() : '');
        statusEl.textContent = '';
        window.setTimeout(function () { statusEl.textContent = text; }, 100);
    }

    if (gridWrap) {
        gridWrap.addEventListener('transitionend', function (event) {
            if (event.propertyName === 'height') gridWrap.style.height = '';
        });

        // equal heights fire no transition: clear the height here
        window.addEventListener('resize', function () {
            gridWrap.style.height = '';
        });
    }

    document.addEventListener('interventi-filter:change', function (e) {
        if (!(e.detail.filter in activeFilters)) return;
        activeFilters[e.detail.filter] = e.detail.value;
        limit = PAGE_SIZE; // a new filter starts again from the first batch
        applyFilters();
        announceResults();
    });

    if (moreBtn) {
        moreBtn.addEventListener('click', function () {
            limit += PAGE_SIZE;
            applyFilters();
        });
    }
})();

// ?servizio=<phase-slug>: preselects the filter and stays in sync with it
(function () {
    var filter = document.querySelector('.interventi-filter[data-filter="servizio"]');
    if (!filter || !window.URLSearchParams || !window.history.replaceState) return;

    document.addEventListener('interventi-filter:change', function (e) {
        if (e.detail.filter !== 'servizio') return;
        var url = new URL(window.location.href);
        if (e.detail.value) url.searchParams.set('servizio', e.detail.value);
        else url.searchParams.delete('servizio');
        window.history.replaceState(null, '', url);
    });

    var slug = new URLSearchParams(window.location.search).get('servizio');
    if (!slug) return;

    var option = Array.prototype.find.call(
        filter.querySelectorAll('.interventi-filter__option'),
        function (o) { return o.dataset.value === slug; }
    );
    if (option) option.click();
})();
