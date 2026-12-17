#!/usr/bin/php
<?php
// Andrew Galella 11/30/26
// this is supposed to decide what package to send to qa and prod
require_once __DIR__ . '/../lib/database.php';
require_once __DIR__ . '/../lib/decisions.php';
require_once __DIR__ . '/../rabbit/rabbitMQLib.inc';
$clusters = require __DIR__ . '/../config/clusters.php';

const MQ_DIR = __DIR__ . '/../rabbit';

function lookup(mysqli $db, int $version): ?array {
    $stmt = $db->prepare("select file_path, checksum from packages where version = ? limit 1");
    $stmt->bind_param('i', $version);
    $stmt->execute();
    $stmt->bind_result($file_path, $checksum);
    $fetched = $stmt->fetch();
    $stmt->close();
    if ($fetched && isset($file_path) && isset($checksum))
    {
        return [
            'file_path' => $file_path,
            'checksum' => $checksum
        ];
    }
    return null;
}
$oldDir = getcwd();
chdir(MQ_DIR);
$db = getDB();
foreach ($clusters as $env => $config)
{
    if (!isset($config['scp_host']))
    {
        continue;
    }
    $client = new rabbitMQClient('deploy.ini', 'packageDeploy', ['VHOST' => $env]);
    $reply = $client->send_request(['version' => 0]);
    if (!is_array($reply) || $reply['status'] !== 'success')
    {
        echo "dispatch to $env failed\n";
        continue;
    }
    $current = (int)($reply['version'] ?? 0);
    $decision = decide($db, $env, $current);
    echo "$env on v$current, {$decision['action']}, {$decision['message']}\n";
    if ($decision['action'] !== 'update' && $decision['action'] !== 'rollback')
    {
        continue;
    }
    $target = (int)$decision['version'];
    $package = lookup($db, $target);
    if ($package === null)
    {
        echo "v$target missing from table/filesys for $env";
        continue;
    }
    $dest = 'j_bsvc@' . $config['scp_host'] . ':' . $config['storage'] . '/';
    $cmd = 'scp -o BatchMode=yes -o StrictHostKeyChecking=accept-new ' . escapeshellarg($package['file_path']) . ' ' . escapeshellarg($dest);
    exec($cmd . ' 2>&1', $out, $exit);
    if ($exit !== 0)
    {
        echo "scp of v$target to $env has failed " . implode(' ', $out) . "\n";
        continue;
    }

    $reply = $client->send_request(['version' => $target, 'checksum' => $package['checksum']]);
    if (is_array($reply) && $reply['status'] === 'success')
    {
        echo "v$target successfully sent to $env. " . $reply['message'] . "\n";
    }
    else
    {
        echo "v$target failed send to $env. " . $reply['message'] . "\n";
    }
}
chdir($oldDir);
$db->close();
