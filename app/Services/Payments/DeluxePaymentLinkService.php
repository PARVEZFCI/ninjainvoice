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
use App\Models\Client;
use App\Services\DeluxePaymentService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class DeluxePaymentLinkService
{
    protected $client;
    protected $baseUrl;
    protected $apiKey;
    protected DeluxePaymentService $deluxePaymentService;

    public function __construct(DeluxePaymentService $deluxePaymentService)
    {
        $this->deluxePaymentService = $deluxePaymentService;
        $this->baseUrl = config('services.deluxe.base_url', 'https://dpp.deluxe.com');
        $this->apiKey = config('services.deluxe.api_key');
    }

    /**
     * Generate a payment link for the invoice
     *
     * @param Invoice $invoice
     * @param float $amount
     * @return array
     * @throws RequestException
     */
    public function generatePaymentLink(Invoice $invoice, float $amount): array
    {

         $token = $this->deluxePaymentService->getAccessToken();
        $payload = $this->buildPaymentLinkPayload($invoice, $amount);


            $response = Http::withHeaders([
                 'Authorization' => "Bearer {$token}",
                 'Accept'        => 'application/json',
                 'Content-Type'  => 'application/json',
                 'partnerToken'  => config('services.deluxe.partner_token'),
            ])->post('https://sandbox.api.deluxe.com/dpp/v1/paymentlinks', $payload);

            if (!$response->successful()) {
                \Log::error('Deluxe Payment Link API Error', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                    'payload' => $payload,
                ]);

                return [
                    'success' => false,
                    'error' => $response->json('message', 'Failed to generate payment link'),
                    'status_code' => $response->status(),
                ];
            }

            $data = $response->json();

            return [
                'success' => true,
                'paymentLinkId' => $data['paymentLinkId'] ?? null,
                'paymentLinkURL' => $data['paymentLinkURL'] ?? null,
                'data' => $data,
            ];

    }

    /**
     * Build the payload for Deluxe API
     *
     * @param Invoice $invoice
     * @param float $amount
     * @return array
     */
    protected function buildPaymentLinkPayload(Invoice $invoice, float $amount): array
    {
        $client = $invoice->client;
        $company = $invoice->company;

        // Calculate tax amount (if applicable)
        $taxAmount = 0;
        if ($invoice->tax > 0) {
            $taxAmount = $invoice->tax;
        }

        // Build line items from invoice items
        $lineItems = [];
        foreach ($invoice->line_items as $item) {
            $lineItems[] = [
                'description' => $item->product_key ?? 'Service',
                'skuCode' => $item->sku ?? '',
                'quantity' => (int)$item->quantity,
                'commodityCode' => '000000',
                'unitCost' => (float)$item->cost,
                'freightAmount' => 0,
                'dutyAmount' => 0,
                'price' => (float)($item->cost * $item->quantity),
                'unitOfMeasure' => 'Each',
                'itemDiscountAmount' => (float)($item->discount ?? 0),
                'itemDiscountRate' => 0,
                'taxAmount' => 0,
            ];
        }

        // Get ISO currency code and convert to Deluxe format
        $isoCurrencyCode = $client->currency()->code ?? 'USD';
        $deluxeCurrencyCode = DeluxeCurrencyMapper::toDeluxeCode($isoCurrencyCode);

        // Fallback to USD if currency is not supported (Deluxe sandbox only supports USD)
        if (!$deluxeCurrencyCode) {
            \Log::warning('Unsupported currency for Deluxe, falling back to USD', [
                'iso_code' => $isoCurrencyCode,
                'invoice_id' => $invoice->id,
            ]);
            $deluxeCurrencyCode = 'USD'; // Uppercase USD as Deluxe expects
        }
        
        // For now, force USD for sandbox compatibility
        // TODO: Verify supported currencies with Deluxe API and update the mapper
        if (config('services.deluxe.base_url') && strpos(config('services.deluxe.base_url'), 'sandbox') !== false) {
            \Log::info('Deluxe sandbox detected, forcing USD currency', [
                'requested_currency' => $deluxeCurrencyCode,
                'invoice_id' => $invoice->id,
            ]);
            $deluxeCurrencyCode = 'USD';
        }

        return [
            'amount' => [
                'amount' => $amount,
                'currency' => $deluxeCurrencyCode,
            ],
            'firstName' => $client->first_name ?? 'parvez',
            'lastName' => $client->last_name ?? 'rahman',
            'orderData' => [
                'orderId' => $invoice->number,
            ],
            'level2' => [
                'shippingZip' => $client->postal_code ?? '',
                'taxAmount' => $taxAmount,
                'purchaseCard' => false,
                'customerRefNumber' => (string)$invoice->id,
                'localTaxFlag' => false,
            ],
            'level3' => $lineItems,
            'customData' => [
                [
                    'name' => 'Invoice Number',
                    'value' => (string)$invoice->number,
                ],
                [
                    'name' => 'Invoice ID',
                    'value' => (string)$invoice->id,
                ],
                [
                    'name' => 'Company',
                    'value' => (string)$company->present()->name(),
                ],
            ],
            'paymentLinkExpiry' => '9 DAYS',
            'acceptPaymentMethod' => ['Card'],
            'acceptBillingAddress' => false,
            'requiredBillingAddress' => false,
            'acceptPhone' => false,
            'requiredPhone' => false,
            'deliveryMethod' => [
                'email' => 'parvez@example.com',
            ],
            'confirmationMessage' => 'Thank you for your payment! Your invoice has been paid.',
        ];
    }
}
