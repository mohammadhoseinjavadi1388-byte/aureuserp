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
    <title>{{ __('accounting::filament/clusters/reporting.pages.aged-receivable.navigation.title') }} - {{ $asOfDate }}</title>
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
            text-align: {{ $isRtl ? 'left' : 'right' }};
            font-weight: bold;
            font-size: 10pt;
            text-transform: uppercase;
            color: #6b7280;
            border-bottom: 2px solid #d1d5db;
        }
        
        table th:first-child {
            text-align: {{ $isRtl ? 'right' : 'left' }};
        }
        
        table td {
            padding: 4px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9pt;
            text-align: {{ $isRtl ? 'left' : 'right' }};
        }
        
        table td:first-child {
            text-align: {{ $isRtl ? 'right' : 'left' }};
            font-weight: {{ $isRtl ? 'normal' : '500' }};
            color: #111827;
        }
        
        .total-row {
            font-weight: bold;
            background-color: #e5e7eb;
            border-top: 2px solid #6b7280;
            color: #111827;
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
        <h1>{{ __('accounting::filament/clusters/reporting.pages.aged-receivable.navigation.title') }}</h1>
        <p>{{ __('accounting::filament/clusters/reporting.common.as-of-date', ['date' => $reportDate($asOfDate, 'F j, Y')]) }}</p>
    </div>

    @if(empty($partners))
        <div class="no-data">{{ __('accounting::filament/clusters/reporting.common.no-data') }}</div>
    @else
        @php
            $totalAtDate = 0;
            $totalPeriod1 = 0;
            $totalPeriod2 = 0;
            $totalPeriod3 = 0;
            $totalPeriod4 = 0;
            $totalOlder = 0;
            $grandTotal = 0;
        @endphp

        <table>
            <thead>
                <tr>
                    <th>{{ __('accounting::filament/clusters/reporting.common.partner') }}</th>
                    <th>{{ __('accounting::filament/clusters/reporting.common.at-date') }}</th>
                    <th>1-{{ $period }}</th>
                    <th>{{ $period + 1 }}-{{ $period * 2 }}</th>
                    <th>{{ ($period * 2) + 1 }}-{{ $period * 3 }}</th>
                    <th>{{ ($period * 3) + 1 }}-{{ $period * 4 }}</th>
                    <th>{{ __('accounting::filament/clusters/reporting.common.older') }}</th>
                    <th>{{ __('accounting::filament/clusters/reporting.common.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($partners as $partner)
                    @php
                        $totalAtDate += $partner['at_date'];
                        $totalPeriod1 += $partner['period_1'];
                        $totalPeriod2 += $partner['period_2'];
                        $totalPeriod3 += $partner['period_3'];
                        $totalPeriod4 += $partner['period_4'];
                        $totalOlder += $partner['older'];
                        $grandTotal += $partner['total'];
                    @endphp
                    <tr>
                        <td>{{ $partner['partner_name'] }}</td>
                        <td>{{ money((float) $partner['at_date'], $currency) }}</td>
                        <td>{{ money((float) $partner['period_1'], $currency) }}</td>
                        <td>{{ money((float) $partner['period_2'], $currency) }}</td>
                        <td>{{ money((float) $partner['period_3'], $currency) }}</td>
                        <td>{{ money((float) $partner['period_4'], $currency) }}</td>
                        <td>{{ money((float) $partner['older'], $currency) }}</td>
                        <td>{{ money((float) $partner['total'], $currency) }}</td>
                    </tr>
                    
                    @if(in_array($partner['id'], $expandedPartners ?? []) && isset($partnerLines[$partner['id']]))
                        @foreach($partnerLines[$partner['id']] as $line)
                            <tr class="line-row">
                                <td style="padding-{{ $isRtl ? 'right' : 'left' }}: 20px; font-weight: 400;">{{ $line['move_name'] }}</td>
                                <td>{{ $line['at_date'] != 0 ? money((float) $line['at_date'], $currency) : '' }}</td>
                                <td>{{ $line['period_1'] != 0 ? money((float) $line['period_1'], $currency) : '' }}</td>
                                <td>{{ $line['period_2'] != 0 ? money((float) $line['period_2'], $currency) : '' }}</td>
                                <td>{{ $line['period_3'] != 0 ? money((float) $line['period_3'], $currency) : '' }}</td>
                                <td>{{ $line['period_4'] != 0 ? money((float) $line['period_4'], $currency) : '' }}</td>
                                <td>{{ $line['older'] != 0 ? money((float) $line['older'], $currency) : '' }}</td>
                                <td></td>
                            </tr>
                        @endforeach
                    @endif
                @endforeach

                <tr class="total-row">
                    <td>{{ __('accounting::filament/clusters/reporting.common.total') }}</td>
                    <td>{{ money((float) $totalAtDate, $currency) }}</td>
                    <td>{{ money((float) $totalPeriod1, $currency) }}</td>
                    <td>{{ money((float) $totalPeriod2, $currency) }}</td>
                    <td>{{ money((float) $totalPeriod3, $currency) }}</td>
                    <td>{{ money((float) $totalPeriod4, $currency) }}</td>
                    <td>{{ money((float) $totalOlder, $currency) }}</td>
                    <td>{{ money((float) $grandTotal, $currency) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer">
        <div class="page-number">{{ __('accounting::filament/clusters/reporting.common.page') }} <span class="page-counter"></span></div>
        <div>{{ __('accounting::filament/clusters/reporting.common.generated-on', ['date' => $reportDate(now(), 'F j, Y'), 'time' => $reportDate(now(), 'g:i A')]) }}</div>
    </div>
</body>
</html>
