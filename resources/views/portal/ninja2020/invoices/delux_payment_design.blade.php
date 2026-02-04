@extends('portal.ninja2020.layout.app')
@section('meta_title', ctrans('texts.pay_with_card'))

@push('head')
    @vite('resources/js/clients/invoices/delux-card-payment.js')
    <style>
        .card-input-wrapper {
            position: relative;
        }
        
        .card-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 32px;
            height: 20px;
            background-size: contain;
            background-repeat: no-repeat;
        }
    </style>
@endpush

@section('body')
    <div class="px-2">
        <!-- Header Section -->
        <div class="bg-white shadow rounded-lg mb-4">
            <div class="px-4 py-5 sm:p-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            {{ ctrans('texts.payment') }} - Delux Direct
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ ctrans('texts.invoice_number_placeholder', ['invoice' => $invoice->number]) }}
                        </p>
                    </div>
                    <a href="{{ route('client.invoice.show', ['invitation' => $invitation->id]) }}"
                       class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                        {{ ctrans('texts.back') }}
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Payment Container -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Payment Form Section -->
            <div class="md:col-span-2">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <!-- Payment Message Alert -->
                        <div id="payment-message" class="mb-4" style="display: none;">
                            <div id="payment-alert" class="px-4 py-3 rounded flex items-start"></div>
                        </div>

                        <!-- Card Payment Form -->
                        <form id="delux-card-form" class="space-y-6">
                            @csrf
                            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                            <input type="hidden" name="amount" value="{{ $invoice->partial > 0 ? $invoice->partial : $invoice->balance }}">

                            <!-- Cardholder Name -->
                            <div>
                                <label for="cardholder_name" class="block text-sm font-medium text-gray-700">
                                    {{ ctrans('texts.cardholder_name') }}
                                </label>
                                <input
                                    type="text"
                                    id="cardholder_name"
                                    name="cardholder_name"
                                    placeholder="John Doe"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                    required
                                >
                            </div>

                            <!-- Card Number -->
                            <div>
                                <label for="card_number" class="block text-sm font-medium text-gray-700">
                                    {{ ctrans('texts.card_number') }}
                                </label>
                                <div class="card-input-wrapper mt-1">
                                    <input
                                        type="text"
                                        id="card_number"
                                        name="card_number"
                                        placeholder="4111 1111 1111 1111"
                                        class="block w-full px-3 py-2 pr-12 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        required
                                        maxlength="19"
                                        autocomplete="cc-number"
                                    >
                                    <span id="card-icon" class="card-icon"></span>
                                </div>
                                <p id="card-type" class="mt-1 text-xs text-gray-500"></p>
                            </div>

                            <!-- Expiry & CVV Row -->
                            <div class="grid grid-cols-2 gap-4">
                                <!-- Expiry Date -->
                                <div>
                                    <label for="expiry_date" class="block text-sm font-medium text-gray-700">
                                        {{ ctrans('texts.expiration_date') }}
                                    </label>
                                    <input
                                        type="text"
                                        id="expiry_date"
                                        name="expiry_date"
                                        placeholder="MM/YY"
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        required
                                        maxlength="5"
                                        autocomplete="cc-exp"
                                    >
                                    <input type="hidden" name="expiry_month" id="expiry_month">
                                    <input type="hidden" name="expiry_year" id="expiry_year">
                                </div>

                                <!-- CVV -->
                                <div>
                                    <label for="cvv" class="block text-sm font-medium text-gray-700">
                                        {{ ctrans('texts.cvv') }}
                                    </label>
                                    <input
                                        type="text"
                                        id="cvv"
                                        name="cvv"
                                        placeholder="123"
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        required
                                        maxlength="4"
                                        autocomplete="cc-csc"
                                    >
                                </div>
                            </div>

                            <!-- Billing Address Section -->
                            <div class="border-t pt-6">
                                <h4 class="text-sm font-medium text-gray-900 mb-4">{{ ctrans('texts.billing_address') }}</h4>
                                
                                <!-- Email -->
                                <div class="mb-4">
                                    <label for="email" class="block text-sm font-medium text-gray-700">
                                        {{ ctrans('texts.email') }}
                                    </label>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        value="{{ $invoice->client->present()->email }}"
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        required
                                    >
                                </div>

                                <!-- Address -->
                                <div class="grid grid-cols-1 gap-4 mb-4">
                                    <div>
                                        <label for="address" class="block text-sm font-medium text-gray-700">
                                            {{ ctrans('texts.address') }}
                                        </label>
                                        <input
                                            type="text"
                                            id="address"
                                            name="address"
                                            value="{{ $invoice->client->address1 }}"
                                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        >
                                    </div>
                                </div>

                                <!-- City, State, ZIP -->
                                <div class="grid grid-cols-3 gap-4">
                                    <div>
                                        <label for="city" class="block text-sm font-medium text-gray-700">
                                            {{ ctrans('texts.city') }}
                                        </label>
                                        <input
                                            type="text"
                                            id="city"
                                            name="city"
                                            value="{{ $invoice->client->city }}"
                                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        >
                                    </div>
                                    <div>
                                        <label for="state" class="block text-sm font-medium text-gray-700">
                                            {{ ctrans('texts.state') }}
                                        </label>
                                        <input
                                            type="text"
                                            id="state"
                                            name="state"
                                            value="{{ $invoice->client->state }}"
                                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        >
                                    </div>
                                    <div>
                                        <label for="zip" class="block text-sm font-medium text-gray-700">
                                            {{ ctrans('texts.postal_code') }}
                                        </label>
                                        <input
                                            type="text"
                                            id="zip"
                                            name="zip"
                                            value="{{ $invoice->client->postal_code }}"
                                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        >
                                    </div>
                                </div>
                            </div>

                            <!-- Terms & Conditions Checkbox -->
                            <div class="flex items-center">
                                <input
                                    type="checkbox"
                                    id="accept_terms"
                                    name="accept_terms"
                                    class="h-4 w-4 text-primary focus:ring-primary border-gray-300 rounded"
                                    required
                                >
                                <label for="accept_terms" class="ml-2 block text-sm text-gray-900">
                                    I acknowledge that I'm authorizing this payment and agree with the terms
                                </label>
                            </div>

                            <!-- Submit Button -->
                            <div>
                                <button
                                    type="submit"
                                    id="submit-payment-btn"
                                    class="w-full bg-primary text-white font-medium py-3 px-4 rounded-md hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    {{ ctrans('texts.pay_now') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Summary Section -->
            <div class="md:col-span-1">
                <div class="bg-white shadow rounded-lg sticky top-4">
                    <div class="px-4 py-5 sm:p-6">
                        <h4 class="text-sm font-medium text-gray-900 mb-4">{{ ctrans('texts.payment_summary') }}</h4>

                        <!-- Invoice Details -->
                        <div class="space-y-2 mb-4 pb-4 border-b">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">{{ ctrans('texts.invoice_number') }}:</span>
                                <span class="font-medium">{{ $invoice->number }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">{{ ctrans('texts.due_date') }}:</span>
                                <span class="font-medium">{{ $invoice->present()->due_date }}</span>
                            </div>
                        </div>

                        <!-- Amount Breakdown -->
                        <div class="space-y-2 mb-4 pb-4 border-b">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">{{ ctrans('texts.subtotal') }}:</span>
                                <span>{{ $invoice->client->currency()->symbol }}{{ number_format($invoice->amount, 2) }}</span>
                            </div>
                            @if($invoice->discount > 0)
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">{{ ctrans('texts.discount') }}:</span>
                                    <span>-{{ $invoice->client->currency()->symbol }}{{ number_format($invoice->discount, 2) }}</span>
                                </div>
                            @endif
                            @if($invoice->tax > 0)
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">{{ ctrans('texts.tax') }}:</span>
                                    <span>{{ $invoice->client->currency()->symbol }}{{ number_format($invoice->tax, 2) }}</span>
                                </div>
                            @endif
                            @if($invoice->paid > 0)
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">{{ ctrans('texts.paid') }}:</span>
                                    <span>-{{ $invoice->client->currency()->symbol }}{{ number_format($invoice->paid, 2) }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- Amount Due -->
                        <div class="bg-primary bg-opacity-10 px-4 py-3 rounded-md">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-900">{{ ctrans('texts.amount_due') }}:</span>
                                <span class="text-2xl font-bold text-primary">
                                    {{ $invoice->client->currency()->symbol }}{{ number_format($invoice->partial > 0 ? $invoice->partial : $invoice->balance, 2) }}
                                </span>
                            </div>
                        </div>

                        <!-- Security Note -->
                        <div class="mt-4 pt-4 border-t">
                            <div class="flex items-start">
                                <svg class="h-5 w-5 text-green-500 mr-2 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 111.414 1.414L7.414 9l3.293 3.293a1 1 0 01-1.414 1.414l-4-4z" clip-rule="evenodd"/>
                                </svg>
                                <div class="text-xs text-gray-600">
                                    <p class="font-medium mb-1">{{ ctrans('texts.secure_payment') }}</p>
                                    <p>Your payment information is encrypted and secure.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
