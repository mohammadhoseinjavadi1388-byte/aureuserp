<?php

namespace Webkul\Sale\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Msg91Service
{
    /**
     * Send one SMS. Invisible direction marks (U+200E, U+200F, U+061C and the U+202A to
     * U+202E and U+2066 to U+2069 embeddings and isolates) are removed first: they mean
     * nothing to a phone, and a single one turns the whole message from GSM-7 into UCS-2,
     * which roughly halves the characters that fit in one paid segment.
     */
    public function send(string $mobile, string $message): bool
    {
        if (empty($mobile) || empty(config('services.msg91.auth_key'))) {
            return false;
        }

        $message = preg_replace('/[\x{200E}\x{200F}\x{061C}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $message) ?? $message;

        $response = Http::get('https://api.msg91.com/api/sendhttp.php', [
            'authkey' => config('services.msg91.auth_key'),
            'mobiles' => $mobile,
            'message' => $message,
            'sender'  => config('services.msg91.sender_id'),
            'route'   => config('services.msg91.route'),
        ]);

        if (! $response->successful()) {
            Log::error('MSG91 SMS failed', [
                'mobile'   => $mobile,
                'response' => $response->body(),
            ]);

            return false;
        }

        return true;
    }
}
