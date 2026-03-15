/**
 * Main JavaScript File for CAMS
 * Contains common functionality used across all pages
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all tooltips
    initTooltips();
    
    // Initialize all popovers
    initPopovers();
    
    // Initialize form validation
    initFormValidation();
    
    // Initialize auto-save for forms
    initAutoSave();
    
    // Initialize file upload previews
    initFileUploadPreviews();
    
    // Initialize modals
    initModals();
    
    // Initialize responsive navigation
    initResponsiveNav();
    
    // Initialize counters
    initCounters();
    
    // Initialize tabs
    initTabs();
    
    // Initialize accordions
    initAccordions();
    
    // Initialize date pickers
    initDatePickers();
    
    // Initialize time pickers
    initTimePickers();
    
    // Initialize rich text editors
    initRichTextEditors();
    
    // Initialize drag and drop
    initDragAndDrop();
});

/**
 * Initialize tooltips
 */
function initTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Custom tooltips for elements with title attribute
    document.querySelectorAll('[title]').forEach(element => {
        element.addEventListener('mouseenter', showCustomTooltip);
        element.addEventListener('mouseleave', hideCustomTooltip);
    });
}

/**
 * Show custom tooltip
 */
function showCustomTooltip(event) {
    const element = event.target;
    const title = element.getAttribute('title');
    
    if (!title) return;
    
    const tooltip = document.createElement('div');
    tooltip.className = 'custom-tooltip';
    tooltip.textContent = title;
    tooltip.style.position = 'absolute';
    tooltip.style.background = 'rgba(0, 0, 0, 0.8)';
    tooltip.style.color = 'white';
    tooltip.style.padding = '8px 12px';
    tooltip.style.borderRadius = '4px';
    tooltip.style.fontSize = '0.85rem';
    tooltip.style.zIndex = '9999';
    tooltip.style.maxWidth = '200px';
    tooltip.style.wordWrap = 'break-word';
    tooltip.style.pointerEvents = 'none';
    
    const rect = element.getBoundingClientRect();
    tooltip.style.left = rect.left + (rect.width / 2) + 'px';
    tooltip.style.top = (rect.top - 10) + 'px';
    tooltip.style.transform = 'translateX(-50%) translateY(-100%)';
    
    document.body.appendChild(tooltip);
    element._tooltip = tooltip;
}

/**
 * Hide custom tooltip
 */
function hideCustomTooltip(event) {
    const element = event.target;
    if (element._tooltip) {
        element._tooltip.remove();
        delete element._tooltip;
    }
}

/**
 * Initialize popovers
 */
function initPopovers() {
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

/**
 * Initialize form validation
 */
function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
    
    // Real-time validation
    document.querySelectorAll('.validate-on-input').forEach(input => {
        input.addEventListener('input', function() {
            validateField(this);
        });
    });
}

/**
 * Validate individual field
 */
function validateField(field) {
    const isValid = field.checkValidity();
    const feedback = field.nextElementSibling;
    
    if (feedback && feedback.classList.contains('invalid-feedback')) {
        if (!isValid) {
            field.classList.add('is-invalid');
            field.classList.remove('is-valid');
            feedback.style.display = 'block';
        } else {
            field.classList.remove('is-invalid');
            field.classList.add('is-valid');
            feedback.style.display = 'none';
        }
    }
}

/**
 * Initialize auto-save for forms
 */
function initAutoSave() {
    document.querySelectorAll('.auto-save').forEach(form => {
        const formId = form.id || 'form_' + Math.random().toString(36).substr(2, 9);
        let saveTimeout;
        
        form.querySelectorAll('input, textarea, select').forEach(input => {
            input.addEventListener('input', function() {
                clearTimeout(saveTimeout);
                saveTimeout = setTimeout(() => {
                    saveFormData(form, formId);
                }, 1000);
            });
        });
        
        // Load saved data on page load
        loadFormData(form, formId);
    });
}

/**
 * Save form data to localStorage
 */
function saveFormData(form, formId) {
    const formData = {};
    
    form.querySelectorAll('input, textarea, select').forEach(input => {
        if (input.type !== 'password') {
            formData[input.name] = input.value;
        }
    });
    
    localStorage.setItem('form_auto_save_' + formId, JSON.stringify(formData));
    
    // Show save indicator
    showSaveIndicator();
}

/**
 * Load form data from localStorage
 */
function loadFormData(form, formId) {
    const savedData = localStorage.getItem('form_auto_save_' + formId);
    
    if (savedData) {
        const formData = JSON.parse(savedData);
        
        Object.keys(formData).forEach(key => {
            const input = form.querySelector(`[name="${key}"]`);
            if (input && input.type !== 'password') {
                input.value = formData[key];
            }
        });
        
        // Show restored indicator
        showToast('Form data restored from previous session', 'info');
    }
}

/**
 * Show save indicator
 */
function showSaveIndicator() {
    const indicator = document.createElement('div');
    indicator.className = 'save-indicator';
    indicator.innerHTML = '<i class="fas fa-check"></i> Saved';
    indicator.style.position = 'fixed';
    indicator.style.bottom = '20px';
    indicator.style.right = '20px';
    indicator.style.background = 'var(--success-color)';
    indicator.style.color = 'white';
    indicator.style.padding = '10px 15px';
    indicator.style.borderRadius = '4px';
    indicator.style.zIndex = '9999';
    indicator.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
    indicator.style.animation = 'fadeInOut 3s ease';
    
    document.body.appendChild(indicator);
    
    setTimeout(() => {
        indicator.remove();
    }, 3000);
}

/**
 * Initialize file upload previews
 */
function initFileUploadPreviews() {
    document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
        const previewId = input.getAttribute('data-preview');
        const preview = document.getElementById(previewId);
        
        if (preview) {
            input.addEventListener('change', function() {
                const files = this.files;
                preview.innerHTML = '';
                
                Array.from(files).forEach(file => {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        const previewItem = document.createElement('div');
                        previewItem.className = 'file-preview-item';
                        
                        if (file.type.startsWith('image/')) {
                            previewItem.innerHTML = `
                                <img src="${e.target.result}" alt="${file.name}">
                                <div class="file-info">
                                    <p>${file.name}</p>
                                    <small>${formatFileSize(file.size)}</small>
                                </div>
                                <button type="button" class="remove-file" onclick="removeFilePreview(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                            `;
                        } else {
                            const icon = getFileIcon(file.type);
                            previewItem.innerHTML = `
                                <div class="file-icon">
                                    <i class="${icon}"></i>
                                </div>
                                <div class="file-info">
                                    <p>${file.name}</p>
                                    <small>${formatFileSize(file.size)} • ${file.type}</small>
                                </div>
                                <button type="button" class="remove-file" onclick="removeFilePreview(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                            `;
                        }
                        
                        preview.appendChild(previewItem);
                    };
                    
                    reader.readAsDataURL(file);
                });
            });
        }
    });
}

/**
 * Get file icon based on type
 */
function getFileIcon(fileType) {
    if (fileType.includes('pdf')) return 'fas fa-file-pdf text-danger';
    if (fileType.includes('word')) return 'fas fa-file-word text-primary';
    if (fileType.includes('excel')) return 'fas fa-file-excel text-success';
    if (fileType.includes('image')) return 'fas fa-file-image text-info';
    return 'fas fa-file text-secondary';
}

/**
 * Format file size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Remove file preview
 */
function removeFilePreview(button) {
    const previewItem = button.closest('.file-preview-item');
    if (previewItem) {
        previewItem.remove();
    }
}

/**
 * Initialize modals
 */
function initModals() {
    // Open modal via data attributes
    document.querySelectorAll('[data-toggle="modal"]').forEach(button => {
        button.addEventListener('click', function() {
            const modalId = this.getAttribute('data-target');
            const modal = document.getElementById(modalId);
            
            if (modal) {
                modal.style.display = 'block';
                modal.classList.add('show');
                document.body.classList.add('modal-open');
            }
        });
    });
    
    // Close modal buttons
    document.querySelectorAll('[data-dismiss="modal"]').forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.style.display = 'none';
                modal.classList.remove('show');
                document.body.classList.remove('modal-open');
            }
        });
    });
    
    // Close modal when clicking outside
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
                this.classList.remove('show');
                document.body.classList.remove('modal-open');
            }
        });
    });
}

/**
 * Initialize responsive navigation
 */
function initResponsiveNav() {
    const hamburger = document.querySelector('.hamburger');
    const navLinks = document.querySelector('.nav-links');
    
    if (hamburger && navLinks) {
        hamburger.addEventListener('click', function() {
            navLinks.classList.toggle('show');
            hamburger.classList.toggle('active');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!hamburger.contains(e.target) && !navLinks.contains(e.target)) {
                navLinks.classList.remove('show');
                hamburger.classList.remove('active');
            }
        });
    }
}

/**
 * Initialize counters
 */
function initCounters() {
    document.querySelectorAll('.counter').forEach(counter => {
        const target = parseInt(counter.getAttribute('data-target'));
        const duration = parseInt(counter.getAttribute('data-duration')) || 2000;
        const increment = target / (duration / 16);
        let current = 0;
        
        const updateCounter = () => {
            current += increment;
            if (current < target) {
                counter.textContent = Math.floor(current);
                requestAnimationFrame(updateCounter);
            } else {
                counter.textContent = target;
            }
        };
        
        // Start counter when in viewport
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    updateCounter();
                    observer.unobserve(entry.target);
                }
            });
        });
        
        observer.observe(counter);
    });
}

/**
 * Initialize tabs
 */
function initTabs() {
    document.querySelectorAll('.nav-tabs .nav-link').forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all tabs and panes
            const parent = this.closest('.nav-tabs');
            parent.querySelectorAll('.nav-link').forEach(t => t.classList.remove('active'));
            parent.parentNode.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active', 'show'));
            
            // Add active class to clicked tab and corresponding pane
            this.classList.add('active');
            const paneId = this.getAttribute('href');
            const pane = document.querySelector(paneId);
            if (pane) {
                pane.classList.add('active', 'show');
            }
        });
    });
}

/**
 * Initialize accordions
 */
function initAccordions() {
    document.querySelectorAll('.accordion-header').forEach(header => {
        header.addEventListener('click', function() {
            const accordionItem = this.parentElement;
            const accordionBody = this.nextElementSibling;
            
            // Toggle active class
            accordionItem.classList.toggle('active');
            
            // Toggle body visibility
            if (accordionBody.style.maxHeight) {
                accordionBody.style.maxHeight = null;
            } else {
                accordionBody.style.maxHeight = accordionBody.scrollHeight + 'px';
            }
        });
    });
}

/**
 * Initialize date pickers
 */
function initDatePickers() {
    document.querySelectorAll('input[type="date"]').forEach(input => {
        // Add custom styling
        input.classList.add('date-picker');
        
        // Set min/max dates if specified
        const minDate = input.getAttribute('min');
        const maxDate = input.getAttribute('max');
        
        if (!minDate) {
            input.min = new Date().toISOString().split('T')[0];
        }
        
        if (!maxDate) {
            const nextYear = new Date();
            nextYear.setFullYear(nextYear.getFullYear() + 1);
            input.max = nextYear.toISOString().split('T')[0];
        }
    });
}

/**
 * Initialize time pickers
 */
function initTimePickers() {
    document.querySelectorAll('input[type="time"]').forEach(input => {
        // Add custom styling
        input.classList.add('time-picker');
        
        // Set default value to current time
        if (!input.value) {
            const now = new Date();
            const hours = now.getHours().toString().padStart(2, '0');
            const minutes = now.getMinutes().toString().padStart(2, '0');
            input.value = `${hours}:${minutes}`;
        }
    });
}

/**
 * Initialize rich text editors
 */
function initRichTextEditors() {
    document.querySelectorAll('.rich-text-editor').forEach(editor => {
        // Simple toolbar
        const toolbar = document.createElement('div');
        toolbar.className = 'editor-toolbar';
        toolbar.innerHTML = `
            <button type="button" data-command="bold"><i class="fas fa-bold"></i></button>
            <button type="button" data-command="italic"><i class="fas fa-italic"></i></button>
            <button type="button" data-command="underline"><i class="fas fa-underline"></i></button>
            <button type="button" data-command="insertUnorderedList"><i class="fas fa-list-ul"></i></button>
            <button type="button" data-command="insertOrderedList"><i class="fas fa-list-ol"></i></button>
            <button type="button" data-command="createLink"><i class="fas fa-link"></i></button>
        `;
        
        editor.parentNode.insertBefore(toolbar, editor);
        
        // Add toolbar functionality
        toolbar.querySelectorAll('button').forEach(button => {
            button.addEventListener('click', function() {
                const command = this.getAttribute('data-command');
                
                if (command === 'createLink') {
                    const url = prompt('Enter URL:');
                    if (url) {
                        document.execCommand(command, false, url);
                    }
                } else {
                    document.execCommand(command, false, null);
                }
                
                editor.focus();
            });
        });
        
        // Add placeholder
        if (!editor.hasAttribute('placeholder')) {
            editor.setAttribute('placeholder', 'Start typing...');
        }
    });
}

/**
 * Initialize drag and drop
 */
function initDragAndDrop() {
    const dropZones = document.querySelectorAll('.drop-zone');
    
    dropZones.forEach(zone => {
        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            zone.addEventListener(eventName, preventDefaults, false);
        });
        
        // Highlight drop zone
        ['dragenter', 'dragover'].forEach(eventName => {
            zone.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            zone.addEventListener(eventName, unhighlight, false);
        });
        
        // Handle drop
        zone.addEventListener('drop', handleDrop, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    function highlight() {
        this.classList.add('highlight');
    }
    
    function unhighlight() {
        this.classList.remove('highlight');
    }
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        // Handle files
        if (files.length) {
            const input = this.querySelector('input[type="file"]');
            if (input) {
                input.files = files;
                
                // Trigger change event
                const event = new Event('change', { bubbles: true });
                input.dispatchEvent(event);
            }
        }
    }
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info', duration = 3000) {
    // Remove existing toasts
    document.querySelectorAll('.toast').forEach(toast => {
        if (toast.timeout) clearTimeout(toast.timeout);
        toast.remove();
    });
    
    // Create toast
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-icon">
            <i class="fas ${getToastIcon(type)}"></i>
        </div>
        <div class="toast-message">${message}</div>
        <button class="toast-close">&times;</button>
    `;
    
    // Add styles
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.background = getToastColor(type);
    toast.style.color = 'white';
    toast.style.padding = '15px 20px';
    toast.style.borderRadius = '8px';
    toast.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
    toast.style.zIndex = '9999';
    toast.style.display = 'flex';
    toast.style.alignItems = 'center';
    toast.style.gap = '15px';
    toast.style.minWidth = '300px';
    toast.style.maxWidth = '400px';
    toast.style.animation = 'slideInRight 0.3s ease';
    
    // Close button
    const closeBtn = toast.querySelector('.toast-close');
    closeBtn.addEventListener('click', () => {
        toast.remove();
    });
    
    // Add to DOM
    document.body.appendChild(toast);
    
    // Auto remove
    toast.timeout = setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, duration);
    
    return toast;
}

/**
 * Get toast icon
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
 * Get toast color
 */
function getToastColor(type) {
    switch(type) {
        case 'success': return 'var(--success-color)';
        case 'error': return 'var(--danger-color)';
        case 'warning': return 'var(--warning-color)';
        default: return 'var(--secondary-color)';
    }
}

/**
 * Confirm dialog
 */
function confirmDialog(message, callback) {
    const dialog = document.createElement('div');
    dialog.className = 'confirm-dialog';
    dialog.innerHTML = `
        <div class="dialog-content">
            <div class="dialog-icon">
                <i class="fas fa-question-circle"></i>
            </div>
            <div class="dialog-message">${message}</div>
            <div class="dialog-buttons">
                <button class="btn btn-secondary btn-cancel">Cancel</button>
                <button class="btn btn-danger btn-confirm">Confirm</button>
            </div>
        </div>
    `;
    
    // Add styles
    dialog.style.position = 'fixed';
    dialog.style.top = '0';
    dialog.style.left = '0';
    dialog.style.width = '100%';
    dialog.style.height = '100%';
    dialog.style.background = 'rgba(0,0,0,0.5)';
    dialog.style.display = 'flex';
    dialog.style.alignItems = 'center';
    dialog.style.justifyContent = 'center';
    dialog.style.zIndex = '9999';
    
    // Dialog content styles
    const content = dialog.querySelector('.dialog-content');
    content.style.background = 'white';
    content.style.padding = '30px';
    content.style.borderRadius = '10px';
    content.style.maxWidth = '400px';
    content.style.textAlign = 'center';
    
    // Icon styles
    const icon = dialog.querySelector('.dialog-icon');
    icon.style.fontSize = '3rem';
    icon.style.color = 'var(--warning-color)';
    icon.style.marginBottom = '20px';
    
    // Message styles
    const messageEl = dialog.querySelector('.dialog-message');
    messageEl.style.marginBottom = '20px';
    messageEl.style.fontSize = '1.1rem';
    messageEl.style.color = 'var(--primary-color)';
    
    // Button styles
    const buttons = dialog.querySelector('.dialog-buttons');
    buttons.style.display = 'flex';
    buttons.style.gap = '10px';
    buttons.style.justifyContent = 'center';
    
    // Add to DOM
    document.body.appendChild(dialog);
    
    // Button events
    dialog.querySelector('.btn-cancel').addEventListener('click', () => {
        dialog.remove();
    });
    
    dialog.querySelector('.btn-confirm').addEventListener('click', () => {
        callback();
        dialog.remove();
    });
    
    // Close when clicking outside
    dialog.addEventListener('click', (e) => {
        if (e.target === dialog) {
            dialog.remove();
        }
    });
}

/**
 * Format date
 */
function formatDate(date, format = 'dd/mm/yyyy') {
    const d = new Date(date);
    const day = d.getDate().toString().padStart(2, '0');
    const month = (d.getMonth() + 1).toString().padStart(2, '0');
    const year = d.getFullYear();
    const hours = d.getHours().toString().padStart(2, '0');
    const minutes = d.getMinutes().toString().padStart(2, '0');
    
    switch(format) {
        case 'dd/mm/yyyy':
            return `${day}/${month}/${year}`;
        case 'mm/dd/yyyy':
            return `${month}/${day}/${year}`;
        case 'yyyy-mm-dd':
            return `${year}-${month}-${day}`;
        case 'dd/mm/yyyy hh:mm':
            return `${day}/${month}/${year} ${hours}:${minutes}`;
        default:
            return d.toLocaleDateString();
    }
}

/**
 * Copy to clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard!', 'success');
    }).catch(err => {
        showToast('Failed to copy: ' + err, 'error');
    });
}

/**
 * Generate UUID
 */
function generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c == 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

/**
 * Debounce function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Throttle function
 */
function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Export functions for use in other files
window.CAMS = {
    showToast,
    confirmDialog,
    formatDate,
    copyToClipboard,
    generateUUID,
    debounce,
    throttle,
    formatFileSize
};