<?php

namespace App\Services;

use App\Models\RecurringInvoice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeluxeSubscriptionService
{
    protected string $baseUrl;
    protected int $timeout = 45; // seconds

    public function __construct()
    {
        $this->baseUrl = config('services.deluxe.base_url', 'https://sandbox.api.deluxe.com');
    }

    /**
     * Generate OAuth Access Token
     */
    public function getAccessToken(): string
    {
        $clientId     = trim(config('services.deluxe.client_id'));
        $clientSecret = trim(config('services.deluxe.client_secret'));

        if (!$clientId || !$clientSecret) {
            throw new \Exception('Deluxe API credentials not configured');
        }

        $basicAuth = base64_encode("{$clientId}:{$clientSecret}");

        try {
            $response = Http::withHeaders([
                'Authorization' => "Basic {$basicAuth}",
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/x-www-form-urlencoded',
                'User-Agent'    => 'InvoiceNinja/5.0',
            ])
            ->timeout($this->timeout)
            ->asForm()
            ->post($this->baseUrl . '/secservices/oauth2/v2/token', [
                'grant_type' => 'client_credentials',
            ]);

            if (!$response->successful()) {
                Log::error('Deluxe OAuth Error', [
                    'status'  => $response->status(),
                    'body'    => $response->body(),
                ]);
                throw new \Exception('Failed to get Deluxe access token: ' . $response->status());
            }

            return $response->json('access_token');

        } catch (\Exception $e) {
            Log::error('Deluxe OAuth Exception', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Create Subscription Payment
     *
     * @param RecurringInvoice $recurringInvoice
     * @param array $cardData
     * @return array
     */
    public function createSubscription(RecurringInvoice $recurringInvoice, array $cardData): array
    {
        try {
            $token = $this->getAccessToken();
            $client = $recurringInvoice->client;
            $contact = $client->primary_contact()->first();

            // Build subscription payload
            $payload = [
                'paymentType' => 'Sale',
                'amount' => [
                    'amount'   => (float) $recurringInvoice->amount,
                    'currency' => $client->currency()->code ?? 'USD',
                ],
                'paymentMethod' => [
                    'card' => [
                        'card'   => $cardData['card'],
                        'expiry' => $cardData['expiry'],
                        'cvv'    => $cardData['cvv'],
                    ],
                    'billingAddress' => $this->buildBillingAddress($client, $contact),
                ],
                'subscription' => [
                    'startDate' => now()->format('m/d/Y'),
                    'endDate'   => $this->calculateEndDate($recurringInvoice),
                    'frequency' => $this->mapFrequency($recurringInvoice->frequency_id),
                    'active'    => true,
                ],
                'shippingAddress' => $this->buildShippingAddress($client, $contact),
                'merchantCategory' => 'E-Commerce',
                'deviceId' => '1',
                'orderData' => [
                    'autoGenerateOrderId' => false,
                    'orderId' => $recurringInvoice->number ?? 'RI-' . $recurringInvoice->id,
                    'orderIdIsUnique' => true,
                ],
            ];

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$token}",
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
                'partnerToken'  => config('services.deluxe.partner_token'),
            ])
            ->timeout($this->timeout)
            ->post($this->baseUrl . '/dpp/v1/subscriptions', $payload);

            if (!$response->successful()) {
                Log::error('Deluxe Subscription Payment Error', [
                    'recurring_invoice_id' => $recurringInvoice->id,
                    'status'  => $response->status(),
                    'body'    => $response->body(),
                ]);

                return [
                    'success' => false,
                    'status'  => $response->status(),
                    'message' => 'Subscription payment processing failed',
                    'error'   => $response->json('message') ?? $response->body(),
                ];
            }

            Log::info('Deluxe Subscription Payment Success', [
                'recurring_invoice_id' => $recurringInvoice->id,
                'response' => $response->json(),
            ]);

            return [
                'success' => true,
                'data'    => $response->json(),
                'message' => 'Subscription payment processed successfully',
            ];

        } catch (\Exception $e) {
            Log::error('Deluxe Subscription Payment Exception', [
                'recurring_invoice_id' => $recurringInvoice->id,
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Payment service error: ' . $e->getMessage(),
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Build billing address from client data
     *
     * @param $client
     * @param $contact
     * @return array
     */
    protected function buildBillingAddress($client, $contact): array
    {
        return [
            'firstName'  => $contact->first_name ?? $client->present()->name(),
            'lastName'   => $contact->last_name ?? '',
            'address'    => $client->address1 ?? '123 Main St',
            'address2'   => $client->address2 ?? '',
            'postalCode' => $client->postal_code ?? '00000',
            'city'       => $client->city ?? 'City',
            'state'      => $client->state ?? 'State',
            'country'    => $client->country ? $client->country->iso_3166_2 : 'US',
            'phone'      => $this->formatPhoneNumber($contact->phone ?? $client->phone ?? ''),
            'email'      => $contact->email ?? $client->present()->email() ?? 'noreply@example.com',
        ];
    }

    /**
     * Build shipping address from client data
     *
     * @param $client
     * @param $contact
     * @return array
     */
    protected function buildShippingAddress($client, $contact): array
    {
        return [
            'firstName'  => $contact->first_name ?? $client->present()->name(),
            'lastName'   => $contact->last_name ?? '',
            'address'    => $client->shipping_address1 ?? $client->address1 ?? '123 Main St',
            'address2'   => $client->shipping_address2 ?? $client->address2 ?? '',
            'postalCode' => $client->shipping_postal_code ?? $client->postal_code ?? '00000',
            'city'       => $client->shipping_city ?? $client->city ?? 'City',
            'state'      => $client->shipping_state ?? $client->state ?? 'State',
            'country'    => $client->shipping_country ? $client->shipping_country->iso_3166_2 : ($client->country ? $client->country->iso_3166_2 : 'US'),
            'phone'      => $this->formatPhoneNumber($contact->phone ?? $client->phone ?? ''),
            'email'      => $contact->email ?? $client->present()->email() ?? 'noreply@example.com',
        ];
    }

    /**
     * Format phone number to match Deluxe API requirements
     * Pattern: ^(\+\d{1,3}[\s-]?)?\(?\d{3}\)?[\s-]?\d{3}[\s-]?\d{4}$
     *
     * @param string|null $phone
     * @return string
     */
    protected function formatPhoneNumber(?string $phone): string
    {
        if (empty($phone)) {
            return '000-000-0000';
        }

        // Remove all non-numeric characters
        $cleaned = preg_replace('/[^0-9]/', '', $phone);

        // If empty after cleaning, return default
        if (empty($cleaned)) {
            return '000-000-0000';
        }

        // Handle different phone number lengths
        $length = strlen($cleaned);

        if ($length >= 10) {
            // Extract last 10 digits for US format
            $last10 = substr($cleaned, -10);
            
            // Format as XXX-XXX-XXXX
            return sprintf(
                '%s-%s-%s',
                substr($last10, 0, 3),
                substr($last10, 3, 3),
                substr($last10, 6, 4)
            );
        } elseif ($length === 7) {
            // 7 digits: XXX-XXXX, add default area code
            return sprintf('000-%s-%s', substr($cleaned, 0, 3), substr($cleaned, 3, 4));
        } else {
            // Less than 7 digits or invalid, pad and format
            $padded = str_pad($cleaned, 10, '0', STR_PAD_LEFT);
            return sprintf(
                '%s-%s-%s',
                substr($padded, 0, 3),
                substr($padded, 3, 3),
                substr($padded, 6, 4)
            );
        }
    }

    /**
     * Map Invoice Ninja frequency ID to Deluxe frequency string
     *
     * @param int $frequency_id
     * @return string
     */
    protected function mapFrequency($frequency_id): string
    {
        $map = [
            1 => 'Daily',          // Daily
            2 => 'Weekly',         // Weekly
            3 => 'Biweekly',       // Two weeks
            4 => 'Monthly',        // Four weeks
            5 => 'Monthly',        // Monthly
            6 => 'Quarterly',      // Two months
            7 => 'Quarterly',      // Three months
            8 => 'Quarterly',      // Four months
            9 => 'Quarterly',      // Six months
            10 => 'Annually',      // Annually
            11 => 'Biannually',    // Two years
            12 => 'Triannually',   // Three years
        ];
        
        return $map[$frequency_id] ?? 'Monthly';
    }

    /**
     * Calculate subscription end date based on recurring invoice settings
     *
     * @param RecurringInvoice $recurringInvoice
     * @return string
     */
    protected function calculateEndDate(RecurringInvoice $recurringInvoice): string
    {
        // If there's a specific end date set, use it
        if ($recurringInvoice->end_date) {
            return \Carbon\Carbon::parse($recurringInvoice->end_date)->format('m/d/Y');
        }

        // If remaining cycles is set and not endless (-1)
        $remainingCycles = (int) $recurringInvoice->remaining_cycles;
        
        if ($remainingCycles > 0) {
            $startDate = \Carbon\Carbon::parse($recurringInvoice->next_send_date ?? now());
            
            // Calculate end date based on frequency and remaining cycles
            switch ($recurringInvoice->frequency_id) {
                case 1: // Daily
                    $endDate = $startDate->addDays($remainingCycles);
                    break;
                case 2: // Weekly
                    $endDate = $startDate->addWeeks($remainingCycles);
                    break;
                case 3: // Two weeks
                    $endDate = $startDate->addWeeks($remainingCycles * 2);
                    break;
                case 4: // Four weeks
                    $endDate = $startDate->addWeeks($remainingCycles * 4);
                    break;
                case 5: // Monthly
                    $endDate = $startDate->addMonths($remainingCycles);
                    break;
                case 6: // Two months
                    $endDate = $startDate->addMonths($remainingCycles * 2);
                    break;
                case 7: // Three months
                    $endDate = $startDate->addMonths($remainingCycles * 3);
                    break;
                case 8: // Four months / Six months
                    $endDate = $startDate->addMonths($remainingCycles * 6);
                    break;
                case 9: // Six months
                    $endDate = $startDate->addMonths($remainingCycles * 6);
                    break;
                case 10: // Annually
                    $endDate = $startDate->addYears($remainingCycles);
                    break;
                case 11: // Two years
                    $endDate = $startDate->addYears($remainingCycles * 2);
                    break;
                case 12: // Three years
                    $endDate = $startDate->addYears($remainingCycles * 3);
                    break;
                default:
                    // Default to 1 year from now
                    $endDate = now()->addYear();
            }
            
            return $endDate->format('m/d/Y');
        }

        // Default: endless subscription or no specific end date - set to 10 years from now
        return now()->addYears(10)->format('m/d/Y');
    }
}
