/**
 * THE GRAND ANTIGRAVITY RESORT - Client-Side Validation Library
 */

function validateForm(formSelector, rules) {
    const form = document.querySelector(formSelector);
    if (!form) return;

    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Remove existing error labels
        form.querySelectorAll('.error-feedback').forEach(el => el.remove());
        form.querySelectorAll('.form-control').forEach(el => el.style.borderColor = '');

        for (const [fieldName, fieldRules] of Object.entries(rules)) {
            const field = form.querySelector(`[name="${fieldName}"]`);
            if (!field) continue;

            const value = field.value.trim();
            let errorMsg = '';

            // 1. Required Check
            if (fieldRules.required && value === '') {
                errorMsg = fieldRules.requiredMessage || `${fieldName.replace('_', ' ')} is required.`;
            } 
            // 2. Email Validation
            else if (fieldRules.email && value !== '') {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    errorMsg = fieldRules.emailMessage || 'Please enter a valid email address.';
                }
            } 
            // 3. Minimum Length
            else if (fieldRules.minLength && value.length < fieldRules.minLength) {
                errorMsg = fieldRules.minLengthMessage || `${fieldName.replace('_', ' ')} must be at least ${fieldRules.minLength} characters.`;
            } 
            // 4. Password Match check
            else if (fieldRules.matches && value !== '') {
                const matchField = form.querySelector(`[name="${fieldRules.matches}"]`);
                if (matchField && value !== matchField.value.trim()) {
                    errorMsg = fieldRules.matchesMessage || 'Passwords do not match.';
                }
            }

            if (errorMsg) {
                isValid = false;
                showError(field, errorMsg);
            }
        }

        if (!isValid) {
            e.preventDefault();
        }
    });
}

function showError(field, message) {
    field.style.borderColor = 'var(--danger)';
    
    const errorEl = document.createElement('div');
    errorEl.className = 'error-feedback';
    errorEl.style.color = 'var(--danger)';
    errorEl.style.fontSize = '0.8rem';
    errorEl.style.marginTop = '5px';
    errorEl.innerText = message;
    
    // Insert after the input field or its input-group wrapper to maintain correct layout
    const targetParent = field.parentNode.classList.contains('input-group') ? field.parentNode : field;
    targetParent.parentNode.insertBefore(errorEl, targetParent.nextSibling);
}
