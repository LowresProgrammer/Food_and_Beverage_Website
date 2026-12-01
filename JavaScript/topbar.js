document.addEventListener('DOMContentLoaded', function () {
    // Connect every accessible menu toggle to the navigation named by aria-controls.
    document.querySelectorAll('[data-menu-toggle]').forEach(function (toggle) {
        const menuId = toggle.getAttribute('aria-controls');
        const menu = menuId ? document.getElementById(menuId) : null;

        if (!menu) {
            return;
        }

        // Keep the visual menu and the button's accessibility state synchronized.
        toggle.addEventListener('click', function () {
            const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!isExpanded));
            menu.classList.toggle('is-open', !isExpanded);
        });

        // Close the menu after choosing a link or pressing Escape.
        menu.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                toggle.setAttribute('aria-expanded', 'false');
                menu.classList.remove('is-open');
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                toggle.setAttribute('aria-expanded', 'false');
                menu.classList.remove('is-open');
                toggle.focus();
            }
        });
    });
});
