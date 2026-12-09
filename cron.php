<?php

// Runs the scheduled work the installed modules registered. Point the system
// cron at it and let the jobs decide among themselves what is due:
//
//   * * * * * cd /path/to/app && php cron.php >> storage/cron.log 2>&1
//
//   php cron.php                        run everything that is due
//   php cron.php --list                 show the jobs and when each last ran
//   php cron.php --job=bnpl.installments   run one job now, due or not
//
// Hosts without a real cron can call /cron/run on a timer instead, once a token
// for it is set in the back office settings.

// The loaders glob relative paths, so the app has to be the working directory
// however the script was invoked.
chdir(__DIR__);

$config = require 'config.php';
include_once 'helpers.php';
include_once 'database.php';
include_once 'kernel/plugin_loader.php';

load_filters();
load_hooks();
load_value_objects();

load_core();
load_modules();

$arguments = array_slice($argv, 1);
$job = '';
$list = false;

foreach ($arguments as $argument) {
    if (strpos($argument, '--job=') === 0) {
        $job = substr($argument, 6);
    } elseif ($argument == '--list') {
        $list = true;
    }
}

try {
    if ($list) {
        foreach (Cron_overview() as $key => $entry) {
            $last = $entry['last_attempt'] === null
                ? 'never run'
                : $entry['last_attempt']['status'] . ' at ' . $entry['last_attempt']['started_at'];

            echo str_pad($key, 26) . ' every ' . str_pad($entry['every_minutes'] . 'm', 7)
                . ($entry['due'] ? 'due now  ' : 'waiting  ') . $last . "\n";
        }

        exit(0);
    }

    $results = Cron_run($job);

    if (empty($results)) {
        echo date('Y-m-d H:i:s') . " nothing due\n";
        exit(0);
    }

    $failed = 0;
    foreach ($results as $result) {
        echo date('Y-m-d H:i:s') . " {$result['job']}: {$result['status']}, {$result['processed']} handled"
            . " in {$result['seconds']}s - {$result['message']}\n";

        if ($result['status'] != 'success') {
            $failed++;
        }
    }

    exit($failed > 0 ? 1 : 0);
} catch (Exception $e) {
    echo date('Y-m-d H:i:s') . " cron failed: " . $e->getMessage() . "\n";
    exit(1);
}
