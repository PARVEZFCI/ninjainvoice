@extends('portal.ninja2020.layout.app')
@section('meta_title', ctrans('texts.recurring_invoice'))

@section('body')
    <div class="container mx-auto">
        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    {{ ctrans('texts.recurring_invoices') }}
                </h3>
                <p class="mt-1 max-w-2xl text-sm leading-5 text-gray-500" translate>
                    {{ ctrans('texts.details_of_recurring_invoice') }}.
                </p>
            </div>
            <div>
                <dl>
                    <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm leading-5 font-medium text-gray-500">
                            {{ ctrans('texts.last_sent') }}
                        </dt>
                        <dd class="mt-1 text-sm leading-5 text-gray-900 sm:mt-0 sm:col-span-2">
                            {{ $invoice->translateDate($invoice->last_sent_date, $invoice->client->date_format(), $invoice->client->locale()) }}
                        </dd>
                    </div>
                    <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm leading-5 font-medium text-gray-500">
                            {{ ctrans('texts.next_send_date') }}
                        </dt>
                        <dd class="mt-1 text-sm leading-5 text-gray-900 sm:mt-0 sm:col-span-2">
                            {{ $invoice->translateDate(\Carbon\Carbon::parse($invoice->next_send_date)->subSeconds($invoice->client->timezone_offset()), $invoice->client->date_format(), $invoice->client->locale()) }}
                        </dd>
                    </div>
                    <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm leading-5 font-medium text-gray-500">
                            {{ ctrans('texts.frequency') }}
                        </dt>
                        <dd class="mt-1 text-sm leading-5 text-gray-900 sm:mt-0 sm:col-span-2">
                            {{ \App\Models\RecurringInvoice::frequencyForKey($invoice->frequency_id) }}
                        </dd>
                    </div>
                    <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm leading-5 font-medium text-gray-500">
                            {{ ctrans('texts.cycles_remaining') }}
                        </dt>
                        <dd class="mt-1 text-sm leading-5 text-gray-900 sm:mt-0 sm:col-span-2">
                            {{ $invoice->remaining_cycles == '-1' ? ctrans('texts.endless') : $invoice->remaining_cycles }}
                            @if($invoice->remaining_cycles == '-1') &#8734; @endif
                        </dd>
                    </div>
                    <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm leading-5 font-medium text-gray-500">
                            {{ ctrans('texts.amount') }}
                        </dt>
                        <div class="mt-1 text-sm leading-5 text-gray-900 sm:mt-0 sm:col-span-2">
                            {{ \App\Utils\Number::formatMoney($invoice->amount, $invoice->client) }}
                        </div>
                    </div>
                </dl>
            </div>
        </div>

        @include('portal.ninja2020.components.entity-documents', ['entity' => $invoice])

        @if($invoice->auto_bill === 'optin' || $invoice->auto_bill === 'optout')
            <div class="bg-white shadow overflow-hidden lg:rounded-lg mt-4">
                <div class="flex flex-col md:flex-row items-start justify-between px-4 py-5 sm:p-6">
                    <div>
                        <h3 class="text-lg leading-6 font-medium text-gray-900">{{ ctrans('texts.auto_bill') }}</h3>
                        <p class="mt-1 max-w-2xl text-sm leading-5 text-gray-500">{{ ctrans('texts.auto_bill_option')}}</p>
                    </div>

                    <div class="flex mt-4 space-x-2">
                        @livewire('recurring-invoices.update-auto-billing', ['db' => $invoice->company->db, 'invoice_id' => $invoice->id])
                    </div>
                </div>
            </div>
        @endif

        <div class="mt-4 overflow-hidden bg-white shadow sm:rounded-lg">
        <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
            <h3 class="text-lg font-medium leading-6 text-gray-900">
                {{ ctrans('texts.invoices') }}
            </h3>
        </div>
        <div>
            <dl>
                @foreach($invoice->invoices as $inv)
                    <div class="px-4 py-5 bg-white sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-medium leading-5 text-gray-500">
                            {{ ctrans('texts.invoice_number') }}
                        </dt>
                        <div class="mt-1 text-sm leading-5 text-gray-900 sm:mt-0 sm:col-span-2">
                            <a class="button-link text-primary"
                                href="{{ route('client.invoice.show', ['invoice' => $inv->hashed_id])}}">
                                {{ $inv->number }}
                            </a>
                            - {{ \App\Utils\Number::formatMoney($inv->amount, $invoice->client) }}
                        </div>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Deluxe Subscription Payment Card --}}
        <div class="bg-white shadow sm:rounded-lg mt-4" x-data="subscriptionPayment()">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    {{ ctrans('texts.subscription_payment') }}
                </h3>
                <p class="mt-1 max-w-2xl text-sm leading-5 text-gray-500">
                    Manage your subscription payment method
                </p>
            </div>
            <div class="px-4 py-5 sm:p-6">
                <form @submit.prevent="submitPayment">
                    {{-- Card Information --}}
                    <div class="space-y-4">
                        <p class="text-sm text-gray-600 mb-4">Enter your card details. Billing information will be taken from your account.</p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Card Number</label>
                                <input type="text" x-model="formData.card"
                                    @input="formatCardNumber"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm"
                                    placeholder="1234 5678 9012 3456" maxlength="19" required>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Expiry</label>
                                    <input type="text" x-model="formData.expiry"
                                        @input="formatExpiry"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm"
                                        placeholder="MM/YY" maxlength="5" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">CVV</label>
                                    <input type="text" x-model="formData.cvv"
                                        @input="formData.cvv = formData.cvv.replace(/\D/g, '')"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm"
                                        placeholder="123" maxlength="4" required>
                                </div>
                            </div>
                        </div>

                        {{-- Submit Button --}}
                        <div class="flex items-center justify-between pt-4 border-t border-gray-200">
                            <div x-show="message" class="text-sm flex-1 mr-4" :class="messageType === 'error' ? 'text-red-600' : 'text-green-600'" x-text="message"></div>
                            <button type="submit" :disabled="loading"
                                class="inline-flex justify-center rounded-md border border-transparent bg-primary px-6 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:opacity-50">
                                <span x-show="!loading">Submit Payment</span>
                                <span x-show="loading">Processing...</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if($invoice->subscription && $invoice->subscription?->allow_cancellation && $invoice->status_id == 2)
        <div class="bg-white shadow sm:rounded-lg mt-4">
            <div class="px-4 py-5 sm:p-6">
                <div class="sm:flex sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            {{ ctrans('texts.cancellation') }}
                        </h3>
                        <div class="mt-2 max-w-xl text-sm leading-5 text-gray-500">
                            <p translate>
                                {{ ctrans('texts.about_cancellation') }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-5 sm:mt-0 sm:ml-6 sm:flex-shrink-0 sm:flex sm:items-center">
                        <div class="inline-flex rounded-md shadow-sm" x-data="{ open: {{ (request('silent') === 'true' || request('silent') === '1') ? 'true' : 'false' }} }">
                            <button class="button button-danger" translate @click="open = true">{{ ctrans('texts.request_cancellation') }}
                            </button>
                            @include('portal.ninja2020.recurring_invoices.includes.modals.cancellation')
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if($invoice->subscription && $invoice->subscription->allow_plan_changes)
            <div class="bg-white shadow overflow-hidden px-4 py-5 lg:rounded-lg mt-4">
                <h3 class="text-lg leading-6 font-medium text-gray-900">Switch Plans:</h3>
                <p class="mt-1 max-w-2xl text-sm leading-5 text-gray-500">Upgrade or downgrade your current plan.</p>

                <div class="flex mt-4 space-x-2">
                    @foreach($invoice->subscription->service()->getPlans() as $subscription)
                        <a href="{{ route('client.subscription.plan_switch', ['recurring_invoice' => $invoice->hashed_id, 'target' => $subscription->hashed_id]) }}" class="border rounded px-5 py-2 hover:border-gray-800 text-sm cursor-pointer">{{ $subscription->name }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection

@push('footer')
<script>
function subscriptionPayment() {
    return {
        loading: false,
        message: '',
        messageType: '',
        formData: {
            card: '',
            expiry: '',
            cvv: ''
        },

        formatCardNumber() {
            // Remove all non-digits
            let value = this.formData.card.replace(/\D/g, '');
            // Add space every 4 digits
            let formatted = value.match(/.{1,4}/g)?.join(' ') || value;
            this.formData.card = formatted;
        },

        formatExpiry() {
            // Remove all non-digits
            let value = this.formData.expiry.replace(/\D/g, '');
            // Add slash after 2 digits
            if (value.length >= 2) {
                this.formData.expiry = value.slice(0, 2) + '/' + value.slice(2, 4);
            } else {
                this.formData.expiry = value;
            }
        },

        async submitPayment() {
            this.loading = true;
            this.message = '';

            try {
                // Prepare payload with cleaned card number (remove spaces)
                const payload = {
                    card: this.formData.card.replace(/\s/g, ''),
                    expiry: this.formData.expiry,
                    cvv: this.formData.cvv
                };

                const response = await fetch('{{ route("client.recurring_invoice.subscription_payment", ["recurring_invoice" => $invoice->hashed_id]) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (response.ok) {
                    this.messageType = 'success';
                    this.message = data.message || 'Subscription payment successful!';
                    // Reset form after 2 seconds
                    setTimeout(() => {
                        this.resetForm();
                    }, 2000);
                } else {
                    this.messageType = 'error';
                    this.message = data.message || 'Payment failed. Please try again.';
                }
            } catch (error) {
                this.messageType = 'error';
                this.message = 'An error occurred. Please try again.';
                console.error('Payment error:', error);
            } finally {
                this.loading = false;
            }
        },

        resetForm() {
            this.formData = { card: '', expiry: '', cvv: '' };
            this.message = '';
        }
    }
}
</script>
@endpush
