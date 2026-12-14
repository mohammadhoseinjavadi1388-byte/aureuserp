<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    @php
        $currency ??= null;
        $reportDate = fn ($date, string $format): string => \App\Support\JalaliDate::isActive()
            ? \App\Support\JalaliDate::format(\Carbon\Carbon::parse($date), $format)
            : \Carbon\Carbon::parse($date)->format($format);
    @endphp
    <meta charset="utf-8">
    <title>{{ __('accounting::filament/clusters/reporting.common.from-to', ['report' => __('accounting::filament/clusters/reporting.pages.general-ledger.navigation.title'), 'from' => $reportDate($data['date_from'], 'M d, Y'), 'to' => $reportDate($data['date_to'], 'M d, Y')]) }}</title>
    <style>
        html,
        body,
        table,
        th,
        td,
        div,
        span,
        p,
        b,
        strong {
            font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif !important;
        }

        @page {
            margin: 1cm 1cm;
            size: A4 landscape;
        }
        
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
            color: #1f2937;
            line-height: 1.3;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #1f2937;
            padding-bottom: 10px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 16pt;
            font-weight: bold;
            color: #111827;
        }
        
        .header p {
            margin: 5px 0 0 0;
            font-size: 10pt;
            color: #6b7280;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        table th {
            background-color: #f3f4f6;
            padding: 6px 4px;
            text-align: {{ $isRtl ? 'right' : 'left' }};
            font-weight: bold;
            font-size: 10pt;
            text-transform: uppercase;
            color: #6b7280;
            border-bottom: 2px solid #d1d5db;
        }
        
        table th.text-right {
            text-align: {{ $isRtl ? 'left' : 'right' }};
        }
        
        table td {
            padding: 4px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9pt;
        }
        
        .account-header {
            background-color: #f9fafb;
            font-weight: bold;
            color: #111827;
        }
        
        .move-row {
            padding-{{ $isRtl ? 'right' : 'left' }}: 15px !important;
            color: #4b5563;
        }
        
        .opening-balance {
            background-color: #fef3c7;
            font-style: italic;
            padding-{{ $isRtl ? 'right' : 'left' }}: 15px !important;
        }
        
        .total-row {
            font-weight: bold;
            background-color: #e5e7eb;
            border-top: 2px solid #6b7280;
            color: #111827;
        }
        
        .text-right {
            text-align: {{ $isRtl ? 'left' : 'right' }};
        }
        
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 10pt;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 5px;
        }
        
        .page-counter:after {
            content: counter(page);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ __('accounting::filament/clusters/reporting.pages.general-ledger.navigation.title') }}</h1>
        <p>{{ __('accounting::filament/clusters/reporting.common.period', ['from' => $reportDate($data['date_from'], 'F j, Y'), 'to' => $reportDate($data['date_to'], 'F j, Y')]) }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('accounting::filament/clusters/reporting.common.account') }}</th>
                <th>{{ __('accounting::filament/clusters/reporting.common.date') }}</th>
                <th>{{ __('accounting::filament/clusters/reporting.common.communication') }}</th>
                <th>{{ __('accounting::filament/clusters/reporting.common.partner') }}</th>
                <th class="text-right">{{ __('accounting::filament/clusters/reporting.common.debit') }}</th>
                <th class="text-right">{{ __('accounting::filament/clusters/reporting.common.credit') }}</th>
                <th class="text-right">{{ __('accounting::filament/clusters/reporting.common.balance') }}</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalDebit = 0;
                $totalCredit = 0;
            @endphp

            @foreach($data['accounts'] as $account)
                @php
                    $totalDebit += $account->period_debit;
                    $totalCredit += $account->period_credit;
                    $isExpanded = in_array($account->id, $expandedAccounts ?? []);
                    $moves = $isExpanded ? $getAccountMoves($account->id) : [];
                    $runningBalance = $account->opening_balance;
                @endphp

                {{-- Account Header --}}
                <tr class="account-header">
                    <td>{{ $account->code }} {{ $account->name }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="text-right">{{ money((float) $account->period_debit, $currency) }}</td>
                    <td class="text-right">{{ money((float) $account->period_credit, $currency) }}</td>
                    <td class="text-right">{{ money((float) $account->ending_balance, $currency) }}</td>
                </tr>

                {{-- Opening Balance --}}
                @if($account->opening_balance != 0 && $isExpanded)
                    <tr class="opening-balance">
                        <td class="move-row">{{ __('accounting::filament/clusters/reporting.common.opening-balance') }}</td>
                        <td>{{ $reportDate($data['date_from'], 'm/d/Y') }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="text-right">{{ money((float) $account->opening_balance, $currency) }}</td>
                    </tr>
                @endif

                {{-- Move Lines --}}
                @if($isExpanded)
                    @foreach($moves as $move)
                    @php
                        $runningBalance += $move['debit'] - $move['credit'];
                    @endphp
                    <tr>
                        <td class="move-row">{{ $move['move_name'] }}</td>
                        <td>{{ $reportDate($move['date'], 'm/d/Y') }}</td>
                        <td>{{ $move['name'] ?? '' }}</td>
                        <td>{{ $move['partner_name'] ?? '' }}</td>
                        <td class="text-right">{{ $move['debit'] > 0 ? money((float) $move['debit'], $currency) : '' }}</td>
                        <td class="text-right">{{ $move['credit'] > 0 ? money((float) $move['credit'], $currency) : '' }}</td>
                        <td class="text-right">{{ money((float) $runningBalance, $currency) }}</td>
                    </tr>
                @endforeach
                @endif
            @endforeach

            {{-- Totals --}}
            <tr class="total-row">
                <td>{{ __('accounting::filament/clusters/reporting.common.total') }}</td>
                <td></td>
                <td></td>
                <td></td>
                <td class="text-right">{{ money((float) $totalDebit, $currency) }}</td>
                <td class="text-right">{{ money((float) $totalCredit, $currency) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <div class="page-number">{{ __('accounting::filament/clusters/reporting.common.page') }} <span class="page-counter"></span></div>
        <div>{{ __('accounting::filament/clusters/reporting.common.generated-on', ['date' => $reportDate(now(), 'F j, Y'), 'time' => $reportDate(now(), 'g:i A')]) }}</div>
    </div>
</body>
</html>
