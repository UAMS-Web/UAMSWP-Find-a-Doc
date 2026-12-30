<?php

/**
 * A closing settles the listing's entry under Needs attention, and a dry run of one does not (#1771).
 * The entries are those the orphan scan logs; nothing here reaches Google.
 */

declare(strict_types=1);

use function Brain\Monkey\Functions\when;

test('a successful closing removes the entry that announced it', function (): void {
    $attention = UAMSWP_FAD_GBP_Logic::next_attention([], ['store_code' => '101', 'action' => 'review', 'reason' => 'Orphaned (unpublished) since 2026-12-01, 3 days left'], 10);

    $closed = UAMSWP_FAD_GBP_Logic::next_attention($attention, ['store_code' => '101', 'action' => 'close', 'reason' => 'Closed (unpublished since 2026-12-01): Main Clinic'], 10);

    expect(array_keys($attention))->toBe([101])
        ->and($closed)->toBe([]);
});

test('a dry run of a closing leaves the entry', function (): void {
    $attention = UAMSWP_FAD_GBP_Logic::next_attention([], ['store_code' => '101', 'action' => 'review', 'reason' => 'Due to close'], 10);

    $after = UAMSWP_FAD_GBP_Logic::next_attention($attention, ['store_code' => '101', 'action' => 'close', 'reason' => 'Dry run, would close (unpublished since 2026-12-01): Main Clinic'], 10);

    expect($after)->toBe($attention);
});

test('close is a known activity filter', function (): void {
    when('apply_filters')->returnArg(2);

    expect(uamswp_fad_gbp_log_filters(['log_action' => 'close'])['action'])->toBe('close');
});
