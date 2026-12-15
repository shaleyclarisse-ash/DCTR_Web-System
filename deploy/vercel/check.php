<?php

// Probe the isolated build container only. No cookies or user data are needed.
$port = (int) getenv('PORT');
if (! extension_loaded('pdo_pgsql')) {
    throw new RuntimeException('PostgreSQL support is missing.');
}

for ($attempt = 0; $attempt < 50; $attempt++) {
    $socket = @fsockopen('127.0.0.1', $port, $errno, $message, 1);
    if ($socket) {
        fclose($socket);
        break;
    }
    usleep(200000);
}

$checks = [
    '/up' => 'Application up',
    '/' => 'id="school-name"',
    '/login' => 'Welcome Back',
    '/css/school.css' => '.school-login',
];
foreach ($checks as $path => $expected) {
    $context = stream_context_create(['http' => ['follow_location' => 0, 'timeout' => 10]]);
    $body = file_get_contents("http://127.0.0.1:{$port}{$path}", false, $context);
    $status = http_get_last_response_headers()[0] ?? '';
    if (! str_contains($status, ' 200 ') || $body === false || ! str_contains($body, $expected)) {
        throw new RuntimeException("Deployment check failed for {$path}");
    }
    if ($path === '/' && ! preg_match('~href="https://127\.0\.0\.1(:[0-9]+)?/login"~', $body)) {
        throw new RuntimeException('The login link must use HTTPS.');
    }
    echo "OK {$path}\n";
}
