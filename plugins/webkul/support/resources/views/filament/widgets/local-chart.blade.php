@php
    use Filament\Support\Facades\FilamentAsset;
    use Filament\Support\View\ComponentAttributeBag as FilamentComponentAttributeBag;
    use Filament\Widgets\View\Components\ChartWidgetComponent;

    $options ??= [];
    $color ??= 'primary';
    $maxHeight ??= '300px';
    $label ??= null;
@endphp

{{--
    A chart drawn by the chart script that ships with the panel, for widgets that are not a
    Filament ChartWidget. Nothing is fetched from an outside server, so the chart also draws on
    a network that cannot reach a public CDN, and it gets the same colours, font and digit
    handling as every other chart in the panel.

    Expects: $data (labels and datasets), $type, and optionally $options, $color, $maxHeight
    and $label (the accessible name of the chart).
--}}
<div
    class="fi-wi-chart"
    @if (filled($label))
        role="img"
        aria-label="{{ $label }}"
    @endif
>
    <div
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('chart', 'filament/widgets') }}"
        wire:ignore
        data-chart-type="{{ $type }}"
        x-data="chart({
                    cachedData: @js($data),
                    options: @js($options),
                    type: @js($type),
                })"
        {{
            (new FilamentComponentAttributeBag)
                ->color(ChartWidgetComponent::class, $color)
                ->class([
                    'fi-wi-chart-frame',
                    'fi-wi-chart-canvas-ctn',
                    'fi-wi-chart-frame-no-aspect-ratio',
                ])
        }}
    >
        <canvas
            x-ref="canvas"
            aria-hidden="true"
            @style([
                'width: 100%',
                'max-height: ' . e($maxHeight),
            ])
        ></canvas>

        <span aria-hidden="true" x-ref="backgroundColorElement" class="fi-wi-chart-bg-color"></span>
        <span aria-hidden="true" x-ref="borderColorElement" class="fi-wi-chart-border-color"></span>
        <span aria-hidden="true" x-ref="gridColorElement" class="fi-wi-chart-grid-color"></span>
        <span aria-hidden="true" x-ref="textColorElement" class="fi-wi-chart-text-color"></span>
        <span aria-hidden="true" x-ref="tooltipBackgroundColorElement" class="fi-wi-chart-tooltip-bg-color"></span>
        <span aria-hidden="true" x-ref="tooltipTextColorElement" class="fi-wi-chart-tooltip-text-color"></span>
        <span aria-hidden="true" x-ref="tooltipBorderColorElement" class="fi-wi-chart-tooltip-border-color"></span>
    </div>
</div>
