// contact.js - Contact page specific functionality

document.addEventListener('DOMContentLoaded', function() {
    initContactForm();
    initFAQAccordion();
    setupFormValidation();
});

// Contact form functionality
function initContactForm() {
    const contactForm = document.getElementById('contactForm');
    const successMessage = document.getElementById('successMessage');
    
    if (contactForm) {
        contactForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            
            if (successMessage) {
                successMessage.style.display = 'none';
            }
            
           
            const isValid = validateContactForm();
            if (!isValid) {
                return;
            }

            // Get form data
            const formData = new FormData(this);
            const data = {
                name: formData.get('name'),
                email: formData.get('email'),
                phone: formData.get('phone') || '',
                subject: formData.get('subject'),
                message: formData.get('message')
            };
            
            // Show loading state
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Po dërgohet...';
            submitBtn.disabled = true;
            
            try {
                // Send to PHP
                const response = await fetch('php/contact.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showNotification(result.message, 'success');
                    contactForm.reset();
                    resetFormValidation();
                    
                    // Show success message
                    if (successMessage) {
                        successMessage.style.display = 'block';
                    }
                } else {
                    showNotification(result.errors.join(', '), 'error');
                }
                
            } catch (error) {
                console.error('Contact form error:', error);
                showNotification('Gabim në dërgimin e mesazhit. Ju lutem provoni përsëri.', 'error');
            } finally {
                // Reset button
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }
}

// Contact form validation
function validateContactForm() {
    const form = document.getElementById('contactForm');
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;

    requiredFields.forEach(field => {
        if (!validateField(field)) {
            isValid = false;
        }
    });

    const email = document.getElementById('email');
    if (email && !isValidEmail(email.value)) {
        markFieldInvalid(email, 'Ju lutem shkruani një email valid');
        isValid = false;
    }

    return isValid;
}

// FAQ Accordion
function initFAQAccordion() {
    const faqQuestions = document.querySelectorAll('.faq-question');
    
    faqQuestions.forEach(question => {
        question.addEventListener('click', function() {
            const faqItem = this.parentElement;
            const faqAnswer = this.nextElementSibling;
            const icon = this.querySelector('i');
            
            const isActive = faqItem.classList.contains('active');
            
            closeAllFAQItems();
            
            if (!isActive) {
                faqItem.classList.add('active');
                faqAnswer.style.maxHeight = faqAnswer.scrollHeight + 'px';
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
            }
        });
    });
    
    function closeAllFAQItems() {
        const allFaqItems = document.querySelectorAll('.faq-item');
        allFaqItems.forEach(item => {
            item.classList.remove('active');
            const answer = item.querySelector('.faq-answer');
            const icon = item.querySelector('.faq-question i');
            answer.style.maxHeight = '0';
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        });
    }
}

// Form validation setup
function setupFormValidation() {
    const formControls = document.querySelectorAll('.form-control');
    
    formControls.forEach(control => {
        control.addEventListener('blur', function() {
            validateField(this);
        });
        
        control.addEventListener('focus', function() {
            this.classList.remove('error', 'success');
            clearFieldMessage(this);
        });
    });
}

// Field validation
function validateField(field) {
    const value = field.value.trim();
    
    field.classList.remove('error', 'success');
    clearFieldMessage(field);
    
    if (field.hasAttribute('required') && !value) {
        markFieldInvalid(field, 'Kjo fushë është e detyrueshme');
        return false;
    }
    
    if (field.type === 'email' && value) {
        if (!isValidEmail(value)) {
            markFieldInvalid(field, 'Ju lutem shkruani një email valid');
            return false;
        }
    }
    
    if (field.type === 'tel' && value) {
        if (!isValidPhone(value)) {
            markFieldInvalid(field, 'Ju lutem shkruani një numër telefoni valid');
            return false;
        }
    }
    
    if (value) {
        markFieldValid(field);
    }
    
    return true;
}

// Utility functions
function markFieldValid(field) {
    field.classList.remove('error');
    field.classList.add('success');
}

function markFieldInvalid(field, message) {
    field.classList.remove('success');
    field.classList.add('error');
    showFieldMessage(field, message);
}

function showFieldMessage(field, message) {
    clearFieldMessage(field);
    
    const errorElement = document.createElement('div');
    errorElement.className = 'field-error';
    errorElement.textContent = message;
    
    field.parentNode.appendChild(errorElement);
}

function clearFieldMessage(field) {
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
}

function resetFormValidation() {
    const form = document.getElementById('contactForm');
    const fields = form.querySelectorAll('.form-control');
    
    fields.forEach(field => {
        field.classList.remove('error', 'success');
        clearFieldMessage(field);
    });
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function isValidPhone(phone) {
    const phoneRegex = /^[\+]?[0-9\s\-\(\)]{8,}$/;
    return phoneRegex.test(phone);
}

// Notification system
function showNotification(message, type = 'info') {
    // Remove existing notification
    const existingNotification = document.querySelector('.custom-notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    const notification = document.createElement('div');
    notification.className = `custom-notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${getNotificationIcon(type)}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Add styles if not already added
    if (!document.querySelector('#notification-styles')) {
        const styleSheet = document.createElement('style');
        styleSheet.id = 'notification-styles';
        styleSheet.textContent = `
            .custom-notification {
                position: fixed;
                top: 100px;
                right: 20px;
                background: white;
                padding: 15px 20px;
                border-radius: 10px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
                display: flex;
                align-items: center;
                gap: 15px;
                z-index: 3000;
                max-width: 400px;
                transform: translateX(400px);
                transition: transform 0.3s ease;
                border-left: 4px solid #c17a3e;
            }
            
            .custom-notification.success {
                border-left-color: #27ae60;
            }
            
            .custom-notification.error {
                border-left-color: #e74c3c;
            }
            
            .custom-notification.show {
                transform: translateX(0);
            }
            
            .notification-content {
                display: flex;
                align-items: center;
                gap: 10px;
                flex: 1;
            }
            
            .notification-content i {
                font-size: 1.2rem;
            }
            
            .notification-close {
                background: none;
                border: none;
                cursor: pointer;
                color: #666;
                padding: 5px;
                border-radius: 4px;
                transition: all 0.3s ease;
            }
            
            .notification-close:hover {
                background: rgba(0, 0, 0, 0.1);
            }
        `;
        document.head.appendChild(styleSheet);
    }
    
    document.body.appendChild(notification);
    
    // Show notification
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    // Close button event
    const closeBtn = notification.querySelector('.notification-close');
    closeBtn.addEventListener('click', () => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    });
    
    // Auto hide after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.classList.remove('show');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }
    }, 5000);
}

function getNotificationIcon(type) {
    switch (type) {
        case 'success':
            return 'check-circle';
        case 'error':
            return 'exclamation-circle';
        case 'warning':
            return 'exclamation-triangle';
        default:
            return 'info-circle';
    }
}