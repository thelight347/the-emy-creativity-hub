<?php

define('COUNTER_FILE', __DIR__ . '/../db_counters.json');

function getNextSequence(string $key): int {
    if (!file_exists(COUNTER_FILE)) {
        file_put_contents(COUNTER_FILE, json_encode([]));
    }

    $data = json_decode(file_get_contents(COUNTER_FILE), true);

    if (!isset($data[$key])) {
        $data[$key] = 1;
    } else {
        $data[$key]++;
    }

    file_put_contents(COUNTER_FILE, json_encode($data, JSON_PRETTY_PRINT));

    return $data[$key];
}
