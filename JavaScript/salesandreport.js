// Control the report navigation menu and synchronize its order-search fields.
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.staff-menu-toggle');
    const navigation = document.querySelector('#sales-report-navigation');
    const headerSearch = document.querySelector('#header-report-search');
    const recordSearch = document.querySelector('#sales-record-search');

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

    if (headerSearch) {
        headerSearch.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                const query = headerSearch.value.trim();
                const params = new URLSearchParams(window.location.search);
                if (query) {
                    params.set('search', query);
                } else {
                    params.delete('search');
                }
                window.location.href = 'salesandreport.php?' + params.toString();
            }
        });
    }

    if (recordSearch && headerSearch) {
        recordSearch.addEventListener('input', function () {
            headerSearch.value = recordSearch.value;
        });
    }
});
