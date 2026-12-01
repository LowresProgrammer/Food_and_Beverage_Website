document.addEventListener('DOMContentLoaded', function () {
    // Connect controls and display elements used by the staff order form.
    const navigationToggle = document.querySelector('.staff-menu-toggle');
    const navigation = document.querySelector('#staff-navigation');
    const form = document.querySelector('#create-order-form');
    const cards = Array.from(document.querySelectorAll('.picker-card'));
    const filterButtons = document.querySelectorAll('.filter-button');
    const headerSearchInput = document.querySelector('#menu-search');
    const localSearchInput = document.querySelector('#local-menu-search');
    const itemsInput = document.querySelector('#order-items-input');
    const selectedItems = document.querySelector('.selected-order-items');
    const subtotalElement = document.querySelector('[data-subtotal]');
    const totalElement = document.querySelector('[data-total]');
    const amountInput = document.querySelector('#amount-received');
    const changeElement = document.querySelector('[data-change]');
    const orderType = document.querySelector('#order-type');
    const tableInput = document.querySelector('#table-number');
    const clientError = document.querySelector('#client-error');
    const checkout = document.querySelector('[data-checkout]');
    const checkoutOpenButton = document.querySelector('[data-open-checkout]');
    const cart = new Map();
    let activeCategory = 'All';

    if (navigationToggle && navigation) {
        const closeNavigation = function () {
            navigation.classList.remove('is-open');
            navigationToggle.setAttribute('aria-expanded', 'false');
            navigationToggle.setAttribute('aria-label', 'Open navigation');
        };

        navigationToggle.addEventListener('click', function () {
            const isOpen = navigation.classList.toggle('is-open');
            navigationToggle.setAttribute('aria-expanded', String(isOpen));
            navigationToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        });

        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', closeNavigation);
        });
        document.addEventListener('click', function (event) {
            if (!navigation.contains(event.target) && !navigationToggle.contains(event.target)) {
                closeNavigation();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeNavigation();
                closeCheckout();
            }
        });
    }

    // Add an item from the menu card; quantities are capped before the order is submitted.
    document.querySelectorAll('.picker-plus').forEach(function (button) {
        button.addEventListener('click', function () {
            const id = Number(button.dataset.id);
            const name = button.dataset.name;
            const price = Number(button.dataset.price);
            if (!Number.isInteger(id) || id < 1 || !name || !Number.isFinite(price) || price < 0) {
                return;
            }

            const item = cart.get(id);
            if (item) {
                item.quantity = Math.min(item.quantity + 1, 99);
            } else {
                cart.set(id, { id: id, name: name, price: price, quantity: 1 });
            }
            renderOrder();
        });
    });

    // Decrease a selected quantity and remove it from the cart when it reaches zero.
    document.querySelectorAll('.picker-minus').forEach(function (button) {
        button.addEventListener('click', function () {
            const id = Number(button.dataset.id);
            const item = cart.get(id);
            if (!item) {
                return;
            }
            item.quantity -= 1;
            if (item.quantity === 0) {
                cart.delete(id);
            }
            renderOrder();
        });
    });

    // A category filter and either search box can be combined to narrow the menu.
    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            activeCategory = button.dataset.category;
            filterButtons.forEach(function (filterButton) {
                filterButton.setAttribute('aria-pressed', String(filterButton === button));
            });
            filterMenu();
        });
    });

    // Keep the header and in-panel searches synchronized as the user types.
    [headerSearchInput, localSearchInput].forEach(function (input) {
        if (input) {
            input.addEventListener('input', function () {
                const otherInput = input === headerSearchInput ? localSearchInput : headerSearchInput;
                if (otherInput) {
                    otherInput.value = input.value;
                }
                filterMenu();
            });
        }
    });

    if (localSearchInput) {
        localSearchInput.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                localSearchInput.value = '';
                if (headerSearchInput) {
                    headerSearchInput.value = '';
                }
                filterMenu();
            }
        });
    }

    // Jump to the menu and focus its local search when Menu Items is pressed.
    document.querySelector('#menu-items-button').addEventListener('click', function () {
        document.querySelector('#create-order').scrollIntoView({ behavior: 'smooth', block: 'start' });
        localSearchInput.focus({ preventScroll: true });
    });

    checkoutOpenButton.addEventListener('click', function () {
        if (cart.size === 0) {
            showError('Add at least one menu item before continuing to checkout.');
            return;
        }
        clearError();
        checkout.classList.add('is-open');
        checkout.setAttribute('aria-hidden', 'false');
        document.querySelector('#first-name').focus();
    });

    checkout.querySelectorAll('[data-close-checkout]').forEach(function (button) {
        button.addEventListener('click', closeCheckout);
    });
    checkout.addEventListener('click', function (event) {
        if (event.target === checkout) {
            closeCheckout();
        }
    });

    function closeCheckout() {
        checkout.classList.remove('is-open');
        checkout.setAttribute('aria-hidden', 'true');
    }

    // Reset both native form fields and JavaScript cart state together.
    document.querySelector('#clear-order').addEventListener('click', function (event) {
        event.preventDefault();
        form.reset();
        cart.clear();
        clearError();
        closeCheckout();
        updateTableRequirement();
        renderOrder();
    });

    orderType.addEventListener('change', updateTableRequirement);
    amountInput.addEventListener('input', updateChange);

    // Check the cart and payment before sending item IDs and quantities to PHP.
    form.addEventListener('submit', function (event) {
        clearError();

        if (cart.size === 0) {
            event.preventDefault();
            showError('Add at least one menu item before confirming the order.');
            document.querySelector('#create-order').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const total = calculateTotal();
        const amountReceived = Number(amountInput.value);
        if (!Number.isFinite(amountReceived) || amountReceived < total) {
            event.preventDefault();
            showError('Amount received must be at least ' + formatCurrency(total) + '.');
            amountInput.focus();
            return;
        }

        itemsInput.value = JSON.stringify(Array.from(cart.values()).map(function (item) {
            return { id: item.id, quantity: item.quantity };
        }));
        form.action = '../PHP/stafforderdetails.php';
    });

    // Hide menu cards that do not match both the active category and search text.
    function filterMenu() {
        const search = (localSearchInput || headerSearchInput).value.trim().toLowerCase();
        cards.forEach(function (card) {
            const categoryMatches = activeCategory === 'All' || card.dataset.category === activeCategory;
            const searchMatches = !search || card.dataset.name.includes(search);
            card.hidden = !categoryMatches || !searchMatches;
        });
    }

    // Rebuild the selected-item list and update the totals from the current cart.
    function renderOrder() {
        selectedItems.replaceChildren();
        let subtotal = 0;

        cards.forEach(function (card) {
            const quantityDisplay = card.querySelector('[data-quantity-for]');
            if (quantityDisplay) {
                quantityDisplay.textContent = '0';
            }
        });

        cart.forEach(function (item) {
            const lineTotal = item.price * item.quantity;
            subtotal += lineTotal;
            const qtyDisplay = document.querySelector('[data-quantity-for="' + item.id + '"]');
            if (qtyDisplay) {
                qtyDisplay.textContent = String(item.quantity);
            }

            const row = document.createElement('div');
            row.className = 'line-item';
            row.append(
                createText('span', item.name),
                createText('span', formatCurrency(item.price)),
                createText('span', String(item.quantity)),
                createText('strong', formatCurrency(lineTotal))
            );

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Remove ' + item.name + ' from order');
            remove.innerHTML = '<i class="fa-solid fa-trash-can" aria-hidden="true"></i>';
            remove.addEventListener('click', function () {
                cart.delete(item.id);
                renderOrder();
            });
            row.appendChild(remove);
            selectedItems.appendChild(row);

        });

        if (cart.size === 0) {
            selectedItems.appendChild(createText('p', 'No items selected yet.', 'summary-empty'));
        }

        subtotalElement.textContent = formatCurrency(subtotal);
        totalElement.textContent = formatCurrency(subtotal);
        updateChange();
        clearError();
    }

    // Use textContent for dynamic labels so menu data is rendered as text, not HTML.
    function createText(tagName, text, className) {
        const element = document.createElement(tagName);
        element.textContent = text;
        if (className) {
            element.className = className;
        }
        return element;
    }

    // The payment due is the sum of the selected menu items.
    function calculateTotal() {
        let subtotal = 0;
        cart.forEach(function (item) {
            subtotal += item.price * item.quantity;
        });
        return Number(subtotal.toFixed(2));
    }

    // Update the displayed change whenever the total or received amount changes.
    function updateChange() {
        const amount = Number(amountInput.value);
        const change = Number.isFinite(amount) ? Math.max(0, amount - calculateTotal()) : 0;
        changeElement.textContent = formatCurrency(change);
    }

    // A table number is mandatory only for dine-in orders.
    function updateTableRequirement() {
        const dineIn = orderType.value === 'dine-in';
        tableInput.required = dineIn;
        tableInput.disabled = !dineIn;
        if (!dineIn) {
            tableInput.value = '';
        }
    }

    function showError(message) {
        clientError.textContent = message;
        clientError.hidden = false;
    }

    function clearError() {
        clientError.textContent = '';
        clientError.hidden = true;
    }

    function formatCurrency(amount) {
        return '\u20B1' + Number(amount).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    updateTableRequirement();
    renderOrder();
});
