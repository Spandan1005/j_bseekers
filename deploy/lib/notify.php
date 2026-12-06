<?php

// Andrew Galella 12/5/2026 need to have this cause bash sucks

require_once __DIR__ . '/request.php';

$version = (int)$argv[1];
$checksum = $argv[2];

return send_request([
    'type' => 'deploy',
    'version' => $version,
    'checksum' => $checksum
]);
