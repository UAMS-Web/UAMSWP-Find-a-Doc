<?php

/**
 * Business Profile sync: the update, create and skip decisions.
 *
 * Takes the desired fields for each store code, finds the matching listing in an index of
 * every listing the credentials can see, and decides what to do. It writes only to a listing
 * in the group its silo owns, never creates a listing whose store code already exists
 * anywhere, and runs a silo in dry-run unless that silo is live on production. The client,
 * the configuration, the index and the logger are all injected, so none of it needs
 * WordPress or the network.
 */

declare(strict_types=1);

final class UAMSWP_FAD_GBP_Sync
{
    /** The longest store code Google accepts, in characters. */
    public const STORE_CODE_MAX = 64;

    /** @var callable(array<string, mixed>): void */
    private $logger;

    /** The moment creates are paused until, or 0 when they are not. */
    private int $paused_until;

    /** How many creates today's budget still allows, or null for no budget. */
    private ?int $creates_left;

    private int $now;

    /** How many creates this run has made. */
    // A property default runs before any test, so a mutation run has no test to select for it.
    // @pest-mutate-ignore: DecrementInteger,IncrementInteger
    private int $creates_made = 0;

    /** @var array<int, int> The moment each create of this run was sent. */
    private array $create_times = [];

    /** @var callable(): int The clock for quota resets and create stamps. */
    private $clock;

    /** @var array<int, array{account: string, listing: array<string, mixed>}> */
    private array $created = [];

    /** @var array<string, array{account: string, listing: array<string, mixed>}> Every listing of the index by its Google name (`locations/123`). */
    private array $by_name = [];

    /**
     * @param  UAMSWP_FAD_GBP_Client  $client  The Business Profile client; a test passes a stand-in with the same methods.
     * @param  array{silos: array<string, array<string, mixed>>, modes: array<string, string>, is_production: bool, creates_paused_until?: int, creates_left?: ?int, now?: int, clock?: callable(): int}  $config  `creates_paused_until`, `creates_left`, `now` and `clock`
     *                                                                                                                                                                                                             describe Google's daily create quota: a pause in force, the creates still allowed today, and the clock.
     *                                                                                                                                                                                                             `now` is the run's start; `clock` dates quota resets and stamps each create (default: the current time).
     * @param  array<string, array<int, array{account: string, listing: array<string, mixed>}>>  $index  From self::build_index().
     * @param  callable(array<string, mixed>): void  $logger  Receives one entry per item.
     */
    public function __construct(private $client, private array $config, private array $index, callable $logger)
    {
        $this->logger = $logger;
        $this->paused_until = (int) ($config['creates_paused_until'] ?? 0);
        // A budget of -1 and of 0 both hold back the first create, so the floor's exact value makes no difference.
        // @pest-mutate-ignore: DecrementInteger
        $this->creates_left = isset($config['creates_left']) ? max(0, (int) $config['creates_left']) : null;
        $this->now = (int) ($config['now'] ?? time());
        $this->clock = $config['clock'] ?? time(...);

        foreach ($index as $listings) {
            foreach ($listings as $listing) {
                // A listing with no name is looked up by no stored name, whatever it is filed under.
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $name = uamswp_fad_str(($listing['listing']['name'] ?? ''));

                // A stored name is looked up only when it is not empty, so a listing filed under '' is never found.
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                if ($name !== '') {
                    $this->by_name[$name] = $listing;
                }
            }
        }
    }

    /**
     * The moment creates are paused until after this run: unchanged unless Google refused a create
     * for the day's quota.
     */
    public function creates_paused_until(): int
    {
        return $this->paused_until;
    }

    /**
     * How many listings this run created.
     */
    public function creates_made(): int
    {
        return $this->creates_made;
    }

    /**
     * The moment each create of this run was sent, so each can be counted on the Pacific day Google counts it on.
     *
     * @return array<int, int>
     */
    public function create_times(): array
    {
        return $this->create_times;
    }

    /**
     * The listings this run created, in the shape of the index.
     *
     * @return array<int, array{account: string, listing: array<string, mixed>}>
     */
    public function created(): array
    {
        return $this->created;
    }

    /**
     * Index listings by store code.
     *
     * @param  array<int, array{account: string, listing: array<string, mixed>}>  $listings  Each listing with the account group it was found in.
     * @return array<string, array<int, array{account: string, listing: array<string, mixed>}>>
     */
    public static function build_index(array $listings): array
    {
        $index = [];

        foreach ($listings as $entry) {
            $code = uamswp_fad_str(($entry['listing']['storeCode'] ?? ''));
            if ($code !== '') {
                $index[$code][] = $entry;
            }
        }

        return $index;
    }

    /**
     * Decide and, where the silo is live, carry out one action per item.
     *
     * @param  array<int, GbpSyncItem>  $items
     * @return array<int, array<string, mixed>> The log entries, in item order.
     */
    public function run(array $items): array
    {
        $entries = [];

        foreach ($items as $item) {
            $entry = $this->handle($item);
            $entries[] = $entry;

            // An Off silo says nothing the settings screen does not: logging it would fill the
            // activity log and, as a settled skip, clear the store code's Needs attention entry.
            if (empty($entry['unlogged'])) {
                ($this->logger)($entry);
            }
        }

        return $entries;
    }

    /**
     * @param  GbpSyncItem  $item
     * @return array<string, mixed>
     */
    private function handle(array $item): array
    {
        $silo = $item['silo'];
        $entry = [
            'store_code' => $item['store_code'],
            'silo' => $silo,
            'kind' => $item['kind'],
            'mode' => 'off',
            'action' => 'skip',
            // Every outcome sets its own reason first, so this default never reaches a log entry.
            // @pest-mutate-ignore: RemoveArrayItem,EmptyStringToNotEmpty
            'reason' => '',
            'fields' => [],
            'attributes' => [],
            'unresolved_categories' => $item['unresolved'],
        ];

        if (! empty($item['excluded'])) {
            return ['reason' => 'Providers at this location are excluded from Google Business Profiles'] + $entry;
        }

        if ($silo === null || ! isset($this->config['silos'][$silo])) {
            return ['reason' => "No silo for this location's brand"] + $entry;
        }

        $mode = UAMSWP_FAD_GBP_Logic::effective_mode($this->config['modes'][$silo] ?? 'off', $this->config['is_production']);
        $entry['mode'] = $mode;

        if ($mode === 'off') {
            return ['reason' => 'Silo '.$silo.' is off', 'unlogged' => true] + $entry;
        }

        // Google rejects a longer code on every attempt with an error that does not name the cause.
        // Checked before any create or update, so dry-run, the queue and the command all report it.
        $length = mb_strlen($item['store_code']);

        if ($length > self::STORE_CODE_MAX) {
            return [
                'action' => 'review',
                'reason' => sprintf("Store code %s is %d characters, over Google's limit of %d; nothing was sent", $item['store_code'], $length, self::STORE_CODE_MAX),
            ] + $entry;
        }

        $account = uamswp_fad_str(uamswp_fad_arr(uamswp_fad_arr($this->config['silos'][$silo]['accounts'] ?? null))[$item['kind']] ?? '');
        if ($account === '') {
            return ['reason' => 'Silo '.$silo.' has no '.$item['kind'].' account group'] + $entry;
        }

        $found = $this->index[$item['store_code']] ?? [];

        // The Google location ID stored on the post comes first: it survives a slug change, which
        // changes the store code. A stored ID no listing has any more falls back to the store code.
        // No listing is indexed under a missing stored name, whatever it reads as.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $stored = $item['stored_name'] ?? '';
        // No listing is indexed under '' either, so looking it up finds nothing as skipping it does.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $match = $stored !== '' ? ($this->by_name[$stored] ?? null) : null;

        if ($match !== null) {
            // A listing with no name is another listing than the stored one whatever it reads as.
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            $others = array_filter($found, fn (array $listing): bool => uamswp_fad_str(($listing['listing']['name'] ?? '')) !== $stored);

            if ($others !== []) {
                return ['action' => 'review', 'reason' => sprintf('Store code %s is already on another listing than the stored %s', $item['store_code'], $stored)] + $entry;
            }
        } else {
            if (count($found) > 1) {
                return ['action' => 'review', 'reason' => 'Store code is on '.count($found).' listings'] + $entry;
            }

            if ($found === []) {
                return $this->create($item, $entry, $account, $mode);
            }

            $match = $found[0];
        }

        if ($match['account'] !== $account) {
            $owner = $this->owning_silo($match['account']);

            if ($owner === $silo) {
                $reason = "Listing is in this silo's other group (".$match['account'].')';
            } elseif ($owner !== null) {
                $reason = "Listing is in another silo's group (".$owner.')';
            } else {
                $reason = 'Listing is parked in '.$match['account'];
            }

            return ['action' => 'review', 'reason' => $reason] + $entry;
        }

        return $this->update($item, $entry, $match['listing'], $mode, $account);
    }

    /**
     * @param  GbpSyncItem  $item
     * @param  array<string, mixed>  $entry
     * @param  array<string, mixed>  $listing
     * @return array<string, mixed>
     */
    private function update(array $item, array $entry, array $listing, string $mode, string $account): array
    {
        // Named on every outcome, so the caller can store the ID of the listing that was matched.
        // An update is reached only for a listing found by name or by store code, and the line after the
        // next reads its name without a default, so the default here is never used by a run that completes.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $entry = ['listing_name' => uamswp_fad_str(($listing['name'] ?? ''))] + $entry;
        $changed = UAMSWP_FAD_GBP_Logic::changed_fields($item['fields'], $listing);

        $skipped = [];

        try {
            $attributes = $this->changed_attributes($item, uamswp_fad_str($listing['name']));
            $attributes = $this->accepted_attributes($attributes, uamswp_fad_str($listing['name']), $skipped);
        } catch (RuntimeException $runtimeException) {
            return $this->failure($runtimeException) + $entry;
        }

        // A photo goes only when its address is new for this listing: an unchanged image makes no call.
        // A photo list that is not a list cannot be sent with or without the cast: a cast scalar is a list of one
        // value that is not a photo.
        // @pest-mutate-ignore: RemoveArrayCast
        $wanted = (array) ($item['photos'] ?? []);
        $photos = UAMSWP_FAD_GBP_Logic::photos_to_send($wanted, (array) ($item['photos_sent'] ?? []));

        if ($changed === [] && $attributes === [] && $photos === []) {
            return ['action' => 'noop', 'reason' => 'Listing already matches'] + $entry;
        }

        $entry = ['action' => 'update', 'fields' => array_keys($changed), 'attributes' => array_keys($attributes), 'photos' => array_column($photos, 'url')] + $this->skipped_entry($skipped) + $entry;

        if ($mode !== 'live') {
            return ['reason' => 'Dry run, no write made'] + $entry;
        }

        try {
            if ($changed !== []) {
                $this->client->patch(uamswp_fad_str($listing['name']), $changed, UAMSWP_FAD_GBP_Logic::update_mask($changed));
            }

            if ($attributes !== []) {
                $this->client->update_attributes(uamswp_fad_str($listing['name']), $attributes);
            }
        } catch (RuntimeException $runtimeException) {
            return $this->failure($runtimeException) + $entry;
        }

        $sent = [];
        $present = [];

        try {
            $this->send_photos($account, uamswp_fad_str($listing['name']), $photos, $sent, true, $present);
        } catch (RuntimeException $runtimeException) {
            return $this->failure($runtimeException) + ['photos_sent_now' => $sent] + $this->present_entry($present) + $entry;
        }

        return ['reason' => $changed === [] && $attributes === [] ? 'Photos sent' : 'Updated', 'photos_sent_now' => $sent] + $this->present_entry($present) + $entry;
    }

    /**
     * @param  GbpSyncItem  $item
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function create(array $item, array $entry, string $account, string $mode): array
    {
        // The missing names are only joined and tested for empty, neither of which reads the keys.
        // @pest-mutate-ignore: UnwrapArrayValues
        $missing = array_values(array_diff(['title', 'storefrontAddress', 'categories'], array_keys(uamswp_fad_arr($item['fields']))));

        if ($missing !== []) {
            return ['reason' => 'Cannot create, missing '.implode(', ', $missing)] + $entry;
        }

        $attributes = (array) ($item['attributes'] ?? []);
        // As in update(): a photo list that is not a list cannot be sent with or without the cast.
        // @pest-mutate-ignore: RemoveArrayCast
        $photos = UAMSWP_FAD_GBP_Logic::photos_to_send((array) ($item['photos'] ?? []), []);
        $entry = ['action' => 'create', 'fields' => array_keys(uamswp_fad_arr($item['fields'])), 'attributes' => array_keys($attributes), 'photos' => array_column($photos, 'url')] + $entry;

        if ($mode !== 'live') {
            return ['reason' => 'Dry run, no listing created'] + $entry;
        }

        // A pause or a spent budget holds the create back until the next reset. Updates are not held.
        if ($this->paused_until > $this->now) {
            return $this->deferred('Creates paused until '.UAMSWP_FAD_GBP_Logic::reset_label($this->paused_until).' (daily Google limit)', $this->paused_until) + $entry;
        }

        if ($this->creates_left !== null && $this->creates_made >= $this->creates_left) {
            $reset = UAMSWP_FAD_GBP_Logic::next_pacific_reset((int) ($this->clock)());

            return $this->deferred('Daily create budget used, creates resume '.UAMSWP_FAD_GBP_Logic::reset_label($reset), $reset) + $entry;
        }

        try {
            $created = $this->client->create($account, $item['fields'], $item['store_code']);
        } catch (UAMSWP_FAD_GBP_Rate_Limited $rateLimited) {
            if (! $rateLimited->daily) {
                return $this->failure($rateLimited) + $entry;
            }

            // The day's quota is gone: hold every later create until Google resets it.
            $this->paused_until = UAMSWP_FAD_GBP_Logic::next_pacific_reset((int) ($this->clock)());

            return $this->deferred('Google daily create limit reached, creates paused until '.UAMSWP_FAD_GBP_Logic::reset_label($this->paused_until), $this->paused_until) + $entry;
        } catch (RuntimeException $runtimeException) {
            return $this->failure($runtimeException) + $entry;
        }

        $this->creates_made++;
        $this->create_times[] = (int) ($this->clock)();

        // Remember it, so the same store code later in this run is not created a second time.
        $listing = [
            'account' => $account,
            'listing' => ['name' => uamswp_fad_str(($created['name'] ?? '')), 'storeCode' => $item['store_code']] + $item['fields'],
        ];
        $this->index[$item['store_code']][] = $listing;
        $this->created[] = $listing;

        // An unnamed listing filed under '' is never looked up: a stored name is looked up only when it is not empty.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        if ($listing['listing']['name'] !== '') {
            $this->by_name[$listing['listing']['name']] = $listing;
        }

        // The listing exists now. A failure setting attributes is reported, and the next run
        // finds the listing by its store code and sets them as an update. Its name is on the entry
        // either way, so the caller stores the ID.
        // Read only by the returns below that run when the created listing has a name; without one, the final
        // return names it again with its own default.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $entry = ['listing_name' => uamswp_fad_str(($created['name'] ?? ''))] + $entry;

        if ($attributes !== [] && ! empty($created['name'])) {
            try {
                $skipped = [];
                $attributes = $this->accepted_attributes($attributes, uamswp_fad_str($created['name']), $skipped);
                $entry = $this->skipped_entry($skipped) + $entry;

                if ($attributes !== []) {
                    $this->client->update_attributes(uamswp_fad_str($created['name']), $attributes);
                }
            } catch (RuntimeException $runtimeException) {
                return $this->failure($runtimeException) + $entry;
            }
        }

        // A new listing gets every photo. A failure sending one is reported with the ones that went.
        $sent = [];

        if ($photos !== [] && ! empty($created['name'])) {
            try {
                $this->send_photos($account, uamswp_fad_str($created['name']), $photos, $sent);
            } catch (RuntimeException $runtimeException) {
                return $this->failure($runtimeException) + ['photos_sent_now' => $sent] + $entry;
            }
        }

        return ['reason' => 'Created', 'listing_name' => uamswp_fad_str(($created['name'] ?? '')), 'photos_sent_now' => $sent] + $entry;
    }

    /**
     * Send photos to a listing one at a time, noting each address as it goes.
     *
     * @param  array<int, array{category: string, url: string}>  $photos
     * @param  array<int, string>  $sent  Receives the address of each photo Google accepted.
     * @param  bool  $may_hold_logo  Whether the listing may already hold a logo, which only an existing listing can.
     * @param  array<int, string>  $present  Receives the address of each logo left unsent because the listing has one.
     *
     * @throws RuntimeException After every photo was tried, naming each refused one; a rate limit ends the sending at once.
     */
    private function send_photos(string $account, string $listing_name, array $photos, array &$sent, bool $may_hold_logo = false, array &$present = []): void
    {
        $refused = null;
        $has_logo = $may_hold_logo && $this->holds_logo($account, $listing_name, $photos);

        foreach ($photos as $photo) {
            // Google takes one logo and refuses a second with a 400 that gives no reason, so a listing that has one
            // is not sent another. The address counts as sent, or the same refusal would come back on every run.
            if ($has_logo && $photo['category'] === 'LOGO') {
                $sent[] = $photo['url'];
                $present[] = $photo['url'];

                continue;
            }

            try {
                $this->client->upload_photo($account, $listing_name, $photo['category'], $photo['url']);
                $sent[] = $photo['url'];
            } catch (UAMSWP_FAD_GBP_Rate_Limited $rateLimited) {
                throw $rateLimited;
            } catch (RuntimeException $runtimeException) {
                // One refused photo must not block the ones after it; the first refusal is the one reported.
                // Only the message reaches the log entry, never the exception's code.
                // @pest-mutate-ignore: DecrementInteger,IncrementInteger
                $refused ??= new RuntimeException($photo['url'].': '.$runtimeException->getMessage(), 0, $runtimeException);
            }
        }

        if ($refused instanceof RuntimeException) {
            throw $refused;
        }
    }

    /**
     * The desired attributes that differ from the listing's live ones.
     *
     * A listing is only read when the item states attributes, so provider items cost no call.
     *
     * @param  GbpSyncItem  $item
     * @return array<string, bool>
     *
     * @throws RuntimeException When the live attributes cannot be read.
     */
    private function changed_attributes(array $item, string $listing_name): array
    {
        // An attribute list that is not a list fails the comparison with or without the cast: a cast scalar is a
        // list of one value with no attribute name.
        // @pest-mutate-ignore: RemoveArrayCast
        $desired = (array) ($item['attributes'] ?? []);

        if ($desired === []) {
            return [];
        }

        return UAMSWP_FAD_GBP_Logic::changed_attributes($desired, $this->client->attributes($listing_name));
    }

    /**
     * Keep the attributes Google accepts for the listing and name the rest.
     *
     * Google rejects an attribute update that names one the listing's category does not take, so one
     * unavailable name would fail the whole request and leave the others unset. The list of accepted
     * attributes is read only when there is something to write.
     *
     * @param  array<string, bool>  $attributes
     * @param  array<int, string>  $skipped  Receives the names left out.
     * @return array<string, bool>
     *
     * @throws RuntimeException When the available attributes cannot be read.
     */
    private function accepted_attributes(array $attributes, string $listing_name, array &$skipped): array
    {
        if ($attributes === []) {
            return [];
        }

        $accepted = array_intersect_key($attributes, array_flip($this->client->available_attributes($listing_name)));
        $skipped = array_keys(array_diff_key($attributes, $accepted));

        return $accepted;
    }

    /**
     * Whether a listing already holds a logo, asked only when a logo is among the photos to send.
     *
     * Google lists an uploaded logo under `PROFILE`. A read that fails says nothing, so the logo is then sent as before;
     * a rate limit is not swallowed.
     *
     * @param  array<int, array{category: string, url: string}>  $photos
     */
    private function holds_logo(string $account, string $listing_name, array $photos): bool
    {
        if (! in_array('LOGO', array_column($photos, 'category'), true)) {
            return false;
        }

        try {
            return in_array('PROFILE', $this->client->media_categories($account, $listing_name), true);
        } catch (UAMSWP_FAD_GBP_Rate_Limited $rateLimited) {
            throw $rateLimited;
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * The log field naming logos left unsent because the listing already holds one.
     *
     * @param  array<int, string>  $present
     * @return array<string, array<int, string>>
     */
    private function present_entry(array $present): array
    {
        return $present === [] ? [] : ['photos_present' => $present];
    }

    /**
     * The log field naming attributes left out because the listing does not take them.
     *
     * @param  array<int, string>  $skipped
     * @return array<string, array<int, string>>
     */
    private function skipped_entry(array $skipped): array
    {
        return $skipped === [] ? [] : ['attributes_skipped' => $skipped];
    }

    /**
     * The log fields for a create held back until a later moment.
     *
     * Not an error and not retryable: the run does not count an attempt, and the entry is not settled,
     * so the post runs again at `defer_until`.
     *
     * @return array<string, mixed>
     */
    private function deferred(string $reason, int $until): array
    {
        return ['reason' => $reason, 'defer_until' => $until];
    }

    /**
     * The log fields for a failed call.
     *
     * @return array<string, mixed>
     */
    private function failure(RuntimeException $runtimeException): array
    {
        return ['action' => 'error', 'reason' => $runtimeException->getMessage(), 'retryable' => $runtimeException instanceof UAMSWP_FAD_GBP_Rate_Limited];
    }

    /**
     * The silo that owns an account group, or null for a group no silo owns.
     */
    private function owning_silo(string $account): ?string
    {
        foreach ($this->config['silos'] as $name => $silo) {
            if (in_array($account, (array) ($silo['accounts'] ?? []), true)) {
                return (string) $name;
            }
        }

        return null;
    }
}
