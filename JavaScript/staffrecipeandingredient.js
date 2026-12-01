// Handle staff recipe navigation and recipe search interactions on page load.
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.staff-menu-toggle');
    const navigation = document.querySelector('#staff-recipe-navigation');
    const headerSearch = document.querySelector('#staff-recipe-search');
    const catalogSearch = document.querySelector('#staff-recipe-catalog-search');
    const cards = Array.from(document.querySelectorAll('.staff-recipe-card'));
    const noResults = document.querySelector('.staff-recipe-no-results');

    if (toggle && navigation) {
        function closeNavigation() {
            navigation.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open navigation');
        }

        toggle.addEventListener('click', function () {
            const isOpen = navigation.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
            toggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        });

        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', closeNavigation);
        });

        document.addEventListener('click', function (event) {
            if (!navigation.contains(event.target) && !toggle.contains(event.target)) {
                closeNavigation();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeNavigation();
            }
        });
    }

    function filterRecipes(value) {
        const query = value.trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach(function (card) {
            const matches = card.dataset.recipeSearch.includes(query);
            card.hidden = !matches;
            if (matches) {
                visibleCount += 1;
            }
        });

        if (noResults) {
            noResults.hidden = visibleCount > 0;
        }
    }

    if (catalogSearch) {
        catalogSearch.addEventListener('input', function () {
            if (headerSearch) {
                headerSearch.value = catalogSearch.value;
            }
            filterRecipes(catalogSearch.value);
        });
    }

    if (headerSearch) {
        headerSearch.addEventListener('input', function () {
            if (catalogSearch) {
                catalogSearch.value = headerSearch.value;
                filterRecipes(headerSearch.value);
            }
        });

        headerSearch.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && !catalogSearch) {
                const query = headerSearch.value.trim();
                if (query) {
                    window.location.href = 'staffrecipeandingredient.php?search=' + encodeURIComponent(query);
                }
            }
        });
    }
});