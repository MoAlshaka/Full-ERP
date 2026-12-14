<?php

/**
 * Manual concurrency test script (not part of PHPUnit).
 *
 * Fires two concurrent HTTP POST requests against the same draft sales invoice's
 * complete endpoint using curl_multi, then prints both HTTP responses and status codes.
 *
 * Usage:
 *   php scripts/race-complete.php \
 *     --url="https://full-erp.wasmer.app/ar/tenant/sales/123/complete" \
 *     --cookie="laravel_session=..." \
 *     --csrf="TOKEN"
 */

$options = getopt('', ['url:', 'cookie:', 'csrf:']);

if (empty($options['url']) || empty($options['cookie']) || empty($options['csrf'])) {
    fwrite(STDERR, "Usage: php scripts/race-complete.php --url=<complete-url> --cookie=<session-cookie> --csrf=<csrf-token>\n");
    exit(1);
}

$url = $options['url'];
$cookie = $options['cookie'];
$csrf = $options['csrf'];

$mh = curl_multi_init();
$handles = [];

for ($i = 0; $i < 2; $i++) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['_token' => $csrf]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => [
            'Cookie: ' . $cookie,
            'X-CSRF-TOKEN: ' . $csrf,
            'Accept: text/html,application/json',
        ],
    ]);
    curl_multi_add_handle($mh, $ch);
    $handles[$i] = $ch;
}

$running = null;
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh);
} while ($running > 0);

foreach ($handles as $i => $ch) {
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $body = curl_multi_getcontent($ch);
    echo "=== Request #" . ($i + 1) . " (HTTP {$status}) ===\n";
    echo substr((string) $body, 0, 500) . "\n\n";
    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
}

curl_multi_close($mh);
echo "Done. Verify in DB that exactly ONE journal entry exists for this invoice number.\n";
