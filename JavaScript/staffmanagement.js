// Wire staff filters, account form controls, and responsive management navigation.
document.addEventListener('DOMContentLoaded', () => {
    const navigationToggle = document.querySelector('.management-menu-toggle');
    const navigation = document.querySelector('#management-navigation');
    const headerSearch = document.querySelector('#header-staff-search');
    const filterSearch = document.querySelector('#staff-search');
    const filterForm = document.querySelector('#staff-filters');
    const passwordInput = document.querySelector('.password-control input');
    const passwordToggle = document.querySelector('.password-toggle');
    const statusInput = document.querySelector('.status-toggle input[type="checkbox"]');
    const statusText = document.querySelector('.toggle-text');

    navigationToggle?.addEventListener('click', () => {
        const isOpen = navigation.classList.toggle('is-open');
        navigationToggle.setAttribute('aria-expanded', String(isOpen));
        navigationToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    });
    const closeNavigation = () => {
        navigation?.classList.remove('is-open');
        navigationToggle?.setAttribute('aria-expanded', 'false');
        navigationToggle?.setAttribute('aria-label', 'Open navigation');
    };
    navigation?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeNavigation));
    document.addEventListener('click', event => {
        if (!navigation?.contains(event.target) && !navigationToggle?.contains(event.target)) {
            closeNavigation();
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeNavigation();
        }
    });

    headerSearch?.addEventListener('input', () => {
        filterSearch.value = headerSearch.value;
    });

    headerSearch?.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            filterSearch.value = headerSearch.value;
            filterForm.requestSubmit();
        }
    });

    filterSearch?.addEventListener('input', () => {
        headerSearch.value = filterSearch.value;
    });

    filterForm?.querySelectorAll('select').forEach(select => {
        select.addEventListener('change', () => filterForm.requestSubmit());
    });

    passwordToggle?.addEventListener('click', () => {
        const isVisible = passwordInput.type === 'text';
        passwordInput.type = isVisible ? 'password' : 'text';
        passwordToggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
        passwordToggle.innerHTML = `<i class="fa-regular ${isVisible ? 'fa-eye' : 'fa-eye-slash'}" aria-hidden="true"></i>`;
    });

    statusInput?.addEventListener('change', () => {
        statusText.textContent = statusInput.checked ? 'Active' : 'Inactive';
    });

    document.querySelectorAll('[data-delete-form]').forEach(form => {
        form.addEventListener('submit', event => {
            const name = form.dataset.userName || 'this account';
            if (!window.confirm(`Delete ${name}? This action cannot be undone.`)) {
                event.preventDefault();
            }
        });
    });
});
