<?php

/**
 * Backend ↔ mobile integration smoke test.
 * Run: php scripts/mobile_api_smoke_test.php
 * Requires: php artisan serve --host=0.0.0.0 --port=8000
 */

$baseUrl = getenv('API_BASE_URL') ?: 'http://127.0.0.1:8000/api';
$email = getenv('SMOKE_EMAIL') ?: 'flockman@riamelfarm.com';
$password = getenv('SMOKE_PASSWORD') ?: 'password';

$results = [];
$token = null;

function request(string $method, string $url, ?string $token = null, ?array $body = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer '.$token;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);

    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    $json = $raw ? json_decode($raw, true) : null;

    return [
        'status' => $status,
        'json' => $json,
        'raw' => $raw,
        'error' => $error,
    ];
}

function record(array &$results, string $name, bool $pass, string $detail = ''): void
{
    $results[] = ['name' => $name, 'pass' => $pass, 'detail' => $detail];
    $mark = $pass ? 'PASS' : 'FAIL';
    echo sprintf("[%s] %s%s\n", $mark, $name, $detail !== '' ? " — $detail" : '');
}

echo "Riamel mobile API smoke test\n";
echo "Base URL: $baseUrl\n";
echo str_repeat('-', 60)."\n";

// Health: login
$login = request('POST', "$baseUrl/login", null, [
    'email' => $email,
    'password' => $password,
    'device_name' => 'smoke-test',
]);
$token = $login['json']['token'] ?? null;
record(
    $results,
    'POST /login',
    $login['status'] === 200 && is_string($token),
    $login['status'] !== 200 ? "HTTP {$login['status']}" : "token received"
);

if (! $token) {
    echo "\nCannot continue without token. Start Laravel: php artisan serve --host=0.0.0.0 --port=8000\n";
    exit(1);
}

$checks = [
    ['GET', '/me', fn ($j) => isset($j['user']['role'])],
    ['GET', '/dashboard', fn ($j) => isset($j['production_summary']) || isset($j['active_batches'])],
    ['GET', '/my-batches', fn ($j) => isset($j['data'])],
    ['GET', '/feed-items', fn ($j) => isset($j['data'])],
    ['GET', '/medicine-items', fn ($j) => isset($j['data'])],
    ['GET', '/feed-records', fn ($j) => isset($j['data'], $j['meta'])],
    ['GET', '/mortality-records', fn ($j) => isset($j['data'], $j['meta'])],
    ['GET', '/farm-observations', fn ($j) => isset($j['data'], $j['meta'])],
    ['GET', '/notifications', fn ($j) => isset($j['data'], $j['meta'])],
    ['GET', '/notifications/unread-count', fn ($j) => isset($j['unread_count'])],
    ['GET', '/sync/pull', fn ($j) => isset($j['data'])],
    ['GET', '/sync/status', fn ($j) => isset($j['logs'], $j['server_time'])],
];

foreach ($checks as [$method, $path, $assert]) {
    $response = request($method, $baseUrl.$path, $token);
    $json = $response['json'] ?? [];
    $ok = $response['status'] === 200 && $assert($json);
    record(
        $results,
        "$method $path",
        $ok,
        $ok ? 'OK' : 'HTTP '.$response['status']
    );
}

// Manager-only spot check (optional)
$managerLogin = request('POST', "$baseUrl/login", null, [
    'email' => 'manager@riamelfarm.com',
    'password' => $password,
    'device_name' => 'smoke-test',
]);
$managerToken = $managerLogin['json']['token'] ?? null;
if ($managerToken) {
    $users = request('GET', "$baseUrl/users", $managerToken);
    record(
        $results,
        'GET /users (manager)',
        $users['status'] === 200 && isset($users['json']['data']),
        'manager list'
    );
}

$failed = count(array_filter($results, fn ($r) => ! $r['pass']));
$passed = count($results) - $failed;

echo str_repeat('-', 60)."\n";
echo "Result: $passed passed, $failed failed\n";

exit($failed > 0 ? 1 : 0);
