<?php
require_once 'reference-tracker.php';

function generateId(string $prefix): string {
    $sequence = getNextSequence($prefix);
    $random   = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    return $prefix . '-' . $random . $sequence;
}
