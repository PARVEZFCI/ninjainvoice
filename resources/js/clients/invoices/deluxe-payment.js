/**
 * Deluxe Payment Handler for Invoice Ninja Client Portal
 * Supports both payment link generation and direct card payment
 */

// Tab switching function - exposed globally for onclick handlers
window.showPaymentMethod = function(methodId) {
    // Hide all payment method sections
    document.querySelectorAll('.payment-method-section').forEach(el => {
        el.classList.add('hidden');
    });

    // Remove active state from all tabs
    document.querySelectorAll('[role="tablist"] button').forEach(btn => {
        btn.classList.remove('border-primary', 'text-primary');
        btn.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');
    });

    // Show selected payment method
    const selectedMethod = document.getElementById(methodId);
    if (selectedMethod) {
        selectedMethod.classList.remove('hidden');
    }

    // Mark active tab
    const tabId = methodId === 'payment-link' ? 'tab-link' : 'tab-form';
    const activeTab = document.getElementById(tabId);
    if (activeTab) {
        activeTab.classList.add('border-primary', 'text-primary');
        activeTab.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');
    }
};

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('deluxe-payment-form');
    const paymentBtnRequired = document.getElementById('deluxe-payment-btn-required');
    const submitBtn = document.getElementById('deluxe-submit-btn');
    const paymentBtn = document.getElementById('deluxe-payment-btn');
    const paymentMessage = document.getElementById('payment-message');
    const paymentAlert = document.getElementById('payment-alert');
    const expiryDateInput = document.getElementById('expiry_date');
    const expiryMonthInput = document.getElementById('expiry_month');
    const expiryYearInput = document.getElementById('expiry_year');
    const cardNumberInput = document.getElementById('card_number');

    // ==================== PAYMENT LINK METHOD ====================
    const handlePaymentBtnClick = async function(e) {
        e.preventDefault();

        const btn = this;
        const invoiceId = btn.getAttribute('data-invoice-id');
        const amount = parseFloat(btn.getAttribute('data-amount'));

        // Validate data
        if (!invoiceId || !amount || amount <= 0) {
            showMessage('Invalid invoice or amount data', 'error');
            return;
        }

        // Disable button and show loading state
        btn.disabled = true;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span class="inline-flex items-center"><svg class="animate-spin -ml-1 mr-3 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Generating payment link...</span>';

        try {
            // Get CSRF token from the page
            const csrfToken = document.querySelector('input[name="_token"]')?.value ||
                            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            // Call backend to generate payment link
            const response = await fetch('/client/payments/deluxe/generate-link', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        invoice_id: invoiceId,
                        amount: amount,
                    }),
                });

                const result = await response.json();

                if (!response.ok) {
                    const errorMsg = result.message || result.error || 'Failed to generate payment link';
                    showMessage(errorMsg, 'error');
                    resetPaymentButton(btn, originalText);
                    return;
                }

                if (result.success && result.paymentLinkURL) {
                    showMessage('Payment link generated! Opening in a new tab...', 'success');

                    // Open payment link in a new tab
                    window.open(result.paymentLinkURL, '_blank');
                    resetPaymentButton(btn, originalText);
                } else {
                    showMessage(result.message || 'Failed to generate payment link', 'error');
                    resetPaymentButton(btn, originalText);
                }

            } catch (error) {
                console.error('Payment link generation error:', error);
                showMessage('An error occurred. Please try again.', 'error');
                resetPaymentButton(btn, originalText);
            }
    };

    // Attach listener to both payment buttons
    if (paymentBtn) {
        paymentBtn.addEventListener('click', handlePaymentBtnClick);
    }

    if (paymentBtnRequired) {
        paymentBtnRequired.addEventListener('click', handlePaymentBtnClick);
    }

    // ==================== CARD FORM METHOD ====================
    if (!form) return;

    // Format card number with spaces
    if (cardNumberInput) {
        cardNumberInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s/g, '');
            let formattedValue = value.replace(/(\d{4})(?=\d)/g, '$1 ');
            e.target.value = formattedValue;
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
    const cvvInput = document.getElementById('cvv');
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

        // Disable submit button during processing
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="inline-flex items-center"><svg class="animate-spin -ml-1 mr-3 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Processing...</span>';

        try {
            const formData = new FormData(form);
            const data = {
                invoice_id: parseInt(formData.get('invoice_id')),
                amount: parseFloat(formData.get('amount')),
                card_number: formData.get('card_number').replace(/\s/g, ''),
                expiry_month: formData.get('expiry_month'),
                expiry_year: formData.get('expiry_year'),
                cvv: formData.get('cvv'),
                _token: document.querySelector('input[name="_token"]').value,
            };

            // Validate card number (basic Luhn check)
            if (!validateCardNumber(data.card_number)) {
                showMessage('Invalid card number', 'error');
                resetFormButton();
                return;
            }

            // Validate expiry month
            if (data.expiry_month < 1 || data.expiry_month > 12) {
                showMessage('Invalid expiry month', 'error');
                resetFormButton();
                return;
            }

            // Check if card is expired
            const now = new Date();
            const currentYear = now.getFullYear();
            const currentMonth = now.getMonth() + 1;

            if (parseInt(data.expiry_year) < currentYear ||
                (parseInt(data.expiry_year) === currentYear && parseInt(data.expiry_month) < currentMonth)) {
                showMessage('Card has expired', 'error');
                resetFormButton();
                return;
            }

            // Send payment request
            const response = await fetch('/client/payments/deluxe', {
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
                resetFormButton();
                return;
            }

            if (result.status === 'success' && result.data) {
                // Deluxe API response received
                const deluxeResponse = result.data;

                // Check if payment was approved (responseCode 0 = success)
                if (deluxeResponse.responseCode === 0 && deluxeResponse.paymentId) {
                    showMessage('Payment approved! Processing invoice...', 'success');

                    // Now send to backend to mark invoice as paid
                    const invoiceId = parseInt(formData.get('invoice_id'));
                    const amount = parseFloat(formData.get('amount'));

                    processPaymentSuccess({
                        invoice_id: invoiceId,
                        transaction_id: deluxeResponse.paymentId,
                        amount: amount,
                        response_code: deluxeResponse.responseCode,
                        _token: data._token,
                    });
                } else {
                    showMessage('Payment was declined by Deluxe', 'error');
                    resetFormButton();
                }
            } else if (result.status === 'success') {
                showMessage('Payment processed successfully! Redirecting...', 'success');

                // Store transaction ID in sessionStorage for callback verification
                if (result.transaction_id) {
                    sessionStorage.setItem('payment_transaction_id', result.transaction_id);
                }

                // Redirect after short delay
                setTimeout(() => {
                    console.log('Redirecting after payment...'+ result);
                    // If Deluxe returns a payment URL, redirect there
                    if (result.data && result.data.paymentUrl) {
                        // Add transaction ID to callback URL if available
                        const delimiter = result.data.paymentUrl.includes('?') ? '&' : '?';
                        const url = result.transaction_id
                            ? result.data.paymentUrl + delimiter + 'transaction_id=' + result.transaction_id
                            : result.data.paymentUrl;
                        window.location.href = url;
                    } else {
                        // Otherwise redirect to payment confirmation
                        // window.location.href = '/thank-you';
                    }
                }, 1500);
            } else {
                const errorMsg = result.message || result.error || 'Payment failed. Please try again.';
                showMessage(errorMsg, 'error');
                resetFormButton();
            }

        } catch (error) {
            console.error('Payment error:', error);
            showMessage('An error occurred. Please try again.', 'error');
            resetFormButton();
        }
    });

    function showMessage(message, type) {
        if (paymentMessage && paymentAlert) {
            paymentMessage.style.display = 'block';
            paymentAlert.className = type === 'success'
                ? 'bg-green-50 border border-green-200 text-green-800'
                : 'bg-red-50 border border-red-200 text-red-800';
            paymentAlert.textContent = message;
            paymentAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function resetFormButton() {
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Pay Now';
    }

    function resetPaymentButton(btn, originalText) {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    /**
     * Send successful payment to backend to mark invoice as paid
     */
    async function processPaymentSuccess(paymentData) {
        try {
            const response = await fetch('/client/payments/deluxe/success', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': paymentData._token,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    invoice_id: paymentData.invoice_id,
                    transaction_id: paymentData.transaction_id,
                    amount: paymentData.amount,
                    response_code: paymentData.response_code,
                }),
            });

            const result = await response.json();

            if (response.ok && result.status === 'success') {
                showMessage('Invoice marked as paid successfully! Redirecting...', 'success');

                setTimeout(() => {
                    window.location.href = '/thank-you';
                }, 1500);
            } else {
                showMessage(result.message || 'Failed to process payment', 'error');
                resetFormButton();
            }
        } catch (error) {
            console.error('Payment success processing error:', error);
            showMessage('Error processing payment. Please contact support.', 'error');
            resetFormButton();
        }
    }

    // Basic Luhn algorithm for card validation
    function validateCardNumber(cardNumber) {
        let sum = 0;
        let isEven = false;

        for (let i = cardNumber.length - 1; i >= 0; i--) {
            let digit = parseInt(cardNumber[i], 10);

            if (isEven) {
                digit *= 2;
                if (digit > 9) {
                    digit -= 9;
                }
            }

            sum += digit;
            isEven = !isEven;
        }

        return sum % 10 === 0;
    }
});
