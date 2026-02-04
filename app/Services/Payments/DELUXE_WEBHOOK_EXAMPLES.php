<?php

/**
 * Deluxe Webhook Implementation Examples
 * 
 * This file contains usage examples for the Deluxe payment webhook system.
 * Copy and adapt these examples to your implementation.
 */

// ============================================================================
// EXAMPLE 1: Generate Payment Link with Webhook Support
// ============================================================================

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Payments\DeluxePaymentLinkService;
use App\Services\DeluxePaymentService;

class PaymentLinkExampleController extends Controller
{
    /**
     * Generate a payment link that includes webhook URL for real-time updates
     */
    public function generatePaymentLink(Invoice $invoice)
    {
        try {
            $paymentService = new DeluxePaymentService();
            $paymentLinkService = new DeluxePaymentLinkService($paymentService);
            
            // Generate payment link
            $result = $paymentLinkService->generatePaymentLink(
                $invoice,
                $invoice->balance
            );
            
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate payment link',
                    'error' => $result['error'] ?? 'Unknown error'
                ], 400);
            }
            
            // Webhook is automatically configured in the payment link
            return response()->json([
                'success' => true,
                'payment_link' => $result['paymentLinkURL'],
                'payment_link_id' => $result['paymentLinkId'],
                'message' => 'Payment link generated successfully',
                'webhook_url' => $paymentLinkService->getWebhookUrl(),
                'webhook_configured' => $paymentLinkService->isWebhookConfigured(),
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating payment link',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

// ============================================================================
// EXAMPLE 2: Handle Webhook in Service (called by DeluxeWebhookController)
// ============================================================================

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\Payment;

class DeluxeWebhookHandlerExample
{
    /**
     * Process a payment settlement webhook
     * 
     * This is automatically called by the DeluxeWebhookService
     * when payment.settled event is received
     */
    public function handlePaymentSettlement(array $payload)
    {
        // Extract data from webhook payload
        $invoiceId = $this->extractInvoiceId($payload);
        $transactionId = $payload['transactionId'];
        $amount = (float)$payload['amount'];
        $currency = $payload['currency'] ?? 'USD';
        
        // Find invoice
        $invoice = Invoice::findOrFail($invoiceId);
        
        // Check if payment already exists
        $payment = Payment::where('transaction_reference', $transactionId)->first();
        
        if ($payment) {
            // Update existing payment
            $payment->update([
                'amount' => $amount,
                'status_id' => 4, // Completed
            ]);
        } else {
            // Create new payment
            $payment = Payment::create([
                'company_id' => $invoice->company_id,
                'client_id' => $invoice->client_id,
                'invoice_id' => $invoiceId,
                'amount' => $amount,
                'transaction_reference' => $transactionId,
                'status_id' => 4, // Completed
                'date' => now(),
            ]);
        }
        
        // Update invoice if payment covers balance
        if ($amount >= $invoice->balance) {
            $invoice->markPaid();
        }
        
        return ['success' => true, 'payment_id' => $payment->id];
    }
    
    private function extractInvoiceId(array $payload): int
    {
        // Check customData first
        if (!empty($payload['customData'])) {
            foreach ($payload['customData'] as $data) {
                if ($data['name'] === 'Invoice ID') {
                    return (int)$data['value'];
                }
            }
        }
        
        // Fall back to orderData
        return (int)($payload['orderData']['customerRefNumber'] ?? 0);
    }
}

// ============================================================================
// EXAMPLE 3: Testing the Webhook (Unit Test)
// ============================================================================

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Invoice;
use App\Services\Payments\DeluxeWebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DeluxeWebhookTest extends TestCase
{
    use RefreshDatabase;
    
    protected DeluxeWebhookService $webhookService;
    
    public function setUp(): void
    {
        parent::setUp();
        $this->webhookService = new DeluxeWebhookService();
    }
    
    /**
     * Test successful payment webhook
     */
    public function test_payment_settled_webhook()
    {
        $invoice = Invoice::factory()->create();
        
        $payload = [
            'eventType' => 'payment.settled',
            'paymentLinkId' => 'PL123',
            'transactionId' => 'TXN456',
            'amount' => $invoice->balance,
            'currency' => 'USD',
            'customData' => [
                ['name' => 'Invoice ID', 'value' => (string)$invoice->id]
            ]
        ];
        
        $result = $this->webhookService->processWebhookEvent($payload);
        
        $this->assertEquals('success', $result['status']);
        $this->assertTrue($result['success'] ?? false);
    }
    
    /**
     * Test webhook signature verification
     */
    public function test_webhook_signature_verification()
    {
        $payload = ['test' => 'data'];
        $signature = $this->webhookService->generateWebhookSignature($payload);
        
        // Signature should not be empty
        $this->assertNotEmpty($signature);
        
        // Should be HMAC-SHA256 format (64 hex characters)
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $signature);
    }
}

// ============================================================================
// EXAMPLE 4: Manual Webhook Testing (cURL commands)
// ============================================================================

/*
// Test webhook health check
curl -X GET https://yourdomain.com/api/v1/deluxe/webhook/ping

// Test payment settled webhook
curl -X POST https://yourdomain.com/api/v1/deluxe/webhook \
  -H "Content-Type: application/json" \
  -H "X-Deluxe-Signature: hmac-sha256=..." \
  -d '{
    "eventType": "payment.settled",
    "paymentLinkId": "PL123",
    "transactionId": "TXN456",
    "amount": 100.00,
    "currency": "USD",
    "customData": [
      {"name": "Invoice ID", "value": "12345"}
    ]
  }'

// Test payment declined webhook
curl -X POST https://yourdomain.com/api/v1/deluxe/webhook \
  -H "Content-Type: application/json" \
  -H "X-Deluxe-Signature: hmac-sha256=..." \
  -d '{
    "eventType": "payment.declined",
    "paymentLinkId": "PL123",
    "declineReason": "Insufficient funds",
    "customData": [
      {"name": "Invoice ID", "value": "12345"}
    ]
  }'
*/

// ============================================================================
// EXAMPLE 5: Integration with Invoice Controller
// ============================================================================

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Payments\DeluxePaymentLinkService;
use App\Services\DeluxePaymentService;

class InvoicePaymentControllerExample extends Controller
{
    /**
     * Send invoice with payment link to client
     */
    public function sendInvoiceWithPaymentLink(Invoice $invoice)
    {
        try {
            // Generate payment link
            $paymentService = new DeluxePaymentService();
            $linkService = new DeluxePaymentLinkService($paymentService);
            
            $paymentLinkResult = $linkService->generatePaymentLink(
                $invoice,
                $invoice->balance
            );
            
            if (!$paymentLinkResult['success']) {
                throw new \Exception('Failed to generate payment link');
            }
            
            // Store payment link reference in invoice or custom field
            $invoice->payment_link = $paymentLinkResult['paymentLinkURL'];
            $invoice->payment_link_id = $paymentLinkResult['paymentLinkId'];
            $invoice->save();
            
            // Send email to client with payment link
            // ... send email code ...
            
            return response()->json([
                'success' => true,
                'message' => 'Invoice sent with payment link',
                'payment_link' => $paymentLinkResult['paymentLinkURL']
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

// ============================================================================
// EXAMPLE 6: Environment Configuration
// ============================================================================

/*
// Add to .env file:

DELUXE_BASE_URL=https://sandbox.api.deluxe.com
DELUXE_CLIENT_ID=your_client_id
DELUXE_CLIENT_SECRET=your_client_secret
DELUXE_API_KEY=your_api_key
DELUXE_PARTNER_TOKEN=your_partner_token
DELUXE_WEBHOOK_SECRET=your_webhook_secret_key

// Add to config/services.php:

'deluxe' => [
    'base_url' => env('DELUXE_BASE_URL', 'https://sandbox.api.deluxe.com'),
    'client_id' => env('DELUXE_CLIENT_ID'),
    'client_secret' => env('DELUXE_CLIENT_SECRET'),
    'api_key' => env('DELUXE_API_KEY'),
    'partner_token' => env('DELUXE_PARTNER_TOKEN'),
    'webhook_secret' => env('DELUXE_WEBHOOK_SECRET'),
],
*/

// ============================================================================
// EXAMPLE 7: Handling Different Webhook Events
// ============================================================================

namespace App\Services\Payments;

class WebhookEventHandler
{
    /**
     * Handle different payment events
     */
    public function handleEvent(string $eventType, array $payload)
    {
        return match ($eventType) {
            'payment.initiated' => $this->handlePaymentInitiated($payload),
            'payment.authorized' => $this->handlePaymentAuthorized($payload),
            'payment.settled' => $this->handlePaymentSettled($payload),
            'payment.declined' => $this->handlePaymentDeclined($payload),
            'payment.cancelled' => $this->handlePaymentCancelled($payload),
            'payment.expired' => $this->handlePaymentExpired($payload),
            'refund.initiated' => $this->handleRefundInitiated($payload),
            'refund.completed' => $this->handleRefundCompleted($payload),
            default => $this->handleUnknown($eventType, $payload)
        };
    }
    
    private function handlePaymentInitiated($payload)
    {
        // Log payment attempt
        \Log::info('Payment initiated', $payload);
    }
    
    private function handlePaymentAuthorized($payload)
    {
        // Payment authorized but not settled yet
        // Update invoice status to "authorization pending"
    }
    
    private function handlePaymentSettled($payload)
    {
        // Payment complete - create payment record
        // Mark invoice as paid
    }
    
    private function handlePaymentDeclined($payload)
    {
        // Payment failed - log decline reason
        // Send notification to client
    }
    
    private function handlePaymentCancelled($payload)
    {
        // User cancelled payment
        // Keep invoice unpaid
    }
    
    private function handlePaymentExpired($payload)
    {
        // Payment link expired
        // Invoice still unpaid
    }
    
    private function handleRefundInitiated($payload)
    {
        // Refund in progress
        // Update payment status
    }
    
    private function handleRefundCompleted($payload)
    {
        // Refund complete
        // Create refund record
        // Update invoice status
    }
    
    private function handleUnknown($eventType, $payload)
    {
        \Log::warning("Unknown webhook event: $eventType", $payload);
    }
}

// ============================================================================
// EXAMPLE 8: Monitoring Webhook Performance
// ============================================================================

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MonitorDeluxeWebhooks extends Command
{
    protected $signature = 'deluxe:monitor-webhooks';
    protected $description = 'Monitor Deluxe webhook health and performance';
    
    public function handle()
    {
        $this->info('Monitoring Deluxe Webhooks...');
        
        // Check webhook endpoint health
        $pingUrl = route('deluxe.webhook.ping', [], true);
        $this->line("Webhook Health Check: $pingUrl");
        
        try {
            $response = \Http::get($pingUrl);
            if ($response->successful()) {
                $this->info('✓ Webhook endpoint is healthy');
            } else {
                $this->error('✗ Webhook endpoint returned error: ' . $response->status());
            }
        } catch (\Exception $e) {
            $this->error('✗ Failed to reach webhook endpoint: ' . $e->getMessage());
        }
        
        // Log recent webhook activity
        $this->info('Recent Webhook Activity:');
        $logs = \Log::channel('single')->getHandlers()[0];
        // Display recent logs
    }
}

?>
