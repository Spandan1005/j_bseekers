#!/usr/bin/php
<?php
// package deploymen listener.  listens on frontendDeploy
// Andrew Galella, written 11.24.2026


// __DIR__ makes sure the file seeks the other files starting from
// its own starting directory.

require_once __DIR__ . '/../../RabbitMQ/path.inc';
require_once __DIR__ . '/../../RabbitMQ/get_host_info.inc';
require_once __DIR__ . '/../../RabbitMQ/rabbitMQLib.inc';

// ^ file ref
const REPO = '/home/kurt-castro/j_bseekers';
const V_FILE = REPO . '/VERSION';
const STORAGE = '/home/kurt-castro/Downloads';
const INSTALL = __DIR__ . '/../bin/install_test.sh';

// ^^ KURT you need to change these for frontend.


function getVersion(): int {
    if (!is_file(V_FILE))
    {
        return 0;
    }
    return (int)trim(file_get_contents(V_FILE));
}

function deploy($request): array {
    $version = (int)($request['version'] ?? 0);
    $checksum = $request['checksum'] ?? '';
    if ($version <= 0 || $checksum === '') {
        return [
            'status' => 'success',
            'version' => getVersion()
        ];
    }
    $file_path = STORAGE . '/v' . $version . '.tar.gz';
    if (!is_file($file_path))
    {
        return [
            'status' => 'error',
            'message' => "package $file_path is not there yet."
        ];
    }
    if (!hash_equals($checksum, hash_file('sha256', $file_path)))
    {
        return [
            'status' => 'error',
            'message' => 'hashes did not match.'
        ];
    }

    $cmd = escapeshellarg(INSTALL) . ' ' . escapeshellarg($file_path) . ' ' . escapeshellarg(REPO) . ' 2>&1';
    exec($cmd, $out, $exitcode);
    if ($exitcode !== 0)
    {
        error_log('deploy error for v' . $version . ': ' . implode("\n", $out));
        return [
            'status' => 'error',
            'message' => "application of v$version failed, exit=$exitcode"
        ];
    }
    file_put_contents(V_FILE, (string)$version);
    return [
        'status' => 'success',
        'version' => $version,
        'message' => "application of v$version successful"
    ];
}



// open and close listener

$server = new rabbitMQServer("deploy.ini","frontendDeploy");
echo "package deployment Listener | UP | Listening to 'frontendDeploy'..." .PHP_EOL;
$server->process_requests('deploy');
echo "package deployment Listener | DN | Exiting...".PHP_EOL;
exit();
?>

