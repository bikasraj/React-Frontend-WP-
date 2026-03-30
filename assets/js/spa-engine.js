/**
 * React Frontend WP — SPA Engine
 * Intercepts internal link clicks and handles navigation without full page reloads.
 * Works with any theme, Elementor, WPBakery, Divi, Beaver Builder, Gutenberg, etc.
 */
(function () {
    'use strict';

    /* ─── Guard ───────────────────────────────────────────────────── */
    if (typeof RFWP_CONFIG === 'undefined') return;

    var cfg         = RFWP_CONFIG;
    var settings    = cfg.settings;
    var siteUrl     = cfg.siteUrl;
    var excludedUrls = cfg.excludedUrls || [];
    var speed       = parseInt(settings.transition_speed, 10) || 300;
    var currentUrl  = location.href;
    var isNavigating = false;
    var pageCache   = {};

    /* ─── Utility helpers ─────────────────────────────────────────── */
    function normalizeUrl(url) {
        try {
            var a = document.createElement('a');
            a.href = url;
            return a.href;
        } catch (e) { return url; }
    }

    function isSameOrigin(url) {
        try {
            var a = document.createElement('a');
            a.href = url;
            return a.origin === location.origin;
        } catch (e) { return false; }
    }

    function isExcluded(url) {
        var norm = normalizeUrl(url);
        for (var i = 0; i < excludedUrls.length; i++) {
            var pattern = excludedUrls[i].trim();
            if (!pattern) continue;
            if (norm.indexOf(pattern) !== -1) return true;
        }
        return false;
    }

    function isAssetLink(url) {
        return /\.(pdf|zip|jpg|jpeg|png|gif|webp|svg|mp4|mp3|wav|exe|dmg|docx|xlsx|pptx|css|js)(\?|$)/i.test(url);
    }

    function isAdminUrl(url) {
        return url.indexOf('/wp-admin') !== -1 || url.indexOf('/wp-login') !== -1;
    }

    function shouldIntercept(url) {
        if (!isSameOrigin(url)) return false;
        if (isAdminUrl(url)) return false;
        if (isAssetLink(url)) return false;
        if (isExcluded(url)) return false;
        // mailto / tel / javascript
        if (/^(mailto:|tel:|javascript:)/.test(url)) return false;
        return true;
    }

    /* ─── Progress Bar ────────────────────────────────────────────── */
    var progressBar  = document.getElementById('rfwp-progress-bar');
    var progressInner = document.getElementById('rfwp-progress-inner');
    var progressTimer = null;
    var progressVal  = 0;

    function progressStart() {
        if (!progressBar) return;
        clearInterval(progressTimer);
        progressVal = 5;
        progressInner.style.width = progressVal + '%';
        progressBar.classList.add('rfwp-progress--active');
        progressTimer = setInterval(function () {
            if (progressVal < 85) {
                progressVal += Math.random() * 8;
                progressInner.style.width = Math.min(progressVal, 85) + '%';
            }
        }, 250);
    }

    function progressDone() {
        if (!progressBar) return;
        clearInterval(progressTimer);
        progressInner.style.transition = 'width 0.25s ease';
        progressInner.style.width = '100%';
        setTimeout(function () {
            progressBar.classList.remove('rfwp-progress--active');
            progressInner.style.width = '0%';
            progressInner.style.transition = '';
            progressVal = 0;
        }, 350);
    }

    /* ─── Preloader ───────────────────────────────────────────────── */
    var preloader = document.getElementById('rfwp-preloader');

    function showPreloader() {
        if (!preloader || settings.preloader === 'none') return;
        preloader.classList.add('rfwp-preloader--visible');
    }

    function hidePreloader() {
        if (!preloader) return;
        preloader.classList.remove('rfwp-preloader--visible');
    }

    /* ─── Find main content wrapper ──────────────────────────────── */
    function getContentContainer() {
        // Try common content wrappers
        var selectors = [
            '#rfwp-content-wrap',
            '#page',
            '#wrapper',
            '#content',
            '.site',
            '.site-content',
            '.main-content',
            '#main-content',
            'main',
            '.elementor',
            '#et-main-area',
            '#fl-main-content',
            '#vc_row',
        ];
        for (var i = 0; i < selectors.length; i++) {
            var el = document.querySelector(selectors[i]);
            if (el) return el;
        }
        return document.body;
    }

    /* ─── Parse body from remote HTML ────────────────────────────── */
    function parseRemoteBody(htmlString) {
        // Create a detached document to parse safely
        var parser = new DOMParser();
        var doc;
        try {
            doc = parser.parseFromString(htmlString, 'text/html');
        } catch (e) {
            // Fallback: use a div
            var div = document.createElement('div');
            div.innerHTML = htmlString;
            return div;
        }
        return doc.body;
    }

    /* ─── Collect scripts from incoming HTML ──────────────────────── */
    function collectScripts(container) {
        var scripts = [];
        var tags = container.querySelectorAll('script');
        tags.forEach(function (s) {
            scripts.push({ src: s.src, content: s.innerHTML, type: s.type || 'text/javascript' });
        });
        return scripts;
    }

    /* ─── Execute scripts after swap ─────────────────────────────── */
    var executedScripts = {};

    function runScripts(scripts) {
        scripts.forEach(function (s) {
            if (s.src) {
                // Only load external scripts we haven't loaded before
                if (executedScripts[s.src]) return;
                executedScripts[s.src] = true;
                var tag = document.createElement('script');
                tag.src = s.src;
                tag.type = s.type;
                tag.async = false;
                document.body.appendChild(tag);
            } else if (s.content && s.content.trim()) {
                try {
                    // eslint-disable-next-line no-new-func
                    new Function(s.content)();
                } catch (e) {
                    // Inline script eval failed — non-critical
                }
            }
        });
    }

    /* ─── Reinitialize common page builders & plugins ────────────── */
    function reinitPageBuilders() {
        // Elementor frontend
        if (window.elementorFrontend && typeof window.elementorFrontend.init === 'function') {
            try { window.elementorFrontend.init(); } catch (e) {}
        }
        // WPBakery / Visual Composer
        if (window.vc_js && typeof window.vc_js === 'function') {
            try { window.vc_js(); } catch (e) {}
        }
        // jQuery ready equivalent
        if (window.jQuery) {
            try { window.jQuery(document).ready(function () {}); } catch (e) {}
        }
        // Isotope / Masonry
        if (window.jQuery && window.jQuery.fn.isotope) {
            try { window.jQuery('.isotope, .grid').isotope(); } catch (e) {}
        }
        // Slick slider
        if (window.jQuery && window.jQuery.fn.slick) {
            try { window.jQuery('[data-slick]').not('.slick-initialized').slick(); } catch (e) {}
        }
        // Swiper
        if (window.Swiper) {
            document.querySelectorAll('.swiper:not(.swiper-initialized)').forEach(function (el) {
                try { new window.Swiper(el, {}); } catch (e) {}
            });
        }
        // WooCommerce fragments
        if (window.jQuery && window.wc_cart_fragments_params) {
            try { window.jQuery(document.body).trigger('wc_fragments_refreshed'); } catch (e) {}
        }
        // LazyLoad
        if (window.LazyLoad) {
            try { new window.LazyLoad(); } catch (e) {}
        }
        // Native lazy loading trigger
        document.querySelectorAll('img[loading="lazy"]').forEach(function (img) {
            if (img.dataset.src) { img.src = img.dataset.src; }
        });
        // AOS animations
        if (window.AOS) {
            try { window.AOS.refresh(); } catch (e) {}
        }
        // Dispatch a custom event so themes/plugins can hook in
        document.dispatchEvent(new CustomEvent('rfwp:page:loaded', { bubbles: true }));
    }

    /* ─── Inject new head styles ──────────────────────────────────── */
    var injectedStyles = {};

    function injectHeadExtras(headExtras) {
        if (!headExtras) return;
        var div = document.createElement('div');
        div.innerHTML = headExtras;
        // Style tags
        div.querySelectorAll('style').forEach(function (s) {
            var key = s.textContent.substring(0, 64);
            if (!injectedStyles[key]) {
                injectedStyles[key] = true;
                var clone = document.createElement('style');
                clone.textContent = s.textContent;
                document.head.appendChild(clone);
            }
        });
        // Link stylesheets
        div.querySelectorAll('link[rel="stylesheet"]').forEach(function (l) {
            var href = l.href;
            if (href && !document.querySelector('link[href="' + href + '"]')) {
                var clone = document.createElement('link');
                clone.rel  = 'stylesheet';
                clone.href = href;
                document.head.appendChild(clone);
            }
        });
    }

    /* ─── Update head meta ────────────────────────────────────────── */
    function updateMeta(data) {
        // Title
        if (data.title) {
            document.title = data.title;
        }
        // Meta description
        var metaDesc = document.querySelector('meta[name="description"]');
        if (metaDesc && data.meta_desc) {
            metaDesc.setAttribute('content', data.meta_desc);
        }
        // Canonical
        var canonical = document.querySelector('link[rel="canonical"]');
        if (canonical && data.canonical) {
            canonical.setAttribute('href', data.canonical);
        }
        // OG image
        var ogImg = document.querySelector('meta[property="og:image"]');
        if (ogImg && data.og_image) {
            ogImg.setAttribute('content', data.og_image);
        }
        // OG URL
        var ogUrl = document.querySelector('meta[property="og:url"]');
        if (ogUrl) {
            ogUrl.setAttribute('content', data.url);
        }
    }

    /* ─── Update body classes ──────────────────────────────────────── */
    function updateBodyClass(newClasses) {
        if (!newClasses) return;
        // Remove page/post-specific classes but keep structural ones
        var keep = [];
        document.body.className.split(' ').forEach(function (cls) {
            if (cls.startsWith('admin-bar') || cls === 'logged-in' || cls.startsWith('wp-') || cls.startsWith('rtl') || cls.startsWith('rfwp')) {
                keep.push(cls);
            }
        });
        var add = newClasses.split(' ').filter(function (c) { return c.trim(); });
        document.body.className = keep.concat(add).join(' ');
    }

    /* ─── Core: fetch & render new page ──────────────────────────── */
    function navigateTo(url, pushState) {
        if (isNavigating) return;
        if (normalizeUrl(url) === normalizeUrl(currentUrl) && pushState !== false) return;

        isNavigating = true;
        var target = normalizeUrl(url);

        progressStart();

        var container = getContentContainer();

        // Fade out content
        if (speed > 0 && container) {
            container.style.transition = 'opacity ' + (speed / 2) + 'ms ease';
            container.style.opacity = '0';
        }

        showPreloader();

        // Check in-memory cache first
        if (pageCache[target]) {
            renderPage(pageCache[target], target, pushState, container);
            return;
        }

        // Fetch via AJAX
        var formData = new FormData();
        formData.append('action', 'rfwp_fetch_page');
        formData.append('nonce', cfg.nonce);
        formData.append('url', target);

        fetch(cfg.ajaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
        .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function (json) {
            if (!json.success) {
                // Hard navigate on error
                location.href = target;
                return;
            }
            var data = json.data;
            // Cache in memory
            pageCache[target] = data;
            renderPage(data, target, pushState, container);
        })
        .catch(function () {
            // Fallback to hard navigation
            location.href = target;
        });
    }

    function renderPage(data, target, pushState, container) {
        // Update browser history
        if (pushState !== false) {
            history.pushState({ rfwp: true, url: target }, data.title || '', target);
        }
        currentUrl = target;

        // Update meta
        updateMeta(data);
        injectHeadExtras(data.head_extras);

        // Find best content target on current page
        if (!container) container = getContentContainer();

        // Parse new body HTML
        var newBody = parseRemoteBody(data.content);

        // Collect scripts before clearing
        var newScripts = collectScripts(newBody);

        // Find the same content container in new body
        var newContainerSelectors = [
            '#page', '#wrapper', '#content', '.site', '.site-content',
            'main', '#main-content', '.main-content', '.elementor',
            '#et-main-area', '#fl-main-content',
        ];
        var newContent = null;
        for (var i = 0; i < newContainerSelectors.length; i++) {
            newContent = newBody.querySelector(newContainerSelectors[i]);
            if (newContent) break;
        }

        // Swap content
        var swapDelay = speed > 0 ? speed / 2 : 0;
        setTimeout(function () {
            if (newContent && container && container !== document.body) {
                // Targeted swap
                container.innerHTML = newContent.innerHTML;
            } else {
                // Full body swap — preserve admin bar and preloader
                var adminBar  = document.getElementById('wpadminbar');
                var preloaderEl = document.getElementById('rfwp-preloader');
                var progressBarEl = document.getElementById('rfwp-progress-bar');

                document.body.innerHTML = newBody.innerHTML;

                // Re-append preserved elements
                if (adminBar) document.body.insertBefore(adminBar, document.body.firstChild);
                if (preloaderEl) document.body.appendChild(preloaderEl);
                if (progressBarEl) document.body.appendChild(progressBarEl);

                // Re-grab references
                preloader = document.getElementById('rfwp-preloader');
            }

            // Update body class
            updateBodyClass(data.body_class);

            // Scroll to top
            if (settings.scroll_top === '1') {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            // Fade in content
            if (speed > 0 && container) {
                container.style.opacity = '0';
                requestAnimationFrame(function () {
                    container.style.transition = 'opacity ' + (speed / 2) + 'ms ease';
                    container.style.opacity = '1';
                });
            }

            hidePreloader();
            progressDone();

            // Re-bind links
            bindLinks();

            // Run new scripts
            runScripts(newScripts);

            // Reinit page builders, sliders, etc.
            setTimeout(reinitPageBuilders, 100);

            isNavigating = false;
        }, swapDelay);
    }

    /* ─── Link interception ────────────────────────────────────────── */
    function handleLinkClick(e) {
        var link = e.target.closest('a');
        if (!link) return;

        var href = link.getAttribute('href');
        if (!href) return;

        var url = normalizeUrl(href);

        // Modifier keys — let browser handle
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        // New tab / download
        if (link.target && link.target !== '_self') return;
        if (link.download) return;
        // Hash-only navigation on same page
        if (link.hash && link.pathname === location.pathname) return;

        if (!shouldIntercept(url)) return;

        e.preventDefault();
        navigateTo(url, true);
    }

    function bindLinks() {
        // Re-bind using event delegation — one listener on document is enough
        // (already set below on DOMContentLoaded, no need to re-add)
    }

    /* ─── History navigation (back/forward) ─────────────────────────── */
    window.addEventListener('popstate', function (e) {
        var url = location.href;
        if (pageCache[url]) {
            // Use cache for back/forward
            var container = getContentContainer();
            renderPage(pageCache[url], url, false, container);
        } else {
            navigateTo(url, false);
        }
    });

    /* ─── Forms ─────────────────────────────────────────────────────── */
    // Intercept form submits that navigate to same-origin pages
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        var method = (form.method || 'get').toLowerCase();
        if (method !== 'get') return; // Only GET forms (search etc.)

        var action = form.action || location.href;
        if (!shouldIntercept(action)) return;

        var formData = new URLSearchParams(new FormData(form));
        var url = action + (action.indexOf('?') >= 0 ? '&' : '?') + formData.toString();

        e.preventDefault();
        navigateTo(url, true);
    });

    /* ─── Prefetch on hover ──────────────────────────────────────────── */
    var prefetchTimer = null;
    document.addEventListener('mouseover', function (e) {
        var link = e.target.closest('a');
        if (!link) return;
        var href = link.getAttribute('href');
        if (!href) return;
        var url = normalizeUrl(href);
        if (!shouldIntercept(url)) return;
        if (pageCache[url]) return;

        clearTimeout(prefetchTimer);
        prefetchTimer = setTimeout(function () {
            // Silent prefetch
            var fd = new FormData();
            fd.append('action', 'rfwp_fetch_page');
            fd.append('nonce', cfg.nonce);
            fd.append('url', url);
            fetch(cfg.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (j) { if (j.success) pageCache[url] = j.data; })
                .catch(function () {});
        }, 150);
    });

    /* ─── Init ──────────────────────────────────────────────────────── */
    document.addEventListener('DOMContentLoaded', function () {
        // Single delegated listener
        document.addEventListener('click', handleLinkClick, false);

        // Wrap body content if no wrapper found
        var container = getContentContainer();
        if (container === document.body) {
            // Nothing to wrap — that's okay, full body swap will be used
        }
    });

    // Expose API for advanced use
    window.RFWP = {
        navigate: navigateTo,
        clearCache: function () { pageCache = {}; },
        version: cfg.version,
    };

})();
