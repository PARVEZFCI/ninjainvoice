<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeluxePaymentService
{
    protected string $baseUrl;
    protected int $timeout = 45; // seconds

    public function __construct()
    {
        $this->baseUrl = config('services.deluxe.base_url');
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
                'User-Agent'    => 'Laravel/10',
            ])
            ->timeout($this->timeout)
            ->asForm()
            ->post('https://sandbox.api.deluxe.com/secservices/oauth2/v2/token', [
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
     * Create Payment Session
     */
    public function createPaymentSession(array $data)
    {
        try {
            $token = $this->getAccessToken();

            $payload = [
                'paymentType' => 'Sale',
                'amount' => [
                    'amount'   => $data['amount'] / 100, // Convert from cents to dollars
                    'currency' => 'USD',
                ],
                'paymentMethod' => [
                    'card' => [
                        'card'   => $data['card_number'],
                        'expiry' => $data['expiry_month'] . '/' . substr($data['expiry_year'], -2),
                        'cvv'    => $data['cvv'],
                    ],
                    'billingAddress' => [
                        'firstName' => 'Customer',
                        'lastName'  => 'Payment',
                        'address'   => '123 Main St',
                        'city'      => 'City',
                        'state'     => 'State',
                        'postalCode'=> '12345',
                        'country'   => 'US',
                        'email'     => 'payment@example.com',
                        'phone'     => '650-555-1234'
                    ]
                ],
                'shippingAddress' => [
                    'firstName' => 'Customer',
                    'lastName'  => 'Payment',
                    'address'   => '123 Main St',
                    'city'      => 'City',
                    'state'     => 'State',
                    'postalCode'=> '12345',
                    'country'   => 'US',
                    'email'     => 'payment@example.com',
                    'phone'     => '650-555-1234'
                ]
            ];


            $response = Http::withHeaders([
                'Authorization' => "Bearer {$token}",
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
                'partnerToken'  => config('services.deluxe.partner_token'),
            ])
            ->timeout($this->timeout)
            ->post('https://sandbox.api.deluxe.com/dpp/v1/payments', $payload);


            if (!$response->successful()) {
                Log::error('Deluxe Payment Error', [
                    'status'  => $response->status(),
                    'body'    => $response->body(),
                ]);

                return [
                    'success' => false,
                    'status'  => $response->status(),
                    'message' => 'Payment processing failed',
                    'body'    => $response->body(),
                ];
            }

            Log::info('Deluxe Payment Success', [
                'response' => $response->json(),
            ]);

            return [
                'success' => true,
                'data'    => $response->json(),
            ];

        } catch (\Exception $e) {
            Log::error('Deluxe Payment Exception', [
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
}
