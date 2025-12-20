// reservation.js
document.addEventListener('DOMContentLoaded', function() {
    initReservationPage();
});

function initReservationPage() {
    initReservationForm();
    initFormValidation();
    initDateRestrictions();
    initTimeSlots();
    initMenuTable();
    initPaymentButtons();
    initBankPaymentForm();
}

function initReservationForm() {
    const reservationForm = document.getElementById('reservationForm');
    const toast = document.getElementById('toast');

    if (reservationForm) {
        reservationForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            console.log('Form submission started...');
            
            // Validate form
            if (!validateForm()) {
                console.log('Form validation failed');
                return;
            }

            // rifresko totalin e menuse
            const menuTotalNumber = typeof window.calculateMenuTotal === 'function'
                ? window.calculateMenuTotal()
                : 0;

            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Po dërgohet...';
            submitBtn.disabled = true;

            try {
                // Get form data
                const formData = new FormData(this);

                const data = {
                    name: formData.get('name'),
                    email: formData.get('email'),
                    phone: formData.get('phone'),
                    guests: formData.get('guests'),
                    date: formData.get('date'),
                    time: formData.get('time'),
                    occasion: formData.get('occasion') || '',
                    preferences: formData.get('preferences') || '',
                    message: formData.get('message') || '',
                    menuSummary: formData.get('menuSummary') || '',
                    menuTotal: formData.get('menuTotal') || '',
                    paymentMethod: formData.get('paymentMethod') || ''
                };

                console.log('Sending data:', data);

                // Send to PHP
                const response = await fetch('php/reservation.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                });

                console.log('Response status:', response.status);
                console.log('Response ok:', response.ok);

                if (!response.ok) {
                    const errorText = await response.text();
                    console.error('Server response error:', errorText);
                    throw new Error(`HTTP error! status: ${response.status}. Response: ${errorText}`);
                }

                const result = await response.json();
                console.log('Server result:', result);

                if (result.success) {
                    showToast(result.message, 'success');
                    this.reset();
                    resetFormValidation();
                    // Reset date restrictions after successful submission
                    initDateRestrictions();

                    // reseto edhe menunë
                    if (typeof window.resetMenuTable === 'function') {
                        window.resetMenuTable();
                    }
                } else {
                    const errorMessage = result.errors ? result.errors.join('<br>') : 'Gabim në procesim';
                    showToast(errorMessage, 'error');
                    console.error('Server returned errors:', result.errors);
                }
                
            } catch (error) {
                console.error('Reservation error details:', error);
                
                let errorMessage = 'Gabim në dërgimin e të dhënave. Ju lutem provoni përsëri.';

                if (error.message.includes('Failed to fetch')) {
                    errorMessage = 'Problem me lidhjen e internetit. Kontrolloni lidhjen tuaj.';
                } else if (error.message.includes('HTTP error')) {
                    errorMessage = 'Problem me serverin. Ju lutem kontaktoni administratorin.';
                }
                
                showToast(errorMessage, 'error');
            } finally {
                // Restore button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }

    // Toast close functionality
    const toastClose = document.getElementById('toastClose');
    if (toastClose) {
        toastClose.addEventListener('click', function() {
            hideToast();
        });
    }
}

/* -------------------- VALIDIMI I FORMËS -------------------- */

function validateForm() {
    const form = document.getElementById('reservationForm');
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;

    // Reset all validation first
    resetFormValidation();

    requiredFields.forEach(field => {
        if (!validateField(field)) {
            isValid = false;
        }
    });

    // Validate email
    const email = document.getElementById('email');
    if (email && !isValidEmail(email.value)) {
        markFieldInvalid(email, 'Ju lutem shkruani një email valid');
        isValid = false;
    }

    // Validate phone
    const phone = document.getElementById('phone');
    if (phone && !isValidPhone(phone.value)) {
        markFieldInvalid(phone, 'Ju lutem shkruani një numër telefoni valid');
        isValid = false;
    }

    // Validate date range
    const dateInput = document.getElementById('date');
    if (dateInput && dateInput.value) {
        const selectedDate = new Date(dateInput.value);
        const today = new Date();
        const maxDate = new Date();
        maxDate.setMonth(today.getMonth() + 1);
        
        today.setHours(0, 0, 0, 0);
        maxDate.setHours(23, 59, 59, 999);
        
        if (selectedDate < today) {
            markFieldInvalid(dateInput, 'Data nuk mund të jetë në të kaluarën');
            isValid = false;
        } else if (selectedDate > maxDate) {
            markFieldInvalid(dateInput, 'Rezervimet mund të bëhen vetëm për 1 muaj në para');
            isValid = false;
        }
    }

    // Validate time range
    const timeInput = document.getElementById('time');
    if (timeInput && timeInput.value) {
        const selectedTime = timeInput.value;
        const timeParts = selectedTime.split(':');
        const hours = parseInt(timeParts[0]);
        
        if (hours < 11 || hours > 21) {
            markFieldInvalid(timeInput, 'Rezervimet mund të bëhen vetëm nga ora 11:00 deri në 21:00');
            isValid = false;
        }
    }

    return isValid;
}

function validateField(field) {
    const value = field.value.trim();
    
    if (field.hasAttribute('required') && value === '') {
        markFieldInvalid(field, 'Kjo fushë është e detyrueshme');
        return false;
    }

    switch (field.type) {
        case 'email':
            if (value !== '' && !isValidEmail(value)) {
                markFieldInvalid(field, 'Ju lutem shkruani një email valid');
                return false;
            }
            break;
        case 'tel':
            if (!isValidPhone(value)) {
                markFieldInvalid(field, 'Ju lutem shkruani një numër telefoni valid');
                return false;
            }
            break;
        case 'date':
            if (value) {
                const selectedDate = new Date(value);
                const today = new Date();
                const maxDate = new Date();
                maxDate.setMonth(today.getMonth() + 1);
                
                today.setHours(0, 0, 0, 0);
                maxDate.setHours(23, 59, 59, 999);
                
                if (selectedDate < today) {
                    markFieldInvalid(field, 'Data nuk mund të jetë në të kaluarën');
                    return false;
                } else if (selectedDate > maxDate) {
                    markFieldInvalid(field, 'Rezervimet mund të bëhen vetëm për 1 muaj në para');
                    return false;
                }
            }
            break;
        case 'time':
            if (value) {
                const timeParts = value.split(':');
                const hours = parseInt(timeParts[0]);
                
                if (hours < 11 || hours > 21) {
                    markFieldInvalid(field, 'Rezervimet mund të bëhen vetëm nga ora 11:00 deri në 21:00');
                    return false;
                }
            }
            break;
    }

    markFieldValid(field);
    return true;
}

function markFieldValid(field) {
    field.classList.remove('error');
    field.classList.add('success');
    clearFieldMessage(field);
}

function markFieldInvalid(field, message) {
    field.classList.remove('success');
    field.classList.add('error');
    showFieldMessage(field, message);
}

function clearFieldValidation(field) {
    field.classList.remove('error', 'success');
    clearFieldMessage(field);
}

function showFieldMessage(field, message) {
    clearFieldMessage(field);
    
    const errorElement = document.createElement('div');
    errorElement.className = 'field-error';
    errorElement.style.cssText = `
        color: #ff6b6b;
        font-size: 0.8rem;
        margin-top: 5px;
        animation: fadeInUp 0.3s ease;
    `;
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
    const form = document.getElementById('reservationForm');
    if (!form) return;
    const fields = form.querySelectorAll('.form-control');
    
    fields.forEach(field => {
        clearFieldValidation(field);
    });
}

function initFormValidation() {
    const formControls = document.querySelectorAll('.form-control');
    
    formControls.forEach(control => {
        control.addEventListener('blur', function() {
            validateField(this);
        });
        
        control.addEventListener('input', function() {
            // Clear validation on input
            if (this.classList.contains('error')) {
                clearFieldValidation(this);
            }
        });
        
        control.addEventListener('focus', function() {
            this.classList.remove('error', 'success');
            clearFieldMessage(this);
        });
    });
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function isValidPhone(phone) {
    const phoneRegex = /^[\+]?[0-9\s\-\(\)]{8,}$/;
    return phoneRegex.test(phone.replace(/[\s\-\(\)]/g, ''));
}

/* -------------------- TOAST -------------------- */

function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    if (toast) {
        const toastContent = toast.querySelector('.toast-message');
        const toastIcon = toast.querySelector('.toast-icon');
        
        if (type === 'success') {
            toastIcon.className = 'fas fa-check-circle toast-icon';
            toast.style.borderLeftColor = '#27ae60';
        } else {
            toastIcon.className = 'fas fa-exclamation-circle toast-icon';
            toast.style.borderLeftColor = '#ff6b6b';
        }
        
        toastContent.innerHTML = `<h4>${type === 'success' ? 'Sukses!' : 'Gabim!'}</h4><p>${message}</p>`;
        toast.classList.add('active');
        
        setTimeout(() => {
            hideToast();
        }, 5000);
    }
}

function hideToast() {
    const toast = document.getElementById('toast');
    if (toast) {
        toast.classList.remove('active');
    }
}

/* -------------------- DATA & KOHA -------------------- */

function initDateRestrictions() {
    const dateInput = document.getElementById('date');
    if (dateInput) {
        const today = new Date();
        const minDate = today.toISOString().split('T')[0];
        
        const maxDate = new Date();
        maxDate.setMonth(maxDate.getMonth() + 1);
        const maxDateStr = maxDate.toISOString().split('T')[0];
        
        dateInput.setAttribute('min', minDate);
        dateInput.setAttribute('max', maxDateStr);

        dateInput.addEventListener('input', function() {
            validateField(this);
        });
    }
}

function initTimeSlots() {
    const timeInput = document.getElementById('time');
    const dateInput = document.getElementById('date');

    if (timeInput && dateInput) {
        // Set time constraints (11:00 - 21:00)
        timeInput.setAttribute('min', '11:00');
        timeInput.setAttribute('max', '21:00');

        dateInput.addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const today = new Date();
            
            if (selectedDate.toDateString() === today.toDateString()) {
                const currentHour = today.getHours();
                const currentMinute = today.getMinutes();
                
                let minTime = '11:00';
                if (currentHour >= 11) {
                    // If current time is after 11 AM, set min time to current time + 1 hour
                    const minHour = currentHour + 1;
                    if (minHour <= 21) {
                        minTime = `${minHour.toString().padStart(2, '0')}:${currentMinute.toString().padStart(2, '0')}`;
                    }
                }
                
                timeInput.setAttribute('min', minTime);
            } else {
                timeInput.setAttribute('min', '11:00');
            }
            
            validateField(timeInput);
        });

        timeInput.addEventListener('input', function() {
            validateField(this);
        });
    }
}

/* -------------------- TABELA 2: MENUJA -------------------- */

function initMenuTable() {
    const rows = document.querySelectorAll('.menu-row');
    if (!rows.length) return;

    const totalSpan = document.getElementById('menuGrandTotal');
    const hiddenSummary = document.getElementById('menuSummary');
    const hiddenTotal = document.getElementById('menuTotal');

    function recalc() {
        let grandTotal = 0;
        const summaryParts = [];

        rows.forEach(row => {
            const checkbox = row.querySelector('.menu-select');
            const qtyInput = row.querySelector('.menu-qty');
            const lineTotalCell = row.querySelector('.menu-line-total');
            const price = parseFloat(row.dataset.price);

            if (checkbox && checkbox.checked) {
                const qty = parseInt(qtyInput.value) || 1;
                const lineTotal = price * qty;
                grandTotal += lineTotal;

                if (lineTotalCell) {
                    lineTotalCell.textContent = `€${lineTotal.toFixed(2)}`;
                }

                summaryParts.push(`${row.dataset.name} x${qty} = €${lineTotal.toFixed(2)}`);
            } else {
                if (lineTotalCell) {
                    lineTotalCell.textContent = '€0.00';
                }
            }
        });

        if (totalSpan) {
            totalSpan.textContent = `€${grandTotal.toFixed(2)}`;
            totalSpan.dataset.total = grandTotal.toString();
        }

        if (hiddenSummary) {
            hiddenSummary.value = summaryParts.join(' | ');
        }

        if (hiddenTotal) {
            hiddenTotal.value = grandTotal.toFixed(2);
        }

        return grandTotal;
    }

    rows.forEach(row => {
        const checkbox = row.querySelector('.menu-select');
        const qtyInput = row.querySelector('.menu-qty');

        if (checkbox) {
            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    qtyInput.disabled = false;
                    row.classList.add('selected');
                } else {
                    qtyInput.disabled = true;
                    row.classList.remove('selected');
                }
                recalc();
            });
        }

        if (qtyInput) {
            qtyInput.addEventListener('input', recalc);
        }
    });

    // ekspozo për përdorim nga jashtë
    window.calculateMenuTotal = recalc;

    // funksion për reset
    window.resetMenuTable = function() {
        rows.forEach(row => {
            const checkbox = row.querySelector('.menu-select');
            const qtyInput = row.querySelector('.menu-qty');
            const lineTotalCell = row.querySelector('.menu-line-total');

            if (checkbox) checkbox.checked = false;
            if (qtyInput) {
                qtyInput.value = 1;
                qtyInput.disabled = true;
            }
            if (lineTotalCell) lineTotalCell.textContent = '€0.00';
            row.classList.remove('selected');
        });

        if (totalSpan) {
            totalSpan.textContent = '€0.00';
            totalSpan.dataset.total = '0';
        }
        if (hiddenSummary) hiddenSummary.value = '';
        if (hiddenTotal) hiddenTotal.value = '';
    };

    // llogarit totali fillestar
    recalc();
}

/* -------------------- PAYMENT BUTTONS -------------------- */

function initPaymentButtons() {
    const buttons = document.querySelectorAll('.payment-btn');
    if (!buttons.length) return;

    const paymentMethodInput = document.getElementById('paymentMethod');

    buttons.forEach(button => {
        button.addEventListener('click', function() {
            const type = this.dataset.type || '';

            const total = typeof window.calculateMenuTotal === 'function'
                ? window.calculateMenuTotal()
                : 0;

            if (total === 0) {
                showToast('Ju lutem zgjidhni të paktën një produkt nga menyja!', 'error');
                return;
            }

            if (paymentMethodInput) {
                paymentMethodInput.value = type;
            }

            if (type === 'cash') {
                showToast(`Pagesa prej €${total.toFixed(2)} do të kryhet në restorant. Rezervimi do të dërgohet me këtë total.`, 'success');
            } else if (type === 'bank') {
                showToast(`Pagesa me bankë prej €${total.toFixed(2)} do të procesohet. Plotësoni rezervimin dhe dërgojeni.`, 'success');
            }
        });
    });
}

/* -------------------- PAGESA BANKARE -------------------- */

function initBankPaymentForm() {
    const bankPaymentForm = document.getElementById('bankPaymentForm');
    const bankPaymentContent = document.getElementById('bankPaymentFormContent');
    const cancelBtn = document.getElementById('cancelBankPayment');
    const amountInput = document.getElementById('amount');

    // Butoni "Paguaj me Bankë"
    const bankPaymentBtn = document.querySelector('.payment-btn[data-type="bank"]');
    if (bankPaymentBtn) {
        bankPaymentBtn.addEventListener('click', function() {
            const total = typeof window.calculateMenuTotal === 'function' 
                ? window.calculateMenuTotal() 
                : 0;

            if (total === 0) {
                showToast('Ju lutem zgjidhni të paktën një produkt nga menyja!', 'error');
                return;
            }

            // Shfaq formularin e pagesës bankare
            bankPaymentForm.style.display = 'block';
            
            // Vendos shumën në formular
            if (amountInput) {
                amountInput.value = `€${total.toFixed(2)}`;
            }

            // Scroll në formular
            bankPaymentForm.scrollIntoView({ behavior: 'smooth' });
        });
    }

    // Butoni "Anulo"
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            bankPaymentForm.style.display = 'none';
        });
    }

    // Form submission
    if (bankPaymentContent) {
        bankPaymentContent.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Merr të dhënat nga formularët
            const reservationData = getReservationFormData();
            const bankData = getBankPaymentFormData();
            const menuData = getMenuSelectionData();

            // Validimi i formularit të pagesës bankare
            if (!validateBankPaymentForm()) {
                return;
            }

            // Kombino të dhënat
            const completeData = {
                ...reservationData,
                ...bankData,
                ...menuData,
                paymentMethod: 'bank',
                paymentStatus: 'pending'
            };

            // Dërgo të dhënat (këtu do të integrohet me sistemin aktual të rezervimeve)
            submitCompleteReservation(completeData);
        });
    }
}

function getReservationFormData() {
    const form = document.getElementById('reservationForm');
    const formData = new FormData(form);
    const data = {};
    
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    return data;
}

function getBankPaymentFormData() {
    const form = document.getElementById('bankPaymentFormContent');
    const formData = new FormData(form);
    const data = {};
    
    for (let [key, value] of formData.entries()) {
        data[`bank_${key}`] = value;
    }
    
    return data;
}

function getMenuSelectionData() {
    const selectedItems = [];
    const rows = document.querySelectorAll('.menu-row');
    
    rows.forEach(row => {
        const checkbox = row.querySelector('.menu-select');
        if (checkbox && checkbox.checked) {
            selectedItems.push({
                id: row.dataset.id,
                name: row.dataset.name,
                price: row.dataset.price,
                quantity: row.querySelector('.menu-qty').value
            });
        }
    });
    
    return {
        menuItems: selectedItems,
        menuTotal: document.getElementById('menuGrandTotal').dataset.total || '0'
    };
}

function validateBankPaymentForm() {
    const requiredFields = [
        'bankName',
        'accountNumber', 
        'accountHolder',
        'paymentReference'
    ];
    
    let isValid = true;
    
    requiredFields.forEach(fieldName => {
        const field = document.getElementById(fieldName);
        if (field && !field.value.trim()) {
            markFieldInvalid(field, 'Kjo fushë është e detyrueshme');
            isValid = false;
        } else if (field) {
            markFieldValid(field);
        }
    });
    
    return isValid;
}

function submitCompleteReservation(data) {
    // Shfaq loading state
    const submitBtn = document.querySelector('#bankPaymentFormContent button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Po dërgohet...';
    submitBtn.disabled = true;

    // Merr të dhënat nga formularët
    const reservationData = getReservationFormData();
    const bankData = getBankPaymentFormData();
    const menuData = getMenuSelectionData();

    // Kombino të dhënat
    const completeData = {
        ...reservationData,
        ...bankData,
        ...menuData.menuItems,
        paymentMethod: 'bank',
        paymentStatus: 'pending'
    };

    // Dërgo të dhënat në server
    fetch('php/reservation.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(completeData)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showToast('Rezervimi dhe pagesa bankare u procesuan me sukses! Do t\'ju kontaktojmë për konfirmim.', 'success');
            
            // Fsheh formularin e pagesës bankare
            document.getElementById('bankPaymentForm').style.display = 'none';
            
            // Reset form
            document.getElementById('bankPaymentFormContent').reset();
        } else {
            showToast(result.errors ? result.errors.join('<br>') : 'Gabim në procesim', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Gabim në dërgimin e të dhënave. Ju lutem provoni përsëri.', 'error');
    })
    .finally(() => {
        // Restauro butonin
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

/* -------------------- REAL-TIME VALIDATION -------------------- */

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('reservationForm');
    if (form) {
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
        });
    }
});