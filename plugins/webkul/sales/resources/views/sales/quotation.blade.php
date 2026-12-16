<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style type="text/css">
        @if ($isPdf ?? false)
            body {
                margin: 0;
            }
        @endif

        @if (($isPdf ?? false) || ! $isRtl)
            .quotation-document,
            .quotation-document table,
            .quotation-document th,
            .quotation-document td,
            .quotation-document div,
            .quotation-document span,
            .quotation-document p,
            .quotation-document b,
            .quotation-document strong {
                font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif !important;
            }
        @endif

        .quotation-document {
            font-size: 14px;
            color: #333333;
            line-height: 1.6;
        }

        .agreement {
            margin-bottom: 50px;
            page-break-after: always;
        }

        .agreement:last-child {
            page-break-after: auto;
        }

        .header {
            width: 100%;
            margin-bottom: 20px;
        }

        .company-info {
            width: 50%;
            float: {{ $isRtl ? 'right' : 'left' }};
        }

        .company-logo {
            max-height: 60px;
            max-width: 200px;
            margin-bottom: 8px;
        }

        .company-name {
            font-size: 22px;
            color: #1a4587;
            margin-bottom: 6px;
        }

        .vendor-info {
            width: 45%;
            float: {{ $isRtl ? 'left' : 'right' }};
            text-align: {{ $isRtl ? 'left' : 'right' }};
            border-{{ $isRtl ? 'right' : 'left' }}: 2px solid #f0f0f0;
            padding-{{ $isRtl ? 'right' : 'left' }}: 20px;
        }

        .customer-name {
            font-size: 22px;
            margin-bottom: 6px;
        }

        .clearfix {
            clear: both;
        }

        .agreement-title {
            font-size: 22px;
            color: #1a4587;
            margin: 15px 0;
            padding: 8px 0;
            border-bottom: 2px solid #1a4587;
        }

        .details-table {
            width: 100%;
            margin: 10px 0;
            border-collapse: collapse;
        }

        .details-table td {
            padding: 6px 8px;
            vertical-align: top;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        .items-table th {
            background: #1a4587;
            color: #ffffff;
            padding: 8px 10px;
            text-align: {{ $isRtl ? 'right' : 'left' }};
        }

        .items-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e9ecef;
        }

        .items-table tr:nth-child(even) {
            background: #f8f9fa;
        }

        .items-table tr:nth-child(odd) {
            background: #ffffff;
        }

        .items-table .numeric,
        .summary .amount {
            text-align: {{ $isRtl ? 'left' : 'right' }};
        }

        .options-title {
            clear: both;
            font-size: 16px;
            color: #1a4587;
            margin-top: 20px;
            padding-bottom: 6px;
            border-bottom: 1px solid #1a4587;
        }

        .summary {
            width: 100%;
            display: inline-block;
        }

        .summary table {
            float: {{ $isRtl ? 'left' : 'right' }};
            width: 280px;
            padding-top: 5px;
            padding-bottom: 5px;
            white-space: nowrap;
        }

        .summary table td {
            padding: 5px 10px;
        }

        .summary .grand-total td {
            border-top: 1px solid #e9ecef;
        }

        .terms {
            clear: both;
            margin-top: 20px;
        }

        .terms-body {
            margin-top: 6px;
        }

        .payment-info {
            clear: both;
            margin-top: 15px;
            padding: 12px;
            border-radius: 6px;
            color: #1a4587;
        }

        .payment-info-title {
            font-weight: {{ $isRtl ? 'bold' : '600' }};
            margin-bottom: 10px;
        }

        :is(.dark .fi-modal-window:has(.quotation-document)) {
            background-color: #ffffff;
            --tw-ring-color: rgb(3 7 18 / 0.1);
        }

        :is(.dark .fi-modal-window:has(.quotation-document) .fi-modal-heading) {
            color: #030712;
        }

        :is(.dark .fi-modal-window:has(.quotation-document) .fi-modal-header),
        :is(.dark .fi-modal-window:has(.quotation-document) .fi-modal-footer) {
            border-color: rgb(3 7 18 / 0.1);
        }

        :is(.dark .fi-modal-window:has(.quotation-document) .fi-modal-close-btn) {
            color: #9ca3af;
        }

        :is(.dark .fi-modal-window:has(.quotation-document) .fi-modal-footer .fi-btn:not(.fi-color)) {
            background-color: #ffffff;
            color: #030712;
            --tw-ring-color: rgb(3 7 18 / 0.1);
        }
    </style>
</head>

<body>
    @php
        $enableUom = settings(\Webkul\Product\Settings\ProductSettings::class)->enable_uom;

        $showDiscount = settings(\Webkul\Sale\Settings\PriceSettings::class)->enable_discount
            && ($record->lines->contains(fn ($line) => (float) $line->discount > 0)
                || $record->optionalLines->contains(fn ($option) => (float) $option->discount > 0));

        $terms = filled(trim(strip_tags((string) $record->note, '<img>'))) ? $record->note : null;

        $formatAmount = fn (mixed $value): string => $isRtl
            ? money((float) $value, $record->currency->name)
            : $record->currency->symbol.' '.number_format((float) $value, 2);

        $formatDate = fn (\Carbon\CarbonInterface $date): string => \App\Support\JalaliDate::isActive()
            ? \App\Support\JalaliDate::format($date, 'Y/m/d')
            : $date->format('Y-m-d');

        $separator = $isRtl ? '، ' : ', ';

        $addressLines = fn (object $address): array => array_values(array_filter([
            collect([$address->street1, $address->street2])->filter(fn (mixed $part): bool => filled($part))->join($separator),
            collect([$address->city, $address->state?->name, $address->zip])->filter(fn (mixed $part): bool => filled($part))->join($separator),
            $address->country?->name,
        ], fn (mixed $line): bool => filled($line)));

        $logoPath = $record->company->partner?->avatar;

        $logoDisk = \Illuminate\Support\Facades\Storage::disk('public');

        $logoSource = null;

        if (filled($logoPath) && $logoDisk->exists($logoPath)) {
            $logoSource = ($isPdf ?? false)
                ? 'data:'.($logoDisk->mimeType($logoPath) ?: 'image/png').';base64,'.base64_encode((string) $logoDisk->get($logoPath))
                : $logoDisk->url($logoPath);
        }

        $customerAddress = $record->partner->addresses->first() ?? $record->partner;
    @endphp

    <div class="quotation-document">
        <div class="agreement">
            <!-- Header Section -->
            <div class="header">
                <!-- Company Address -->
                <div class="company-info">
                    @if ($logoSource)
                        <img class="company-logo" src="{{ $logoSource }}" alt="{{ $record->company->name }}">
                    @endif

                    <div class="company-name">{{ $record->company->name }}</div>

                    @foreach ($addressLines($record->company) as $line)
                        <div>{{ $line }}</div>
                    @endforeach

                    @if ($record->company->email)
                        <div>{{ __('support::support.documents.email') }}: <span dir="ltr">{{ $record->company->email }}</span></div>
                    @endif

                    @if ($record->company->phone)
                        <div>{{ __('support::support.documents.phone') }}: <span dir="ltr">{{ $record->company->phone }}</span></div>
                    @endif
                </div>

                <!-- Customer Address -->
                <div class="vendor-info">
                    <div class="customer-name">{{ $record->partner->name }}</div>

                    @foreach ($addressLines($customerAddress) as $line)
                        <div>{{ $line }}</div>
                    @endforeach

                    @if ($customerAddress->email)
                        <div>{{ __('support::support.documents.email') }}: <span dir="ltr">{{ $customerAddress->email }}</span></div>
                    @endif

                    @if ($customerAddress->phone)
                        <div>{{ __('support::support.documents.phone') }}: <span dir="ltr">{{ $customerAddress->phone }}</span></div>
                    @endif
                </div>

                <div class="clearfix"></div>
            </div>

            <!-- Agreement Title -->
            <div class="agreement-title">
                @php
                    $title = $record->state == \Webkul\Sale\Enums\OrderState::SALE ? __('sales::app.documents.order') : __('sales::app.documents.quotation');
                @endphp

                {{ __('sales::app.documents.title', ['document' => $title, 'name' => $record->name]) }}
            </div>

            <!-- Details Table -->
            <table class="details-table">
                <tr>
                    @if ($record->date_order)
                        <td width="33%">
                            <strong>{{ __('sales::app.documents.date', ['document' => $title]) }}</strong><br>
                            {{ $formatDate($record->date_order) }}
                        </td>
                    @endif

                    @if ($record->validity_date)
                        <td width="33%">
                            <strong>{{ __('sales::app.documents.expiration-date') }}</strong><br>
                            {{ $formatDate($record->validity_date) }}
                        </td>
                    @endif

                    @if ($record->paymentTerm)
                        <td width="33%">
                            <strong>{{ __('sales::app.documents.payment-terms') }}</strong><br>
                            {{ $record->paymentTerm->name }}
                        </td>
                    @endif
                </tr>
            </table>

            <!-- Items Table -->
            @if (! $record->lines->isEmpty())
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>{{ __('sales::app.documents.product') }}</th>
                            <th>{{ __('sales::app.documents.quantity') }}</th>

                            @if ($enableUom)
                                <th>{{ __('sales::app.documents.unit') }}</th>
                            @endif

                            <th>{{ __('sales::app.documents.unit-price') }}</th>

                            @if ($showDiscount)
                                <th>{{ __('sales::app.documents.discount-percentage') }}</th>
                            @endif

                            <th>{{ __('sales::app.documents.amount') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($record->lines as $item)
                            <tr>
                                <td>{{ $item->product->name }}</td>
                                <td>{{ number_format($item->product_uom_qty) }}</td>

                                @if ($enableUom)
                                    <td>{{ $item->product->uom->name }}</td>
                                @endif

                                <td>{{ $formatAmount($item->price_unit) }}</td>

                                @if ($showDiscount)
                                    <td>{{ floatval($item->discount) }}%</td>
                                @endif

                                <td class="numeric">{{ $formatAmount($item->price_subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <!-- Optional Products Table -->
            @if (in_array($record->state, [\Webkul\Sale\Enums\OrderState::DRAFT, \Webkul\Sale\Enums\OrderState::SENT]) && ! $record->optionalLines->isEmpty())
                <div class="options-title">{{ __('sales::app.documents.options') }}</div>

                <table class="items-table">
                    <thead>
                        <tr>
                            <th>{{ __('sales::app.documents.product') }}</th>
                            <th>{{ __('sales::app.documents.quantity') }}</th>

                            @if ($enableUom)
                                <th>{{ __('sales::app.documents.unit') }}</th>
                            @endif

                            <th>{{ __('sales::app.documents.unit-price') }}</th>

                            @if ($showDiscount)
                                <th>{{ __('sales::app.documents.discount-percentage') }}</th>
                            @endif

                            <th>{{ __('sales::app.documents.amount') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($record->optionalLines as $option)
                            @php
                                $optionAmount = $option->price_unit * $option->quantity * (1 - (($option->discount ?? 0) / 100));
                            @endphp

                            <tr>
                                <td>{{ filled($option->name) ? $option->name : $option->product->name }}</td>
                                <td>{{ number_format($option->quantity) }}</td>

                                @if ($enableUom)
                                    <td>{{ $option->uom?->name ?? $option->product->uom->name }}</td>
                                @endif

                                <td>{{ $formatAmount($option->price_unit) }}</td>

                                @if ($showDiscount)
                                    <td>{{ floatval($option->discount) }}%</td>
                                @endif

                                <td class="numeric">{{ $formatAmount($optionAmount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div class="summary">
                <table>
                    <tbody>
                        <tr>
                            <td>{{ __('sales::app.documents.subtotal') }}</td>
                            <td>-</td>
                            <td class="amount">{{ $formatAmount($record->amount_untaxed) }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('sales::app.documents.tax') }}</td>
                            <td>-</td>
                            <td class="amount">{{ $formatAmount($record->amount_tax) }}</td>
                        </tr>
                        <tr class="grand-total">
                            <td><b>{{ __('sales::app.documents.grand-total') }}</b></td>
                            <td>-</td>
                            <td class="amount"><b>{{ $formatAmount($record->amount_total) }}</b></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Terms and Conditions Section -->
            @if ($terms)
                <div class="terms">
                    <div class="options-title">{{ __('sales::app.documents.terms-and-conditions') }}</div>

                    <div class="terms-body">{!! str($terms)->sanitizeHtml() !!}</div>
                </div>
            @endif

            <!-- Payment Information Section -->
            @if ($record->name)
                <div class="payment-info">
                    <div class="payment-info-title">{{ __('sales::app.documents.payment-information') }}</div>
                    <div>
                        {{ __('sales::app.documents.payment-communication') }}: {{ $record->name }}
                        @if ($record?->partnerBank?->bank?->name || $record?->partnerBank?->account_number)
                            <br>
                            <span class="payment-info-details">{{ __('sales::app.documents.account-details') }}</span>
                            {{ $record?->partnerBank?->bank?->name ?? 'N/A' }}
                            ({{ $record?->partnerBank?->account_number ?? 'N/A' }})
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</body>

</html>
