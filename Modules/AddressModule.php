<?php

function AddressModule_search()
{
        header('Content-Type: application/json; charset=utf-8');

        // A typist sends a request every few letters; a script sends far more.
        $now = microtime(true);
        $recent = array_filter($_SESSION['address_search'] ?? [], function ($at) use ($now) {
            return $at > $now - 60;
        });

        if (count($recent) >= 40) {
            echo json_encode(['results' => [], 'note' => 'Too many searches. Type the address in the box below.']);
            return;
        }

        $recent[] = $now;
        $_SESSION['address_search'] = array_values($recent);

        try {
            echo json_encode(['results' => AddressSearch_find((string) (get_request_param('q') ?? ''))]);
        } catch (Exception $e) {
            echo json_encode(['results' => [], 'note' => 'Search is unavailable. Type the address in the box below.']);
        }
    }
