<?php

// Andrew Galella 12/4
// this tells deployment there's a new package


$version = (int)$argv[1];
$checksum = $argv[2];
$creds = require __DIR__ . '/../rabbit/rabbitCreds.php';

// need to fix up request.php before we can get any of this working

