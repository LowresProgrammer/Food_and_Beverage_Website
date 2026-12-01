// Handle menu-page navigation and the client-side item search and form controls.
document.addEventListener('DOMContentLoaded', () => {
    const navigationToggle = document.querySelector('.menu-nav-toggle');
    const navigation = document.querySelector('#menu-navigation');
    const headerSearch = document.querySelector('#header-menu-search');
    const filterSearch = document.querySelector('#menu-search-input');
    const filterForm = document.querySelector('#menu-filters');
    const editor = document.querySelector('[data-menu-editor]');
    const addButton = document.querySelector('[data-open-menu-editor]');

    const closeNavigation = () => {
        navigation?.classList.remove('is-open');
        navigationToggle?.setAttribute('aria-expanded', 'false');
        navigationToggle?.setAttribute('aria-label', 'Open navigation');
    };
    navigationToggle?.addEventListener('click', () => {
        const isOpen = navigation.classList.toggle('is-open');
        navigationToggle.setAttribute('aria-expanded', String(isOpen));
        navigationToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    });
    navigation?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeNavigation));
    document.addEventListener('click', event => {
        if (!navigation?.contains(event.target) && !navigationToggle?.contains(event.target)) {
            closeNavigation();
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeNavigation();
            closeEditor();
        }
    });

    headerSearch?.addEventListener('input', () => {
        if (filterSearch) {
            filterSearch.value = headerSearch.value;
        }
    });
    headerSearch?.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            if (filterSearch && filterForm) {
                event.preventDefault();
                filterSearch.value = headerSearch.value;
                filterForm.requestSubmit();
            } else if (headerSearch.value.trim()) {
                window.location.href = `menumanagement.php?search=${encodeURIComponent(headerSearch.value.trim())}`;
            }
        }
    });
    filterSearch?.addEventListener('input', () => {
        headerSearch.value = filterSearch.value;
    });
    filterSearch?.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            filterForm.requestSubmit();
        }
    });

    const openEditor = () => {
        editor?.classList.add('is-visible');
        editor?.setAttribute('aria-hidden', 'false');
        editor?.querySelector('input[name="name"]')?.focus();
    };
    function closeEditor() {
        editor?.classList.remove('is-visible');
        editor?.setAttribute('aria-hidden', 'true');
    }
    addButton?.addEventListener('click', openEditor);
    editor?.querySelectorAll('[data-close-menu-editor]').forEach(button => button.addEventListener('click', closeEditor));
    editor?.addEventListener('click', event => {
        if (event.target === editor) {
            closeEditor();
        }
    });

    document.querySelectorAll('[data-delete-menu-item]').forEach(form => {
        form.addEventListener('submit', event => {
            const name = form.dataset.itemName || 'this menu item';
            if (!window.confirm(`Delete ${name}? This cannot be undone.`)) {
                event.preventDefault();
            }
        });
    });
});