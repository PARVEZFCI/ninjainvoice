# Deluxe Subscription Payment Integration

## Overview
This feature adds Deluxe API subscription payment support to the recurring invoice show page in the client portal.

## Files Modified/Created

### Views
- **resources/views/portal/ninja2020/recurring_invoices/show.blade.php**
  - Added subscription payment card with comprehensive form
  - Includes Alpine.js component for form handling and API submission
  - Form fields: Card details, billing address, subscription settings

### Controllers
- **app/Http/Controllers/ClientPortal/RecurringInvoiceController.php**
  - Added `subscriptionPayment()` method
  - Handles POST requests to Deluxe API endpoint
  - Returns JSON responses with success/error states
  - Includes logging for transactions

### Requests
- **app/Http/Requests/ClientPortal/RecurringInvoices/SubscriptionPaymentRequest.php** (NEW)
  - Validates all payment form fields
  - Ensures card number, expiry, CVV format
  - Validates billing address completeness
  - Checks subscription frequency values

### Routes
- **routes/client.php**
  - Added: `POST /client/recurring_invoices/{recurring_invoice}/subscription_payment`
  - Route name: `client.recurring_invoice.subscription_payment`

## API Integration

### Endpoint
```
POST https://api.deluxe.com/dpp/v1/subscriptions
```

### Payload Structure
The form automatically generates the required Deluxe API payload with:
- Payment type (Sale)
- Amount from recurring invoice
- Card information (number, expiry, CVV)
- Billing address (complete contact info)
- Subscription details (start date, frequency, active status)
- Merchant category and device ID
- Order data with auto-generated order IDs

### Supported Frequencies
- Monthly
- Quarterly
- Annually

## Usage

### Client Portal
1. Navigate to: `/client/recurring_invoices/{invoice_hash_id}`
2. Locate "Subscription Payment" card
3. Fill in:
   - Card details (number, expiry, CVV)
   - Billing address (name, address, city, state, postal, country, email, phone)
   - Subscription start date and frequency
4. Click "Submit Subscription Payment"
5. View success/error message inline

### Response Handling
- **Success**: Green message, form resets after 2 seconds
- **Error**: Red message with error details
- **Loading**: Button shows "Processing..." and is disabled

## Security Features
- CSRF token validation on all POST requests
- Form validation before submission
- Authorization check (client must own the recurring invoice)
- Card data not stored in database (sent directly to Deluxe)
- Request validation class ensures data integrity

## Logging
All transactions are logged:
- **Success**: Info level with response data
- **Failure**: Error level with status and response body
- **Exceptions**: Error level with stack trace

Log location: `storage/logs/laravel.log`

## Testing

### Test Card Numbers
Use Deluxe sandbox/test card numbers (check their documentation):
- Success: `4111111111111110`
- Other test scenarios as per Deluxe docs

### Test Flow
```bash
# Navigate to recurring invoice
/client/recurring_invoices/{hash_id}

# Verify form is present
# Fill test data
# Submit and check browser console for AJAX response
# Check logs: tail -f storage/logs/laravel.log
```

## Configuration

### API Endpoint
Currently hardcoded to: `https://api.deluxe.com/dpp/v1/subscriptions`

To customize:
1. Add to `.env`:
   ```
   DELUXE_API_URL=https://api.deluxe.com/dpp/v1
   ```
2. Update controller:
   ```php
   $url = config('services.deluxe.api_url') . '/subscriptions';
   ```

### API Authentication
If Deluxe requires authentication headers:
```php
$response = \Http::withHeaders([
    'Content-Type' => 'application/json',
    'Authorization' => 'Bearer ' . config('services.deluxe.api_key'),
])->post($url, $payload);
```

## Error Handling
- Network errors: Caught and returned as 500 with message
- Validation errors: Returned as 422 with field-specific messages
- API errors: Proxied from Deluxe with original status code
- Client-side: Displayed in form with color-coded messages

## Future Enhancements
- [ ] Save payment method tokens for future use
- [ ] Add shipping address form (separate from billing)
- [ ] Include Level 2/3 data for commercial cards
- [ ] Support product line items from invoice
- [ ] Add customer data fields (odometer, license, etc.)
- [ ] Implement alternate fee handling
- [ ] Store transaction IDs in database
- [ ] Add payment history view
- [ ] Email confirmation on successful payment
