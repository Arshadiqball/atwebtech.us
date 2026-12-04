<?php

declare(strict_types=1);

/** Connected social channels. YouTube, LinkedIn Profiles and Pages, Instagram professional accounts, Facebook Pages, Threads and Pinterest can publish; TikTok connects for name and picture. */
final class Channels
{
    public const YOUTUBE_SCOPE = 'https://www.googleapis.com/auth/youtube.readonly';
    public const UPLOAD_SCOPE = 'https://www.googleapis.com/auth/youtube.upload';
    public const LINKEDIN_SIGNIN = 'openid profile email';
    public const LINKEDIN_SHARE = 'w_member_social';
    /** Posting as a LinkedIn Company Page (Community Management API). */
    public const LINKEDIN_PAGE_SHARE = 'w_organization_social';
    /** A Page's external_id is this prefix plus the organization id, so it never clashes with a member id. */
    public const LINKEDIN_PAGE_PREFIX = 'org-';
    public const TIKTOK_BASIC = 'user.info.basic';
    public const TIKTOK_PUBLISH = 'video.publish';
    public const FACEBOOK_SCOPES = 'pages_show_list,pages_manage_posts';
    public const INSTAGRAM_SCOPES = 'instagram_business_basic,instagram_business_content_publish';
    public const THREADS_SCOPES = 'threads_basic,threads_content_publish';
    /** Read-only stats permissions, requested for Insights when STATS_PERMISSIONS lists the network. */
    public const STATS_SCOPES = [
        'instagram' => 'instagram_business_manage_insights',
        'threads' => 'threads_manage_insights',
        'youtube' => 'https://www.googleapis.com/auth/yt-analytics.readonly',
    ];
    /** Comment permissions for the Community inbox, requested when COMMUNITY_PERMISSIONS lists the network. */
    public const INBOX_SCOPES = [
        'instagram' => 'instagram_business_manage_comments',
        'threads' => 'threads_read_replies,threads_manage_replies',
        'youtube' => 'https://www.googleapis.com/auth/youtube.force-ssl',
    ];
    public const GOALS = [
        1 => ['Keep it steady', '1 time/week', 'purple'],
        3 => ['Build a presence', '3 times/week', 'orange'],
        5 => ['Reach new heights', '5 times/week', 'teal'],
    ];
    public const MAX_GOAL = 14;
    private const AVATAR_HOSTS = ['yt3.ggpht.com', 'yt3.googleusercontent.com', 'media.licdn.com', 'media-exp1.licdn.com', 'media-exp2.licdn.com'];
    /** Networks atwebtech can publish to. Others can be connected, and their posts wait as plans. */
    public const PUBLISHES = ['youtube', 'linkedin', 'instagram', 'facebook', 'threads', 'pinterest', 'bluesky', 'mastodon'];
    private const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    public static function connectable(string $provider): bool
    {
        return match ($provider) {
            'youtube' => config('oauth.google.client_id') !== '' && config('oauth.google.client_secret') !== '',
            'linkedin' => config('oauth.linkedin.client_id') !== '' && config('oauth.linkedin.client_secret') !== '',
            'tiktok' => config('oauth.tiktok.client_key') !== '' && config('oauth.tiktok.client_secret') !== '',
            'pinterest' => self::pinterestOAuthReady() || config('oauth.pinterest.sandbox_token') !== '',
            'facebook' => config('oauth.facebook.client_id') !== '' && config('oauth.facebook.client_secret') !== '' && config('oauth.facebook.config_id') !== '',
            'instagram' => config('oauth.instagram.client_id') !== '' && config('oauth.instagram.client_secret') !== '',
            'threads' => config('oauth.threads.client_id') !== '' && config('oauth.threads.client_secret') !== '',
            'bluesky', 'mastodon' => true,
            default => false,
        };
    }

    /** True once the separate LinkedIn app for Company Pages has its keys. */
    public static function linkedinPagesReady(): bool
    {
        return config('oauth.linkedin_pages.client_id') !== '' && config('oauth.linkedin_pages.client_secret') !== '';
    }

    /** The LinkedIn app a token belongs to: the Pages app when its scopes include Page posting. */
    public static function linkedinCreds(string $scopes): array
    {
        return str_contains($scopes, self::LINKEDIN_PAGE_SHARE) ? config('oauth.linkedin_pages') : config('oauth.linkedin');
    }

    /** urn:li:organization:… for a Page channel, urn:li:person:… for a Profile. */
    public static function linkedinAuthor(string $externalId): string
    {
        if (str_starts_with($externalId, self::LINKEDIN_PAGE_PREFIX)) {
            return 'urn:li:organization:' . substr($externalId, strlen(self::LINKEDIN_PAGE_PREFIX));
        }
        return 'urn:li:person:' . $externalId;
    }

    public static function forUser(int $uid): array
    {
        $stmt = Database::connection()->prepare('SELECT id, provider, external_id, name, kind, avatar_url, posting_goal, schedule, scopes, queue_intro_closed_at, paused_at, stats_checked_at, stats_error, inbox_checked_at, inbox_error, recycle_days, created_at FROM channels WHERE user_id = :uid ORDER BY id');
        $stmt->execute(['uid' => $uid]);
        $rows = array_map([self::class, 'hydrate'], $stmt->fetchAll());
        $allowed = Team::allowed($uid);
        return $allowed === null ? $rows : array_values(array_filter($rows, static fn (array $c): bool => in_array((int) $c['id'], $allowed, true)));
    }

    public static function find(int $uid, int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT id, user_id, provider, external_id, name, kind, avatar_url, posting_goal, schedule, scopes, queue_intro_closed_at, paused_at, stats_checked_at, stats_error, inbox_checked_at, inbox_error, recycle_days, access_token, refresh_token, token_expires_at, created_at FROM channels WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $id, 'uid' => $uid]);
        $row = $stmt->fetch();
        $allowed = $row ? Team::allowed($uid) : null;
        if ($allowed !== null && !in_array((int) $row['id'], $allowed, true)) {
            return null;
        }
        return $row ? self::hydrate($row) : null;
    }

    private static function hydrate(array $row): array
    {
        $row['times'] = json_decode((string) ($row['schedule'] ?? ''), true) ?: [];
        $scopes = (string) ($row['scopes'] ?? '');
        $row['can_publish'] = match ($row['provider']) {
            'youtube' => self::youtubeCanPublish($scopes),
            'linkedin' => str_contains($scopes, self::LINKEDIN_SHARE) || str_contains($scopes, self::LINKEDIN_PAGE_SHARE),
            'instagram' => str_contains($scopes, 'instagram_business_content_publish'),
            'facebook' => ($row['kind'] ?? '') === 'Page' && str_contains($scopes, 'pages_manage_posts'),
            'threads' => str_contains($scopes, 'threads_content_publish'),
            'pinterest' => str_contains($scopes, 'pins:write'),
            'bluesky' => str_contains($scopes, 'pds:'),
            'mastodon' => str_contains($scopes, 'write:statuses'),
            default => false,
        };
        return $row;
    }

    /** A usable access token, refreshed with the sealed refresh token when it is about to expire. */
    public static function accessToken(array $channel): string
    {
        if (in_array($channel['provider'], OpenSocial::PROVIDERS, true)) {
            return OpenSocial::accessToken($channel);
        }
        $access = Security::unseal($channel['access_token'] ?? null);
        if ($access !== null && strtotime((string) $channel['token_expires_at'] . ' UTC') > time() + 120) {
            return $access;
        }
        $refresh = Security::unseal($channel['refresh_token'] ?? null);
        $network = match ($channel['provider']) {
            'linkedin' => 'LinkedIn',
            'tiktok' => 'TikTok',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'threads' => 'Threads',
            default => 'Google',
        };
        if ($channel['provider'] === 'pinterest') {
            if ($refresh === null || $refresh === '') {
                throw new ChannelAuthException('Pinterest access expired. Reconnect the channel.');
            }
            $pin = config('oauth.pinterest');
            try {
                $data = self::request('POST', 'https://api.pinterest.com/v5/oauth/token', [
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $refresh,
                ], null, ['Authorization: Basic ' . base64_encode($pin['client_id'] . ':' . $pin['client_secret'])]);
            } catch (ChannelApiException $e) {
                if ($e->status === 400 || $e->status === 401) {
                    throw new ChannelAuthException('Pinterest access expired. Reconnect the channel.');
                }
                throw $e;
            }
            if (empty($data['access_token']) || !is_string($data['access_token'])) {
                throw new RuntimeException('Refresh response had no access token.');
            }
            $nextRefresh = is_string($data['refresh_token'] ?? null) && $data['refresh_token'] !== '' ? Security::seal($data['refresh_token']) : $channel['refresh_token'];
            Database::connection()->prepare('UPDATE channels SET access_token = :access, refresh_token = :refresh, token_expires_at = :expires, updated_at = :now WHERE id = :id')->execute([
                'access' => Security::seal($data['access_token']),
                'refresh' => $nextRefresh,
                'expires' => gmdate('Y-m-d H:i:s', time() + max(3600, (int) ($data['expires_in'] ?? 2592000))),
                'now' => Database::now(),
                'id' => (int) $channel['id'],
            ]);
            return $data['access_token'];
        }
        if ($channel['provider'] === 'instagram' || $channel['provider'] === 'threads') {
            $label = $channel['provider'] === 'threads' ? 'Threads' : 'Instagram';
            if ($access === null) {
                throw new ChannelAuthException($label . ' access expired. Reconnect the channel.');
            }
            $refreshUrl = $channel['provider'] === 'threads'
                ? 'https://graph.threads.net/refresh_access_token?' . http_build_query(['grant_type' => 'th_refresh_token', 'access_token' => $access])
                : 'https://graph.instagram.com/refresh_access_token?' . http_build_query(['grant_type' => 'ig_refresh_token', 'access_token' => $access]);
            try {
                $data = self::request('GET', $refreshUrl);
            } catch (ChannelApiException $e) {
                if ($e->status === 400 || $e->status === 401) {
                    throw new ChannelAuthException($label . ' access expired. Reconnect the channel.');
                }
                throw $e;
            }
            if (empty($data['access_token']) || !is_string($data['access_token'])) {
                throw new RuntimeException('Refresh response had no access token.');
            }
            Database::connection()->prepare('UPDATE channels SET access_token = :access, token_expires_at = :expires, updated_at = :now WHERE id = :id')->execute([
                'access' => Security::seal($data['access_token']),
                'expires' => gmdate('Y-m-d H:i:s', time() + max(3600, (int) ($data['expires_in'] ?? 5184000))),
                'now' => Database::now(),
                'id' => (int) $channel['id'],
            ]);
            return $data['access_token'];
        }
        if ($refresh === null) {
            throw new ChannelAuthException($network . ' access expired. Reconnect the channel to keep publishing.');
        }
        $creds = match ($channel['provider']) {
            'linkedin' => self::linkedinCreds((string) ($channel['scopes'] ?? '')),
            'tiktok' => config('oauth.tiktok'),
            default => config('oauth.google'),
        };
        $refreshFields = match ($channel['provider']) {
            'tiktok' => ['client_key' => $creds['client_key'], 'client_secret' => $creds['client_secret'], 'refresh_token' => $refresh, 'grant_type' => 'refresh_token'],
            default => ['client_id' => $creds['client_id'], 'client_secret' => $creds['client_secret'], 'refresh_token' => $refresh, 'grant_type' => 'refresh_token'],
        };
        try {
            $data = self::request('POST', self::endpoint($channel['provider'], 'token'), $refreshFields);
            if ($channel['provider'] === 'tiktok') {
                $data = self::tiktokTokenBody($data);
            }
        } catch (ChannelApiException $e) {
            if ($e->status === 400 || $e->status === 401) {
                throw new ChannelAuthException($network . ' access was revoked. Reconnect the channel to keep publishing.');
            }
            throw $e;
        }
        if (empty($data['access_token']) || !is_string($data['access_token'])) {
            throw new RuntimeException('Refresh response had no access token.');
        }
        Database::connection()->prepare('UPDATE channels SET access_token = :access, token_expires_at = :expires, updated_at = :now WHERE id = :id')->execute([
            'access' => Security::seal($data['access_token']),
            'expires' => gmdate('Y-m-d H:i:s', time() + max(60, (int) ($data['expires_in'] ?? 3600))),
            'now' => Database::now(),
            'id' => (int) $channel['id'],
        ]);
        return $data['access_token'];
    }

    /**
     * Upload a video with YouTube's resumable protocol: one metadata request, then the file in a single PUT.
     * Returns the new video id.
     */
    public static function uploadVideo(string $token, string $file, string $mime, array $metadata, bool $notify): string
    {
        $size = filesize($file);
        if ($size === false || $size === 0) {
            throw new RuntimeException('The video file is missing on the server.');
        }
        $url = self::endpoint('youtube', 'upload') . '?' . http_build_query(['uploadType' => 'resumable', 'part' => 'snippet,status', 'notifySubscribers' => $notify ? 'true' : 'false']);
        $ch = self::curl($url, [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json; charset=UTF-8',
            'X-Upload-Content-Length: ' . $size,
            'X-Upload-Content-Type: ' . $mime,
        ], 30);
        $location = null;
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($metadata, JSON_THROW_ON_ERROR),
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$location): int {
                if (stripos($line, 'location:') === 0) {
                    $location = trim(substr($line, 9));
                }
                return strlen($line);
            },
        ]);
        self::finish($ch, $url);
        $scheme = parse_url((string) $location, PHP_URL_SCHEME);
        if ($location === null || !in_array($scheme, config('app.is_production') ? ['https'] : ['https', 'http'], true)) {
            throw new RuntimeException('YouTube didn’t return an upload address.');
        }

        $handle = fopen($file, 'rb');
        $ch = self::curl($location, ['Authorization: Bearer ' . $token, 'Content-Type: ' . $mime], 0);
        curl_setopt_array($ch, [CURLOPT_UPLOAD => true, CURLOPT_INFILE => $handle, CURLOPT_INFILESIZE => $size]);
        try {
            $data = self::finish($ch, $location);
        } finally {
            fclose($handle);
        }
        $id = (string) ($data['id'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
            throw new RuntimeException('YouTube accepted the upload but returned no video id.');
        }
        return $id;
    }

    public static function pinterestOAuthReady(): bool
    {
        return config('oauth.pinterest.client_id') !== '' && config('oauth.pinterest.client_secret') !== '';
    }

    public static function redirectUri(string $provider): string
    {
        // The Live TikTok app registers only the site origin. The callback path is not on that app.
        if ($provider === 'tiktok') {
            return self::baseUrl();
        }
        return self::baseUrl() . '/app/channels/callback/' . $provider;
    }

    /** The address LinkedIn and Google must send the browser back to. */
    private static function baseUrl(): string
    {
        return public_origin();
    }

    /** API hosts. Outside production, a *_OAUTH_TEST_BASE value points at a local fake. */
    private static function endpoint(string $provider, string $name): string
    {
        if ($provider === 'tiktok') {
            $test = config('app.is_production') ? '' : rtrim((string) Env::get('TIKTOK_OAUTH_TEST_BASE', ''), '/');
            return match ($name) {
                'token' => ($test !== '' ? $test : 'https://open.tiktokapis.com') . '/v2/oauth/token/',
                'revoke' => ($test !== '' ? $test : 'https://open.tiktokapis.com') . '/v2/oauth/revoke/',
                'user' => ($test !== '' ? $test : 'https://open.tiktokapis.com') . '/v2/user/info/',
                default => throw new RuntimeException('Unknown TikTok endpoint.'),
            };
        }
        $env = $provider === 'linkedin' ? 'LINKEDIN_OAUTH_TEST_BASE' : 'GOOGLE_OAUTH_TEST_BASE';
        $test = config('app.is_production') ? '' : rtrim((string) Env::get($env, ''), '/');
        if ($provider === 'linkedin') {
            return match ($name) {
                'token' => $test !== '' ? $test . '/oauth/v2/accessToken' : 'https://www.linkedin.com/oauth/v2/accessToken',
                'revoke' => $test !== '' ? $test . '/oauth/v2/revoke' : 'https://www.linkedin.com/oauth/v2/revoke',
                'me' => $test !== '' ? $test . '/v2/me' : 'https://api.linkedin.com/v2/me',
                'userinfo' => $test !== '' ? $test . '/v2/userinfo' : 'https://api.linkedin.com/v2/userinfo',
                'assets' => $test !== '' ? $test . '/v2/assets' : 'https://api.linkedin.com/v2/assets',
                'ugc' => $test !== '' ? $test . '/v2/ugcPosts' : 'https://api.linkedin.com/v2/ugcPosts',
                'social' => $test !== '' ? $test . '/v2/socialActions' : 'https://api.linkedin.com/v2/socialActions',
                'acls' => $test !== '' ? $test . '/v2/organizationAcls' : 'https://api.linkedin.com/v2/organizationAcls',
                'organizations' => $test !== '' ? $test . '/v2/organizations' : 'https://api.linkedin.com/v2/organizations',
            };
        }
        return match ($name) {
            'token' => $test !== '' ? $test . '/token' : 'https://oauth2.googleapis.com/token',
            'revoke' => $test !== '' ? $test . '/revoke' : 'https://oauth2.googleapis.com/revoke',
            'channels' => $test !== '' ? $test . '/youtube/v3/channels' : 'https://www.googleapis.com/youtube/v3/channels',
            'upload' => $test !== '' ? $test . '/upload/youtube/v3/videos' : 'https://www.googleapis.com/upload/youtube/v3/videos',
        };
    }

    public static function authorizeUrl(string $provider, string $state, string $verifier, bool $switchAccount = false, ?string $redirectUri = null, bool $fresh = false, bool $linkedinPages = false): string
    {
        $redirectUri = $redirectUri ?: self::redirectUri($provider);
        if ($provider === 'linkedin' && $linkedinPages) {
            // Company Pages: the separate Community Management API app, which asks for Page admin and posting rights.
            return 'https://www.linkedin.com/oauth/v2/authorization?' . http_build_query([
                'response_type' => 'code',
                'client_id' => config('oauth.linkedin_pages.client_id'),
                'redirect_uri' => $redirectUri,
                'scope' => config('oauth.linkedin_pages.scopes'),
                'state' => $state,
            ], '', '&', PHP_QUERY_RFC3986);
        }
        if ($provider === 'pinterest') {
            return 'https://www.pinterest.com/oauth/?' . http_build_query([
                'client_id' => config('oauth.pinterest.client_id'),
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => 'user_accounts:read,boards:read,boards:write,pins:read,pins:write',
                'state' => $state,
            ], '', '&', PHP_QUERY_RFC3986);
        }
        if ($provider === 'threads') {
            return 'https://www.threads.com/oauth/authorize?' . http_build_query([
                'client_id' => config('oauth.threads.client_id'),
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => self::withInbox('threads', self::withStats('threads', self::THREADS_SCOPES, ','), ','),
                'state' => $state,
            ], '', '&', PHP_QUERY_RFC3986);
        }
        if ($provider === 'instagram') {
            return 'https://www.instagram.com/oauth/authorize?' . http_build_query([
                'client_id' => config('oauth.instagram.client_id'),
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => self::withInbox('instagram', self::withStats('instagram', self::INSTAGRAM_SCOPES, ','), ','),
                'state' => $state,
            ], '', '&', PHP_QUERY_RFC3986);
        }
        if ($provider === 'facebook') {
            return 'https://www.facebook.com/v23.0/dialog/oauth?' . http_build_query([
                'client_id' => config('oauth.facebook.client_id'),
                'redirect_uri' => $redirectUri,
                'state' => $state,
                'response_type' => 'code',
                'config_id' => config('oauth.facebook.config_id'),
            ], '', '&', PHP_QUERY_RFC3986);
        }
        if ($provider === 'tiktok') {
            // Web Login Kit: no PKCE. Desktop Login Kit is the flow that sends code_challenge.
            return 'https://www.tiktok.com/v2/auth/authorize/?' . http_build_query([
                'client_key' => config('oauth.tiktok.client_key'),
                'response_type' => 'code',
                'scope' => self::TIKTOK_BASIC,
                'redirect_uri' => $redirectUri,
                'state' => $state,
                'disable_auto_auth' => '1',
            ], '', '&', PHP_QUERY_RFC3986);
        }
        if ($provider === 'linkedin') {
            // LinkedIn's web apps reject PKCE. A client secret is the proof instead.
            return 'https://www.linkedin.com/oauth/v2/authorization?' . http_build_query([
                'response_type' => 'code',
                'client_id' => config('oauth.linkedin.client_id'),
                'redirect_uri' => $redirectUri,
                'scope' => self::LINKEDIN_SIGNIN . ' ' . self::LINKEDIN_SHARE,
                'state' => $state,
            ], '', '&', PHP_QUERY_RFC3986);
        }
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('oauth.google.client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::withInbox('youtube', self::withStats('youtube', self::YOUTUBE_SCOPE . ' ' . self::UPLOAD_SCOPE, ' '), ' '),
            'access_type' => 'offline',
            'include_granted_scopes' => $fresh ? 'false' : 'true',
            'prompt' => ($switchAccount || $fresh) ? 'select_account consent' : 'consent',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Adds the network's stats permission when STATS_PERMISSIONS (comma list, "all" or "none") includes it.
     * Instagram and Threads are on by default; YouTube Analytics is opt-in because Google reviews new scopes.
     */
    /**
     * Adds comment permissions for the Community inbox when COMMUNITY_PERMISSIONS (comma list, "all" or "none") lists
     * the network. Off by default: Meta and Google review these before customers outside the app's roles can grant them.
     */
    public static function withInbox(string $provider, string $scopes, string $glue): string
    {
        $on = array_map('trim', explode(',', strtolower((string) Env::get('COMMUNITY_PERMISSIONS', ''))));
        if (!isset(self::INBOX_SCOPES[$provider]) || (!in_array('all', $on, true) && !in_array($provider, $on, true))) {
            return $scopes;
        }
        return $scopes . $glue . str_replace(',', $glue, self::INBOX_SCOPES[$provider]);
    }

    public static function withStats(string $provider, string $scopes, string $glue): string
    {
        $on = array_map('trim', explode(',', strtolower((string) Env::get('STATS_PERMISSIONS', 'instagram,threads'))));
        if (!isset(self::STATS_SCOPES[$provider]) || (!in_array('all', $on, true) && !in_array($provider, $on, true))) {
            return $scopes;
        }
        $scopes .= $glue . self::STATS_SCOPES[$provider];
        // Competitor lookups on Threads, once Meta has approved threads_profile_discovery for the app.
        if ($provider === 'threads' && (in_array('all', $on, true) || in_array('threads-discovery', $on, true))) {
            $scopes .= $glue . 'threads_profile_discovery';
        }
        return $scopes;
    }

    /** Swap an authorization code for tokens. */
    public static function exchange(string $provider, string $code, string $verifier, ?string $redirectUri = null, bool $linkedinPages = false): array
    {
        $creds = match ($provider) {
            'linkedin' => $linkedinPages ? config('oauth.linkedin_pages') : config('oauth.linkedin'),
            'tiktok' => config('oauth.tiktok'),
            'facebook' => config('oauth.facebook'),
            'instagram' => config('oauth.instagram'),
            'threads' => config('oauth.threads'),
            'pinterest' => config('oauth.pinterest'),
            default => config('oauth.google'),
        };
        $redirect = $redirectUri ?: self::redirectUri($provider);
        if ($provider === 'pinterest') {
            return self::pinterestToken($code, $redirect, $creds);
        }
        if ($provider === 'threads') {
            return self::threadsToken($code, $redirect, $creds);
        }
        if ($provider === 'instagram') {
            return self::instagramToken($code, $redirect, $creds);
        }
        if ($provider === 'facebook') {
            return self::facebookToken($code, $redirect, $creds);
        }
        $fields = $provider === 'tiktok'
            ? [
                'client_key' => $creds['client_key'],
                'client_secret' => $creds['client_secret'],
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $redirect,
            ]
            : [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirect,
                'client_id' => $creds['client_id'],
                'client_secret' => $creds['client_secret'],
            ];
        if ($provider === 'youtube') {
            $fields['code_verifier'] = $verifier;
        }
        $data = self::request('POST', self::endpoint($provider, 'token'), $fields);
        if ($provider === 'tiktok') {
            $data = self::tiktokTokenBody($data);
        }
        if (empty($data['access_token']) || !is_string($data['access_token'])) {
            throw new RuntimeException('Token response had no access token.');
        }
        $fallback = match ($provider) {
            'linkedin' => $linkedinPages ? (string) config('oauth.linkedin_pages.scopes') : self::LINKEDIN_SIGNIN . ' ' . self::LINKEDIN_SHARE,
            'tiktok' => self::TIKTOK_BASIC,
            default => self::YOUTUBE_SCOPE,
        };
        $scope = trim((string) ($data['scope'] ?? ''));
        if ($provider === 'youtube' && !self::youtubeCanPublish($scope)) {
            $scope = self::youtubeScopeFromToken($data['access_token']) ?: $scope;
        }
        $tokens = [
            'access_token' => $data['access_token'],
            'refresh_token' => is_string($data['refresh_token'] ?? null) ? $data['refresh_token'] : null,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + max(60, (int) ($data['expires_in'] ?? 3600))),
            'scope' => mb_substr($scope !== '' ? $scope : $fallback, 0, 500),
        ];
        if ($provider === 'linkedin' && is_string($data['id_token'] ?? null) && $data['id_token'] !== '') {
            $tokens['id_token'] = $data['id_token'];
        }
        return $tokens;
    }

    /** Accounts the signed-in user can add: YouTube channels, or one LinkedIn Profile. */
    public static function accounts(string $provider, string $accessToken): array
    {
        return match ($provider) {
            'linkedin' => self::linkedinProfile($accessToken),
            'tiktok' => self::tiktokAccount($accessToken),
            'pinterest' => self::pinterestAccount($accessToken),
            'facebook' => self::facebookPages($accessToken),
            'instagram' => self::instagramAccount($accessToken),
            'threads' => self::threadsAccount($accessToken),
            default => self::youtubeChannels($accessToken),
        };
    }

    /** YouTube channels the signed-in Google account (or brand account) can manage. */
    public static function youtubeChannels(string $accessToken): array
    {
        $data = self::request('GET', self::endpoint('youtube', 'channels') . '?' . http_build_query(['part' => 'snippet', 'mine' => 'true', 'maxResults' => 50]), null, $accessToken);
        $out = [];
        foreach (is_array($data['items'] ?? null) ? $data['items'] : [] as $item) {
            $id = (string) ($item['id'] ?? '');
            if ($id === '' || mb_strlen($id) > 191) {
                continue;
            }
            $thumb = (string) ($item['snippet']['thumbnails']['default']['url'] ?? '');
            $out[] = [
                'id' => $id,
                'name' => mb_substr(trim((string) ($item['snippet']['title'] ?? '')) ?: 'YouTube channel', 0, 190),
                'avatar' => self::safeAvatar($thumb),
                'kind' => 'Channel',
            ];
        }
        return $out;
    }

    /** Exchange a Pinterest authorization code. The app id and secret go in the Basic header, not the form. */
    private static function pinterestToken(string $code, string $redirect, array $creds): array
    {
        $data = self::request('POST', 'https://api.pinterest.com/v5/oauth/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirect,
        ], null, ['Authorization: Basic ' . base64_encode($creds['client_id'] . ':' . $creds['client_secret'])]);
        $token = (string) ($data['access_token'] ?? '');
        if ($token === '') {
            throw new RuntimeException('Pinterest didn’t return an access token.');
        }
        $scope = trim((string) ($data['scope'] ?? ''));
        if ($scope === '') {
            $scope = 'user_accounts:read,boards:read,boards:write,pins:read,pins:write';
        }
        return [
            'access_token' => $token,
            'refresh_token' => is_string($data['refresh_token'] ?? null) ? $data['refresh_token'] : null,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + max(3600, (int) ($data['expires_in'] ?? 2592000))),
            'scope' => mb_substr($scope, 0, 500),
        ];
    }

    /** The Pinterest account for an access token. Sandbox tokens only work against the sandbox host. */
    public static function pinterestAccount(string $accessToken, bool $sandbox = false): array
    {
        $base = $sandbox ? 'https://api-sandbox.pinterest.com' : 'https://api.pinterest.com';
        $data = self::request('GET', $base . '/v5/user_account', null, $accessToken);
        $id = (string) ($data['id'] ?? '');
        if ($id === '' || strlen($id) > 191 || !preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
            return [];
        }
        $name = trim((string) ($data['business_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($data['username'] ?? ''));
        }
        $business = strtoupper((string) ($data['account_type'] ?? '')) === 'BUSINESS';
        return [[
            'id' => $id,
            'name' => mb_substr($name !== '' ? $name : 'Pinterest account', 0, 190),
            'avatar' => self::safeAvatar((string) ($data['profile_image'] ?? '')),
            'kind' => $business ? 'Business' : 'Profile',
        ]];
    }

    /** The TikTok account that approved the sandbox (or production) app. */
    public static function tiktokAccount(string $accessToken): array
    {
        $url = self::endpoint('tiktok', 'user') . '?' . http_build_query(['fields' => 'open_id,display_name,avatar_url']);
        $data = self::request('GET', $url, null, $accessToken);
        $error = (string) ($data['error']['code'] ?? 'ok');
        if ($error !== 'ok' && $error !== '') {
            throw new ChannelApiException('TikTok refused the profile request (' . $error . ').', 400);
        }
        $user = is_array($data['data']['user'] ?? null) ? $data['data']['user'] : [];
        $id = (string) ($user['open_id'] ?? '');
        if ($id === '' || strlen($id) > 191 || !preg_match('/^[A-Za-z0-9._-]+$/', $id)) {
            return [];
        }
        $name = trim((string) ($user['display_name'] ?? ''));
        return [[
            'id' => $id,
            'name' => mb_substr($name !== '' ? $name : 'TikTok account', 0, 190),
            'avatar' => self::safeAvatar((string) ($user['avatar_url'] ?? '')),
            'kind' => 'Account',
        ]];
    }

    /** TikTok sometimes nests the token under data, and reports errors with HTTP 200. */
    private static function tiktokTokenBody(array $data): array
    {
        $error = $data['error'] ?? null;
        if (is_array($error)) {
            $code = (string) ($error['code'] ?? 'ok');
            if ($code !== 'ok' && $code !== '') {
                throw new ChannelApiException('TikTok refused the token (' . $code . ').', 400);
            }
        }
        $inner = $data['data'] ?? null;
        return is_array($inner) && isset($inner['access_token']) ? $inner : $data;
    }

    /**
     * LinkedIn Company Pages the signed-in member can post for: they are a Page admin or content admin.
     * Needs the Community Management API app (rw_organization_admin to list them).
     */
    public static function linkedinPages(string $accessToken): array
    {
        $url = self::endpoint('linkedin', 'acls') . '?' . http_build_query(['q' => 'roleAssignee', 'state' => 'APPROVED', 'count' => 100]);
        $data = self::request('GET', $url, null, $accessToken);
        $ids = [];
        foreach ((array) ($data['elements'] ?? []) as $acl) {
            $role = (string) ($acl['role'] ?? '');
            $org = (string) ($acl['organization'] ?? $acl['organizationTarget'] ?? '');
            if (in_array($role, ['ADMINISTRATOR', 'CONTENT_ADMINISTRATOR', 'DIRECT_SPONSORED_CONTENT_POSTER'], true)
                && preg_match('/^urn:li:organization:(\d{1,20})$/', $org, $m)) {
                $ids[$m[1]] = true;
            }
        }
        $pages = [];
        foreach (array_slice(array_keys($ids), 0, 50) as $id) {
            $name = 'LinkedIn Page';
            $avatar = null;
            try {
                $org = self::request('GET', self::endpoint('linkedin', 'organizations') . '/' . $id . '?projection=' . rawurlencode('(id,localizedName,logoV2(original~:playableStreams))'), null, $accessToken);
                $name = trim((string) ($org['localizedName'] ?? '')) ?: $name;
                $streams = (array) ($org['logoV2']['original~']['elements'] ?? []);
                $last = end($streams);
                $logo = is_array($last) ? (string) ($last['identifiers'][0]['identifier'] ?? '') : '';
                $avatar = self::safeAvatar($logo);
            } catch (Throwable $e) {
                error_log(sprintf('[%s] linkedin organization %s lookup failed: %s', gmdate('c'), $id, $e->getMessage()));
            }
            $pages[] = ['id' => self::LINKEDIN_PAGE_PREFIX . $id, 'name' => mb_substr($name, 0, 190), 'avatar' => $avatar, 'kind' => 'Page'];
        }
        return $pages;
    }

    /** The signed-in member's personal LinkedIn Profile. Company Pages come from linkedinPages(). */
    public static function linkedinProfile(string $accessToken): array
    {
        // OpenID sign-in does not include permission for /v2/me. Name and id come from userinfo.
        try {
            $info = self::request('GET', self::endpoint('linkedin', 'userinfo'), null, $accessToken);
        } catch (Throwable $e) {
            error_log(sprintf('[%s] linkedin userinfo failed: %s', gmdate('c'), $e->getMessage()));
            return [];
        }
        return self::linkedinAccount($info);
    }

    /** Profile from the OpenID token LinkedIn returns with the access token. */
    public static function profileFromIdToken(string $jwt): array
    {
        $parts = explode('.', $jwt, 3);
        if (count($parts) !== 3) {
            return [];
        }
        $segment = $parts[1] . str_repeat('=', (4 - strlen($parts[1]) % 4) % 4);
        $payload = base64_decode(strtr($segment, '-_', '+/'), true);
        $info = is_string($payload) ? json_decode($payload, true) : null;
        return is_array($info) ? self::linkedinAccount($info) : [];
    }

    private static function linkedinAccount(array $info): array
    {
        $id = (string) ($info['sub'] ?? '');
        if (str_starts_with($id, 'urn:li:person:')) {
            $id = substr($id, strlen('urn:li:person:'));
        }
        if ($id === '' || mb_strlen($id) > 191 || !preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
            return [];
        }
        $name = trim((string) ($info['name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($info['given_name'] ?? '') . ' ' . (string) ($info['family_name'] ?? ''));
        }
        return [[
            'id' => $id,
            'name' => mb_substr($name !== '' ? $name : 'LinkedIn Profile', 0, 190),
            'avatar' => self::safeAvatar((string) ($info['picture'] ?? '')),
            'kind' => 'Profile',
        ]];
    }

    /**
     * Publish a text or image post to a LinkedIn Profile, or to a Company Page (external_id org-…).
     * Returns the post URN (used as the public feed URL).
     */
    /** @param array<int, array{0:string, 1:string}> $more extra images as [path, mime]: LinkedIn shows them as a multi-image post */
    public static function linkedinShare(string $token, string $externalId, string $text, ?string $imagePath, ?string $imageMime, array $more = []): string
    {
        $author = self::linkedinAuthor($externalId);
        $content = [
            'com.linkedin.ugc.ShareContent' => [
                'shareCommentary' => ['text' => $text],
                'shareMediaCategory' => 'NONE',
            ],
        ];
        if ($imagePath !== null) {
            $asset = self::linkedinImage($token, $author, $imagePath, (string) $imageMime);
            $content['com.linkedin.ugc.ShareContent']['shareMediaCategory'] = 'IMAGE';
            $content['com.linkedin.ugc.ShareContent']['media'] = [[
                'status' => 'READY',
                'media' => $asset,
                'title' => ['text' => mb_substr($text, 0, 80)],
            ]];
            foreach (array_slice($more, 0, 19) as [$path, $mime]) {
                $content['com.linkedin.ugc.ShareContent']['media'][] = ['status' => 'READY', 'media' => self::linkedinImage($token, $author, $path, $mime)];
            }
        }
        $data = self::requestJson('POST', self::endpoint('linkedin', 'ugc'), [
            'author' => $author,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => $content,
            'visibility' => ['com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC'],
        ], $token);
        $id = (string) ($data['id'] ?? '');
        if ($id === '' || !str_starts_with($id, 'urn:li:')) {
            throw new RuntimeException('LinkedIn accepted the post but returned no id.');
        }
        return $id;
    }

    /** Post a first comment on a LinkedIn share the member just published. */
    public static function linkedinComment(string $token, string $externalId, string $shareUrn, string $text): void
    {
        if (!preg_match('/^urn:li:[a-zA-Z0-9:]+$/', $shareUrn)) {
            throw new RuntimeException('The LinkedIn post id was not valid.');
        }
        self::requestJson('POST', self::endpoint('linkedin', 'social') . '/' . rawurlencode($shareUrn) . '/comments', [
            'actor' => self::linkedinAuthor($externalId),
            'message' => ['text' => $text],
        ], $token);
    }

    private static function linkedinImage(string $token, string $owner, string $file, string $mime): string
    {
        $size = filesize($file);
        if ($size === false || $size === 0) {
            throw new RuntimeException('The image file is missing on the server.');
        }
        $registered = self::requestJson('POST', self::endpoint('linkedin', 'assets') . '?action=registerUpload', [
            'registerUploadRequest' => [
                'recipes' => ['urn:li:digitalmediaRecipe:feedshare-image'],
                'owner' => $owner,
                'serviceRelationships' => [['relationshipType' => 'OWNER', 'identifier' => 'urn:li:userGeneratedContent']],
            ],
        ], $token);
        $uploadUrl = (string) ($registered['value']['uploadMechanism']['com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest']['uploadUrl'] ?? '');
        $asset = (string) ($registered['value']['asset'] ?? '');
        $scheme = parse_url($uploadUrl, PHP_URL_SCHEME);
        if ($asset === '' || !in_array($scheme, config('app.is_production') ? ['https'] : ['https', 'http'], true)) {
            throw new RuntimeException('LinkedIn didn’t return an image upload address.');
        }
        $handle = fopen($file, 'rb');
        $ch = self::curl($uploadUrl, ['Authorization: Bearer ' . $token, 'Content-Type: ' . $mime], 60);
        curl_setopt_array($ch, [CURLOPT_UPLOAD => true, CURLOPT_INFILE => $handle, CURLOPT_INFILESIZE => $size]);
        try {
            self::finish($ch, $uploadUrl);
        } finally {
            fclose($handle);
        }
        return $asset;
    }

    public static function revoke(?string $token, string $provider = 'youtube'): void
    {
        if ($token === null || $token === '' || $provider === 'pinterest' || $provider === 'instagram' || $provider === 'threads') {
            return;
        }
        if ($provider === 'facebook') {
            try {
                self::request('DELETE', 'https://graph.facebook.com/v23.0/me/permissions', null, $token);
            } catch (Throwable $e) {
                error_log(sprintf('[%s] token revoke failed: %s', gmdate('c'), $e->getMessage()));
            }
            return;
        }
        try {
            $form = ['token' => $token];
            if ($provider === 'linkedin') {
                $form['client_id'] = config('oauth.linkedin.client_id');
                $form['client_secret'] = config('oauth.linkedin.client_secret');
                if (self::linkedinPagesReady()) {
                    // The token may belong to the Pages app; LinkedIn refuses a revoke from the other app.
                    try {
                        self::request('POST', self::endpoint('linkedin', 'revoke'), ['token' => $token, 'client_id' => config('oauth.linkedin_pages.client_id'), 'client_secret' => config('oauth.linkedin_pages.client_secret')]);
                    } catch (Throwable $e) {
                        // Not a Pages token: the profile app below handles it.
                    }
                }
            }
            if ($provider === 'tiktok') {
                $form = [
                    'client_key' => config('oauth.tiktok.client_key'),
                    'client_secret' => config('oauth.tiktok.client_secret'),
                    'token' => $token,
                ];
            }
            self::request('POST', self::endpoint($provider, 'revoke'), $form);
        } catch (Throwable $e) {
            error_log(sprintf('[%s] token revoke failed: %s', gmdate('c'), $e->getMessage()));
        }
    }

    private static function safeAvatar(string $url): ?string
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowed = in_array($host, self::AVATAR_HOSTS, true)
            || str_ends_with($host, '.tiktokcdn.com')
            || str_ends_with($host, '.tiktokcdn-us.com')
            || str_ends_with($host, '.pinimg.com')
            || str_ends_with($host, '.fbcdn.net')
            || str_ends_with($host, '.fbsbx.com')
            || str_ends_with($host, '.cdninstagram.com');
        return ($parts['scheme'] ?? '') === 'https' && $allowed && strlen($url) <= 500 ? $url : null;
    }

    /** Exchange a Threads code for a long-lived token. Publishing is not available yet. */
    private static function threadsToken(string $code, string $redirect, array $creds): array
    {
        $short = self::request('POST', 'https://graph.threads.net/oauth/access_token', [
            'client_id' => $creds['client_id'],
            'client_secret' => $creds['client_secret'],
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirect,
            'code' => $code,
        ]);
        $token = (string) ($short['access_token'] ?? '');
        if ($token === '') {
            throw new RuntimeException('Threads didn’t return an access token.');
        }
        $long = self::request('GET', 'https://graph.threads.net/access_token?' . http_build_query([
            'grant_type' => 'th_exchange_token',
            'client_secret' => $creds['client_secret'],
            'access_token' => $token,
        ]));
        $kept = (string) ($long['access_token'] ?? '');
        if ($kept === '') {
            $kept = $token;
        }
        return [
            'access_token' => $kept,
            'refresh_token' => null,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + max(3600, (int) ($long['expires_in'] ?? 5184000))),
            'scope' => self::withInbox('threads', self::withStats('threads', self::THREADS_SCOPES, ','), ','), // Threads doesn't echo the granted scopes.
        ];
    }

    /** The signed-in Threads profile: name and picture. Publishing is not available yet. */
    public static function threadsAccount(string $accessToken): array
    {
        try {
            $user = self::request('GET', 'https://graph.threads.net/v1.0/me?' . http_build_query([
                'fields' => 'id,username,name,threads_profile_picture_url',
            ]), null, $accessToken);
        } catch (Throwable $e) {
            error_log(sprintf('[%s] threads user lookup failed: %s', gmdate('c'), $e->getMessage()));
            return [];
        }
        $id = (string) ($user['id'] ?? '');
        if ($id === '' || strlen($id) > 191 || !preg_match('/^[0-9]+$/', $id)) {
            return [];
        }
        $name = trim((string) ($user['name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($user['username'] ?? ''));
        }
        if ($name === '') {
            return [];
        }
        return [[
            'id' => $id,
            'name' => mb_substr($name, 0, 190),
            'avatar' => self::safeAvatar((string) ($user['threads_profile_picture_url'] ?? '')),
            'kind' => 'Profile',
        ]];
    }

    /** Exchange an Instagram code for a long-lived token. */
    private static function instagramToken(string $code, string $redirect, array $creds): array
    {
        $short = self::request('POST', 'https://api.instagram.com/oauth/access_token', [
            'client_id' => $creds['client_id'],
            'client_secret' => $creds['client_secret'],
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirect,
            'code' => $code,
        ]);
        $row = isset($short['data'][0]) && is_array($short['data'][0]) ? $short['data'][0] : $short;
        $token = (string) ($row['access_token'] ?? '');
        if ($token === '') {
            throw new RuntimeException('Instagram didn’t return an access token.');
        }
        $perms = $row['permissions'] ?? '';
        $scope = trim(is_array($perms) ? implode(',', $perms) : (string) $perms);
        if ($scope === '') {
            $scope = self::INSTAGRAM_SCOPES;
        }
        $long = self::request('GET', 'https://graph.instagram.com/access_token?' . http_build_query([
            'grant_type' => 'ig_exchange_token',
            'client_secret' => $creds['client_secret'],
            'access_token' => $token,
        ]));
        $kept = (string) ($long['access_token'] ?? '');
        if ($kept === '') {
            $kept = $token;
        }
        return [
            'access_token' => $kept,
            'refresh_token' => null,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + max(3600, (int) ($long['expires_in'] ?? 5184000))),
            'scope' => $scope,
        ];
    }

    /** The signed-in Instagram professional account: name and picture. */
    public static function instagramAccount(string $accessToken): array
    {
        try {
            $user = self::request('GET', 'https://graph.instagram.com/v23.0/me?' . http_build_query([
                'fields' => 'user_id,username,name,profile_picture_url,account_type',
            ]), null, $accessToken);
        } catch (Throwable $e) {
            error_log(sprintf('[%s] instagram user lookup failed: %s', gmdate('c'), $e->getMessage()));
            return [];
        }
        $id = (string) ($user['user_id'] ?? ($user['id'] ?? ''));
        if ($id === '' || strlen($id) > 191 || !preg_match('/^[0-9]+$/', $id)) {
            return [];
        }
        $type = strtoupper((string) ($user['account_type'] ?? ''));
        if ($type === 'PERSONAL') {
            return [];
        }
        $name = trim((string) ($user['name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($user['username'] ?? ''));
        }
        if ($name === '') {
            return [];
        }
        $kind = in_array($type, ['MEDIA_CREATOR', 'CREATOR'], true) ? 'Creator' : 'Business';
        return [[
            'id' => $id,
            'name' => mb_substr($name, 0, 190),
            'avatar' => self::safeAvatar((string) ($user['profile_picture_url'] ?? '')),
            'kind' => $kind,
        ]];
    }

    /**
     * Publish one photo to an Instagram professional account.
     *
     * @return array{id:string, url:string}
     */
    /** @param string[] $moreUrls extra photos: with any, the post goes out as a carousel (up to 10 photos) */
    public static function instagramPublish(string $token, string $igId, string $imageUrl, string $caption, array $moreUrls = []): array
    {
        if (!preg_match('/^[0-9]+$/', $igId)) {
            throw new PublishError('This Instagram account can’t be published to. Reconnect it and try again.');
        }
        if ($moreUrls) {
            $children = [];
            foreach (array_slice(array_merge([$imageUrl], $moreUrls), 0, 10) as $url) {
                $child = self::request('POST', 'https://graph.instagram.com/v23.0/' . $igId . '/media', ['image_url' => $url, 'is_carousel_item' => 'true'], $token);
                $childId = (string) ($child['id'] ?? '');
                if (!preg_match('/^[0-9]+$/', $childId)) {
                    throw new PublishError('Instagram didn’t accept one of the carousel photos.');
                }
                $children[] = $childId;
            }
            $created = self::request('POST', 'https://graph.instagram.com/v23.0/' . $igId . '/media', [
                'media_type' => 'CAROUSEL',
                'children' => implode(',', $children),
                'caption' => $caption,
            ], $token);
        } else {
            $created = self::request('POST', 'https://graph.instagram.com/v23.0/' . $igId . '/media', [
                'image_url' => $imageUrl,
                'caption' => $caption,
            ], $token);
        }
        $creation = (string) ($created['id'] ?? '');
        if ($creation === '' || !preg_match('/^[0-9]+$/', $creation)) {
            throw new PublishError('Instagram didn’t accept the photo.');
        }
        $status = 'IN_PROGRESS';
        for ($i = 0; $i < 8; $i++) {
            $check = self::request('GET', 'https://graph.instagram.com/v23.0/' . $creation . '?' . http_build_query([
                'fields' => 'status_code',
            ]), null, $token);
            $status = (string) ($check['status_code'] ?? '');
            if ($status === 'FINISHED' || $status === 'ERROR' || $status === 'EXPIRED') {
                break;
            }
            sleep(2);
        }
        if ($status === 'ERROR' || $status === 'EXPIRED') {
            throw new PublishError('Instagram couldn’t use that photo. Attach a JPG or PNG under 8 MB and retry.');
        }
        if ($status !== 'FINISHED') {
            throw new ChannelApiException('Instagram is still processing the photo.', 0);
        }
        $published = self::request('POST', 'https://graph.instagram.com/v23.0/' . $igId . '/media_publish', [
            'creation_id' => $creation,
        ], $token);
        $mediaId = (string) ($published['id'] ?? '');
        if ($mediaId === '' || !preg_match('/^[0-9]+$/', $mediaId)) {
            throw new PublishError('Instagram didn’t publish the photo.');
        }
        $permalink = '';
        try {
            $info = self::request('GET', 'https://graph.instagram.com/v23.0/' . $mediaId . '?' . http_build_query([
                'fields' => 'permalink',
            ]), null, $token);
            $permalink = (string) ($info['permalink'] ?? '');
        } catch (Throwable) {
            $permalink = '';
        }
        if ($permalink !== '' && !str_starts_with($permalink, 'https://www.instagram.com/')) {
            $permalink = '';
        }
        return ['id' => $mediaId, 'url' => $permalink];
    }

    /** Exchange a Facebook code for a long-lived user token. Page tokens are stored separately. */
    private static function facebookToken(string $code, string $redirect, array $creds): array
    {
        $short = self::request('POST', 'https://graph.facebook.com/v23.0/oauth/access_token', [
            'client_id' => $creds['client_id'],
            'client_secret' => $creds['client_secret'],
            'redirect_uri' => $redirect,
            'code' => $code,
        ]);
        $token = (string) ($short['access_token'] ?? '');
        if ($token === '') {
            throw new RuntimeException('Facebook didn’t return an access token.');
        }
        $long = self::request('POST', 'https://graph.facebook.com/v23.0/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $creds['client_id'],
            'client_secret' => $creds['client_secret'],
            'fb_exchange_token' => $token,
        ]);
        $kept = (string) ($long['access_token'] ?? '');
        if ($kept === '') {
            $kept = $token;
        }
        return [
            'access_token' => $kept,
            'refresh_token' => null,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 86400 * 365 * 5),
            'scope' => self::FACEBOOK_SCOPES,
        ];
    }

    /**
     * Pages this Facebook account manages. Each Page keeps its own token.
     * Groups are not offered: Meta removed the Groups publishing API in April 2024.
     */
    public static function facebookPages(string $accessToken): array
    {
        return self::facebookPageList($accessToken);
    }

    /** @return list<array{id: string, name: string, avatar: ?string, kind: string, token: string}> */
    private static function facebookPageList(string $accessToken): array
    {
        $out = [];
        foreach (self::facebookEdge($accessToken, 'me/accounts', 'id,name,access_token,picture') as $page) {
            $id = (string) ($page['id'] ?? '');
            $name = trim((string) ($page['name'] ?? ''));
            $pageToken = (string) ($page['access_token'] ?? '');
            if ($id === '' || strlen($id) > 191 || !preg_match('/^[0-9]+$/', $id) || $name === '' || $pageToken === '') {
                continue;
            }
            $out[] = [
                'id' => $id,
                'name' => mb_substr($name, 0, 190),
                'avatar' => self::safeAvatar((string) ($page['picture']['data']['url'] ?? '')),
                'kind' => 'Page',
                'token' => $pageToken,
            ];
        }
        return $out;
    }

    /** @return list<array<string, mixed>> */
    private static function facebookEdge(string $accessToken, string $edge, string $fields): array
    {
        $url = 'https://graph.facebook.com/v23.0/' . $edge . '?' . http_build_query([
            'fields' => $fields,
            'limit' => 100,
        ]);
        $rows = [];
        try {
            for ($page = 0; $page < 5 && $url !== ''; $page++) {
                $data = self::request('GET', $url, null, $accessToken);
                foreach (is_array($data['data'] ?? null) ? $data['data'] : [] as $row) {
                    if (is_array($row)) {
                        $rows[] = $row;
                    }
                }
                $next = (string) ($data['paging']['next'] ?? '');
                $host = strtolower((string) (parse_url($next, PHP_URL_HOST) ?? ''));
                $url = $next !== '' && ($host === 'graph.facebook.com' || str_ends_with($host, '.facebook.com')) ? $next : '';
            }
        } catch (Throwable $e) {
            error_log(sprintf('[%s] facebook %s lookup failed: %s', gmdate('c'), $edge, $e->getMessage()));
        }
        return $rows;
    }

    private static function request(string $method, string $url, ?array $form = null, ?string $bearer = null, array $headers = []): array
    {
        if ($bearer !== null) {
            $headers[] = 'Authorization: Bearer ' . $bearer;
        }
        $ch = self::curl($url, $headers, 12);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form ?? []));
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }
        return self::finish($ch, $url);
    }

    private static function requestJson(string $method, string $url, array $payload, string $bearer): array
    {
        $restli = '';
        $ch = self::curl($url, ['Authorization: Bearer ' . $bearer, 'Content-Type: application/json', 'X-Restli-Protocol-Version: 2.0.0'], 20);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($ch, string $line) use (&$restli): int {
            if (stripos($line, 'x-restli-id:') === 0) {
                $restli = trim(substr($line, 12));
            }
            return strlen($line);
        });
        $data = self::finish($ch, $url);
        if ($restli !== '' && empty($data['id'])) {
            $data['id'] = $restli;
        }
        return $data;
    }

    /** @param int $timeout seconds; 0 waits as long as the transfer takes (large uploads) */
    private static function curl(string $url, array $headers, int $timeout): CurlHandle
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $headers),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | (config('app.is_production') ? 0 : CURLPROTO_HTTP),
        ]);
        return $ch;
    }

    private static function finish(CurlHandle $ch, string $url): array
    {
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        if ($body === false) {
            throw new ChannelApiException('Request failed: ' . $error, 0);
        }
        $data = json_decode((string) $body, true);
        if ($status < 200 || $status >= 300) {
            $reason = is_array($data) ? (string) ($data['error_description'] ?? ($data['error']['message'] ?? (is_string($data['error'] ?? null) ? $data['error'] : ($data['message'] ?? '')))) : '';
            throw new ChannelApiException(sprintf('HTTP %d from %s %s', $status, parse_url($url, PHP_URL_HOST), mb_substr(strip_tags($reason), 0, 200)), $status);
        }
        return is_array($data) ? $data : [];
    }

    /** Suggested weekly posting times for a goal: evenings first, a midday slot once every day is used. */
    public static function schedule(int $goal): array
    {
        $goal = max(1, min(self::MAX_GOAL, $goal));
        $order = [5, 3, 1, 2, 4, 6, 7];
        $patterns = [1 => [5], 2 => [2, 5], 3 => [1, 3, 5], 4 => [1, 2, 4, 5], 5 => [1, 2, 3, 4, 5], 6 => [1, 2, 3, 4, 5, 6], 7 => [1, 2, 3, 4, 5, 6, 7]];
        $times = [];
        foreach ($patterns[min(7, $goal)] as $day) {
            $times[] = ['day' => $day, 'time' => '18:00'];
        }
        for ($i = 0; $i < $goal - 7; $i++) {
            $times[] = ['day' => $order[$i], 'time' => '12:00'];
        }
        usort($times, static fn (array $a, array $b): int => [$a['day'], $a['time']] <=> [$b['day'], $b['time']]);
        return $times;
    }

    public static function timeLabel(array $slot): string
    {
        $at = DateTimeImmutable::createFromFormat('H:i', $slot['time']);
        return self::DAYS[$slot['day']] . ' at ' . ($at ? $at->format('g:i A') : $slot['time']);
    }

    /**
     * Plan for the signed-in account.
     * A live Stripe subscription wins and allows the channels paid for. Otherwise a plan an admin
     * set on the waitlist row with the same email (a complimentary plan) applies. Everyone else is on Free.
     *
     * @return array{slug: string, name: string, limit: int, paid: bool, source: string}
     */
    public static function allowance(?int $userId = null): array
    {
        static $cache = [];
        $userId ??= (int) (Auth::user()['id'] ?? 0);
        if (isset($cache[$userId])) {
            return $cache[$userId];
        }
        // A client workspace uses its owner's plan.
        $parent = $userId > 0 ? self::parentOf($userId) : null;
        if ($parent !== null) {
            return $cache[$userId] = self::allowance($parent);
        }
        $cfg = data('pricing');
        $slug = 'free';
        $limit = (int) $cfg['free_channels'];
        $source = 'free';
        $sub = $userId > 0 ? Billing::current($userId) : null;
        if ($sub !== null && isset($cfg['plans'][$sub['plan']])) {
            $slug = (string) $sub['plan'];
            $limit = (int) $sub['channels'];
            $source = 'stripe';
        } elseif ($userId > 0) {
            $stmt = Database::connection()->prepare(
                'SELECT w.plan FROM users u
                 INNER JOIN waitlist_signups w ON LOWER(w.email) = LOWER(u.email)
                 WHERE u.id = :id AND w.plan IS NOT NULL AND w.plan <> \'\'
                 ORDER BY w.updated_at DESC, w.id DESC
                 LIMIT 1'
            );
            $stmt->execute(['id' => $userId]);
            $plan = (string) $stmt->fetchColumn();
            if (isset($cfg['plans'][$plan]) && $plan !== 'free') {
                $slug = $plan;
                $limit = (int) $cfg['max_channels'];
                $source = 'admin';
            }
        }
        return $cache[$userId] = [
            'slug' => $slug,
            'name' => (string) $cfg['plans'][$slug]['name'],
            'limit' => $limit,
            'paid' => $slug !== 'free',
            'source' => $source,
        ];
    }

    /** Owner account of a client workspace, or null for a normal account. */
    public static function parentOf(int $userId): ?int
    {
        static $cache = [];
        if (!array_key_exists($userId, $cache)) {
            $stmt = Database::connection()->prepare('SELECT parent_id FROM users WHERE id = :id');
            $stmt->execute(['id' => $userId]);
            $parent = $stmt->fetchColumn();
            $cache[$userId] = $parent ? (int) $parent : null;
        }
        return $cache[$userId];
    }

    /** Channels billed to this account: its own plus every client workspace's (or the owner's family for a client workspace). */
    public static function familyCount(int $userId): int
    {
        $root = self::parentOf($userId) ?? $userId;
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM channels c JOIN users u ON u.id = c.user_id WHERE u.id = :root OR u.parent_id = :root2');
        $stmt->execute(['root' => $root, 'root2' => $root]);
        return (int) $stmt->fetchColumn();
    }

    /** Ideas allowed for the user's plan; null when only the storage cap applies. */
    public static function ideaCap(int $uid): ?int
    {
        return self::allowance($uid)['paid'] ? null : (int) data('pricing')['free_ideas'];
    }

    /** Scheduled posts allowed per channel; null means unlimited. */
    public static function scheduledCap(int $uid): ?int
    {
        return self::allowance($uid)['paid'] ? null : (int) data('pricing')['free_scheduled'];
    }

    /** Posts waiting to go out on one channel, optionally leaving one post out (when it is being edited). */
    public static function scheduledCount(int $uid, int $channelId, int $exceptPostId = 0): int
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM posts WHERE user_id = :uid AND channel_id = :cid AND status IN ('planned', 'publishing') AND id <> :except");
        $stmt->execute(['uid' => $uid, 'cid' => $channelId, 'except' => $exceptPostId]);
        return (int) $stmt->fetchColumn();
    }

    /** True when the granted YouTube scopes allow videos.insert. */
    public static function youtubeCanPublish(string $scopes): bool
    {
        foreach (preg_split('/\s+/', trim($scopes)) ?: [] as $scope) {
            if ($scope === self::UPLOAD_SCOPE
                || $scope === 'https://www.googleapis.com/auth/youtube.force-ssl'
                || $scope === 'https://www.googleapis.com/auth/youtube') {
                return true;
            }
        }
        return false;
    }

    /** Granted scopes from Google when the token response left the upload scope out. */
    private static function youtubeScopeFromToken(string $accessToken): string
    {
        try {
            $info = self::request('GET', 'https://www.googleapis.com/oauth2/v3/tokeninfo?access_token=' . rawurlencode($accessToken));
        } catch (Throwable) {
            return '';
        }
        return is_string($info['scope'] ?? null) ? trim($info['scope']) : '';
    }

    public static function freeLimit(): int
    {
        return self::allowance()['limit'];
    }
}

final class ChannelApiException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status)
    {
        parent::__construct($message);
    }

    public function transient(): bool
    {
        return $this->status === 0 || $this->status === 429 || $this->status >= 500;
    }
}

final class ChannelAuthException extends RuntimeException
{
}
