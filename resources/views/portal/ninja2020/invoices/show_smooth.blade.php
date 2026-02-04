@extends('portal.ninja2020.layout.app')
@section('meta_title', ctrans('texts.view_invoice'))

@push('head')
    @vite('resources/js/clients/invoices/deluxe-payment.js')
@endpush

@section('body')
    @if(Route::is('client.invoice.show'))
        <dialog class="w-full bg-white rounded-lg px-4 pt-5 pb-4 shadow-xl transform transition-all sm:p-6" id="dialogPdf">
            @livewire('pdf-slot', ['class' => get_class($invoice), 'entity_id' => $invoice->id, 'invitation_id' => $invitation->id ?? false, 'db' => $invoice->company->db, 'with_close_button' => 'dialog#dialogPdf'])
        </dialog>

        <!-- Deluxe Payment Section -->
        @if($invoice->isPayable())
            <div class="bg-gradient-to-r from-white to-slate-50 border border-slate-200 shadow-md rounded-xl mb-6 overflow-hidden">
                <div class="px-6 py-8 sm:px-8 sm:py-10">
                    <!-- Header with Logo -->
                    <div class="flex items-center justify-between mb-8">
                        <div>
                            <h3 class="text-2xl font-bold text-gray-900 mb-1">
                                {{ ctrans('texts.pay_with_card') }}
                            </h3>
                            <p class="text-gray-600 text-sm">Secure payment powered by Deluxe</p>
                        </div>
                        <img src="https://payments2.deluxe.com/assets/images/deluxe_paymentsplatform_RGB.svg" alt="Deluxe" class="h-12 opacity-80" />
                    </div>

                    <div id="payment-message" class="mb-6" style="display: none;">
                        <div id="payment-alert" class="px-4 py-3 rounded-lg font-semibold"></div>
                    </div>

                    <!-- Amount Card with Button -->
                    <div class="bg-white border border-slate-200 rounded-lg p-6 mb-8">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <p class="text-gray-600 text-sm font-medium mb-2">{{ ctrans('texts.amount_to_pay') }}</p>
                                <span class="text-4xl font-bold text-gray-900">
                                    {{ $invoice->client->currency()->symbol }}{{ number_format($invoice->partial > 0 ? $invoice->partial : $invoice->balance, 2) }}
                                </span>
                            </div>
                            <div class="flex flex-col items-end gap-3">
                                <span class="text-gray-500 text-sm">Invoice #{{ $invoice->number }}</span>
                                <!-- Payment Link Button -->
                                <button
                                    type="button"
                                    id="deluxe-payment-btn"
                                    data-invoice-id="{{ $invoice->id }}"
                                    data-amount="{{ $invoice->partial > 0 ? $invoice->partial : $invoice->balance }}"
                                    class="bg-green-600 hover:bg-green-700 active:bg-green-800 text-white font-semibold py-3 px-6 rounded-lg transition-all duration-200 text-base shadow-md hover:shadow-lg whitespace-nowrap"
                                >
                                    {{ ctrans('texts.pay_now') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Trust Badges -->
                    {{-- <div class="flex gap-4 mb-8 text-xs text-gray-600">
                        <div class="flex items-center gap-1">
                            <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Secure & Fast</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>PCI Compliant</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Instant Payment</span>
                        </div>
                    </div> --}}

                    <!-- Payment Link Method (Default) -->

                    <!-- Delux Direct Payment Button -->
                    {{-- <div class="mt-6 pt-6 border-t border-gray-200">
                        <a href="{{ route('client.invoice.delux_payment', $invitation) }}"
                           class="block w-full text-center bg-indigo-600 text-white font-medium py-2 px-4 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors">
                            {{ ctrans('texts.payment') }} - {{ ctrans('texts.delux_direct') }}
                        </a>
                    </div> --}}

                    {{-- <!-- Card Form Method -->
                    <div id="card-form" class="payment-method-section hidden"> --}}
                        {{-- <form id="deluxe-payment-form">
                            @csrf
                            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                            <input type="hidden" name="amount" value="{{ $invoice->partial > 0 ? $invoice->partial : $invoice->balance }}">
                            <div class="grid grid-cols-1 gap-4">
                                <div>
                                    <label for="card_number" class="block text-sm font-medium text-gray-700">
                                        {{ ctrans('texts.card_number') }}
                                    </label>
                                    <input
                                        type="text"
                                        id="card_number"
                                        name="card_number"
                                        placeholder="4111 1111 1111 1111"
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                        required
                                        maxlength="19"
                                    >
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label for="expiry_date" class="block text-sm font-medium text-gray-700">
                                            {{ ctrans('texts.expiration_date') }}
                                        </label>
                                        <input
                                            type="text"
                                            id="expiry_date"
                                            placeholder="MM/YY"
                                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm"
                                            required
                                            maxlength="5"
                                        >
                                        <input type="hidden" name="expiry_month" id="expiry_month">
                                        <input type="hidden" name="expiry_year" id="expiry_year">
                                    </div>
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
                                        >
                                    </div>
                                </div>
                                <div class="bg-gray-50 px-4 py-3 rounded-md">
                                    <p class="text-sm text-gray-600">
                                        {{ ctrans('texts.amount') }}:
                                        <span class="font-bold text-lg text-gray-900">
                                            {{ $invoice->client->currency()->symbol }}{{ number_format($invoice->partial > 0 ? $invoice->partial : $invoice->balance, 2) }}
                                        </span>
                                    </p>
                                </div>
                                <div>
                                    <button
                                        type="submit"
                                        id="deluxe-submit-btn"
                                        class="w-full bg-primary text-white font-medium py-2 px-4 rounded-md hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors"
                                    >
                                        {{ ctrans('texts.pay_now') }}
                                    </button>
                                </div>
                            </div>
                        </form> --}}
                    {{-- </div> --}}
                </div>
            </div>
        @endif

        <div class="px-2">
            <div class="bg-white shadow rounded-lg mb-4" translate>
                <div class="px-4 py-5 sm:p-6">
                    <div class="sm:flex sm:items-start sm:justify-between">
                        <div>
                            <h3 class="text-lg leading-6 font-medium text-gray-900">
                                {{ ctrans('texts.invoice_number_placeholder', ['invoice' => $invoice->number])}}
                            </h3>
                        </div>
                        <div class="sm:mt-0 sm:ml-6 flex justify-end">
                            <button @click="document.getElementById('dialogPdf').showModal()" type="button"
                                class="button button-primary bg-primary">{{ ctrans('texts.view_pdf') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($invoice->isPayable() && $client->getSetting('custom_message_unpaid_invoice'))
        @component('portal.ninja2020.components.message')
            <pre>{{ $client->getSetting('custom_message_unpaid_invoice') }}</pre>
        @endcomponent
    @elseif($invoice->status_id === 4 && $client->getSetting('custom_message_paid_invoice'))
        @component('portal.ninja2020.components.message')
            <pre>{{ $client->getSetting('custom_message_paid_invoice') }}</pre>
        @endcomponent
    @endif

    @if($invoice->isPayable())
        @livewire('flow2.invoice-pay', ['invoices' => $invoices, 'invitation_id' => $invitation->id, 'db' => $db, 'variables' => $variables])


    @endif
@endsection
