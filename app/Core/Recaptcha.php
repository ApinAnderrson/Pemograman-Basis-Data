<?php

namespace App\Core;

final class Recaptcha
{
    public static function verify(string $secret, string $token): bool
    {
        $handle = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
        ]);
        $body = curl_exec($handle);
        curl_close($handle);

        $result = is_string($body) ? json_decode($body, true) : null;
        return ($result['success'] ?? false) === true;
    }
}
