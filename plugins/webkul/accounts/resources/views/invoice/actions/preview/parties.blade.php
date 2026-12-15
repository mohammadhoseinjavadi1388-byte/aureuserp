{{--
    The two address blocks at the top of an invoice, bill, credit note or refund: the company
    with its logo, and the customer or vendor. Empty address parts leave no stray separator,
    and phone numbers, e-mail addresses, tax ids and postcodes read left to right inside
    right-to-left text. The logo is the company's own (its partner avatar): a data URI in
    the PDF, because dompdf needs a file it can read, and the public file URL on screen.
--}}
@php
    $forScreen ??= false;

    $separator = $isRtl ? '، ' : ', ';

    $joinParts = fn (array $parts): string => collect($parts)
        ->map(fn (?string $part): string => trim((string) $part))
        ->filter(fn (string $part): bool => $part !== '')
        ->implode($separator);

    $isolate = fn (?string $value, bool $isLatin = false): string => '<bdi dir="ltr"'.($isLatin ? ' class="bridge-latin"' : '').'>'.e(trim((string) $value)).'</bdi>';

    $company = $record->company;

    $companyPartner = $company?->partner;

    $logo = null;

    if (filled($companyPartner?->avatar)) {
        try {
            $disk = \Illuminate\Support\Facades\Storage::disk();

            if ($disk->exists($companyPartner->avatar)) {
                $logo = $forScreen
                    ? $disk->url($companyPartner->avatar)
                    : 'data:'.($disk->mimeType($companyPartner->avatar) ?: 'image/png').';base64,'.base64_encode((string) $disk->get($companyPartner->avatar));
            }
        } catch (\Throwable) {
            $logo = null;
        }
    }

    $parties = [
        [
            'class'   => 'company-info',
            'name'    => $company?->name,
            'color'   => '#1a4587',
            'logo'    => $logo,
            'address' => $companyPartner,
            'email'   => $company?->email,
            'phone'   => $company?->phone,
            'taxId'   => $company?->tax_id ?: $companyPartner?->tax_id,
        ],
        [
            'class'   => 'vendor-info',
            'name'    => $record->partner?->name ?? $record->invoice_partner_display_name,
            'color'   => null,
            'logo'    => null,
            'address' => $record->partner,
            'email'   => $record->partner?->email,
            'phone'   => $record->partner?->phone,
            'taxId'   => $record->partner?->tax_id,
        ],
    ];
@endphp

<div class="header">
    @foreach ($parties as $party)
        @php
            $address = $party['address'];

            $streetLine = $joinParts([$address?->street1, $address?->street2]);

            $cityLine = collect([
                e(trim((string) $address?->city)),
                e(trim((string) $address?->state?->name)),
                filled($address?->zip) ? $isolate($address->zip) : '',
            ])->filter(fn (string $part): bool => $part !== '')->implode(e($separator));
        @endphp

        <div class="{{ $party['class'] }}">
            @if ($party['logo'])
                <img class="company-logo" src="{{ $party['logo'] }}" alt="{{ $party['name'] }}">
            @endif

            <div style="font-size: 22px; margin-bottom: 6px;{{ $party['color'] ? ' color: '.$party['color'].';' : '' }}">{{ $party['name'] }}</div>

            @if ($streetLine !== '')
                <div>{{ $streetLine }}</div>
            @endif

            @if ($cityLine !== '')
                <div>{!! $cityLine !!}</div>
            @endif

            @if ($address?->country)
                <div>{{ $address->country->name }}</div>
            @endif

            @if (filled($party['email']))
                <div>{{ __('support::support.documents.email') }}: {!! $isolate($party['email'], isLatin: true) !!}</div>
            @endif

            @if (filled($party['phone']))
                <div>{{ __('support::support.documents.phone') }}: {!! $isolate($party['phone']) !!}</div>
            @endif

            @if (filled($party['taxId']))
                <div>{{ __('accounts::account-manager.documents.labels.tax-id') }}: {!! $isolate($party['taxId'], isLatin: true) !!}</div>
            @endif
        </div>
    @endforeach

    <div class="clearfix"></div>
</div>
