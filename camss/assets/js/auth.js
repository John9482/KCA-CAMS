/**
 * CAMS - Authentication JavaScript
 * Complete authentication functionality for login and registration
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize password strength indicator
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        initPasswordStrengthIndicator(passwordInput);
        
        // Add password strength meter display
        addPasswordStrengthDisplay(passwordInput);
    }
    
    // Initialize confirm password validation
    const confirmPasswordInput = document.getElementById('confirm_password');
    if (confirmPasswordInput && passwordInput) {
        setupPasswordMatchValidation(passwordInput, confirmPasswordInput);
    }
    
    // Initialize form validation
    const forms = document.querySelectorAll('.auth-form');
    forms.forEach(form => {
        form.addEventListener('submit', validateForm);
    });
    
    // Initialize input validation on blur
    initializeInputValidation();
    
    // Initialize tooltips
    initTooltips();
    
    // Initialize phone number formatting
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function() {
            formatPhoneNumber(this);
        });
    }
    
    // Auto-focus first input
    const firstInput = document.querySelector('.auth-form input:not([type="hidden"])');
    if (firstInput) {
        setTimeout(() => firstInput.focus(), 100);
    }
});

/**
 * Add password strength display elements
 */
function addPasswordStrengthDisplay(passwordInput) {
    // Check if meter already exists
    if (document.getElementById('password-strength-meter')) {
        return;
    }
    
    // Create strength meter container
    const meterContainer = document.createElement('div');
    meterContainer.className = 'password-strength-container';
    meterContainer.style.marginTop = '5px';
    
    // Create meter bar
    const meter = document.createElement('div');
    meter.id = 'password-strength-meter';
    meter.style.height = '5px';
    meter.style.width = '0%';
    meter.style.borderRadius = '3px';
    meter.style.transition = 'all 0.3s ease';
    
    // Create strength text
    const strengthText = document.createElement('small');
    strengthText.id = 'password-strength-text';
    strengthText.className = 'form-text';
    strengthText.style.marginTop = '3px';
    
    meterContainer.appendChild(meter);
    
    // Insert after password field
    const parent = passwordInput.parentNode;
    parent.appendChild(meterContainer);
    parent.appendChild(strengthText);
}

/**
 * Initialize password strength indicator
 */
function initPasswordStrengthIndicator(passwordInput) {
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        const strength = calculatePasswordStrength(password);
        updatePasswordStrengthIndicator(strength, password);
    });
}

/**
 * Calculate password strength (0-5 scale)
 */
function calculatePasswordStrength(password) {
    let strength = 0;
    
    if (!password) return 0;
    
    // Length check
    if (password.length >= 8) strength += 1;
    if (password.length >= 12) strength += 1;
    
    // Character variety checks
    if (/[a-z]/.test(password)) strength += 1; // Lowercase
    if (/[A-Z]/.test(password)) strength += 1; // Uppercase
    if (/[0-9]/.test(password)) strength += 1; // Numbers
    if (/[^a-zA-Z0-9]/.test(password)) strength += 1; // Special characters
    
    return Math.min(strength, 5); // 0-5 scale
}

/**
 * Update password strength indicator display
 */
function updatePasswordStrengthIndicator(strength, password) {
    const meter = document.getElementById('password-strength-meter');
    const strengthText = document.getElementById('password-strength-text');
    
    if (!meter || !strengthText) return;
    
    const percentages = ['0%', '20%', '40%', '60%', '80%', '100%'];
    const colors = [
        '#dc3545', // Very Weak - Red
        '#dc3545', // Weak - Red
        '#ffc107', // Fair - Yellow
        '#ffc107', // Good - Yellow
        '#28a745', // Strong - Green
        '#28a745'  // Very Strong - Green
    ];
    const messages = [
        'Very Weak - Add more characters and variety',
        'Weak - Use a mix of letters, numbers, and symbols',
        'Fair - Add uppercase letters or special characters',
        'Good - Getting stronger',
        'Strong - Good password',
        'Very Strong - Excellent password'
    ];
    
    meter.style.width = percentages[strength];
    meter.style.backgroundColor = colors[strength];
    strengthText.textContent = messages[strength];
    strengthText.style.color = colors[strength];
}

/**
 * Setup password match validation
 */
function setupPasswordMatchValidation(passwordInput, confirmInput) {
    const checkMatch = function() {
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        const feedbackId = 'password-match-feedback';
        
        // Remove existing feedback
        const existingFeedback = document.getElementById(feedbackId);
        if (existingFeedback) existingFeedback.remove();
        
        // Create feedback element
        const feedback = document.createElement('small');
        feedback.id = feedbackId;
        feedback.className = 'form-text';
        feedback.style.marginTop = '3px';
        
        if (confirm.length === 0) {
            // No input yet
            return;
        } else if (password === confirm) {
            feedback.textContent = '✓ Passwords match';
            feedback.style.color = '#28a745';
            confirmInput.classList.add('is-valid');
            confirmInput.classList.remove('is-invalid');
        } else {
            feedback.textContent = '✗ Passwords do not match';
            feedback.style.color = '#dc3545';
            confirmInput.classList.add('is-invalid');
            confirmInput.classList.remove('is-valid');
        }
        
        confirmInput.parentNode.appendChild(feedback);
    };
    
    passwordInput.addEventListener('input', checkMatch);
    confirmInput.addEventListener('input', checkMatch);
}

/**
 * Initialize input validation on blur
 */
function initializeInputValidation() {
    // Username validation
    const usernameInput = document.getElementById('username');
    if (usernameInput) {
        usernameInput.addEventListener('blur', function() {
            validateUsername(this);
        });
    }
    
    // Email validation
    const emailInput = document.getElementById('email');
    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            validateEmail(this);
        });
    }
    
    // Phone validation
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('blur', function() {
            validatePhone(this);
        });
    }
}

/**
 * Validate username
 */
function validateUsername(input) {
    const username = input.value.trim();
    const feedbackId = 'username-feedback';
    
    // Remove existing feedback
    const existingFeedback = document.getElementById(feedbackId);
    if (existingFeedback) existingFeedback.remove();
    
    // Create feedback element
    const feedback = document.createElement('small');
    feedback.id = feedbackId;
    feedback.className = 'form-text';
    feedback.style.marginTop = '3px';
    
    if (username.length === 0) {
        input.classList.remove('is-valid', 'is-invalid');
        return;
    }
    
    // Check length
    if (username.length < 3) {
        feedback.textContent = 'Username must be at least 3 characters';
        feedback.style.color = '#dc3545';
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
    }
    // Check allowed characters
    else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
        feedback.textContent = 'Only letters, numbers, and underscores allowed';
        feedback.style.color = '#dc3545';
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
    } else {
        // Check availability via AJAX
        feedback.textContent = 'Checking availability...';
        feedback.style.color = '#6c757d';
        input.parentNode.appendChild(feedback);
        
        checkUsernameAvailability(username)
            .then(isAvailable => {
                if (isAvailable) {
                    feedback.textContent = '✓ Username available';
                    feedback.style.color = '#28a745';
                    input.classList.add('is-valid');
                    input.classList.remove('is-invalid');
                } else {
                    feedback.textContent = '✗ Username already taken';
                    feedback.style.color = '#dc3545';
                    input.classList.add('is-invalid');
                    input.classList.remove('is-valid');
                }
            })
            .catch(error => {
                console.error('Error checking username:', error);
                feedback.remove();
            });
        return;
    }
    
    input.parentNode.appendChild(feedback);
}

/**
 * Validate email
 */
function validateEmail(input) {
    const email = input.value.trim();
    const userType = document.getElementById('user_type')?.value || 'student';
    const feedbackId = 'email-feedback';
    
    // Remove existing feedback
    const existingFeedback = document.getElementById(feedbackId);
    if (existingFeedback) existingFeedback.remove();
    
    // Create feedback element
    const feedback = document.createElement('small');
    feedback.id = feedbackId;
    feedback.className = 'form-text';
    feedback.style.marginTop = '3px';
    
    if (email.length === 0) {
        input.classList.remove('is-valid', 'is-invalid');
        return;
    }
    
    // Basic email format validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        feedback.textContent = 'Invalid email format';
        feedback.style.color = '#dc3545';
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
        input.parentNode.appendChild(feedback);
        return;
    }
    
    // Check domain based on user type
    if (userType === 'student') {
        if (!email.endsWith('@students.kca.ac.ke')) {
            feedback.textContent = 'Student email must end with @students.kca.ac.ke';
            feedback.style.color = '#dc3545';
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
            input.parentNode.appendChild(feedback);
            return;
        }
    } else if (userType === 'supervisor' || userType === 'admin') {
        if (!email.endsWith('@kca.ac.ke')) {
            feedback.textContent = 'Email must end with @kca.ac.ke';
            feedback.style.color = '#dc3545';
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
            input.parentNode.appendChild(feedback);
            return;
        }
    }
    
    // Check availability via AJAX
    feedback.textContent = 'Checking availability...';
    feedback.style.color = '#6c757d';
    input.parentNode.appendChild(feedback);
    
    checkEmailAvailability(email)
        .then(isAvailable => {
            if (isAvailable) {
                feedback.textContent = '✓ Email available';
                feedback.style.color = '#28a745';
                input.classList.add('is-valid');
                input.classList.remove('is-invalid');
            } else {
                feedback.textContent = '✗ Email already registered';
                feedback.style.color = '#dc3545';
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');
            }
        })
        .catch(error => {
            console.error('Error checking email:', error);
            feedback.remove();
        });
}

/**
 * Validate phone number
 */
function validatePhone(input) {
    const phone = input.value.trim();
    const feedbackId = 'phone-feedback';
    
    // Remove existing feedback
    const existingFeedback = document.getElementById(feedbackId);
    if (existingFeedback) existingFeedback.remove();
    
    if (phone.length === 0) {
        input.classList.remove('is-valid', 'is-invalid');
        return;
    }
    
    // Create feedback element
    const feedback = document.createElement('small');
    feedback.id = feedbackId;
    feedback.className = 'form-text';
    feedback.style.marginTop = '3px';
    
    // Kenyan phone number validation (simplified)
    const phoneRegex = /^(?:\+254|0)[17]\d{8}$/;
    if (!phoneRegex.test(phone.replace(/\s/g, ''))) {
        feedback.textContent = 'Invalid phone number. Use format: +2547XXXXXXXX or 07XXXXXXXX';
        feedback.style.color = '#dc3545';
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
    } else {
        feedback.textContent = '✓ Valid phone number';
        feedback.style.color = '#28a745';
        input.classList.add('is-valid');
        input.classList.remove('is-invalid');
    }
    
    input.parentNode.appendChild(feedback);
}

/**
 * Validate form before submission
 */
function validateForm(event) {
    const form = event.target;
    let isValid = true;
    let firstInvalidField = null;
    
    // Get user type for email validation
    const userType = document.getElementById('user_type')?.value || 'student';
    
    // Validate required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            markFieldInvalid(field, 'This field is required');
            isValid = false;
            if (!firstInvalidField) firstInvalidField = field;
        } else {
            // Additional validation based on field type
            if (field.type === 'email') {
                if (!isValidEmail(field.value)) {
                    markFieldInvalid(field, 'Please enter a valid email address');
                    isValid = false;
                    if (!firstInvalidField) firstInvalidField = field;
                } else {
                    // Check email domain
                    if (userType === 'student' && !field.value.endsWith('@students.kca.ac.ke')) {
                        markFieldInvalid(field, 'Student email must end with @students.kca.ac.ke');
                        isValid = false;
                        if (!firstInvalidField) firstInvalidField = field;
                    } else if ((userType === 'supervisor' || userType === 'admin') && !field.value.endsWith('@kca.ac.ke')) {
                        markFieldInvalid(field, 'Email must end with @kca.ac.ke');
                        isValid = false;
                        if (!firstInvalidField) firstInvalidField = field;
                    } else {
                        markFieldValid(field);
                    }
                }
            } else if (field.id === 'username') {
                if (field.value.length < 3) {
                    markFieldInvalid(field, 'Username must be at least 3 characters');
                    isValid = false;
                    if (!firstInvalidField) firstInvalidField = field;
                } else if (!/^[a-zA-Z0-9_]+$/.test(field.value)) {
                    markFieldInvalid(field, 'Only letters, numbers, and underscores allowed');
                    isValid = false;
                    if (!firstInvalidField) firstInvalidField = field;
                } else {
                    markFieldValid(field);
                }
            } else if (field.id === 'phone' && field.value) {
                const phoneRegex = /^(?:\+254|0)[17]\d{8}$/;
                if (!phoneRegex.test(field.value.replace(/\s/g, ''))) {
                    markFieldInvalid(field, 'Invalid phone number format');
                    isValid = false;
                    if (!firstInvalidField) firstInvalidField = field;
                } else {
                    markFieldValid(field);
                }
            } else {
                markFieldValid(field);
            }
        }
    });
    
    // Validate password match
    const password = form.querySelector('#password');
    const confirmPassword = form.querySelector('#confirm_password');
    if (password && confirmPassword) {
        if (password.value !== confirmPassword.value) {
            markFieldInvalid(confirmPassword, 'Passwords do not match');
            isValid = false;
            if (!firstInvalidField) firstInvalidField = confirmPassword;
        } else if (password.value.length > 0) {
            markFieldValid(confirmPassword);
        }
    }
    
    // Validate password strength
    if (password && password.value.length > 0 && password.value.length < 8) {
        markFieldInvalid(password, 'Password must be at least 8 characters long');
        isValid = false;
        if (!firstInvalidField) firstInvalidField = password;
    }
    
    // Validate terms checkbox
    const termsCheckbox = form.querySelector('#terms');
    if (termsCheckbox && !termsCheckbox.checked) {
        markFieldInvalid(termsCheckbox, 'You must agree to the terms and conditions');
        isValid = false;
        if (!firstInvalidField) firstInvalidField = termsCheckbox;
    }
    
    if (!isValid) {
        event.preventDefault();
        
        // Scroll to first invalid field
        if (firstInvalidField) {
            firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstInvalidField.focus();
        }
        
        showFormError('Please fix the errors before submitting.');
    }
}

/**
 * Check if email is valid (basic format)
 */
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

/**
 * Mark field as invalid
 */
function markFieldInvalid(field, message) {
    field.classList.add('is-invalid');
    field.classList.remove('is-valid');
    
    // Remove existing feedback for this field
    const parent = field.parentNode;
    const existingFeedback = parent.querySelector('.invalid-feedback, .valid-feedback');
    if (existingFeedback) {
        existingFeedback.remove();
    }
    
    // Add feedback message
    const feedback = document.createElement('div');
    feedback.className = 'invalid-feedback';
    feedback.textContent = message;
    parent.appendChild(feedback);
}

/**
 * Mark field as valid
 */
function markFieldValid(field) {
    field.classList.remove('is-invalid');
    field.classList.add('is-valid');
    
    // Remove existing feedback for this field
    const parent = field.parentNode;
    const existingFeedback = parent.querySelector('.invalid-feedback, .valid-feedback');
    if (existingFeedback) {
        existingFeedback.remove();
    }
}

/**
 * Show form error message
 */
function showFormError(message) {
    // Remove existing error alerts
    const existingAlerts = document.querySelectorAll('.alert-danger');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create new alert
    const alert = document.createElement('div');
    alert.className = 'alert alert-danger alert-dismissible fade show';
    alert.setAttribute('role', 'alert');
    alert.innerHTML = `
        <i class="fas fa-exclamation-circle me-2"></i> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    // Insert at the beginning of the form
    const form = document.querySelector('.auth-form');
    if (form) {
        form.insertBefore(alert, form.firstChild);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (alert.parentNode) {
                alert.classList.add('fade');
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    }
}

/**
 * Check username availability via AJAX
 */
async function checkUsernameAvailability(username) {
    try {
        const response = await fetch(`api/check_username.php?username=${encodeURIComponent(username)}`);
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        const data = await response.json();
        return !data.exists;
    } catch (error) {
        console.error('Error checking username:', error);
        // Fallback to simulated check if API fails
        return simulateUsernameCheck(username);
    }
}

/**
 * Simulate username check (fallback if API fails)
 */
function simulateUsernameCheck(username) {
    return new Promise((resolve) => {
        setTimeout(() => {
            const takenUsernames = [
                'admin', 'admin1', 'admin2', 'supervisor', 'supervisor1',
                'student', 'student1', 'john.kamau', 'mary.mwangi', 'peter.ochieng',
                'sarah.atieno', 'james.kiprono', 'owen.oyaro', 'test', 'user'
            ];
            resolve(!takenUsernames.includes(username.toLowerCase()));
        }, 500);
    });
}

/**
 * Check email availability via AJAX
 */
async function checkEmailAvailability(email) {
    try {
        const response = await fetch(`api/check_email.php?email=${encodeURIComponent(email)}`);
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        const data = await response.json();
        return !data.exists;
    } catch (error) {
        console.error('Error checking email:', error);
        // Fallback to simulated check if API fails
        return simulateEmailCheck(email);
    }
}

/**
 * Simulate email check (fallback if API fails)
 */
function simulateEmailCheck(email) {
    return new Promise((resolve) => {
        setTimeout(() => {
            const takenEmails = [
                'admin@kca.ac.ke',
                'jane.doe@kca.ac.ke',
                'john.kamau@kca.ac.ke',
                'mary.mwangi@kca.ac.ke',
                'peter.ochieng@kca.ac.ke',
                'sarah.atieno@kca.ac.ke',
                'james.kiprono@kca.ac.ke',
                'owen.oyaro@students.kca.ac.ke',
                'mary.akinyi@students.kca.ac.ke',
                'james.kariuki@students.kca.ac.ke'
            ];
            resolve(!takenEmails.includes(email.toLowerCase()));
        }, 500);
    });
}

/**
 * Format phone number as user types
 */
function formatPhoneNumber(input) {
    let phone = input.value.replace(/\D/g, '');
    
    if (phone.startsWith('254')) {
        phone = '+' + phone;
    } else if (phone.startsWith('0')) {
        // Keep as is for now
    }
    
    // Format with spaces every 3 digits for readability
    if (phone.length > 3) {
        phone = phone.match(new RegExp('.{1,3}', 'g')).join(' ');
    }
    
    input.value = phone;
}

/**
 * Toggle password visibility
 */
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
    field.setAttribute('type', type);
    
    // Toggle icon
    const button = field.nextElementSibling;
    if (button && button.classList.contains('toggle-password')) {
        const icon = button.querySelector('i');
        if (icon) {
            if (type === 'text') {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    }
}

/**
 * Initialize tooltips
 */
function initTooltips() {
    const tooltipElements = document.querySelectorAll('[title]');
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

/**
 * Show tooltip
 */
function showTooltip(event) {
    const element = event.target;
    const tooltipText = element.getAttribute('title');
    
    if (!tooltipText) return;
    
    // Remove title to prevent browser tooltip
    element.setAttribute('data-title', tooltipText);
    element.removeAttribute('title');
    
    // Create tooltip element
    const tooltip = document.createElement('div');
    tooltip.className = 'custom-tooltip';
    tooltip.textContent = tooltipText;
    tooltip.style.position = 'absolute';
    tooltip.style.background = 'rgba(0, 0, 0, 0.8)';
    tooltip.style.color = 'white';
    tooltip.style.padding = '5px 10px';
    tooltip.style.borderRadius = '4px';
    tooltip.style.fontSize = '0.85rem';
    tooltip.style.zIndex = '10000';
    tooltip.style.pointerEvents = 'none';
    tooltip.style.maxWidth = '200px';
    tooltip.style.wordWrap = 'break-word';
    tooltip.style.boxShadow = '0 2px 5px rgba(0,0,0,0.2)';
    
    // Position tooltip
    const rect = element.getBoundingClientRect();
    tooltip.style.left = (rect.left + (rect.width / 2) + window.scrollX) + 'px';
    tooltip.style.top = (rect.top - 10 + window.scrollY) + 'px';
    tooltip.style.transform = 'translateX(-50%) translateY(-100%)';
    
    // Add to DOM
    document.body.appendChild(tooltip);
    element._tooltip = tooltip;
}

/**
 * Hide tooltip
 */
function hideTooltip(event) {
    const element = event.target;
    
    // Restore title
    const savedTitle = element.getAttribute('data-title');
    if (savedTitle) {
        element.setAttribute('title', savedTitle);
        element.removeAttribute('data-title');
    }
    
    // Remove tooltip
    if (element._tooltip) {
        element._tooltip.remove();
        delete element._tooltip;
    }
}

/**
 * Show loading state on button
 */
function showLoading(button) {
    if (!button) return '';
    
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    button.disabled = true;
    return originalText;
}

/**
 * Hide loading state on button
 */
function hideLoading(button, originalText) {
    if (!button) return;
    
    button.innerHTML = originalText;
    button.disabled = false;
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    // Remove existing toasts
    const existingToasts = document.querySelectorAll('.toast-notification');
    existingToasts.forEach(toast => {
        if (toast.timeout) clearTimeout(toast.timeout);
        toast.remove();
    });
    
    // Create toast
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas ${getToastIcon(type)}"></i>
            <span>${message}</span>
        </div>
        <button class="toast-close">&times;</button>
    `;
    
    // Add styles
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.padding = '12px 20px';
    toast.style.background = getToastBackground(type);
    toast.style.color = 'white';
    toast.style.borderRadius = '8px';
    toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    toast.style.zIndex = '10000';
    toast.style.display = 'flex';
    toast.style.alignItems = 'center';
    toast.style.justifyContent = 'space-between';
    toast.style.gap = '15px';
    toast.style.minWidth = '300px';
    toast.style.maxWidth = '400px';
    toast.style.animation = 'slideInRight 0.3s ease';
    
    // Add close button functionality
    const closeBtn = toast.querySelector('.toast-close');
    closeBtn.style.background = 'none';
    closeBtn.style.border = 'none';
    closeBtn.style.color = 'white';
    closeBtn.style.fontSize = '1.5rem';
    closeBtn.style.cursor = 'pointer';
    closeBtn.style.padding = '0';
    closeBtn.style.lineHeight = '1';
    closeBtn.addEventListener('click', () => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    });
    
    // Add to DOM
    document.body.appendChild(toast);
    
    // Auto remove after 5 seconds
    toast.timeout = setTimeout(() => {
        if (toast.parentNode) {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }
    }, 5000);
}

/**
 * Get toast icon based on type
 */
function getToastIcon(type) {
    switch(type) {
        case 'success': return 'fa-check-circle';
        case 'error': return 'fa-exclamation-circle';
        case 'warning': return 'fa-exclamation-triangle';
        default: return 'fa-info-circle';
    }
}

/**
 * Get toast background based on type
 */
function getToastBackground(type) {
    switch(type) {
        case 'success': return '#28a745';
        case 'error': return '#dc3545';
        case 'warning': return '#ffc107';
        default: return '#17a2b8';
    }
}

/**
 * Copy text to clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard!', 'success');
    }).catch(err => {
        console.error('Failed to copy:', err);
        showToast('Failed to copy to clipboard', 'error');
    });
}

/**
 * Set user type in registration form
 */
function setUserType(type) {
    const userTypeInput = document.getElementById('user_type');
    if (userTypeInput) {
        userTypeInput.value = type;
    }
    window.location.href = `register.php?type=${type}`;
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .password-strength-container {
        width: 100%;
        height: 5px;
        background-color: #e9ecef;
        border-radius: 3px;
        margin-top: 5px;
        overflow: hidden;
    }
    
    .custom-tooltip {
        animation: fadeIn 0.2s ease;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateX(-50%) translateY(-90%);
        }
        to {
            opacity: 1;
            transform: translateX(-50%) translateY(-100%);
        }
    }
`;
document.head.appendChild(style);

// Export functions for use in other files
window.auth = {
    togglePassword,
    checkUsernameAvailability,
    checkEmailAvailability,
    formatPhoneNumber,
    showLoading,
    hideLoading,
    copyToClipboard,
    showToast,
    setUserType,
    validateUsername,
    validateEmail,
    validatePhone
};