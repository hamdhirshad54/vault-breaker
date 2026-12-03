<?php
/**
 * TOTP implementation compatible with Google Authenticator.
 * Implements RFC 6238 using HMAC-SHA1 and 30-second time steps.
 */
function base32_encode_secret(string $data): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($data) as $char) {
        $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
    }
    $encoded = '';
    foreach (str_split($bits, 5) as $chunk) {
        if (strlen($chunk) < 5) $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        $encoded .= $alphabet[bindec($chunk)];
    }
    return $encoded;
}

function base32_decode_secret(string $secret): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret));
    $bits = '';
    foreach (str_split($secret) as $char) {
        $position = strpos($alphabet, $char);
        if ($position === false) return '';
        $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
    }
    $binary = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) $binary .= chr(bindec($byte));
    }
    return $binary;
}

function generate_totp_secret(int $bytes = 20): string {
    return base32_encode_secret(random_bytes($bytes));
}

function get_totp_code(string $secret, ?int $timestamp = null): string {
    $key = base32_decode_secret($secret);
    if ($key === '') return '';
    $counter = (int) floor(($timestamp ?? time()) / 30);
    $counterBytes = pack('N*', 0) . pack('N*', $counter);
    $hash = hash_hmac('sha1', $counterBytes, $key, true);
    $offset = ord(substr($hash, -1)) & 0x0f;
    $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
    return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
}

function verify_totp_code(string $secret, string $code, int $window = 1): bool {
    if (!preg_match('/^\d{6}$/', $code)) return false;
    for ($i = -$window; $i <= $window; $i++) {
        if (hash_equals(get_totp_code($secret, time() + ($i * 30)), $code)) return true;
    }
    return false;
}
