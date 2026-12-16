<?php

/**
 * Business Profile sync: the Google API client.
 *
 * Every HTTP call goes through an injected transport, so the client runs the same way
 * under WordPress (wp_remote_request), from the command line, and in a unit test with a
 * fake. The client never logs or returns a credential, and an API failure is reported by
 * status and Google's own message only.
 */

declare(strict_types=1);

/**
 * Google asked the caller to slow down (HTTP 429), or failed on its side (500, 502, 503, 504), which a
 * later try can clear.
 *
 * A subclass, so existing handlers of RuntimeException still catch it, and the job that runs
 * the sync can tell it from a failure that retrying will not fix.
 */
final class UAMSWP_FAD_GBP_Rate_Limited extends RuntimeException
{
    /**
     * @param  bool  $daily  Google refused because a per-day quota is used up, which does not clear
     *                       in minutes the way a per-minute limit does.
     */
    public function __construct(string $message = '', public readonly bool $daily = false)
    {
        parent::__construct($message);
    }
}

final class UAMSWP_FAD_GBP_Client
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const INFO_URL = 'https://mybusinessbusinessinformation.googleapis.com/v1';

    private const MEDIA_URL = 'https://mybusiness.googleapis.com/v4';

    /** Where the account groups are listed. */
    private const ACCOUNTS_URL = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts';

    /** The fields read back from a listing for the diff. */
    private const READ_MASK = 'name,storeCode,title,storefrontAddress,latlng,phoneNumbers,websiteUri,categories,profile,metadata,openInfo';

    /** @var callable(string, string, array<string, string>, ?string): array{0: int, 1: string} */
    private $transport;

    // The first exchange is made because the expiry below is in the past, whatever the empty token is
    // compared with; a property default also runs before any test, so it has no coverage to select by.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    private string $token = '';

    // Any moment in the past makes the first call exchange a token: 0, 1 and -1 all do.
    // @pest-mutate-ignore: DecrementInteger,IncrementInteger
    private int $token_expires = 0;

    /**
     * @param  array{client_id: string, client_secret: string, refresh_token: string}  $credentials
     * @param  callable(string, string, array<string, string>, ?string): array{0: int, 1: string}  $transport  Receives method, URL, headers and body; returns the HTTP status and the raw body. Status 0 means the request was not made, with the reason as the body.
     */
    public function __construct(private array $credentials, callable $transport)
    {
        $this->transport = $transport;
    }

    /**
     * An access token, exchanged from the refresh token and reused until shortly before it expires.
     */
    public function access_token(): string
    {
        // The token is never empty once the expiry is in the future, so the first test decides nothing the
        // second does not.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        if ($this->token !== '' && time() < $this->token_expires - 60) {
            return $this->token;
        }

        [$status, $raw] = ($this->transport)('POST', self::TOKEN_URL, ['Content-Type' => 'application/x-www-form-urlencoded'], http_build_query([
            'client_id' => $this->credentials['client_id'],
            'client_secret' => $this->credentials['client_secret'],
            'refresh_token' => $this->credentials['refresh_token'],
            'grant_type' => 'refresh_token',
        ]));

        $data = json_decode($raw, true);

        if ($status !== 200 || ! is_array($data) || empty($data['access_token'])) {
            // Status 0 means the request was never made, and the body then names why.
            $unsent = $status === 0 && $raw !== '' ? $raw : 'no token returned';
            $reason = is_array($data) && isset($data['error']) ? uamswp_fad_str($data['error']) : $unsent;

            // The message goes to the log and the WP-CLI output as plain text; a screen that shows it escapes it there.
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new RuntimeException('Google token exchange failed ('.$status.'): '.$reason);
        }

        $this->token = uamswp_fad_str($data['access_token']);
        $this->token_expires = time() + uamswp_fad_int(($data['expires_in'] ?? 3600));

        return $this->token;
    }

    /**
     * One authenticated call. Returns the decoded body, or an empty array for an empty body.
     *
     * @param  array<string, scalar>  $query
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     *
     * @throws UAMSWP_FAD_GBP_Rate_Limited On a 429, 500, 502, 503 or 504.
     * @throws RuntimeException On any other non-2xx response, carrying the status and Google's message.
     */
    public function request(string $method, string $url, array $query = [], ?array $body = null): array
    {
        if ($query !== []) {
            $url .= (! str_contains($url, '?') ? '?' : '&').http_build_query($query);
        }

        $headers = ['Authorization' => 'Bearer '.$this->access_token()];
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        [$status, $raw] = ($this->transport)($method, $url, $headers, $body === null ? null : (string) json_encode($body));

        // An empty body decodes to null, which the next line reads as an empty array too.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $data = $raw === '' ? [] : json_decode($raw, true);
        /** @var array<string, mixed> $data */
        $data = is_array($data) ? $data : [];

        if ($status < 200 || $status > 299) {
            $error = isset($data['error']) && is_array($data['error']) ? $data['error'] : [];
            // Status 0 means the request was never made, and the body then names why.
            $unsent = $status === 0 && $raw !== '' ? $raw : 'no message';
            $message = isset($error['message']) ? uamswp_fad_str($error['message']) : $unsent;

            // Google's own message is often generic ("Request contains an invalid argument"); the cause is in the
            // details, so they are kept (#1547).
            $failure = 'Google API '.$method.' failed ('.$status.'): '.$message.self::error_details($error);

            // Only a 429 that names a per-day quota is a daily limit; a 503 never is. Read from the message alone,
            // as before the details were kept.
            $daily = $status === 429 && preg_match('/per[\s-]?day|daily/i', $message) === 1;

            // The message goes to the log and the WP-CLI output as plain text; a screen that shows it escapes it there.
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw in_array($status, [429, 500, 502, 503, 504], true) ? new UAMSWP_FAD_GBP_Rate_Limited($failure, $daily) : new RuntimeException($failure);
        }

        return $data;
    }

    /**
     * The causes Google names in an error's `details`, as a suffix for the failure message.
     *
     * Keeps the `reason` of each `ErrorInfo` detail and the `field` and `description` of each
     * `BadRequest` field violation, in the order Google sends them.
     *
     * @param  array<mixed>  $error  The decoded `error` object of the response.
     * @return string ` [cause; cause]`, or an empty string when no detail names a cause.
     */
    private static function error_details(array $error): string
    {
        $causes = [];

        foreach (uamswp_fad_arr($error['details'] ?? null) as $detail) {
            $detail = uamswp_fad_arr($detail);
            $causes[] = uamswp_fad_str($detail['reason'] ?? null);

            foreach (uamswp_fad_arr($detail['fieldViolations'] ?? null) as $violation) {
                $violation = uamswp_fad_arr($violation);
                $causes[] = trim(uamswp_fad_str($violation['field'] ?? null).': '.uamswp_fad_str($violation['description'] ?? null), ': ');
            }
        }

        // A detail of another type has no reason, and a violation can lack either part: neither adds an empty cause.
        $causes = array_filter($causes, fn (string $cause): bool => $cause !== '');

        return $causes === [] ? '' : ' ['.implode('; ', $causes).']';
    }

    /**
     * The location-group accounts the credentials manage, keyed by account name.
     *
     * @return array<string, string> Account name (`accounts/123`) => display name.
     */
    public function location_groups(): array
    {
        $groups = [];
        $page = '';

        do {
            $data = $this->request('GET', self::ACCOUNTS_URL, array_filter(['pageSize' => 20, 'pageToken' => $page]));

            foreach ((array) ($data['accounts'] ?? []) as $account) {
                $account = uamswp_fad_arr($account);

                // An account with no type is not a location group whatever it reads as.
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $type = $account['type'] ?? '';

                if ($type === 'LOCATION_GROUP') {
                    $groups[uamswp_fad_str($account['name'])] = uamswp_fad_str(($account['accountName'] ?? ''));
                }
            }

            $page = uamswp_fad_str(($data['nextPageToken'] ?? ''));
        } while ($page !== '');

        return $groups;
    }

    /**
     * Every listing in one account group, with the fields the sync compares.
     *
     * @return array<int, array<string, mixed>>
     */
    public function locations(string $account): array
    {
        $locations = [];
        $page = '';

        do {
            $data = $this->request('GET', self::INFO_URL.'/'.$account.'/locations', array_filter([
                'readMask' => self::READ_MASK,
                'pageSize' => 100,
                'pageToken' => $page,
            ]));

            foreach ((array) ($data['locations'] ?? []) as $location) {
                $locations[] = uamswp_fad_assoc($location);
            }

            $page = uamswp_fad_str(($data['nextPageToken'] ?? ''));
        } while ($page !== '');

        return $locations;
    }

    /**
     * Google's category names, for turning a display name into a resource name.
     *
     * @return array<string, string> Display name => `categories/gcid:...`.
     */
    public function category_ids(): array
    {
        $ids = [];
        $page = '';

        do {
            $data = $this->request('GET', self::INFO_URL.'/categories', array_filter([
                'regionCode' => 'US',
                'languageCode' => 'en',
                'view' => 'BASIC',
                'pageSize' => 100,
                'pageToken' => $page,
            ]));

            foreach ((array) ($data['categories'] ?? []) as $category) {
                $category = uamswp_fad_arr($category);

                if (isset($category['displayName'], $category['name'])) {
                    $ids[uamswp_fad_str($category['displayName'])] = uamswp_fad_str($category['name']);
                }
            }

            $page = uamswp_fad_str(($data['nextPageToken'] ?? ''));
        } while ($page !== '');

        return $ids;
    }

    /**
     * Update the named fields of one listing.
     *
     * @param  string  $location  The listing's resource name, `locations/123`.
     * @param  array<string, mixed>  $fields  Field values keyed by Business Profile field name.
     * @param  string  $mask  The `updateMask`, naming exactly the fields in $fields.
     * @return array<string, mixed>
     */
    public function patch(string $location, array $fields, string $mask, bool $validate_only = false): array
    {
        return $this->request('PATCH', self::INFO_URL.'/'.$location, array_filter([
            'updateMask' => $mask,
            'validateOnly' => $validate_only ? 'true' : '',
        ]), $fields);
    }

    /**
     * Create a listing in an account group.
     *
     * Each call sends its own request id. A fixed id per store code made Google answer a repeat of a failed
     * create with the same failure every time, so a retry could never succeed (#1586). The protection against
     * a second listing is the sync's lookup by store code, which runs before every create.
     *
     * @param  string  $account  The account group, `accounts/123`.
     * @param  array<string, mixed>  $fields  Field values keyed by Business Profile field name.
     * @return array<string, mixed>
     */
    public function create(string $account, array $fields, string $store_code, bool $validate_only = false): array
    {
        return $this->request('POST', self::INFO_URL.'/'.$account.'/locations', array_filter([
            'requestId' => 'uamswp-'.bin2hex(random_bytes(16)),
            'validateOnly' => $validate_only ? 'true' : '',
        ]), $fields + ['storeCode' => $store_code, 'languageCode' => 'en']);
    }

    /**
     * Add one photo to a listing by its address, through the older Google My Business v4 media endpoint.
     *
     * The listing is addressed by its account group and location, as `accounts/123/locations/456`. Nothing is
     * replaced or deleted: this only adds a photo.
     *
     * @param  string  $account  The account group, `accounts/123`.
     * @param  string  $location  The listing's resource name, `locations/456`.
     * @param  string  $category  `LOGO`, `COVER` or `ADDITIONAL`.
     * @param  string  $url  The photo's public address, which Google fetches.
     * @return array<string, mixed>
     */
    public function upload_photo(string $account, string $location, string $category, string $url): array
    {
        return $this->request('POST', self::MEDIA_URL.'/'.$account.'/'.$location.'/media', [], [
            'mediaFormat' => 'PHOTO',
            'locationAssociation' => ['category' => $category],
            'sourceUrl' => $url,
        ]);
    }

    /**
     * The categories of the photos a listing already holds, through the older Google My Business v4 media endpoint.
     *
     * Google files an uploaded logo under `PROFILE`, so a listing that took a logo lists that category.
     *
     * @param  string  $account  The account group, `accounts/123`.
     * @param  string  $location  The listing's resource name, `locations/456`.
     * @return array<int, string> One category per photo, in Google's order.
     */
    public function media_categories(string $account, string $location): array
    {
        $categories = [];
        $page = '';

        do {
            $query = ['pageSize' => 100] + ($page === '' ? [] : ['pageToken' => $page]);
            $data = $this->request('GET', self::MEDIA_URL.'/'.$account.'/'.$location.'/media', $query);

            foreach (uamswp_fad_arr($data['mediaItems'] ?? null) as $item) {
                $association = uamswp_fad_arr(uamswp_fad_arr($item)['locationAssociation'] ?? null);
                $categories[] = uamswp_fad_str($association['category'] ?? null);
            }

            $page = uamswp_fad_str($data['nextPageToken'] ?? '');
        } while ($page !== '');

        return $categories;
    }

    /**
     * A listing's true/false attributes, as name (without `attributes/`) => value.
     *
     * Attributes of any other value type are left out.
     *
     * @param  string  $location  The listing's resource name, `locations/123`.
     * @return array<string, bool>
     */
    public function attributes(string $location): array
    {
        $data = $this->request('GET', self::INFO_URL.'/'.$location.'/attributes');
        $attributes = [];

        foreach ((array) ($data['attributes'] ?? []) as $attribute) {
            $attribute = uamswp_fad_arr($attribute);
            $value = uamswp_fad_arr($attribute['values'] ?? null)[0] ?? null;

            // An attribute with no value type is not a true/false one whatever it reads as.
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            $type = $attribute['valueType'] ?? '';

            if ($type === 'BOOL' && is_bool($value)) {
                $attributes[uamswp_fad_str(preg_replace('#^attributes/#', '', uamswp_fad_str($attribute['name'])))] = $value;
            }
        }

        return $attributes;
    }

    /**
     * The true/false attributes Google accepts for a listing, by name (without `attributes/`).
     *
     * Which attributes exist depends on the listing's primary category and country, and Google
     * rejects a whole attribute update that names one the listing does not take. A deprecated
     * attribute is left out because Google drops an update to it without saying so.
     *
     * @param  string  $location  The listing's resource name, `locations/123`.
     * @return array<int, string>
     */
    public function available_attributes(string $location): array
    {
        $names = [];
        $page = '';

        do {
            $query = ['parent' => $location, 'pageSize' => 200] + ($page === '' ? [] : ['pageToken' => $page]);
            $data = $this->request('GET', self::INFO_URL.'/attributes', $query);

            foreach (uamswp_fad_arr($data['attributeMetadata'] ?? null) as $metadata) {
                $metadata = uamswp_fad_arr($metadata);

                if (uamswp_fad_str($metadata['valueType'] ?? null) === 'BOOL' && empty($metadata['deprecated'])) {
                    $names[] = uamswp_fad_str(preg_replace('#^attributes/#', '', uamswp_fad_str($metadata['parent'] ?? null)));
                }
            }

            $page = uamswp_fad_str($data['nextPageToken'] ?? '');
        } while ($page !== '');

        return $names;
    }

    /**
     * Set true/false attributes on a listing.
     *
     * @param  string  $location  The listing's resource name, `locations/123`.
     * @param  array<string, bool>  $values  Attribute name (without `attributes/`) => value. The mask names exactly these.
     * @return array<string, mixed>
     */
    public function update_attributes(string $location, array $values): array
    {
        $names = array_map(static fn (string $name): string => 'attributes/'.$name, array_keys($values));

        $body = ['name' => $location.'/attributes', 'attributes' => []];
        foreach ($values as $name => $value) {
            $body['attributes'][] = ['name' => 'attributes/'.$name, 'values' => [$value]];
        }

        return $this->request('PATCH', self::INFO_URL.'/'.$location.'/attributes', ['attributeMask' => implode(',', $names)], $body);
    }
}
