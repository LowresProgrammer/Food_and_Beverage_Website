// Provide navigation, search, and recipe interactions for the admin recipe page.
document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.querySelector('.recipe-menu-toggle');
    const navigation = document.querySelector('#recipe-navigation');
    const headerSearch = document.querySelector('#header-recipe-search');
    const recipeSearch = document.querySelector('#recipe-search-input');
    const filterForm = document.querySelector('#recipe-filters');
    const ingredientRows = document.querySelector('.ingredient-rows');
    const addIngredientButton = document.querySelector('.add-ingredient-button');

    menuToggle?.addEventListener('click', () => {
        const isOpen = navigation.classList.toggle('is-open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    });
    const closeNavigation = () => {
        navigation?.classList.remove('is-open');
        menuToggle?.setAttribute('aria-expanded', 'false');
        menuToggle?.setAttribute('aria-label', 'Open navigation');
    };
    navigation?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeNavigation));
    document.addEventListener('click', event => {
        if (!navigation?.contains(event.target) && !menuToggle?.contains(event.target)) {
            closeNavigation();
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeNavigation();
        }
    });

    headerSearch?.addEventListener('input', () => {
        recipeSearch.value = headerSearch.value;
    });

    headerSearch?.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            recipeSearch.value = headerSearch.value;
            filterForm.requestSubmit();
        }
    });

    recipeSearch?.addEventListener('input', () => {
        headerSearch.value = recipeSearch.value;
    });

    filterForm?.querySelector('select')?.addEventListener('change', () => {
        filterForm.requestSubmit();
    });

    addIngredientButton?.addEventListener('click', () => {
        if (ingredientRows.children.length >= 50) {
            return;
        }
        ingredientRows.appendChild(createIngredientRow());
        ingredientRows.lastElementChild.querySelector('input').focus();
    });

    ingredientRows?.addEventListener('click', event => {
        const removeButton = event.target.closest('.remove-ingredient-button');
        if (removeButton) {
            removeButton.closest('.ingredient-row').remove();
        }
    });

    document.querySelectorAll('[data-delete-recipe]').forEach(form => {
        form.addEventListener('submit', event => {
            const recipeName = form.dataset.recipeName || 'this recipe';
            if (!window.confirm(`Delete ${recipeName} and its ingredient list? This cannot be undone.`)) {
                event.preventDefault();
            }
        });
    });

    function createIngredientRow() {
        const row = document.createElement('div');
        row.className = 'ingredient-row';

        const nameField = document.createElement('div');
        nameField.className = 'ingredient-input';
        const nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.name = 'ingredient_name[]';
        nameInput.maxLength = 100;
        nameInput.placeholder = 'Ingredient';
        nameInput.setAttribute('aria-label', 'Ingredient name');
        nameField.appendChild(nameInput);

        const amountField = document.createElement('div');
        amountField.className = 'ingredient-input';
        const amountInput = document.createElement('input');
        amountInput.type = 'text';
        amountInput.name = 'ingredient_amount[]';
        amountInput.maxLength = 60;
        amountInput.placeholder = 'Amount';
        amountInput.setAttribute('aria-label', 'Ingredient amount');
        amountField.appendChild(amountInput);

        const removeButton = document.createElement('button');
        removeButton.className = 'remove-ingredient-button';
        removeButton.type = 'button';
        removeButton.setAttribute('aria-label', 'Remove ingredient');
        removeButton.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';

        row.append(nameField, amountField, removeButton);
        return row;
    }
});
