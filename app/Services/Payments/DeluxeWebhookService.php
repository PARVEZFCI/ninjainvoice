<?php

/**
 * Invoice Ninja (https://invoiceninja.com).
 *
 * @link https://github.com/invoiceninja/invoiceninja source repository
 *
 * @copyright Copyright (c) 2025. Invoice Ninja LLC (https://invoiceninja.com)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ClientGatewayToken;
use App\Models\CompanyGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeluxeWebhookService
{
    /**
     * Process webhook event based on event type
     *
     * @param array $payload
     * @return array
     */
    public function processWebhookEvent(array $payload): array
    {
        // Check for EventType (from Deluxe Transaction webhook) or eventType (from custom webhooks)
        $eventType = $payload['EventType'] ?? $payload['eventType'] ?? null;

        Log::info('Processing Deluxe webhook event', [
            'event_type' => $eventType,
            'payload' => $payload,
        ]);

        return match ($eventType) {
            'Transaction' => $this->handleTransaction($payload),
            'payment.settled' => $this->handlePaymentSettled($payload),
            'payment.declined' => $this->handlePaymentDeclined($payload),
            'payment.cancelled' => $this->handlePaymentCancelled($payload),
            'refund.completed' => $this->handleRefundCompleted($payload),
            default => $this->handleUnknownEvent($payload),
        };
    }

    /**
     * Handle payment initiated event
     *
     * @param array $payload
     * @return array
     */
    protected function handlePaymentInitiated(array $payload): array
    {
        Log::info('Payment initiated', [
            'payment_link_id' => $payload['paymentLinkId'] ?? null,
            'amount' => $payload['amount'] ?? null,
        ]);

        return [
            'status' => 'processed',
            'message' => 'Payment initiation recorded',
        ];
    }

    /**
     * Handle payment authorized event
     *
     * @param array $payload
     * @return array
     */
    protected function handlePaymentAuthorized(array $payload): array
    {
        Log::info('Payment authorized', [
            'payment_link_id' => $payload['paymentLinkId'] ?? null,
            'transaction_id' => $payload['transactionId'] ?? null,
            'amount' => $payload['amount'] ?? null,
        ]);

        return [
            'status' => 'processed',
            'message' => 'Payment authorization recorded',
        ];
    }

    /**
     * Handle Deluxe Transaction webhook event
     *
     * @param array $payload
     * @return array
     */
    protected function handleTransaction(array $payload): array
    {
        try {
            DB::beginTransaction();

            $status = $payload['Status'] ?? null;
            $transactionId = $payload['TransactionId'] ?? null;
            $amount = (float)($payload['TransactionAmount'] ?? 0);
            $invoiceNumber = $payload['InvoiceNumber'] ?? null;
            $currency = $payload['Currency'] ?? 'USD';

            Log::info('Processing Deluxe Transaction', [
                'status' => $status,
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'invoice_number' => $invoiceNumber,
            ]);

            // Only process approved transactions
            if ($status !== 'APPROVED') {
                Log::warning('Transaction not approved, skipping payment processing', [
                    'transaction_id' => $transactionId,
                    'status' => $status,
                ]);
                DB::rollBack();
                return [
                    'status' => 'warning',
                    'message' => 'Transaction not approved',
                ];
            }

            if (!$transactionId || !$invoiceNumber || $amount <= 0) {
                Log::warning('Transaction missing required fields', [
                    'transaction_id' => $transactionId,
                    'invoice_number' => $invoiceNumber,
                    'amount' => $amount,
                ]);
                DB::rollBack();
                return [
                    'status' => 'warning',
                    'message' => 'Missing required transaction fields',
                ];
            }

            // Find invoice by invoice number
            $invoice = Invoice::where('number', $invoiceNumber)->first();

            if (!$invoice) {
                Log::warning('Transaction received for non-existent invoice', [
                    'invoice_number' => $invoiceNumber,
                    'transaction_id' => $transactionId,
                ]);
                DB::rollBack();
                return [
                    'status' => 'warning',
                    'message' => 'Invoice not found',
                ];
            }

            // Check if payment already exists
            $payment = Payment::where('transaction_reference', $transactionId)->first();

            if ($payment) {
                // Update existing payment
                $payment->update([
                    'amount' => $amount,
                    'status_id' => Payment::STATUS_COMPLETED,
                    'date' => now()->format('Y-m-d'),
                ]);

                Log::info('Payment updated from Deluxe transaction webhook', [
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'transaction_id' => $transactionId,
                ]);
            } else {
                // Create new payment record using proper Invoice Ninja method
                $payment = new Payment();
                $payment->company_id = $invoice->company_id;
                $payment->client_id = $invoice->client_id;
                $payment->user_id = $invoice->user_id;
                $payment->amount = $amount;
                $payment->applied = $amount;
                $payment->transaction_reference = $transactionId;
                $payment->status_id = Payment::STATUS_COMPLETED;
                $payment->date = now()->format('Y-m-d');
                $payment->number = $this->getNextPaymentNumber($invoice);

                // Determine payment type based on PaymentType
                $paymentType = $payload['PaymentType'] ?? null;
                if ($paymentType === 'ACH') {
                    $payment->payment_type_id = 4; // ACH
                } else {
                    $payment->payment_type_id = 1; // Credit Card
                }

                // Save payment
                $payment->save();

                Log::info('Payment record created from Deluxe transaction webhook', [
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'transaction_id' => $transactionId,
                ]);

                // Attach invoice to payment
                $payment->invoices()->attach($invoice->id, [
                    'amount' => $amount,
                ]);

                Log::info('Invoice attached to payment', [
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                ]);
            }

            // Handle recurring payment data - detect and save vault/token information
            $this->handleRecurringPaymentData($payload, $invoice, $payment);

            // Mark invoice as paid if payment amount meets or exceeds balance
            if ($amount >= $invoice->balance) {
                $invoice->status_id = Invoice::STATUS_PAID;
                $invoice->paid_to_date = ($invoice->paid_to_date ?? 0) + $amount;
                $invoice->save();

                Log::info('Invoice marked as paid from Deluxe transaction', [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoiceNumber,
                    'amount' => $amount,
                    'status_id' => $invoice->status_id,
                    'paid_to_date' => $invoice->paid_to_date,
                ]);
            }

            DB::commit();

            Log::info('Deluxe transaction successfully processed', [
                'transaction_id' => $transactionId,
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'status' => 'success',
            ]);

            return [
                'status' => 'success',
                'message' => 'Transaction processed and payment recorded successfully',
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'transaction_id' => $transactionId,
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error processing Deluxe transaction webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payload' => $payload,
            ]);

            return [
                'status' => 'error',
                'message' => 'Failed to process transaction',
                'error' => $e->getMessage(),
            ];
        }
    }


    /**
     * Handle payment settled event - Create/Update Payment record
     *
     * @param array $payload
     * @return array
     */
    protected function handlePaymentSettled(array $payload): array
    {
        try {
            $invoiceId = $this->extractInvoiceId($payload);
            $transactionId = $payload['transactionId'] ?? null;
            $amount = (float)($payload['amount'] ?? 0);
            $currency = $payload['currency'] ?? 'USD';

            if (!$invoiceId || !$transactionId) {
                Log::warning('Payment settled but missing invoice or transaction ID', [
                    'payload' => $payload,
                ]);
                return [
                    'status' => 'warning',
                    'message' => 'Missing invoice or transaction ID',
                ];
            }

            // Find the invoice
            $invoice = Invoice::find($invoiceId);
            if (!$invoice) {
                Log::warning('Payment settled for non-existent invoice', [
                    'invoice_id' => $invoiceId,
                ]);
                return [
                    'status' => 'warning',
                    'message' => 'Invoice not found',
                ];
            }

            // Check if payment already exists
            $payment = Payment::where('transaction_reference', $transactionId)->first();

            if ($payment) {
                // Update existing payment
                $payment->update([
                    'amount' => $amount,
                    'status_id' => 4, // 4 = Completed
                    'date' => now(),
                ]);

                Log::info('Payment updated from webhook', [
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoiceId,
                    'amount' => $amount,
                ]);
            } else {
                // Create new payment
                $payment = Payment::create([
                    'company_id' => $invoice->company_id,
                    'client_id' => $invoice->client_id,
                    'invoice_id' => $invoiceId,
                    'amount' => $amount,
                    'currency_id' => $invoice->client->settings->currency_id ?? 1,
                    'transaction_reference' => $transactionId,
                    'gateway_type_id' => 3, // Adjust as per your gateway type IDs
                    'payment_type_id' => 1, // Credit Card
                    'status_id' => 4, // Completed
                    'date' => now(),
                    'user_id' => $invoice->user_id,
                ]);

                Log::info('Payment created from webhook', [
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoiceId,
                    'amount' => $amount,
                ]);
            }

            // Mark invoice as paid if amount matches
            if ($amount >= $invoice->balance) {
                $invoice->update([
                    'status_id' => 5, // Paid status
                    'paid_to_date' => $invoice->paid_to_date + $amount,
                ]);

                Log::info('Invoice marked as paid', [
                    'invoice_id' => $invoiceId,
                ]);
            }

            return [
                'status' => 'success',
                'message' => 'Payment settled and recorded successfully',
                'payment_id' => $payment->id,
                'invoice_id' => $invoiceId,
            ];

        } catch (\Exception $e) {
            Log::error('Error processing payment settled webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payload' => $payload,
            ]);

            return [
                'status' => 'error',
                'message' => 'Failed to process payment settlement',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle payment declined event
     *
     * @param array $payload
     * @return array
     */
    protected function handlePaymentDeclined(array $payload): array
    {
        Log::warning('Payment declined', [
            'payment_link_id' => $payload['paymentLinkId'] ?? null,
            'transaction_id' => $payload['transactionId'] ?? null,
            'decline_reason' => $payload['declineReason'] ?? null,
        ]);

        $invoiceId = $this->extractInvoiceId($payload);
        if ($invoiceId) {
            Log::warning('Payment declined for invoice', [
                'invoice_id' => $invoiceId,
                'reason' => $payload['declineReason'] ?? 'Unknown',
            ]);
        }

        return [
            'status' => 'processed',
            'message' => 'Payment decline recorded',
        ];
    }

    /**
     * Handle payment cancelled event
     *
     * @param array $payload
     * @return array
     */
    protected function handlePaymentCancelled(array $payload): array
    {
        Log::info('Payment cancelled', [
            'payment_link_id' => $payload['paymentLinkId'] ?? null,
            'transaction_id' => $payload['transactionId'] ?? null,
        ]);

        return [
            'status' => 'processed',
            'message' => 'Payment cancellation recorded',
        ];
    }

    /**
     * Handle payment expired event
     *
     * @param array $payload
     * @return array
     */
    protected function handlePaymentExpired(array $payload): array
    {
        Log::info('Payment link expired', [
            'payment_link_id' => $payload['paymentLinkId'] ?? null,
        ]);

        return [
            'status' => 'processed',
            'message' => 'Payment expiration recorded',
        ];
    }

    /**
     * Handle refund initiated event
     *
     * @param array $payload
     * @return array
     */
    protected function handleRefundInitiated(array $payload): array
    {
        Log::info('Refund initiated', [
            'transaction_id' => $payload['transactionId'] ?? null,
            'refund_amount' => $payload['refundAmount'] ?? null,
        ]);

        return [
            'status' => 'processed',
            'message' => 'Refund initiation recorded',
        ];
    }

    /**
     * Handle refund completed event
     *
     * @param array $payload
     * @return array
     */
    protected function handleRefundCompleted(array $payload): array
    {
        try {
            $transactionId = $payload['transactionId'] ?? null;
            $refundAmount = (float)($payload['refundAmount'] ?? 0);
            $refundId = $payload['refundId'] ?? null;

            Log::info('Refund completed', [
                'transaction_id' => $transactionId,
                'refund_id' => $refundId,
                'refund_amount' => $refundAmount,
            ]);

            // Find the payment by transaction reference
            if ($transactionId) {
                $payment = Payment::where('transaction_reference', $transactionId)->first();
                if ($payment) {
                    // Update payment status to refunded
                    $payment->refunded = $payment->refunded + $refundAmount;
                    $payment->save();

                    Log::info('Payment marked as refunded', [
                        'payment_id' => $payment->id,
                        'refund_amount' => $refundAmount,
                    ]);
                }
            }

            return [
                'status' => 'success',
                'message' => 'Refund completion recorded',
            ];

        } catch (\Exception $e) {
            Log::error('Error processing refund webhook', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);

            return [
                'status' => 'error',
                'message' => 'Failed to process refund',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle unknown webhook events
     *
     * @param array $payload
     * @return array
     */
    protected function handleUnknownEvent(array $payload): array
    {
        Log::warning('Unknown Deluxe webhook event', [
            'event_type' => $payload['eventType'] ?? 'unknown',
            'payload' => $payload,
        ]);

        return [
            'status' => 'warning',
            'message' => 'Unknown event type',
        ];
    }

    /**
     * Extract invoice ID from webhook payload
     *
     * @param array $payload
     * @return int|null
     */
    protected function extractInvoiceId(array $payload): ?int
    {
        // Try to get from CustomFields (Deluxe transaction format)
        if (!empty($payload['CustomFields']) && is_array($payload['CustomFields'])) {
            foreach ($payload['CustomFields'] as $field) {
                if (isset($field['Name']) && $field['Name'] === 'Invoice ID') {
                    return (int)$field['Value'];
                }
            }
        }

        // Try to get from customData first
        if (!empty($payload['customData']) && is_array($payload['customData'])) {
            foreach ($payload['customData'] as $custom) {
                if (isset($custom['name']) && $custom['name'] === 'Invoice ID') {
                    return (int)$custom['value'];
                }
            }
        }

        // Try from orderData
        if (!empty($payload['orderData']['customerRefNumber'])) {
            return (int)$payload['orderData']['customerRefNumber'];
        }

        return null;
    }

    /**
     * Get webhook signature for inclusion in payment link requests
     *
     * @param array $data
     * @return string
     */
    public function generateWebhookSignature(array $data): string
    {
        $webhookSecret = config('services.deluxe.webhook_secret');
        $payload = json_encode($data);
        return hash_hmac('sha256', $payload, $webhookSecret);
    }

    /**
     * Get the webhook URL for Deluxe dashboard configuration
     *
     * @return string
     */
    public function getWebhookUrl(): string
    {
        return route('deluxe.webhook.handle', [], true);
    }

    /**
     * Handle recurring payment data - detect and save vault/token information
     *
     * @param array $payload
     * @param Invoice $invoice
     * @param Payment $payment
     * @return void
     */
    protected function handleRecurringPaymentData(array $payload, Invoice $invoice, Payment $payment): void
    {
        try {
            // Detect recurring payment fields
            $recurringKeys = ['RecurringId', 'VaultId', 'RecurringType', 'RecurringAmount'];
            $hasRecurringData = count(array_intersect(array_keys($payload), $recurringKeys)) > 0;

            if (!$hasRecurringData) {
                Log::debug('No recurring payment data detected in webhook payload');
                return;
            }

            Log::info('Recurring payment data detected', [
                'invoice_id' => $invoice->id,
                'payment_id' => $payment->id,
                'recurring_id' => $payload['RecurringId'] ?? null,
                'vault_id' => $payload['VaultId'] ?? null,
            ]);

            $vaultId = $payload['VaultId'] ?? null;
            $customerId = $payload['CustomerId'] ?? null;

            // Extract customer reference from Customer object if present
            if (isset($payload['Customer']) && is_array($payload['Customer'])) {
                $customerId = $customerId ?? ($payload['Customer']['CustomerId'] ?? null);
            }

            // Extract card details
            $cardType = $payload['CardType'] ?? null;
            $cardNumber = $payload['CardNumber'] ?? null;
            $cardExpiration = $payload['CardExpiration'] ?? null;

            $last4 = null;
            if ($cardNumber && preg_match('/(\d{4})$/', $cardNumber, $m)) {
                $last4 = $m[1];
            }

            // Find or get the Deluxe company gateway for this company
            $companyGateway = CompanyGateway::where('company_id', $invoice->company_id)
                ->whereHas('gateway', function ($query) {
                    $query->where('name', 'LIKE', '%Deluxe%')
                          ->orWhere('provider', 'LIKE', '%Deluxe%');
                })
                ->first();

            if (!$companyGateway) {
                Log::warning('Deluxe company gateway not found for recurring payment', [
                    'company_id' => $invoice->company_id,
                ]);
                return;
            }

            // Build metadata object
            $meta = [
                'brand' => $cardType,
                'last4' => $last4,
                'exp' => $cardExpiration,
                'recurring_id' => $payload['RecurringId'] ?? null,
                'recurring_type' => $payload['RecurringType'] ?? null,
                'recurring_amount' => $payload['RecurringAmount'] ?? null,
                'recurring_start_date' => $payload['RecurringStartDate'] ?? null,
                'recurring_end_date' => $payload['RecurringEndDate'] ?? null,
                'recurring_day_detail' => $payload['RecurringDayDetail'] ?? null,
                'recurring_month_detail' => $payload['RecurringMonthDetail'] ?? null,
                'vault_key' => $payload['VaultKey'] ?? null,
            ];

            if ($vaultId) {
                // Create or update client gateway token
                $token = ClientGatewayToken::updateOrCreate(
                    [
                        'company_gateway_id' => $companyGateway->id,
                        'client_id' => $invoice->client_id,
                        'token' => $vaultId,
                    ],
                    [
                        'company_id' => $invoice->company_id,
                        'gateway_customer_reference' => $customerId ?? $vaultId,
                        'gateway_type_id' => 1, // Credit Card type
                        'meta' => (object) $meta,
                        'is_default' => false,
                    ]
                );

                Log::info('Client gateway token saved for recurring payment', [
                    'token_id' => $token->id,
                    'client_id' => $invoice->client_id,
                    'vault_id' => $vaultId,
                    'recurring_id' => $payload['RecurringId'] ?? null,
                ]);

                // Link the payment to the company gateway if not already set
                if (!$payment->company_gateway_id) {
                    $payment->company_gateway_id = $companyGateway->id;
                    $payment->save();

                    Log::info('Payment linked to company gateway', [
                        'payment_id' => $payment->id,
                        'company_gateway_id' => $companyGateway->id,
                    ]);
                }
            }

        } catch (\Exception $e) {
            Log::error('Error handling recurring payment data', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'invoice_id' => $invoice->id ?? null,
                'payment_id' => $payment->id ?? null,
            ]);
        }
    }

    /**
     * Get next payment number for the company
     *
     * @param Invoice $invoice
     * @return string
     */
    private function getNextPaymentNumber(Invoice $invoice): string
    {
        $lastPayment = Payment::where('company_id', $invoice->company_id)
            ->orderBy('number', 'desc')
            ->first();

        if (!$lastPayment || !$lastPayment->number) {
            return '1';
        }

        // Extract numeric part from the last payment number
        $lastNumber = (int)preg_replace('/\D/', '', $lastPayment->number);
        return (string)($lastNumber + 1);
    }
}
