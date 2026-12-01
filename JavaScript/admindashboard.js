// Connect dashboard search controls to the searchable summary and management items.
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.querySelector('#dashboard-search');
    const searchableItems = Array.from(document.querySelectorAll('[data-searchable]'));
    const navToggle = document.querySelector('.nav-toggle');
    const navigation = document.querySelector('#admin-navigation');

    // Filter recent orders using the dashboard search field.
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const search = searchInput.value.trim().toLowerCase();
            const visibleByCard = new Map();

            searchableItems.forEach(function (item) {
                const matches = item.textContent.toLowerCase().includes(search);
                item.hidden = !matches;

                const card = item.closest('.dashboard-card');
                if (card) {
                    visibleByCard.set(card, (visibleByCard.get(card) || 0) + (matches ? 1 : 0));
                }
            });

            document.querySelectorAll('.dashboard-card').forEach(function (card) {
                const emptyMessage = card.querySelector('.search-empty');
                if (emptyMessage) {
                    const itemCount = card.querySelectorAll('[data-searchable]').length;
                    const visibleCount = visibleByCard.get(card) || 0;
                    emptyMessage.hidden = !search || itemCount === 0 || visibleCount > 0;
                }
            });
        });
    }

    // Toggle the header navigation and close it after navigation or dismissal.
    if (navToggle && navigation) {
        const closeNavigation = function () {
            navigation.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
            navToggle.setAttribute('aria-label', 'Open navigation');
        };

        navToggle.addEventListener('click', function () {
            const isOpen = navigation.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
            navToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        });

        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', closeNavigation);
        });
        document.addEventListener('click', function (event) {
            if (!navigation.contains(event.target) && !navToggle.contains(event.target)) {
                closeNavigation();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeNavigation();
            }
        });
    }
});
