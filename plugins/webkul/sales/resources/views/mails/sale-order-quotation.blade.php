{{--
    The e-mail a sales order is sent with. The sending company's name closes the mail through the
    layout's sender line; above it, the company's phone, e-mail address and website, each read
    left to right inside right-to-left text, and only the ones the company has filled in.
--}}
@php
    $sendingCompany = $payload['from']['company'] ?? null;

    $website = trim((string) ($sendingCompany['website'] ?? ''));

    $contactDetails = collect([
        filled($sendingCompany['phone'] ?? null) ? '<bdi dir="ltr">'.e($sendingCompany['phone']).'</bdi>' : null,
        filled($sendingCompany['email'] ?? null) ? '<bdi dir="ltr">'.e($sendingCompany['email']).'</bdi>' : null,
        $website === '' ? null : (preg_match('#^https?://#i', $website)
            ? '<a href="'.e($website).'" dir="ltr">'.e(preg_replace('#^https?://#i', '', $website)).'</a>'
            : '<bdi dir="ltr">'.e($website).'</bdi>'),
    ])->filter()->implode(' | ');
@endphp
<x-support::emails.layout :company="$sendingCompany['name'] ?? null">
    <div class="breadcrumb">
        <p>{{ $payload['record_name'] }}</p>
    </div>

    <div class="notification">
        {!! str($payload['description'])->sanitizeHtml() !!}
    </div>

    @if ($contactDetails !== '')
        <div class="company-info">
            <p class="company-details">{!! $contactDetails !!}</p>
        </div>
    @endif
</x-support::emails.layout>

<style>
    .breadcrumb {
        font-size: 14px;
        margin-bottom: 20px;
        border-bottom: 1px solid rgb(204, 204, 204);
        padding-bottom: 10px;
        display: flex;
        align-items: center;
    }

    .breadcrumb p {
        font-weight: bold;
        margin: 0;
        margin-left: 10px;
    }

    .view-button {
        display: inline-block;
        padding: 5px 10px;
        font-size: 12px;
        font-weight: bold;
        color: #fff;
        background-color: #007bff;
        border-radius: 3px;
        text-decoration: none;
    }

    .view-button:hover {
        background-color: #0056b3;
    }

    .notification {
        margin: 20px 0;
        color: #555;
        font-size: 13px;
    }


    .company-info {
        font-size: 13px;
        color: #666;
        border-top: 1px solid rgb(204, 204, 204);
        padding-top: 10px;
    }

    .company-details {
        margin: 0;
    }
</style>
