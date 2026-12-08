<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Scratch file for a CI demonstration only; never merged.
 */
function uamswp_scratch_survivor_limit(int $n): int
{
    return $n > 10 ? 10 : $n;
}
