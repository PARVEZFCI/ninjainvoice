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

use Illuminate\Support\Facades\Log;

class DeluxeCurrencyMapper
{
    /**
     * List of supported currencies for Deluxe API
     * Based on Deluxe sandbox testing, only specific currencies are supported
     * See: https://dpp.deluxe.com/docs/api#supported-currencies
     */
    private static array $supportedCurrencies = [
        'USD', 'EUR', 'GBP', 'CAD', 'AUD',
    ];

    /**
     * Validate and format currency code for Deluxe API
     *
     * @param string $isoCode ISO 4217 currency code (e.g., 'EUR', 'USD')
     * @return string|null ISO 4217 currency code in uppercase or null if not supported
     */
    public static function toDeluxeCode(string $isoCode): ?string
    {
        $isoCode = strtoupper(trim($isoCode));

        if (!in_array($isoCode, self::$supportedCurrencies, true)) {
            Log::warning('Unsupported currency code for Deluxe API', [
                'iso_code' => $isoCode,
            ]);
            return null;
        }

        // Deluxe API expects uppercase currency codes
        return $isoCode;
    }

    /**
     * Check if a currency code is supported
     *
     * @param string $isoCode ISO 4217 currency code
     * @return bool
     */
    public static function isSupported(string $isoCode): bool
    {
        return in_array(strtoupper(trim($isoCode)), self::$supportedCurrencies, true);
    }

    /**
     * Get all supported currency codes
     *
     * @return array
     */
    public static function getSupportedCurrencies(): array
    {
        return self::$supportedCurrencies;
    }
}
