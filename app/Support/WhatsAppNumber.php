<?php

namespace App\Support;

class WhatsAppNumber
{
    public static function normalize(string $value): ?string
    {
        if (! preg_match('/^\+?[0-9() .-]+$/D', trim($value))) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value) ?? '';
        if (strlen($digits) === 10 || strlen($digits) === 11) {
            $digits = '55'.$digits;
        }

        return preg_match('/^55[1-9][1-9](?:9[0-9]{8}|[2-5][0-9]{7})$/D', $digits) ? $digits : null;
    }
}
