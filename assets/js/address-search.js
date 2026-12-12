// Turns an address box marked data-address into search and select: type a few
// letters, pick a real place from the list, and it fills the box. The box
// stays editable so a flat number or landmark can be added after.
(function () {
    function enhance(area) {
        if (area.dataset.addressReady) { return; }
        area.dataset.addressReady = '1';

        var wrap = document.createElement('div');
        wrap.className = 'relative mb-2';
        var search = document.createElement('input');
        search.type = 'search';
        search.className = 'input';
        search.placeholder = 'Search for your street, estate or area';
        search.autocomplete = 'off';
        search.setAttribute('role', 'combobox');
        search.setAttribute('aria-expanded', 'false');
        search.setAttribute('aria-label', 'Search for your address');
        var list = document.createElement('ul');
        list.className = 'absolute left-0 right-0 z-20 m-0 mt-1 hidden max-h-64 list-none overflow-auto rounded-xl border bg-card p-1 shadow-lg';
        list.setAttribute('role', 'listbox');
        wrap.appendChild(search);
        wrap.appendChild(list);
        area.parentNode.insertBefore(wrap, area);

        var hint = document.createElement('p');
        hint.className = 'muted mt-1 mb-2 text-xs';
        hint.textContent = 'Pick a place from the list, then add your house number or a landmark below.';
        area.parentNode.insertBefore(hint, area);

        var timer = null;
        var latest = 0;

        function close() {
            list.classList.add('hidden');
            search.setAttribute('aria-expanded', 'false');
        }

        function show(items, note) {
            list.innerHTML = '';
            if (!items.length) {
                var empty = document.createElement('li');
                empty.className = 'px-3 py-2 text-sm text-muted-foreground';
                empty.textContent = note || 'No matches. You can type the address in the box below.';
                list.appendChild(empty);
            }
            items.forEach(function (item) {
                var li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.tabIndex = 0;
                li.className = 'cursor-pointer rounded-lg px-3 py-2 text-sm hover:bg-accent focus:bg-accent focus:outline-none';
                li.textContent = item.label;
                function pick() {
                    area.value = item.label;
                    search.value = '';
                    close();
                    area.focus();
                    area.setSelectionRange(area.value.length, area.value.length);
                }
                li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(); });
                li.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') { e.preventDefault(); pick(); }
                    if (e.key === 'ArrowDown' && li.nextSibling) { li.nextSibling.focus(); }
                    if (e.key === 'ArrowUp') { (li.previousSibling || search).focus(); }
                });
                list.appendChild(li);
            });
            list.classList.remove('hidden');
            search.setAttribute('aria-expanded', 'true');
        }

        search.addEventListener('input', function () {
            clearTimeout(timer);
            var query = search.value.trim();
            if (query.length < 3) { close(); return; }
            timer = setTimeout(function () {
                var mine = ++latest;
                fetch(area.dataset.address + '?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) { if (mine === latest) { show(data.results || [], data.note); } })
                    .catch(function () { if (mine === latest) { show([], 'Search is unavailable. Type the address in the box below.'); } });
            }, 350);
        });
        search.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' && list.firstChild && list.firstChild.focus) { e.preventDefault(); list.firstChild.focus(); }
            if (e.key === 'Escape') { close(); }
            if (e.key === 'Enter') { e.preventDefault(); }
        });
        search.addEventListener('blur', function () { setTimeout(close, 150); });
    }

    function init() {
        document.querySelectorAll('textarea[data-address]').forEach(enhance);
    }

    document.addEventListener('DOMContentLoaded', init);
    document.addEventListener('softnav:load', init);
    if (document.readyState !== 'loading') { init(); }
})();
