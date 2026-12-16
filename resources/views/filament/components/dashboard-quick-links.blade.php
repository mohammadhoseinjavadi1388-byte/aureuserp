{{--
    The work lists of a module, under its dashboard's title (App\Filament\Support\DashboardQuickLinks).
    Bridge look: flat surface chips with a 1px ring; the icon after the label.
--}}
<nav class="bridge-quick-links" aria-label="{{ __('admin.dashboard-quick-links.label') }}">
    <ul class="bridge-quick-links-list" role="list">
        @foreach ($links as $link)
            <li>
                <a href="{{ $link['url'] }}" class="bridge-quick-link">
                    <span>{{ $link['label'] }}</span>

                    {{ \Filament\Support\generate_icon_html($link['icon'], attributes: new \Illuminate\View\ComponentAttributeBag(['class' => 'bridge-quick-link-icon', 'aria-hidden' => 'true'])) }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
