// Connect the staff order-queue navigation and interactive order controls.
document.addEventListener('DOMContentLoaded', function () {
    const menuToggle = document.querySelector('.staff-menu-toggle');
    const navigation = document.querySelector('#queue-navigation');
    const search = document.querySelector('#queue-search');
    const orders = Array.from(document.querySelectorAll('.queue-order'));
    const emptySearchMessage = document.querySelector('.queue-search-empty');

    if (menuToggle && navigation) {
        function closeNavigation() {
            navigation.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Open navigation');
        }

        menuToggle.addEventListener('click', function () {
            const isOpen = navigation.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
            menuToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        });

        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', closeNavigation);
        });

        document.addEventListener('click', function (event) {
            if (!navigation.contains(event.target) && !menuToggle.contains(event.target)) {
                closeNavigation();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeNavigation();
            }
        });
    }

    if (search) {
        search.addEventListener('input', function () {
            const query = search.value.trim().toLowerCase();
            let visibleOrders = 0;

            orders.forEach(function (order) {
                const matches = !query || order.dataset.search.includes(query);
                order.hidden = !matches;
                if (matches) {
                    visibleOrders += 1;
                }
            });

            if (emptySearchMessage) {
                emptySearchMessage.hidden = visibleOrders > 0 || orders.length === 0;
            }
        });
    }

    document.querySelectorAll('[data-complete-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm('Mark this order as complete?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-status-form]').forEach(function (form) {
        const statusSelect = form.querySelector('select[name="next_status"]');
        statusSelect?.addEventListener('change', function () {
            form.requestSubmit();
        });
    });
});
