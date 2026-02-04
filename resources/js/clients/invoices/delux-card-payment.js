/**
 * Delux Card Payment Handler
 * Direct card payment processing for Delux payments page
 */

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('delux-card-form');
    const submitBtn = document.getElementById('submit-payment-btn');
    const paymentMessage = document.getElementById('payment-message');
    const paymentAlert = document.getElementById('payment-alert');
    const expiryDateInput = document.getElementById('expiry_date');
    const expiryMonthInput = document.getElementById('expiry_month');
    const expiryYearInput = document.getElementById('expiry_year');
    const cardNumberInput = document.getElementById('card_number');
    const cvvInput = document.getElementById('cvv');
    const cardTypeDisplay = document.getElementById('card-type');
    const cardIcon = document.getElementById('card-icon');

    if (!form) return;

    // ==================== CARD DETECTION ====================
    const cardTypes = {
        visa: {
            pattern: /^4[0-9]{12}(?:[0-9]{3})?$/,
            name: 'Visa',
            icon: '💳'
        },
        mastercard: {
            pattern: /^5[1-5][0-9]{14}$/,
            name: 'Mastercard',
            icon: '💳'
        },
        amex: {
            pattern: /^3[47][0-9]{13}$/,
            name: 'American Express',
            icon: '💳'
        },
        discover: {
            pattern: /^6(?:011|5[0-9]{2})[0-9]{12}$/,
            name: 'Discover',
            icon: '💳'
        }
    };

    function detectCardType(cardNumber) {
        const number = cardNumber.replace(/\s/g, '');
        for (const [type, config] of Object.entries(cardTypes)) {
            if (config.pattern.test(number)) {
                return { type, ...config };
            }
        }
        return null;
    }

    // Format card number with spaces
    if (cardNumberInput) {
        cardNumberInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s/g, '');
            let formattedValue = value.replace(/(\d{4})(?=\d)/g, '$1 ');
            e.target.value = formattedValue;

            // Detect card type
            const cardType = detectCardType(value);
            if (cardType) {
                cardTypeDisplay.textContent = cardType.name;
                cardTypeDisplay.style.color = '#10b981';
            } else if (value.length > 0) {
                cardTypeDisplay.textContent = 'Unknown card type';
                cardTypeDisplay.style.color = '#ef4444';
            } else {
                cardTypeDisplay.textContent = '';
            }
        });
    }

    // Format expiry date (MM/YY)
    if (expiryDateInput) {
        expiryDateInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');

            if (value.length >= 2) {
                value = value.slice(0, 2) + '/' + value.slice(2, 4);
            }

            e.target.value = value;

            // Extract month and year
            if (value.length === 5) {
                const [month, year] = value.split('/');
                expiryMonthInput.value = month;
                expiryYearInput.value = '20' + year;
            }
        });
    }

    // Format CVV (numbers only)
    if (cvvInput) {
        cvvInput.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
    }

    // Handle form submission
    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        // Validate form
        if (!form.checkValidity()) {
            showMessage('Please fill in all required fields', 'error');
            return;
        }

        // Validate expiry date format
        const expiryValue = expiryDateInput.value;
        if (!/^\d{2}\/\d{2}$/.test(expiryValue)) {
            showMessage('Please enter a valid expiry date (MM/YY)', 'error');
            return;
        }

        // Validate card number
        const cardNumber = cardNumberInput.value.replace(/\s/g, '');
        if (!validateCardNumber(cardNumber)) {
            showMessage('Invalid card number', 'error');
            return;
        }

        // Validate expiry month
        const month = parseInt(expiryMonthInput.value);
        if (month < 1 || month > 12) {
            showMessage('Invalid expiry month', 'error');
            return;
        }

        // Check if card is expired
        const now = new Date();
        const currentYear = now.getFullYear();
        const currentMonth = now.getMonth() + 1;
        const expiryYear = parseInt(expiryYearInput.value);

        if (expiryYear < currentYear || (expiryYear === currentYear && month < currentMonth)) {
            showMessage('Card has expired', 'error');
            return;
        }

        // Validate CVV
        if (cvvInput.value.length < 3) {
            showMessage('Invalid CVV', 'error');
            return;
        }

        // Disable submit button during processing
        submitBtn.disabled = true;
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="inline-flex items-center"><svg class="animate-spin -ml-1 mr-3 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Processing...</span>';

        try {
            const formData = new FormData(form);
            const data = {
                invoice_id: parseInt(formData.get('invoice_id')),
                amount: parseFloat(formData.get('amount')),
                cardholder_name: formData.get('cardholder_name'),
                card_number: cardNumber,
                expiry_month: formData.get('expiry_month'),
                expiry_year: formData.get('expiry_year'),
                cvv: formData.get('cvv'),
                email: formData.get('email'),
                address: formData.get('address'),
                city: formData.get('city'),
                state: formData.get('state'),
                zip: formData.get('zip'),
                _token: document.querySelector('input[name="_token"]').value,
            };

            // Send payment request
            const response = await fetch('/client/payments/delux/card', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': data._token,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(data),
            });

            const result = await response.json();

            if (!response.ok) {
                const errorMsg = result.message || result.error || 'Payment processing failed';
                showMessage(errorMsg, 'error');
                resetSubmitButton(originalText);
                return;
            }

            if (result.status === 'success') {
                showMessage('Payment processing! Redirecting...', 'success');

                // Redirect to success page after delay
                setTimeout(() => {
                    window.location.href = result.redirect_url || window.location.href;
                }, 2000);
            } else {
                showMessage(result.message || 'Payment failed', 'error');
                resetSubmitButton(originalText);
            }

        } catch (error) {
            console.error('Payment error:', error);
            showMessage('An error occurred. Please try again.', 'error');
            resetSubmitButton(originalText);
        }
    });

    // Helper Functions
    function showMessage(message, type) {
        paymentMessage.style.display = 'block';
        paymentAlert.textContent = message;
        paymentAlert.className = 'px-4 py-3 rounded flex items-start';

        if (type === 'error') {
            paymentAlert.classList.add('bg-red-50', 'text-red-800', 'border', 'border-red-200');
        } else if (type === 'success') {
            paymentAlert.classList.add('bg-green-50', 'text-green-800', 'border', 'border-green-200');
        }

        // Auto-hide message after 5 seconds
        setTimeout(() => {
            paymentMessage.style.display = 'none';
        }, 5000);
    }

    function resetSubmitButton(originalText) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }

    // Luhn algorithm for card validation
    function validateCardNumber(cardNumber) {
        let sum = 0;
        let isEven = false;

        for (let i = cardNumber.length - 1; i >= 0; i--) {
            let digit = parseInt(cardNumber.charAt(i), 10);

            if (isEven) {
                digit *= 2;
                if (digit > 9) {
                    digit -= 9;
                }
            }

            sum += digit;
            isEven = !isEven;
        }

        return (sum % 10) === 0 && cardNumber.length >= 13 && cardNumber.length <= 19;
    }

    // Expose validation function globally
    window.validateCardNumber = validateCardNumber;
});
