/* Rank Fast Service Stack Card — frontend behavior
 * Plugin credit: Rank Fast by Rahim Badsa
 *
 * Supports multiple shortcode instances on the same page.
 * Each .rf-shopify-stack section is initialized independently.
 */
(function () {
    'use strict';

    function clamp(v, min, max) {
        return Math.max(min, Math.min(max, v));
    }

    function lerp(a, b, t) {
        return a + (b - a) * t;
    }

    function smootherstep(t) {
        t = clamp(t, 0, 1);
        return t * t * t * (t * (t * 6 - 15) + 10);
    }

    function initShopifyStack(sec) {
        if (!sec || sec.dataset.ready === '1') return;
        sec.dataset.ready = '1';

        var cards = Array.prototype.slice.call(sec.querySelectorAll('.rf-shop-card'));
        if (!cards.length) return;

        var total       = cards.length;
        var target      = new Array(total).fill(0);
        var current     = new Array(total).fill(0);
        var rafId       = null;
        var initialized = false;
        var ticking     = false;
        var resizeTimer = null;

        var reduceMotion = window.matchMedia &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function stripH() {
            var v = parseFloat(getComputedStyle(sec).getPropertyValue('--strip-h'));
            return isNaN(v) ? 22 : v;
        }

        function setStickyTops() {
            var h = stripH();
            cards.forEach(function (card, i) {
                card.style.top = (i * h) + 'px';
            });
        }

        function getTransitionRange(card) {
            var vh    = window.innerHeight || 700;
            var cardH = card.offsetHeight || 710;

            if (window.innerWidth <= 680) {
                return clamp(Math.min(cardH * 0.48, vh * 0.56), 260, 430);
            }
            if (window.innerWidth <= 1100) {
                return clamp(Math.min(cardH * 0.48, vh * 0.54), 300, 480);
            }
            return clamp(Math.min(cardH * 0.46, vh * 0.56), 340, 540);
        }

        function calculateTargets() {
            setStickyTops();

            for (var i = 0; i < total; i++) {
                if (i >= total - 1) {
                    target[i] = 0;
                    continue;
                }

                var nextCard = cards[i + 1];
                var nextRect = nextCard.getBoundingClientRect();

                var line  = (i * stripH()) + stripH();
                var range = getTransitionRange(cards[i]);
                var start = line + range;
                var end   = line;

                var raw   = (start - nextRect.top) / (start - end);
                var value = smootherstep(clamp(raw, 0, 1));

                if (i > 0) {
                    var previousReady = smootherstep(clamp((target[i - 1] - 0.84) / 0.16, 0, 1));
                    value = value * previousReady;
                }

                target[i] = value;
            }

            if (!initialized) {
                for (var j = 0; j < total; j++) {
                    current[j] = target[j];
                }
                initialized = true;
            }

            startRenderLoop();
        }

        function applyCardState(card, p) {
            var eased = smootherstep(p);

            var fadeT       = smootherstep(clamp(p / 0.62, 0, 1));
            var innerOpacity = 1 - fadeT;
            var innerY      = -18 * fadeT;
            var innerScale  = 1 - eased * 0.006;

            var stripT      = smootherstep(clamp((p - 0.15) / 0.85, 0, 1));
            var stripY      = (1 - stripT) * -110;
            var stripOpacity = stripT;

            card.style.setProperty('--rf-inner-o',     innerOpacity.toFixed(3));
            card.style.setProperty('--rf-inner-y',     innerY.toFixed(2) + 'px');
            card.style.setProperty('--rf-inner-scale', innerScale.toFixed(4));
            card.style.setProperty('--rf-strip-o',     stripOpacity.toFixed(3));
            card.style.setProperty('--rf-strip-y',     stripY.toFixed(2) + '%');

            if (p > 0.96) {
                card.classList.add('is-stacked');
            } else {
                card.classList.remove('is-stacked');
            }
        }

        function render() {
            var moving = false;
            var speed  = reduceMotion ? 1 : 0.18;

            for (var i = 0; i < total; i++) {
                var diff = target[i] - current[i];

                if (Math.abs(diff) > 0.001) {
                    current[i] = lerp(current[i], target[i], speed);
                    moving = true;
                } else {
                    current[i] = target[i];
                }

                applyCardState(cards[i], current[i]);
            }

            if (moving) {
                rafId = requestAnimationFrame(render);
            } else {
                rafId = null;
            }
        }

        function startRenderLoop() {
            if (rafId) return;
            rafId = requestAnimationFrame(render);
        }

        function onScroll() {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(function () {
                calculateTargets();
                ticking = false;
            });
        }

        function onResize() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                initialized = false;
                calculateTargets();
            }, 140);
        }

        calculateTargets();

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onResize);

        window.addEventListener('load', function () {
            initialized = false;
            calculateTargets();
        });

        cards.forEach(function (card) {
            var imgs = card.querySelectorAll('img');
            imgs.forEach(function (img) {
                if (img.complete) return;
                img.addEventListener('load', function () {
                    initialized = false;
                    calculateTargets();
                }, { once: true });
            });
        });
    }

    function initAll() {
        var sections = document.querySelectorAll('.rf-shopify-stack');
        Array.prototype.forEach.call(sections, initShopifyStack);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
