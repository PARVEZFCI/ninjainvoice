@extends('portal.ninja2020.layout.app')

@section('meta_title', ctrans('texts.payment_cancelled'))

@section('body')
    <div class="min-h-screen flex items-center justify-center bg-gray-50 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8 text-center">
            <!-- Error Icon -->
            <div class="flex justify-center">
                <div class="relative">
                    <div class="absolute inset-0 bg-red-100 rounded-full opacity-75 animate-pulse"></div>
                    <div class="relative bg-red-500 text-white rounded-full p-6 w-20 h-20 flex items-center justify-center mx-auto">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Error Message -->
            <div>
                <h1 class="mt-6 text-3xl font-extrabold text-gray-900">
                    {{ ctrans('texts.payment_cancelled') }}
                </h1>
                <p class="mt-2 text-sm text-gray-600">
                    {{ ctrans('texts.payment_was_cancelled') }}
                </p>
            </div>

            <!-- Details Box -->
            <div class="bg-white shadow rounded-lg p-6 text-left">
                <p class="text-sm text-gray-600">
                    {{ ctrans('texts.the_payment_has_not_been_processed') }}
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="space-y-3">
                <a href="{{ route('client.invoices.index') }}" class="w-full inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                    {{ ctrans('texts.return_to_invoices') }}
                </a>
                <a href="{{ route('client.dashboard') }}" class="w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                    {{ ctrans('texts.back_to_dashboard') }}
                </a>
            </div>

            <!-- Footer Text -->
            <p class="text-xs text-gray-500">
                {{ ctrans('texts.if_you_continue_to_have_problems') }}
            </p>
        </div>
    </div>
@endsection
