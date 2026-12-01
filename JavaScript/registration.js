// registration.js - Client-side validation for registration form
// Keep browser-side checks consistent with the registration handler's requirements.

document.addEventListener('DOMContentLoaded', function() {
    // Registration checks improve feedback but are repeated by the PHP handler.
    const form = document.querySelector('.signup-form');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            // Clear previous errors
            clearErrors();
            
            // Read the values once so each validation rule checks the same submitted text.
            const lastname = form.lastname.value.trim();
            const firstname = form.firstname.value.trim();
            const username = form.username.value.trim();
            const contact = form.contact.value.trim();
            const password = form.password.value;
            const confirmPassword = form['confirm-password'].value;
            
            let isValid = true;
            
            // Required fields, format, minimum lengths, and password confirmation.
            // The server applies its own matching validation before saving the account.
            // Validate lastname
            if (lastname === '') {
                setError(form.lastname, 'Lastname is required');
                isValid = false;
            }
            
            // Validate firstname
            if (firstname === '') {
                setError(form.firstname, 'Firstname is required');
                isValid = false;
            }
            
            // Validate username
            if (username === '') {
                setError(form.username, 'Username is required');
                isValid = false;
            } else if (username.length < 3) {
                setError(form.username, 'Username must be at least 3 characters');
                isValid = false;
            }
            
            // Validate contact
            if (contact === '') {
                setError(form.contact, 'Contact number is required');
                isValid = false;
            } else if (!/^[\d\s\-\+\(\)]+$/.test(contact)) {
                setError(form.contact, 'Invalid contact number format');
                isValid = false;
            }
            
            // Validate password
            if (password === '') {
                setError(form.password, 'Password is required');
                isValid = false;
            } else if (password.length < 6) {
                setError(form.password, 'Password must be at least 6 characters');
                isValid = false;
            }
            
            // Validate confirm password
            if (confirmPassword === '') {
                setError(form['confirm-password'], 'Please confirm your password');
                isValid = false;
            } else if (password !== confirmPassword) {
                setError(form['confirm-password'], 'Passwords do not match');
                isValid = false;
            }
            
            // If not valid, prevent form submission
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
    
    // Helper function to set error message
    // Display a message beside the field that needs attention.
    function setError(input, message) {
        const field = input.parentElement; // .signup-field
        const error = document.createElement('small');
        error.className = 'error-text';
        error.style.color = '#e74c3c';
        error.style.fontSize = '0.7rem';
        error.style.display = 'block';
        error.style.marginTop = '2px';
        error.textContent = message;
        
        // Add error class to input
        input.classList.add('error-input');
        
        // Append error message
        field.appendChild(error);
        
        // Style input as error
        input.style.borderColor = '#e74c3c';
    }
    
    // Helper function to clear errors
    // Remove messages and reset the input styles before the next validation pass.
    function clearErrors() {
        // Remove all error texts
        document.querySelectorAll('.error-text').forEach(el => el.remove());
        
        // Remove error classes and styles from inputs
        document.querySelectorAll('.error-input').forEach(input => {
            input.classList.remove('error-input');
            input.style.borderColor = '';
        });
    }
    
    // Add focus event listeners to clear errors when user types
    // Clear validation feedback as soon as the user edits an invalid input.
    const inputs = form.querySelectorAll('input');
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            if (this.classList.contains('error-input')) {
                clearErrors();
            }
        });
    });
});