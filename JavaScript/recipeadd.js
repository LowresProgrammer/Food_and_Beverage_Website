// Wire recipe form helpers and the add-page navigation toggle after the page loads.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#recipe-add-form');
    const toggle = document.querySelector('.recipe-add-menu-toggle');
    const navigation = document.querySelector('#recipe-add-navigation');
    const headerSearch = document.querySelector('.recipe-add-header-search input');
    const ingredients = document.querySelector('.ingredient-rows');
    const addIngredient = document.querySelector('.add-ingredient-button');
    const steps = document.querySelector('.instruction-steps');
    const addStep = document.querySelector('.add-step-button');
    const instructions = document.querySelector('#recipe-instructions');

    const closeNavigation = () => {
        navigation?.classList.remove('is-open');
        toggle?.setAttribute('aria-expanded', 'false');
        toggle?.setAttribute('aria-label', 'Open navigation');
    };

    toggle?.addEventListener('click', () => {
        const isOpen = navigation.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    });

    navigation?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeNavigation));
    headerSearch?.addEventListener('keydown', event => {
        if (event.key === 'Enter' && headerSearch.value.trim()) {
            event.preventDefault();
            window.location.href = `recipeandingredient.php?search=${encodeURIComponent(headerSearch.value.trim())}`;
        }
    });
    document.addEventListener('click', event => {
        if (!navigation?.contains(event.target) && !toggle?.contains(event.target)) {
            closeNavigation();
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeNavigation();
        }
    });

    addIngredient?.addEventListener('click', () => {
        if (ingredients.children.length >= 50) {
            return;
        }

        const row = document.createElement('div');
        row.className = 'ingredient-row';
        row.innerHTML = '<input type="text" name="ingredient_name[]" maxlength="100" placeholder="e.g. Chicken" aria-label="Ingredient name"><input type="text" name="ingredient_amount[]" maxlength="60" placeholder="e.g. 500 g" aria-label="Ingredient quantity"><button class="remove-ingredient-button" type="button" aria-label="Remove ingredient"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>';
        ingredients.appendChild(row);
        row.querySelector('input').focus();
    });

    ingredients?.addEventListener('click', event => {
        const button = event.target.closest('.remove-ingredient-button');
        if (button && ingredients.children.length > 1) {
            button.closest('.ingredient-row').remove();
        }
    });

    addStep?.addEventListener('click', () => {
        if (steps.children.length >= 50) {
            return;
        }

        const row = document.createElement('div');
        row.className = 'instruction-step';
        row.innerHTML = '<span class="step-number"></span><textarea class="instruction-input" maxlength="2000" rows="1" placeholder="Enter step-by-step instructions..." aria-label="Instruction step"></textarea><button class="remove-step-button" type="button" aria-label="Remove step"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>';
        steps.appendChild(row);
        renumberSteps();
        row.querySelector('textarea').focus();
    });

    steps?.addEventListener('click', event => {
        const button = event.target.closest('.remove-step-button');
        if (button && steps.children.length > 1) {
            button.closest('.instruction-step').remove();
            renumberSteps();
        }
    });

    form?.addEventListener('submit', () => {
        instructions.value = Array.from(steps.querySelectorAll('.instruction-input'))
            .map(input => input.value.trim())
            .filter(Boolean)
            .join('\n');
    });

    document.querySelectorAll('[data-delete-recipe]').forEach(deleteForm => {
        deleteForm.addEventListener('submit', event => {
            const recipeName = deleteForm.dataset.recipeName || 'this recipe';
            if (!window.confirm(`Remove ${recipeName} and its ingredients? This cannot be undone.`)) {
                event.preventDefault();
            }
        });
    });

    function renumberSteps() {
        steps.querySelectorAll('.instruction-step').forEach((row, index) => {
            const number = row.querySelector('.step-number');
            const input = row.querySelector('.instruction-input');
            number.textContent = String(index + 1);
            input.setAttribute('aria-label', `Instruction step ${index + 1}`);
        });
    }
});
