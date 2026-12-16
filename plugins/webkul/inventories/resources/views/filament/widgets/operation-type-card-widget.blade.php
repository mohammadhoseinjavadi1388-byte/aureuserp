<div>
    <x-filament::section>
        <x-slot name="heading">
            <x-filament::link :href="$this->getUrl()">
                {{ $operationType->name }}
            </x-filament::link>

            @if ($operationType->warehouse)
                <div class="text-sm font-normal text-gray-500 dark:text-gray-400">
                    {{ $operationType->warehouse->name }}
                </div>
            @endif
        </x-slot>

        <div class="flex items-start justify-between gap-4">
            <x-filament::button
                tag="a"
                :href="$this->getUrl('ready')"
                size="sm"
            >
                {{ $dashboard['ready_label'] }}
            </x-filament::button>

            <div class="flex flex-col gap-1 items-end">
                @foreach ($dashboard['links'] as $link)
                    <x-filament::link
                        :href="$link['url']"
                        size="sm"
                    >
                        {{ $link['count'] }} {{ $link['label'] }}
                    </x-filament::link>
                @endforeach
            </div>
        </div>

        <div class="mt-2">
            @include('support::filament.widgets.local-chart', [
                'data' => $this->getChartData(),
                'type' => 'bar',
                'label' => $operationType->name,
                'maxHeight' => '120px',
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
</div>
