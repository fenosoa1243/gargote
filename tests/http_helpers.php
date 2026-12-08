<?php

function http(string $method, string $path, string $jar, array $post = []): array
{
    global $base;
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 10,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        exit("Serveur injoignable : $base" . PHP_EOL);
    }
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $size   = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    preg_match('/^Location:\s*(\S+)/mi', substr($raw, 0, $size), $m);
    return ['status' => $status, 'location' => $m[1] ?? null, 'body' => substr($raw, $size)];
}

function token(string $body): string
{
    preg_match('/name="_token" value="([^"]+)"/', $body, $m);
    return $m[1] ?? '';
}

function login_as(string $email, string $pass): string
{
    $jar  = tempnam(sys_get_temp_dir(), 'gj');
    $page = http('GET', '/login', $jar);
    http('POST', '/login', $jar, ['_token' => token($page['body']), 'email' => $email, 'password' => $pass]);
    return $jar;
}