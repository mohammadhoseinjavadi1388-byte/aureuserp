{{--
    The instalment schedule of a document whose payment term splits it into more than one
    payment: each due date (Jalali in Persian) with its amount. A single payment is already
    told by the due date at the top, so it gets no table.
--}}
@php
    $installments = $record->invoice_payment_term_id
        ? $record->paymentTermLines->sortBy('date_maturity')->values()
        : collect();
@endphp

@if ($installments->count() > 1)
    <div class="installments">
        <div class="payment-info-title">{{ __('accounts::account-manager.documents.labels.installments') }}</div>

        <table class="items-table installments-table">
            <thead>
                <tr>
                    <th>{{ __('accounts::account-manager.documents.labels.due-date') }}</th>
                    <th class="numeric">{{ __('accounts::account-manager.documents.labels.amount') }}</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($installments as $installment)
                    <tr>
                        <td>{{ $installment->date_maturity ? (\App\Support\JalaliDate::isActive() ? \App\Support\JalaliDate::format($installment->date_maturity, 'Y/m/d') : $installment->date_maturity->format('Y-m-d')) : '-' }}</td>
                        <td class="numeric">{{ money(abs((float) $installment->amount_currency), $record->currency->name) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
