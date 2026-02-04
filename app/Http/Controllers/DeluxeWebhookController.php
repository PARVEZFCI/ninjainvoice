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

namespace App\Http\Controllers;

use App\Services\Payments\DeluxeWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DeluxeWebhookController extends Controller
{
    protected DeluxeWebhookService $webhookService;

    public function __construct(DeluxeWebhookService $webhookService)
    {
        $this->webhookService = $webhookService;
    }

    /**
     * Handle incoming Deluxe webhook notifications
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function handle(Request $request): JsonResponse
    {

    Log::info($request->all());
        try {
            // Get webhook payload
            $payload = $request->json()->all();

            Log::info('Deluxe Webhook Received', [
                'event_type' => $payload['eventType'] ?? 'unknown',
                'payment_link_id' => $payload['paymentLinkId'] ?? null,
                'payload' => $payload,
            ]);

            // Process webhook event
            $result = $this->webhookService->processWebhookEvent($payload);

            return response()->json([
                'success' => true,
                'message' => 'Webhook processed successfully',
                'result' => $result,
            ], 200);

        } catch (\Exception $e) {
            Log::error('Deluxe Webhook Processing Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payload' => $request->json()->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process webhook',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
