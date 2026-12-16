<x-filament::section>
    <x-slot name="heading">
        @if ($journalUrl = $this->getUrl('index'))
            <x-filament::link
                tag="a"
                :href="$journalUrl"
            >
                {{ $journal->name }}
            </x-filament::link>
        @else
            {{ $journal->name }}
        @endif
    </x-slot>

    <x-slot name="afterHeader">
        <x-filament::button
            :href="$this->getUrl('create')"
            tag="a"
        >
            {{ __('accounting::filament/widgets/journal-chart-widget.new') }}
        </x-filament::button>
    </x-slot>

    <div class="flex flex-col gap-3 mb-4 items-end">
        @foreach ($dashboard['stats'] as $key => $stat)
            @if ($stat['visible'] ?? (($stat['value'] ?? 0) > 0 || ($stat['amount'] ?? null)))
                <div class="flex gap-6 items-center">
                    @if ($stat['url'] ?? null)
                        <x-filament::link
                            tag="a"
                            :href="$stat['url']"
                            class="inline-flex items-center"
                        >
                            @if (($stat['value'] ?? 0) > 0)
                                {{ $stat['value'] }}
                            @endif

                            {{ $stat['label'] ?? '' }}
                        </x-filament::link>
                    @else
                        <span class="inline-flex items-center">
                            @if (($stat['value'] ?? 0) > 0)
                                {{ $stat['value'] }}
                            @endif

                            {{ $stat['label'] ?? '' }}
                        </span>
                    @endif

                    @isset($stat['formatted_amount'])
                        <span>
                            {{ $stat['formatted_amount'] }}
                        </span>
                    @endisset
                </div>
            @endif
        @endforeach
    </div>

    @php
        $chartData = $this->getChartData();
    @endphp

    <div class="mt-4">
        @include('support::filament.widgets.local-chart', [
            'data' => $chartData,
            'type' => $chartData['type'],
            'label' => $journal->name,
            'maxHeight' => '300px',
            'options' => [
                'plugins' => [
                    'legend' => ['display' => false],
                ],
                'scales' => [
                    'y' => [
                        'beginAtZero' => true,
                        'ticks' => ['precision' => 0],
                    ],
                ],
            ],
        ])
    </div>
</x-filament::section>
