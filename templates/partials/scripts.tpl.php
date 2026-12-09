<script data-soft-persist>
    // The header menus need no script to open. This only closes one that has been
    // left hanging, which is the one thing <details> will not do for itself.
    function closeNavMenus(except) {
        document.querySelectorAll('details.nav-menu[open]').forEach(function (menu) {
            if (menu !== except) {
                menu.open = false;
            }
        });
    }

    document.addEventListener('click', function (event) {
        closeNavMenus(event.target.closest('details.nav-menu'));
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeNavMenus(null);
        }
    });

    function updateCartBadge(count) {
        const badges = document.querySelectorAll('[data-cart-badge]');
        const links = document.querySelectorAll('[data-cart-link]');
        if (!badges.length) {
            return;
        }

        const total = parseInt(count, 10);
        const safe = isNaN(total) || total < 1 ? 0 : total;
        badges.forEach(function (badge) {
            badge.textContent = String(safe);
            badge.classList.toggle('hidden', safe < 1);
        });

        links.forEach(function (link) {
            link.setAttribute('title', safe > 0 ? 'Cart (' + safe + ')' : 'Cart');
        });
    }

    function showCartFlash(message, type) {
        const main = document.querySelector('main');
        if (!main || !message) {
            return;
        }

        let flash = document.getElementById('cart-ajax-flash');
        if (!flash) {
            flash = document.createElement('div');
            flash.id = 'cart-ajax-flash';
            flash.setAttribute('role', 'status');
            main.insertBefore(flash, main.firstChild);
        }

        flash.className = 'flash ' + (type === 'error' ? 'error' : 'success');
        flash.textContent = message;

        if (flash._timer) {
            clearTimeout(flash._timer);
        }
        flash._timer = setTimeout(function () {
            if (flash.parentNode) {
                flash.parentNode.removeChild(flash);
            }
        }, 4000);
    }

    // Add to cart without leaving the page. Forms still POST to /cart/add with
    // the CSRF field; without JS they keep redirecting to the cart as before.
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-add-to-cart')) {
            return;
        }

        event.preventDefault();

        const button = form.querySelector('[type="submit"]');
        if (button) {
            button.disabled = true;
        }

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Could not add that to the cart');
            }
            return response.json();
        }).then(function (data) {
            updateCartBadge(data.count);
            if (window.softNav) { window.softNav.clear(); }
            showCartFlash(data.message, data.ok ? 'success' : 'error');
        }).catch(function (error) {
            showCartFlash(error.message || 'Could not add that to the cart', 'error');
        }).finally(function () {
            if (button) {
                button.disabled = false;
            }
        });
    });
</script>