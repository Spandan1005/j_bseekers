<?php

// Andrew Galella 12/5/2026 need to have this cause bash sucks

require_once __DIR__ . '/request.php';

$version = (int)$argv[1];
$checksum = $argv[2];

$resp = send_request([
    'type' => 'deploy',
    'version' => $version,
    'checksum' => $checksum
]);
echo "status: {$resp['status']}, message: {$resp['message']}";

if ($resp['status'] !== 'success')
{
    exit(1);
}
