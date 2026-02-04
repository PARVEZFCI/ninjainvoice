<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentHash;
use App\Services\DeluxePaymentService;
use App\Services\Payments\DeluxePaymentLinkService;
use App\Utils\Traits\MakesHash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class InvoicePaymentController extends Controller
{
    use MakesHash;

    /**
     * Generate a Deluxe payment link for an invoice
     */
    public function generatePaymentLink(Request $request, DeluxePaymentLinkService $deluxeService)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
        ]);

        // try {
            $invoice = Invoice::findOrFail($validated['invoice_id']);

            // Verify invoice belongs to authenticated client or has valid access
            if (!$invoice->isPayable()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This invoice cannot be paid',
                ], 422);
            }

            // Generate payment link via Deluxe API
            $result = $deluxeService->generatePaymentLink($invoice, $validated['amount']);


            if (!$result['success']) {
                \Log::error('Deluxe Payment Link Generation Failed', [
                    'invoice_id' => $invoice->id,
                    'error' => $result['error'] ?? 'Unknown error',
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $result['error'] ?? 'Failed to generate payment link',
                ], 422);
            }

            // Store payment link data in cache for validation later
            $paymentLinkId = $result['paymentLinkId'];
            Cache::put('deluxe_link_' . $paymentLinkId, [
                'invoice_id' => $invoice->id,
                'amount' => $validated['amount'],
                'company_id' => $invoice->company_id,
                'created_at' => now(),
            ], now()->addHours(24));

            \Log::info('Deluxe Payment Link Generated Successfully', [
                'invoice_id' => $invoice->id,
                'payment_link_id' => $paymentLinkId,
            ]);

            return response()->json([
                'success' => true,
                'paymentLinkId' => $result['paymentLinkId'],
                'paymentLinkURL' => $result['paymentLinkURL'],
                'message' => 'Payment link generated successfully',
            ]);

        // } catch (\Exception $e) {
        //     \Log::error('Payment Link Generation Exception', [
        //         'message' => $e->getMessage(),
        //         'invoice_id' => $validated['invoice_id'] ?? null,
        //     ]);

        //     return response()->json([
        //         'success' => false,
        //         'message' => 'An error occurred while generating the payment link',
        //     ], 500);
        // }
    }

    /**
     * Process payment for an invoice via Deluxe
     */
    public function pay(Request $request, DeluxePaymentService $deluxe)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'card_number' => 'required|string',
            'expiry_month' => 'required|string',
            'expiry_year' => 'required|string',
            'cvv' => 'required|string',
        ]);

        $invoice = Invoice::findOrFail($validated['invoice_id']);
        // Create payment session with invoice data
        $result = $deluxe->createPaymentSession([
            'amount'         => (int)($validated['amount'] * 100), // Convert to cents
            'invoice_number' => $invoice->number,
            'card_number'    => $validated['card_number'],
            'expiry_month'   => $validated['expiry_month'],
            'expiry_year'    => $validated['expiry_year'],
            'cvv'            => $validated['cvv'],
            'return_url' => route('invoice.callback'),
            'cancel_url' => route('invoice.cancel'),
        ]);

        if (!$result['success']) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Payment session creation failed',
                'debug'  => $result,
            ], 422);
        }

        // Store transaction info in cache for 30 minutes (in case callback is delayed)
        $transactionId = $result['data']['transactionId'] ?? uniqid('txn_');
        Cache::put('payment_' . $transactionId, [
            'invoice_id' => $invoice->id,
            'amount' => $validated['amount'],
            'company_id' => $invoice->company_id,
            'created_at' => now(),
        ], now()->addMinutes(30));

        return response()->json([
            'status' => 'success',
            'data'   => $result['data'],
            'message' => 'Payment session created successfully',
            'transaction_id' => $transactionId,
        ]);
    }

    /**
     * Process Deluxe payment success and mark invoice as paid
     */
    public function processPaymentSuccess(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'transaction_id' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
            'response_code' => 'required|integer',
        ]);


        \Log::info('Processing Deluxe Payment Success', [
            'invoice_id' => $validated['invoice_id'],
            'transaction_id' => $validated['transaction_id'],
            'response_code' => $validated['response_code'],
        ]);

        // Only process if response code is 0 (success)
        if ($validated['response_code'] !== 0) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Payment was not approved'
            ], 422);
        }


        $success = $this->markInvoiceAsPaid(
            $validated['invoice_id'],
            $validated['transaction_id'],
            $validated['amount']
        );

        if ($success) {
            return response()->json([
                'status' => 'success',
                'message' => 'Invoice marked as paid successfully',
            ]);
        } else {
            return response()->json([
                'status' => 'failed',
                'message' => 'Failed to mark invoice as paid',
            ], 500);
        }
    }

    /**
     * Callback after successful payment from Deluxe
     */
    public function callback(Request $request)
    {

        $transactionId = $request->get('transactionId') ?: $request->get('transaction_id') ?: $request->get('paymentId');
        $status = $request->get('status');
        $responseCode = $request->get('responseCode');

        \Log::info('Payment Callback Received', [
            'transaction_id' => $transactionId,
            'status' => $status,
            'response_code' => $responseCode,
            'all_params' => $request->all(),
        ]);

        if (($responseCode === 0 || $status === 'success') && $transactionId) {
            // Try to get data from cache first
            $paymentData = Cache::get('payment_' . $transactionId);

            if ($paymentData) {
                $this->markInvoiceAsPaid(
                    $paymentData['invoice_id'],
                    $transactionId,
                    $paymentData['amount']
                );
                Cache::forget('payment_' . $transactionId);
            } else {
                \Log::warning('Payment data not found in cache', [
                    'transaction_id' => $transactionId
                ]);
            }
        }

        return redirect('/thank-you');
    }

    /**
     * Handle payment cancellation
     */
    public function cancel(Request $request)
    {
        $transactionId = $request->get('transactionId') ?: $request->get('transaction_id');

        if ($transactionId) {
            Cache::forget('payment_' . $transactionId);
        }

        return redirect('/payment-cancelled');
    }

    /**
     * Mark invoice as paid and create payment record
     */
    private function markInvoiceAsPaid($invoiceId, $transactionId, $amount)
    {
        try {
            DB::beginTransaction();

            $invoice = Invoice::findOrFail($invoiceId);

            \Log::info('Marking Invoice as Paid', [
                'invoice_id' => $invoiceId,
                'amount' => $amount,
                'transaction_id' => $transactionId,
            ]);

            // Create payment record using proper Invoice Ninja method
            $payment = new Payment();
            $payment->company_id = $invoice->company_id;
            $payment->client_id = $invoice->client_id;
            $payment->user_id = $invoice->user_id;
            $payment->amount = $amount;
            $payment->applied = $amount;
            $payment->transaction_reference = $transactionId;
            // $payment->payment_type_id = 1; // Credit card payment
            $payment->status_id = Payment::STATUS_COMPLETED; // Completed
            $payment->date = now()->format('Y-m-d');
            $payment->number = $this->getNextPaymentNumber($invoice);

            // Save payment
            $payment->save();

            \Log::info('Payment Record Created', [
                'payment_id' => $payment->id,
                'transaction_id' => $transactionId,
            ]);

            // Attach invoice to payment
            $payment->invoices()->attach($invoice->id, [
                'amount' => $amount,
            ]);

            \Log::info('Invoice Attached to Payment', [
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
            ]);

            // Update invoice status to paid
            $invoice->status_id = Invoice::STATUS_PAID;
            $invoice->paid_to_date = ($invoice->paid_to_date ?? 0) + $amount;
            $invoice->save();

            \Log::info('Invoice Status Updated', [
                'invoice_id' => $invoiceId,
                'status_id' => $invoice->status_id,
                'paid_to_date' => $invoice->paid_to_date,
            ]);

            DB::commit();

            \Log::info('Invoice Successfully Marked as Paid', [
                'invoice_id' => $invoiceId,
                'status_id' => $invoice->status_id,
            ]);

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Invoice Payment Error: ' . $e->getMessage(), [
                'invoice_id' => $invoiceId,
                'exception' => (string)$e,
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }

    /**
     * Get next payment number
     */
    private function getNextPaymentNumber($invoice)
    {
        // Simply generate a unique payment number based on timestamp
        return date('YmdHis');
    }

    /**
     * Process direct card payment from Delux payment page
     */
    public function processCardPayment(Request $request, DeluxePaymentService $deluxe)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'cardholder_name' => 'required|string|max:100',
            'card_number' => 'required|string',
            'expiry_month' => 'required|string',
            'expiry_year' => 'required|string',
            'cvv' => 'required|string',
            'email' => 'required|email',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'zip' => 'nullable|string',
        ]);

        try {
            $invoice = Invoice::findOrFail($validated['invoice_id']);

            // Verify invoice is payable
            if (!$invoice->isPayable()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This invoice cannot be paid',
                    'status' => 'error',
                ], 422);
            }

            // Process payment via Deluxe
            $paymentResult = $deluxe->processCardPayment(
                $invoice,
                $validated['amount'],
                [
                    'card_number' => $validated['card_number'],
                    'expiry_month' => $validated['expiry_month'],
                    'expiry_year' => $validated['expiry_year'],
                    'cvv' => $validated['cvv'],
                    'cardholder_name' => $validated['cardholder_name'],
                    'email' => $validated['email'],
                    'address' => $validated['address'],
                    'city' => $validated['city'],
                    'state' => $validated['state'],
                    'zip' => $validated['zip'],
                ]
            );

            if (!$paymentResult['success']) {
                \Log::warning('Card Payment Failed', [
                    'invoice_id' => $invoice->id,
                    'reason' => $paymentResult['message'],
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $paymentResult['message'] ?? 'Payment processing failed',
                    'status' => 'error',
                ], 422);
            }

            // Create payment record
            $payment = new Payment();
            $payment->company_id = $invoice->company_id;
            $payment->client_id = $invoice->client_id;
            $payment->invoice_id = $invoice->id;
            $payment->user_id = $invoice->user_id;
            $payment->amount = $validated['amount'];
            $payment->transaction_reference = $paymentResult['transaction_id'] ?? 'DELUX_' . date('YmdHis');
            $payment->payment_type_id = 1; // Credit card
            $payment->date = now();
            $payment->status_id = Payment::STATUS_COMPLETED;
            $payment->save();

            // Update invoice paid status
            $invoice->paid_to_date += $validated['amount'];
            $invoice->status_id = Invoice::STATUS_PAID;
            $invoice->save();

            \Log::info('Card Payment Processed Successfully', [
                'invoice_id' => $invoice->id,
                'payment_id' => $payment->id,
                'amount' => $validated['amount'],
            ]);

            return response()->json([
                'success' => true,
                'status' => 'success',
                'message' => 'Payment processed successfully',
                'redirect_url' => route('client.invoice.show_invitation', $invoice->invitations()->first()),
            ]);

        } catch (\Exception $e) {
            \Log::error('Card Payment Exception', [
                'message' => $e->getMessage(),
                'invoice_id' => $validated['invoice_id'] ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'An error occurred while processing the payment',
            ], 500);
        }
    }

}
