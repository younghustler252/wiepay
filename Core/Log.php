<?php

// Application log file under storage/logs. Helpers point PHP's error_log here;
// Core only reads it so the back office can show what the app already wrote.

function Log_path()
{
    return dirname(__DIR__) . '/storage/logs/app.log';
}

function Log_read(int $limit = 200)
{
    $path = Log_path();
    $limit = $limit < 1 ? 200 : ($limit > 2000 ? 2000 : $limit);

    if (!is_file($path)) {
        return [
            'path' => $path,
            'exists' => false,
            'readable' => false,
            'size' => 0,
            'modified_at' => null,
            'limit' => $limit,
            'lines' => [],
            'shown' => 0,
            'truncated' => 0,
        ];
    }

    if (!is_readable($path)) {
        return [
            'path' => $path,
            'exists' => true,
            'readable' => false,
            'size' => (int) filesize($path),
            'modified_at' => date('Y-m-d H:i:s', (int) filemtime($path)),
            'limit' => $limit,
            'lines' => [],
            'shown' => 0,
            'total' => 0,
        ];
    }

    $raw = file($path, FILE_IGNORE_NEW_LINES);
    if ($raw === false) {
        throw new Exception('The application log could not be read');
    }

    $total = count($raw);
    $slice = $total > $limit ? array_slice($raw, -$limit) : $raw;
    $lines = array_reverse(array_values($slice));

    return [
        'path' => $path,
        'exists' => true,
        'readable' => true,
        'size' => (int) filesize($path),
        'modified_at' => date('Y-m-d H:i:s', (int) filemtime($path)),
        'limit' => $limit,
        'lines' => $lines,
        'shown' => count($lines),
        'total' => $total,
    ];
}
