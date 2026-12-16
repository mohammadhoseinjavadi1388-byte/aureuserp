<x-filament-panels::page>
    <div class="space-y-4">
        {{-- Filters --}}
        {{ $this->form }}

        @include('accounting::filament.clusters.reporting.pages.partials.currency-notice')

        {{-- Report Header --}}
        <x-filament::section>
            @php
                $data = $this->partnerLedgerData;
                $currency = $this->reportCurrencyCode();
                $reportDate = fn ($date, string $format): string => \App\Support\JalaliDate::isActive()
                    ? \App\Support\JalaliDate::format(\Carbon\Carbon::parse($date), $format)
                    : \Carbon\Carbon::parse($date)->format($format);
            @endphp
            
            <x-slot name="heading">
                {{ __('accounting::filament/clusters/reporting.common.from-to', ['report' => __('accounting::filament/clusters/reporting.pages.partner-ledger.navigation.title'), 'from' => $reportDate($data['date_from'], 'M d, Y'), 'to' => $reportDate($data['date_to'], 'M d, Y')]) }}
            </x-slot>

            <x-slot name="afterHeader">
                <div class="flex gap-2">
                    <x-filament::link
                        wire:click="expandAll"
                        tag="button"
                        size="sm"
                        color="primary"
                    >
                        {{ __('accounting::filament/clusters/reporting.common.expand-all') }}
                    </x-filament::link>

                    <span class="text-gray-500 dark:text-gray-400 flex items-center">/</span>
                    
                    <x-filament::link
                        wire:click="collapseAll"
                        tag="button"
                        size="sm"
                        color="primary"
                    >
                        {{ __('accounting::filament/clusters/reporting.common.collapse-all') }}
                    </x-filament::link>
                </div>
            </x-slot>
            
            {{-- Partner Ledger Table --}}
            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/5!">
                <table class="text-sm min-w-full divide-y divide-gray-200 dark:divide-white/5!">
                    <colgroup>
                        <col style="width: 50px;">
                        <col style="min-width: 250px;">
                        <col style="width: 180px;">
                        <col style="width: 180px;">
                        <col style="width: 140px;">
                        <col style="width: 140px;">
                        <col style="width: 120px; min-width: 120px;">
                        <col style="width: 120px; min-width: 120px;">
                        <col style="width: 120px; min-width: 120px;">
                    </colgroup>

                    <thead class="bg-gray-50/50 dark:bg-white/5">
                        <tr>
                            <th scope="col" class="px-3 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400"></th>
                            <th scope="col" class="px-3 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('accounting::filament/clusters/reporting.common.partner') }}</th>
                            <th scope="col" class="px-3 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('accounting::filament/clusters/reporting.common.journal') }}</th>
                            <th scope="col" class="px-3 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('accounting::filament/clusters/reporting.common.account') }}</th>
                            <th scope="col" class="px-3 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('accounting::filament/clusters/reporting.common.invoice-date') }}</th>
                            <th scope="col" class="px-3 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('accounting::filament/clusters/reporting.common.due-date') }}</th>
                            <th scope="col" class="px-3 py-2 text-end text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('accounting::filament/clusters/reporting.common.debit') }}</th>
                            <th scope="col" class="px-3 py-2 text-end text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('accounting::filament/clusters/reporting.common.credit') }}</th>
                            <th scope="col" class="px-3 py-2 text-end text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('accounting::filament/clusters/reporting.common.balance') }}</th>
                        </tr>
                    </thead>
                    
                    @php
                        $totalDebit = 0;
                        $totalCredit = 0;
                        $totalBalance = 0;
                    @endphp

                    @if($data['partners']->isNotEmpty())
                        @foreach($data['partners'] as $partner)
                            @php
                                $totalDebit += $partner->period_debit;
                                $totalCredit += $partner->period_credit;
                                $totalBalance += $partner->ending_balance;
                            @endphp
                            
                            <tbody wire:key="partner-{{ $partner->id }}" class="divide-y divide-gray-200 dark:divide-white/5!">
                                {{-- Partner Header Row --}}
                                    <tr 
                                        class="bg-gray-50/50 dark:bg-white/5 cursor-pointer hover:bg-gray-100/50 dark:hover:bg-white/5!"
                                        x-data="{ loading: false }"
                                        @click="loading = true; $wire.togglePartnerLines({{ $partner->id }}).then(() => loading = false)"
                                    >
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <svg x-show="!loading" class="w-4 h-4 transition-transform @if($this->isPartnerExpanded($partner->id)) rotate-90 @endif" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                                </svg>
                                                <x-filament::loading-indicator x-show="loading" x-cloak class="h-4 w-4" />
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span class="font-medium text-gray-900 dark:text-white">
                                                {{ $partner->name }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2"></td>
                                        <td class="px-3 py-2"></td>
                                        <td class="px-3 py-2"></td>
                                        <td class="px-3 py-2"></td>
                                        <td class="px-3 py-2 text-end whitespace-nowrap">
                                            <span class="text-gray-900 dark:text-white">
                                                {{ money((float) $partner->period_debit, $currency) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-end whitespace-nowrap">
                                            <span class="text-gray-900 dark:text-white">
                                                {{ money((float) $partner->period_credit, $currency) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-end whitespace-nowrap font-semibold">
                                            <span class="text-gray-900 dark:text-white">
                                                {{ money((float) $partner->ending_balance, $currency) }}
                                            </span>
                                        </td>
                                    </tr>

                                    {{-- Opening Balance Row --}}
                                    @if($partner->opening_balance != 0 && $this->isPartnerExpanded($partner->id))
                                        <tr class="bg-white dark:bg-gray-900">
                                            <td class="px-3 py-1.5"></td>
                                            <td class="px-3 py-1.5 whitespace-nowrap text-sm" style="padding-inline-start: 2rem;">
                                                <span class="italic text-gray-600 dark:text-gray-400">
                                                    {{ __('accounting::filament/clusters/reporting.common.opening-balance') }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-1.5 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                                                {{ $reportDate($data['date_from'], 'M d, Y') }}
                                            </td>
                                            <td class="px-3 py-1.5"></td>
                                            <td class="px-3 py-1.5"></td>
                                            <td class="px-3 py-1.5"></td>
                                            <td class="px-3 py-1.5 text-end text-sm whitespace-nowrap">
                                                <span class="text-gray-600 dark:text-gray-400">
                                                    {{ $partner->opening_balance > 0 ? money((float) $partner->opening_balance, $currency) : '' }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-1.5 text-end text-sm whitespace-nowrap">
                                                <span class="text-gray-600 dark:text-gray-400">
                                                    {{ $partner->opening_balance < 0 ? money((float) abs($partner->opening_balance), $currency) : '' }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-1.5 text-end text-sm whitespace-nowrap">
                                                <span class="font-semibold text-gray-600 dark:text-gray-400">{{ money((float) $partner->opening_balance, $currency) }}</span>
                                            </td>
                                        </tr>
                                    @endif

                                    @php
                                        $runningBalance = $partner->opening_balance;
                                    @endphp

                                    @if($this->isPartnerExpanded($partner->id))
                                        @foreach($this->getPartnerMoves($partner->id) as $move)
                                            @php
                                                $runningBalance += ($move['debit'] - $move['credit']);
                                            @endphp
                                            
                                            <tr class="bg-white dark:bg-gray-900">
                                            <td class="px-3 py-1.5"></td>
                                            <td class="px-3 py-1.5 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400" style="padding-inline-start: 2rem;">
                                                {{ $move['move_name'] }}

                                                @if($move['ref'])
                                                    <span class="text-xs text-gray-500 dark:text-gray-500">
                                                        ({{ $move['ref'] }})
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-1.5 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                                                {{ $move['journal_name'] }}
                                            </td>
                                            <td class="px-3 py-1.5 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                                                @if($move['account_code'])
                                                    {{ $move['account_code'] }} {{ $move['account_name'] }}
                                                @endif
                                            </td>
                                            <td class="px-3 py-1.5 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                                                {{ $reportDate($move['invoice_date'], 'M d, Y') }}
                                            </td>
                                            <td class="px-3 py-1.5 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                                                {{ $reportDate($move['invoice_date_due'], 'M d, Y') }}
                                            </td>
                                            <td class="px-3 py-1.5 text-end text-sm whitespace-nowrap">
                                                <span class="text-gray-600 dark:text-gray-400">
                                                    {{ $move['debit'] > 0 ? money((float) $move['debit'], $currency) : '' }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-1.5 text-end text-sm whitespace-nowrap">
                                                <span class="text-gray-600 dark:text-gray-400">
                                                    {{ $move['credit'] > 0 ? money((float) $move['credit'], $currency) : '' }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-1.5 text-end text-sm whitespace-nowrap">
                                                <span class="font-medium text-gray-600 dark:text-gray-400">
                                                    {{ money((float) $runningBalance, $currency) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                    @endif
                                </tbody>
                            @endforeach

                            <tbody>
                                {{-- Total Row --}}
                                <tr class="bg-gray-100/80 dark:bg-white/5 font-semibold border-t-2 border-gray-300 dark:border-white/5!">
                                    <td class="px-3 py-2"></td>
                                    <td class="px-3 py-2 text-gray-900 dark:text-white">
                                        {{ __('accounting::filament/clusters/reporting.common.total-of', ['report' => __('accounting::filament/clusters/reporting.pages.partner-ledger.navigation.title')]) }}
                                    </td>
                                    <td class="px-3 py-2"></td>
                                    <td class="px-3 py-2"></td>
                                    <td class="px-3 py-2"></td>
                                    <td class="px-3 py-2"></td>
                                    <td class="px-3 py-2 text-end whitespace-nowrap text-gray-900 dark:text-white">
                                        {{ money((float) $totalDebit, $currency) }}
                                    </td>
                                    <td class="px-3 py-2 text-end whitespace-nowrap text-gray-900 dark:text-white">
                                        {{ money((float) $totalCredit, $currency) }}
                                    </td>
                                    <td class="px-3 py-2 text-end whitespace-nowrap text-gray-900 dark:text-white">
                                        {{ money((float) $totalBalance, $currency) }}
                                    </td>
                                </tr>
                            </tbody>
                        @else
                            <tbody>
                                <tr>
                                    <td colspan="9" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">
                                        {{ __('accounting::filament/clusters/reporting.common.no-partners-transactions') }}
                                    </td>
                                </tr>
                            </tbody>
                        @endif
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
