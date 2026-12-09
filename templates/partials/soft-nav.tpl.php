<script data-soft-persist>
// Soft navigation. A click on an ordinary link (or a GET form such as search) fetches
// the next page in the background and swaps it in, so the header, the scroll bar and
// the tab bar never reload. Anything unusual falls back to a normal page load:
// modified clicks, new tabs, downloads, other sites, POST forms, and non-HTML replies.
(function () {
    if (!window.fetch || !window.DOMParser || !history.pushState) { return; }

    var bar = document.createElement('div');
    bar.setAttribute('aria-hidden', 'true');
    bar.style.cssText = 'position:fixed;left:0;top:0;height:3px;width:0;z-index:100;background:var(--secondary);' +
        'transition:width .25s ease,opacity .2s ease;opacity:0;pointer-events:none';
    document.documentElement.appendChild(bar);

    var skipPrefixes = ['/media/', '/assets/', '/wallet/qr', '/cron/', '/logout'];
    var cache = {};
    var ttl = 15000;
    var busy = 0;

    function eligible(url) {
        if (url.origin !== location.origin) { return false; }
        for (var i = 0; i < skipPrefixes.length; i++) {
            if (url.pathname.indexOf(skipPrefixes[i]) === 0) { return false; }
        }
        return !/\.(png|jpe?g|gif|webp|svg|pdf|csv|zip)$/i.test(url.pathname);
    }

    function progress(on) {
        if (on) {
            bar.style.opacity = '1';
            bar.style.width = '70%';
        } else {
            bar.style.width = '100%';
            setTimeout(function () { bar.style.opacity = '0'; bar.style.width = '0'; }, 220);
        }
    }

    function load(url) {
        var key = url.href;
        var hit = cache[key];
        if (hit && Date.now() - hit.at < ttl) { return hit.promise; }
        var promise = fetch(url.href, {
            headers: { 'X-Requested-With': 'SoftNav', 'Accept': 'text/html' },
            credentials: 'same-origin'
        }).then(function (response) {
            var type = response.headers.get('Content-Type') || '';
            if (type.indexOf('text/html') === -1) { throw new Error('not html'); }
            return response.text().then(function (text) { return { url: response.url, text: text }; });
        });
        cache[key] = { at: Date.now(), promise: promise };
        promise.catch(function () { delete cache[key]; });
        return promise;
    }

    function runScripts(root) {
        root.querySelectorAll('script').forEach(function (old) {
            if (old.hasAttribute('data-soft-persist')) { old.remove(); return; }
            if (old.src) {
                var tag = document.createElement('script');
                tag.src = old.src;
                old.replaceWith(tag);
                return;
            }
            // A block keeps const/let from clashing on a second visit, while function
            // declarations still reach the page for inline handlers.
            old.remove();
            try { (0, eval)('{' + old.textContent + '\n}'); } catch (e) { console.error(e); }
        });
    }

    function swap(doc, finalUrl, push, hash) {
        if (doc.body.getAttribute('data-shell') !== document.body.getAttribute('data-shell')) {
            location.href = finalUrl;
            return;
        }
        var apply = function () {
            document.title = doc.title;
            var keep = [];
            document.body.childNodes.forEach(function (node) {
                if (node.nodeType === 1 && node.hasAttribute('data-soft-persist')) { keep.push(node); }
            });
            Array.prototype.slice.call(document.body.childNodes).forEach(function (node) {
                if (keep.indexOf(node) === -1) { node.remove(); }
            });
            var fresh = document.createDocumentFragment();
            Array.prototype.slice.call(doc.body.childNodes).forEach(function (node) {
                if (node.nodeType === 1 && node.hasAttribute('data-soft-persist')) { return; }
                fresh.appendChild(document.importNode(node, true));
            });
            document.body.insertBefore(fresh, keep.length ? keep[0] : null);
            document.body.className = doc.body.className;
            if (push) { history.pushState({ soft: true }, '', finalUrl); }
            runScripts(document.body);
            var target = hash ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;
            if (target) { target.scrollIntoView(); } else { window.scrollTo(0, 0); }
            var main = document.getElementById('main');
            if (main && !hash) { main.setAttribute('tabindex', '-1'); main.focus({ preventScroll: true }); }
            document.dispatchEvent(new CustomEvent('softnav:load'));
        };
        if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.startViewTransition(apply);
        } else {
            apply();
        }
    }

    function go(href, push) {
        var url = new URL(href, location.href);
        busy++;
        progress(true);
        load(url).then(function (page) {
            var final = new URL(page.url);
            var doc = new DOMParser().parseFromString(page.text, 'text/html');
            swap(doc, final.href, push, final.pathname === url.pathname ? url.hash : '');
        }).catch(function () {
            location.href = url.href;
        }).then(function () {
            if (--busy === 0) { progress(false); }
        });
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) { return; }
        var link = event.target.closest('a[href]');
        if (!link || link.target && link.target !== '_self' || link.hasAttribute('download') || link.hasAttribute('data-no-soft')) { return; }
        var url = new URL(link.href, location.href);
        if (!/^https?:$/.test(url.protocol) || !eligible(url)) { return; }
        if (url.pathname === location.pathname && url.search === location.search) {
            return; // same page or an in-page anchor: let the browser scroll
        }
        event.preventDefault();
        go(url.href, true);
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) { return; }
        if ((form.method || 'get').toLowerCase() !== 'get' || form.hasAttribute('data-no-soft') || form.classList.contains('js-add-to-cart')) { return; }
        var url = new URL(form.action || location.href, location.href);
        if (!eligible(url)) { return; }
        var query = new URLSearchParams(new FormData(form)).toString();
        url.search = query;
        event.preventDefault();
        go(url.href, true);
    });

    // Warm the next page as soon as a pointer or finger lands on a link.
    function warm(event) {
        var link = event.target.closest && event.target.closest('a[href]');
        if (!link || link.target || link.hasAttribute('data-no-soft')) { return; }
        var url = new URL(link.href, location.href);
        if (/^https?:$/.test(url.protocol) && eligible(url) && url.href !== location.href) { load(url).catch(function () {}); }
    }
    document.addEventListener('pointerover', warm, { passive: true });
    document.addEventListener('touchstart', warm, { passive: true });

    window.addEventListener('popstate', function () { go(location.href, false); });
    history.replaceState({ soft: true }, '', location.href);

    window.softNav = { clear: function () { cache = {}; } };
})();
</script>
