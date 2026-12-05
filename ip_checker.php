<?php
declare(strict_types=1);

/*
 * Valida si la IP actual o una dada está permitida.
 */
function get_client_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return '0.0.0.0';
    }
    return $ip;
}

function ip_in_range(string $ip, string $range): bool {
    if (strpos($range, '/') === false) {
        return $ip === $range;
    }

    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return false;
    }

    [$subnet, $mask] = explode('/', $range, 2);

    if (!filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return false;
    }

    $mask = (int)$mask;
    if ($mask < 0 || $mask > 32) {
        return false;
    }

    $ip_long = ip2long($ip);
    $subnet_long = ip2long($subnet);
    $mask_long = $mask === 0 ? 0 : ~((1 << (32 - $mask)) - 1);

    return (($ip_long & $mask_long) === ($subnet_long & $mask_long));
}

function validate_ip(array $allowed_ips, ?string $ip = null): bool {
    $ip = $ip ?? get_client_ip();

    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return false;
    }

    foreach ($allowed_ips as $range) {
        if (ip_in_range($ip, $range)) {
            return true;
        }
    }

    return false;
}