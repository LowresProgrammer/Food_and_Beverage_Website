// Add password visibility and submission behavior to the login form when present.
document.addEventListener('DOMContentLoaded', function () {
    // Login-page behavior is optional on other pages, so stop if its form is absent.
    const form = document.querySelector('.login-form');

    if (!form) {
        return;
    }

    const usernameInput = form.querySelector('input[name="username"]');
    const passwordInput = form.querySelector('input[name="password"]');
    const eyeIcon = document.querySelector('.password-eye');

    // Let mouse and keyboard users reveal or hide the password field.
    if (eyeIcon && passwordInput) {
        eyeIcon.addEventListener('click', function () {
            const isPasswordHidden = passwordInput.type === 'password';
            passwordInput.type = isPasswordHidden ? 'text' : 'password';
            eyeIcon.classList.toggle('fa-eye', isPasswordHidden);
            eyeIcon.classList.toggle('fa-eye-slash', !isPasswordHidden);
            eyeIcon.setAttribute('aria-label', isPasswordHidden ? 'Hide password' : 'Show password');
        });

        eyeIcon.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                eyeIcon.click();
            }
        });
    }

    // Provide quick client-side feedback; the PHP handler still validates credentials.
    form.addEventListener('submit', function (event) {
        clearErrors();

        let isValid = true;

        if (!usernameInput || !usernameInput.value.trim()) {
            setError(usernameInput, 'Please enter your username or email.');
            isValid = false;
        }

        if (!passwordInput || !passwordInput.value) {
            setError(passwordInput, 'Password is required.');
            isValid = false;
        } else if (passwordInput.value.length < 6) {
            setError(passwordInput, 'Password must be at least 6 characters.');
            isValid = false;
        }

        if (!isValid) {
            event.preventDefault();
        }
    });

    // Remove a field's error styling once the user starts correcting it.
    const inputs = form.querySelectorAll('input');
    inputs.forEach(function (input) {
        input.addEventListener('input', function () {
            const wrapper = this.closest('.input-box');
            if (wrapper && wrapper.classList.contains('error-box')) {
                wrapper.classList.remove('error-box');
                const errorText = wrapper.querySelector('.error-text');
                if (errorText) {
                    errorText.remove();
                }
            }
        });
    });

    // Add one inline error below the field without changing the server response.
    function setError(input, message) {
        if (!input) {
            return;
        }

        const wrapper = input.closest('.input-box');
        if (!wrapper) {
            return;
        }

        wrapper.classList.add('error-box');

        let error = wrapper.querySelector('.error-text');
        if (!error) {
            error = document.createElement('small');
            error.className = 'error-text';
            wrapper.appendChild(error);
        }

        error.textContent = message;
    }

    // Clear stale validation feedback before checking a new submission.
    function clearErrors() {
        document.querySelectorAll('.error-text').forEach(function (error) {
            error.remove();
        });

        document.querySelectorAll('.error-box').forEach(function (box) {
            box.classList.remove('error-box');
        });
    }

    
});
