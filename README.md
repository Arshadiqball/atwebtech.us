# atwebtech.us

Marketing website for **atwebtech**, a social media workspace in development. Plain PHP (no framework, no build step), MySQL through PDO, one stylesheet and one vanilla JavaScript file. Runs on standard shared PHP hosting.

## Requirements

- PHP 8.1 or newer with `pdo_mysql` (or `pdo_sqlite` for local testing) and `mbstring`
- MySQL 5.7+ / MariaDB 10.3+
- Apache with `mod_rewrite` (or any server that can route requests to `public/index.php`)

## Local setup

```bash
cp .env.example .env
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"   # paste into APP_KEY
# set APP_URL=http://localhost:8000 and your local DB_* values

mysql -u root -e "CREATE DATABASE atwebtec_us CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php bin/migrate.php

php -S localhost:8000 -t public public/index.php
```

For a quick test without MySQL, set `DB_DRIVER=sqlite` (the file is created at `DB_SQLITE_PATH`) and run `php bin/migrate.php`.

## Project layout

```
public/            Document root: index.php front controller, assets, favicons, .htaccess
app/               Bootstrap, config, router table (routes.php), helpers, security, forms
app/data/          Site content: menus, features, solutions, articles, FAQ, legal drafts, demo data
app/icons/         Phosphor UI icons (MIT) and Simple Icons brand glyphs (CC0)
views/             layout.php, pages/, partials/, demos/ (interactive demo markup)
database/          SQL migrations for MySQL and SQLite
bin/migrate.php    CLI migration runner (tracks applied files in schema_migrations)
storage/           logs/ and sessions/ (must be writable, never web-accessible)
```

Content lives in `app/data/*.php`, so most copy changes don't touch templates. Routes are declared in `app/routes.php`.

## Deploying to shared hosting

1. Upload the project **outside** the public web root if possible, and point the domain's document root at `public/`.
   If the host forces the project root as document root, the root `.htaccess` rewrites requests into `public/` and blocks `storage/`, `database/`, `views/`, `bin/` and dotfiles. `/app` is the workspace, so that address is routed through `public/` rather than blocked.
2. Create `.env` on the server from `.env.example`:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://atwebtech.us`
   - a fresh `APP_KEY` (64 hex characters; required in production)
   - the production database credentials
3. Migrations run by themselves the first time the site or `bin/publish.php` starts, and again whenever a new file is added under `database/migrations/`. `php bin/migrate.php` still works over SSH and prints what it applied. Do not also import those files by hand.
4. Make `storage/logs` and `storage/sessions` writable by PHP.
5. Serve over HTTPS. In production the app sends HSTS, marks the session cookie `Secure`, and only then allows indexing (`robots.txt` and the robots meta tag block indexing in every other environment).

## Configuration (`.env`)

| Key | Purpose |
|---|---|
| `APP_ENV` | `local`, `staging` or `production`. Anything except production is `noindex`. |
| `APP_KEY` | Secret for signed form timestamps and IP hashing. |
| `DB_*` | Database connection. Credentials only ever come from the environment. |
| `MAIL_*` | SMTP account used for every message the site sends (waitlist, contact, new account, channel connect). Submissions are saved whether or not mail works. |
| `CONTACT_EMAIL`, `CONTACT_PHONE`, `CONTACT_ADDRESS` | Public details shown on `/contact`. A blank value hides that line. |
| `ADMIN_EMAILS` | Comma-separated account emails that can open `/admin` and read contact messages. |
| `INTEGRATIONS_AVAILABLE` | Comma-separated channel slugs to mark as Available, e.g. `instagram,linkedin`. Everything else shows Planned. |
| `RATE_LIMIT_MAX`, `RATE_LIMIT_WINDOW_MINUTES` | Saved form submissions allowed per connection per window (default 5 per 10 minutes). |

## Forms

`POST /waitlist` and `POST /contact` work with and without JavaScript:

- With JavaScript, the form is submitted with `fetch` and the response is shown inline.
- Without JavaScript, the server redirects back to the form with a one-time message.

Each submission must pass a session CSRF token, a honeypot field, a signed timestamp (rejects submissions under 2 seconds old and tampered values) and a database-backed rate limit. Input is validated on both client and server. All queries use prepared statements. A success message is only shown after the row is written. Repeat waitlist signups update the existing row instead of creating duplicates.

Contact messages are saved in `enquiries` and listed at `/admin`. Waitlist signups are saved in `waitlist_signups` and listed at `/admin/subscribers`, for the accounts named in `ADMIN_EMAILS`. Anyone else gets a not-found page. Log in with one of those accounts, then open `/admin`. On the production server, add the same `ADMIN_EMAILS` value to `.env`.

Data is stored in `waitlist_signups` and `enquiries`. Signups from `/pricing` also record the chosen `plan`, `billing` and `channels` (migration `002`); these stay empty when no plan was picked.

Campaign links should use `/join`. Example: `/join?utm_source=google&utm_medium=cpc&utm_campaign=launch`. Email can use `utm_source=email`. The first link in a browser session is kept, including `gclid`, `fbclid`, and `msclkid` when an ad network adds one. A successful signup goes to `/joined`, which is the page to use as the ad conversion. The same campaign labels are stored on a new account if that person then signs up. Repeat visits do not overwrite the first campaign.

## Accounts and onboarding

`/signup` creates an account with an email and password. After signing up, `/welcome` shows a welcome screen and four questions (role, current tools, number of accounts, channels in focus). Each question can be skipped, and someone who leaves partway through resumes at the next unanswered question. When it's finished, `/app` opens the workspace.

- **Data:** migration `003` adds `users` (email, password hash, display name, theme) and `user_onboarding` (answers, the "How did you hear about us?" survey, dismissed panels). Question options live in `app/data/onboarding.php`, and workspace sections in `app/data/workspace.php`.
- **Security:**
  - Passwords are hashed with Argon2id, or bcrypt where Argon2 isn't available. They need at least 8 characters, 1 uppercase character and 1 number or symbol.
  - The session ID is regenerated on login and logout.
  - Every account form requires the session CSRF token. Sign-up also uses the honeypot, signed timestamp and rate limit.
  - Login locks for 15 minutes after 10 failed attempts, per connection and per email address.
  - Two-factor authentication is optional. From Account in the workspace menu, a person confirms their password, scans a QR code with an authenticator app, and saves 8 one-time recovery codes. After that, sign-in asks for a 6-digit code (or a recovery code) before the session starts. The shared secret is encrypted at rest, recovery codes are stored only as hashes, and the plaintext codes are shown once.
  - After login, only `/app` and `/welcome` paths are accepted as a destination.
  - Account pages are `noindex` and disallowed in `robots.txt`.
- **Workspace:** Home has the activity summary, first steps, Up Next, Comments, Templates and the survey. There is a light/dark theme (saved per user) and a collapsible sidebar. The sidebar's "+ New" menu opens the post composer or a new idea. Start pages and team invites are marked "Soon".
- **Create** (`/app/create`):
  - The ideas board saves to the database. It has Unassigned plus your own groups (To Do, In Progress and Done are created on the first visit). Ideas can be dragged between columns, edited, tagged, filtered by tag, viewed as a gallery and turned into posts.
  - Templates has a Discover library of original prompts in `app/data/templates.php`, plus Personal templates you save yourself.
  - Feeds is marked "Coming soon".
- **Publish** (`/app/publish`):
  - The Create Post composer can target several channels at once (one post is saved per channel). It has tags, an image or video upload, emoji and hashtag shortcuts, a character counter using the lowest limit among the picked channels, and YouTube settings: title, category, visibility, license, notify subscribers, allow embedding, made for kids and AI-generated. Side panels hold Templates, the AI Assistant and a live Preview. "Create Another" keeps the dialog open after saving.
  - Posts for a connected YouTube channel are published by the worker (see "Publishing" below). Posts for networks that aren't connected are saved as plans and never sent, and the composer says so.
  - The queue lists suggested times (from each channel's schedule, or `app/data/workspace.php` when nothing is connected), failed posts with their error and a Retry button, and a week calendar. Sent lists published posts with a link to the video. Approvals is marked "Coming soon".
- **Channels** (`/app/channels`): see "Connecting YouTube" below. Each channel has its own page: posts sent this week against the goal, Queue / Drafts / Approvals / Sent, a dismissible "Welcome to your Queue" card, a custom schedule editor (gear icon) and a queue that keeps loading weeks as you scroll, up to two years ahead.
- **Community and Insights:** empty states, including per-channel pages in the sidebar. They show no made-up comments or numbers.
- **Data:** migration `004` adds `idea_groups`, `ideas`, `posts`, `post_templates` and the `users.timezone` column. The time zone is detected from the browser on the first visit and can be changed on Publish. Every query is scoped to the logged-in user, and each user has limits on how many ideas, posts, groups and templates they can store.
- **Not built yet:** password reset and email verification (both need working outbound email). The login page sends people who've forgotten their password to `/contact`.

## Connecting YouTube and LinkedIn

"Connect a New Channel" (in the sidebar, the "+ New" menu and `/app/channels`) lists every platform. YouTube and a personal LinkedIn Profile work once their keys are set; Company Pages and the other networks are marked "Soon".

**The flow:**
1. Choosing YouTube opens Google sign-in. Google shows its account chooser, then its consent screen.
2. Back in atwebtech, the "Confirm your Account" page lists the user's channels. They pick which ones to add.
3. Setup asks for a posting goal (1, 3 or 5 posts a week, or a custom number from 1 to 14) and shows the suggested times. Those times fill the queue on Publish and on the channel's own page.
4. The channel appears in the sidebar and counts towards the free plan's 3 channels. It can be disconnected from the "⋯" menu on its page. Disconnecting the last channel of that network revokes atwebtech's access.

**YouTube scopes:** `youtube.readonly` (channel name and picture) and `youtube.upload` (upload videos). If someone unticks the upload permission on Google's screen, the channel still connects but shows a "Reconnect to publish" banner, and scheduling to it is refused. Channels connected before publishing existed show the same banner. It doesn't reply to comments or collect analytics.

**LinkedIn scopes:** `openid`, `profile`, `email` (name and picture) and `w_member_social` (create posts on the personal Profile). Company Pages are not requested and are not available. If someone denies sharing, the Profile still connects but shows the reconnect banner, and scheduling is refused. atwebtech does not read messages, comments or analytics, and does not write a featured section on the Profile.

**Security:**
- Google sign-in uses the authorization code flow with PKCE (an extra one-time secret on each sign-in).
- A random `state` value ties each sign-in to the session and is checked on return. Unfinished connections expire after 10 minutes.
- Starting a connection needs the CSRF token and is rate limited.
- Access and refresh tokens are encrypted with libsodium (a key derived from `APP_KEY`) before they're stored in `channels` (migration `005`). They never reach the browser.
- Channel pictures are only shown from Google's and LinkedIn's image hosts, which are allowed in the CSP's `img-src`. The CSP's `form-action` also allows `https://accounts.google.com` and `https://www.linkedin.com`, so the connect form can hand off to those sites.

**Setup (one time):**
1. In [Google Cloud Console](https://console.cloud.google.com/), create a project, then enable **YouTube Data API v3** under *APIs & Services → Library*.
2. Under *OAuth consent screen*, choose **External**. Add the app name, support email, privacy and terms URLs, and the `youtube.readonly` and `youtube.upload` scopes. While the app is in **Testing**, only the Google accounts you add as test users can connect. Moving to production needs Google's verification.
3. Under *Credentials → Create credentials → OAuth client ID*, choose **Web application**. Add this authorised redirect URI exactly, using your `APP_URL`:
   `https://atwebtech.us/app/channels/callback/youtube` (locally: `http://localhost:8000/app/channels/callback/youtube`)
4. Put the client ID and secret in `.env` as `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`. Never commit them. Changing `APP_KEY` later makes stored tokens unreadable, so users would need to reconnect.

**LinkedIn setup (one time):**
1. In the [LinkedIn Developer Portal](https://www.linkedin.com/developers/), create an app and add **Sign In with LinkedIn using OpenID Connect** and **Share on LinkedIn**.
2. Add this authorised redirect URL exactly, using your `APP_URL`:
   `https://atwebtech.us/app/channels/callback/linkedin` (locally: `http://localhost:8000/app/channels/callback/linkedin`)
3. Put the client ID and secret in `.env` as `LINKEDIN_CLIENT_ID` and `LINKEDIN_CLIENT_SECRET`. Never commit them.

`GOOGLE_OAUTH_TEST_BASE` and `LINKEDIN_OAUTH_TEST_BASE` point token and API calls at a local fake server for automated tests. They're ignored when `APP_ENV=production`.

## Channel Settings

Each connected channel has `/app/channels/{id}/settings` with two tabs.

- **Posting Schedule (working):** workspace time zone, posting-goal stepper, weekly slot calendar, generate suggested slots, add a slot, and save. The same goal and `schedule` JSON used after connect.
- **General (Coming soon):** link shortening, campaign tracking, bulk CSV upload, LinkedIn profile extras, and queue actions (pause, shuffle, clean, delete all drafts, empty queue). Controls are disabled and labelled. They do not pretend to work.

## Community and Insights

- **Community** (`/app/community`; `/app/channels/{id}/community` redirects there filtered to that channel) is a comment inbox. See *Community inbox* below.
- **Insights** (`/app/insights` and `/app/channels/{id}/insights`) shows posts atwebtech sent in the selected date range, network stats (see *Insights* below) and Best Times to Post.
- **First comment:** the composer can save a first comment on a LinkedIn post. After the post publishes, `bin/publish.php` tries to post that comment. If LinkedIn refuses, the post is still `sent` and Sent shows why the comment failed.

## Publishing

`bin/publish.php` sends due posts to YouTube, LinkedIn Profiles, Instagram, Facebook Pages, Threads and Pinterest (`Channels::PUBLISHES`). TikTok can be connected, and its posts stay as plans until publishing is built (it needs the `video.publish` scope and TikTok's app audit). Run it every minute from cron:

```
* * * * * /usr/bin/php /path/to/atwebtech/bin/publish.php >> /path/to/atwebtech/storage/logs/publish.log 2>&1
```

- **What a run does:**
  - Takes a lock, so overlapping runs never send twice.
  - Claims each due post (`planned` → `publishing`) and refreshes the Google or LinkedIn token if it's close to expiring.
  - **YouTube:** uploads the video with YouTube's resumable upload, along with the title, description, category, visibility, license, embedding, made-for-kids, AI-generated and notify-subscribers settings.
  - **LinkedIn:** creates a public Profile post (`ugcPosts`) with the caption, an optional image (`assets` + binary upload), and an optional first comment (`socialActions`). Videos and Company Pages are not sent.
  - Stores the video ID and link and marks the post `sent`. Network errors, HTTP 429 and 5xx are retried up to 3 times, 10 and then 20 minutes later. Anything else marks the post `failed` with a readable reason.
  - Posts stuck in `publishing` for 90 minutes go back to the queue.
  - Uploads that were never finished are deleted after a day, and files no post uses after a week.
- **Google limits to know about:**
  - Until Google audits the app, YouTube locks videos uploaded through an unverified API project to **private**, whatever visibility was chosen. The composer says so. Apply for the audit in Google Cloud once the app is verified.
  - Each upload costs 1,600 units of the default 10,000-unit daily YouTube quota, so a new project manages about 6 uploads a day. Quota errors show as "YouTube refused the upload…" on the post. Ask Google for more quota before launch.
  - YouTube decides on its own whether a video is a Short: vertical, and up to 3 minutes.
- **Uploads:**
  - Files are sent in 4 MB chunks, so the default `post_max_size` of 8 MB is enough, even for 200 MB videos.
  - Allowed: JPG, PNG, WebP and GIF images up to 10 MB; MP4, MOV and WebM videos up to 200 MB; 2 GB per user.
  - The real file type is checked with `finfo` once the upload finishes, and anything that doesn't match is deleted.
  - Files live in `storage/media/{user}/` with random names, outside `public/`. They're only served to their owner through `/app/media/{id}`, which supports range requests so videos can be scrubbed.
  - Leave room on the disk for queued videos.
- **Data:** migration `006` adds `media`, the publishing columns on `posts` (`channel_id`, `media_id`, `title`, `meta`, `tags`, `sent_at`, `external_id`, `external_url`, `error`, `attempts`) and `channels.queue_intro_closed_at`. It only adds tables and columns; nothing existing is changed.

## Facebook, Threads and Pinterest publishing

Code: `app/Posting.php`, called from `app/Publisher.php`.

- **Facebook Pages:** text (`/{page}/feed`), one photo (`/{page}/photos`) or one video (uploaded to `/{page}/videos`), using the Page's own token and `pages_manage_posts`. **Facebook Groups are not supported**: Meta removed the Groups publishing API in April 2024. Groups are no longer offered when connecting, and any Group connected earlier is marked plan-only.
- **Threads:** text or one photo (container, wait until `FINISHED`, then `threads_publish`), up to 500 characters.
- **Pinterest:** a photo Pin on the account's first board, needing `pins:write` (OAuth connections, not the sandbox token).
- Photos are handed to Meta and Pinterest as signed links that expire after two hours (`/media/ig/...`), like Instagram.
- Meta (Instagram, Facebook, Threads), Pinterest and TikTok only let the public connect after each app passes the platform's review. Until then only the app's admins and testers can connect.
- `NETWORK_TEST_BASE` points these calls at a local fake server for tests. It is ignored in production.

## Trending (composer)

The composer's Templates panel has a **Trending** view, filtered by the same Network and Interest dropdowns plus a source row. The data is real and refreshed weekly by `bin/trends.php`. In production the GitHub Actions workflow `.github/workflows/trends.yml` runs it over SSH every Monday at 14:00 UTC (and on demand from the Actions tab), logging to `storage/logs/trends.log`. On other hosts, use cron:

```
0 14 * * 1 /usr/bin/php /path/to/atwebtech/bin/trends.php >> /path/to/atwebtech/storage/logs/trends.log 2>&1
```

- **Sources:** YouTube most popular videos in the US by category, Hacker News top stories of the week by topic, Reddit top posts of the week in topic communities (public RSS), and Google Trends searches in the US. Interests map to categories, searches and communities in `Trends::MAP`.
- **YouTube** uses `YOUTUBE_API_KEY` when set, otherwise the token of a connected YouTube channel.
- Facebook, Instagram, TikTok, Threads and LinkedIn don't offer trending data through their APIs, so for those networks the panel says so and shows the cross-web trends.
- A source that fails (Reddit rate-limits servers at times) keeps last week's items. Data lives in `trending_items` (migration `011`).

## Link in Bio

`/app/link-in-bio` (workspace sidebar). One page per account at `/l/{handle}`, with up to 20 links, a brand color, a publish switch, page views and clicks per link. Links go through `/l/{handle}/{id}` so clicks are counted; only `http`/`https` addresses are accepted. Code: `app/Bio.php`, `views/workspace/bio.php`, `views/bio/page.php`. Data: migration `012`.

## Approvals and failed posts

- **Send for approval** in the composer saves posts with status `review`. They are never published until approved. Publish → **Approvals** (and each channel's Approvals tab) lists them with Approve, Approve all, Request changes (moves the post to Drafts with the note) and Edit.
- **Review link:** Approvals → Create review link makes a private `/review/{token}` page where a client can approve or request changes without an account. The token is shown once, stored only as a hash, expires after 30 days, and can be turned off.
- **Failed** tab: posts that failed to publish leave the Queue and its count, with the reason, Retry, Retry all, Edit and Delete.
- Code: `app/Approvals.php`, `views/workspace/approvals.php`, `views/workspace/failed.php`, `views/review/page.php`. Data: migration `013`.

## Admin CRM

`/admin` (accounts in `ADMIN_EMAILS`, or the admin login) opens the CRM:

- **Dashboard:** new leads, sign-ups, activated (connected a channel), active users (last 7 days), paying customers and MRR, with the change against the previous period; a Lead → Signed up → Activated → Customer funnel; daily chart; and a **sources** table. Meta ads are recognised from Facebook click IDs (`fbclid`) and paid UTM tags, so tag ads like `?utm_source=facebook&utm_medium=paid&utm_campaign=launch`.
- **Contacts:** every email from the waitlist, the contact form and accounts, merged into one contact. The stage (Lead, Signed up, Activated, Active, Customer, Churned) is worked out automatically; the sales status (New, Contacted, Qualified, Won, Lost) is set by you. Filter, search, and export CSV (for example as a Meta custom audience).
- **Contact page:** timeline of everything the person did, notes (note, call, email, meeting), tags, status, and follow-ups with a due date. **Follow-ups** lists what's overdue, due today and upcoming; the admin bar shows a badge when something is due.
- Messages moved to `/admin/messages`. Code: `app/Crm.php`, `views/pages/admin-crm*.php`. Data: migration `014`.

## Meta ads tracking (Pixel and Conversions API)

Turn it on by setting `META_PIXEL_ID` and `META_CAPI_TOKEN` in the server `.env` (Events Manager → your Pixel → Settings → Conversions API → Generate access token). With `META_PIXEL_ID` empty, nothing loads and nothing is sent. It only runs on the live site.

- **Events:** `PageView` (marketing pages), `Lead` (waitlist, contact form), `CompleteRegistration` (new account), `InitiateCheckout` (going to Stripe, with the price), `Purchase` (paid plan confirmed, with the amount charged).
- Each conversion goes to Meta twice, from the browser Pixel and from the server (Conversions API), with the same `event_id`, so Meta deduplicates it and still counts it when the Pixel is blocked.
- The server sends hashed email, hashed account ID, IP address, user agent, and `_fbp`/`_fbc` (or one built from the `fbclid` the visitor arrived with). Message and post content are never sent.
- Visitors whose browser sends Global Privacy Control get no Pixel and no server events. The privacy policy describes all of this.
- To check it, set `META_TEST_EVENT_CODE` from Events Manager → Test events, use the site, and watch events arrive; then clear the code. `META_TEST_BASE` points the server calls at a local fake for automated tests and is ignored in production.
- Code: `app/Meta.php`, `public/assets/js/meta-pixel.js`.

## Workspace tools (hashtags, feeds, reports, queue)

- **Hashtag groups** (Create → Hashtags): save groups and insert them from the composer's **#** button. Free: 3 groups; paid: unlimited. Input is cleaned to `#tag` form, max 30 per group.
- **Feeds** (Create → Feeds): follow a blog or news site by its address; the RSS/Atom feed is found automatically. New articles become "Create post" / "Save idea" cards. Free: 3 feeds; paid: 25. Fetching only reaches public hosts (private and local addresses are refused, DNS is pinned per request), with a 2 MB and 15 s limit. Refresh hourly from cron:
  `15 * * * * /usr/bin/php /path/to/atwebtech/bin/feeds.php >> /path/to/atwebtech/storage/logs/feeds.log 2>&1`
- **Link tracking (UTM)** (Account → Link tracking, Essentials/Team): when a post publishes, links get `utm_source` (network), `utm_medium=social`, `utm_campaign`, `utm_content=post-{id}`; links that already have UTM tags are left alone. Stored in `users.utm_tracking_enabled` / `utm_tracking_campaign` (the existing `users.utm_*` columns record how the person signed up).
- **Reports** (Insights → Export, Essentials/Team): CSV of published posts, and a printable report (save as PDF from the browser). Spreadsheet formulas in exported text are neutralised.
- **Campaigns** (Insights): each post tag is a campaign, with published, scheduled, failed and draft counts.
- **Queue actions** (Channel settings → General): pause/resume a channel's queue (the publisher skips paused channels), shuffle scheduled posts, remove failed posts, delete all drafts, empty the queue.
- **Bulk upload** (Channel settings → General): CSV with `date,time,text[,title,tags]`, up to 200 rows, in the user's time zone; text networks only (LinkedIn, Facebook, Threads, TikTok). Nothing is scheduled if any row is invalid. Template: `/assets/files/bulk-upload-template.csv`.
- Code: `app/Toolkit.php` (`Hashtags`, `Feeds`, `Utm`, `Reports`, `QueueTools`). Data: migration `015`.

## Insights (network stats)

`app/Metrics.php` reads followers and per-post stats from each network and stores them in `post_metrics` and `channel_followers` (migration `016`). It runs inside `bin/publish.php` after publishing, in batches of up to 10 channels a minute, refreshing each channel every 3 hours and posts sent in the last 90 days. Insights, channel Insights and the CSV export show the totals; cards say which networks report each metric, and channels that need a reconnect are listed with a Reconnect button.

| Network | Stats | Permission |
|---|---|---|
| Instagram | followers, likes, comments; views, reach, shares, saves, Reels watch time | `instagram_business_manage_insights` (requested by default) |
| Facebook Pages | followers, reactions, comments, shares, views, reach, video stats | add `pages_read_engagement` and `read_insights` to the Facebook Login for Business configuration |
| Threads | followers, views, likes, replies, reposts and quotes | `threads_manage_insights` (requested by default) |
| YouTube | subscribers, views, likes, comments; watch time and shares with YouTube Analytics | `yt-analytics.readonly`, opt in with `STATS_PERMISSIONS=instagram,threads,youtube` |
| Pinterest | followers, impressions, saves, reactions, comments | `pins:read`, `user_accounts:read` (already granted) |
| LinkedIn profiles, TikTok | none: no stats API for apps | |

Existing channels pick up new permissions when they are reconnected.

**Best Times to Post** (Insights and channel Insights): `Metrics::bestTimes()` scores each post sent in the last 90 days by reactions + comments + shares + saves, divided by its channel's average, then averages by weekday and hour in the user's time zone. It shows the top hours (at least 2 posts each, above the usual) and a day × 4-hour heatmap once 6 posts have stats. On a channel's Insights, "Use these times for the posting schedule" posts the top hours to `/app/channels/{id}/schedule`, replacing that channel's posting times.

## Community inbox

`app/Community.php` reads comments into `comments` (migration `019`) from `bin/publish.php`, up to 8 channels a minute, each channel every 30 minutes; the Refresh button reads now (at most every 3 minutes per channel). New comments start as Unanswered; the account's own comments start as Done. People can reply (the comment becomes Answered), get an AI-suggested reply to edit (uses the AI Assistant allowance), mark done, or reopen. The sidebar shows the Unanswered count.

| Network | Reads | Reply needs |
|---|---|---|
| YouTube | all comment threads on the channel (falls back to videos atwebtech posted) with the existing `youtube.readonly` scope | `youtube.force-ssl`: `COMMUNITY_PERMISSIONS=youtube` once Google approves it |
| Facebook Pages | top-level comments on the Page's 15 latest posts and posts atwebtech sent | `pages_read_engagement` (+ `pages_read_user_content` for names) and `pages_manage_engagement` in the Facebook Login for Business configuration |
| Instagram | comments on the 15 latest posts | `instagram_business_manage_comments`: `COMMUNITY_PERMISSIONS=instagram` after Meta approval |
| Threads | replies to the 15 latest threads | `threads_read_replies`, `threads_manage_replies`: `COMMUNITY_PERMISSIONS=threads` after Meta approval |
| LinkedIn, Pinterest, TikTok | not available to apps | |

Without permission a channel shows "Reconnect … and allow access to comments" with a Reconnect button, and comments that can't be answered from atwebtech link to the network. Mentions are not read.

## Competitors

Workspace → **Competitors** (`/app/competitors`, `app/Competitors.php`, migration `017`) follows public accounts and compares followers, growth, posts per week, average likes, comments and views, engagement rate and top posts over 7, 30 or 90 days. Free plans follow 3 accounts, paid plans 25. `bin/publish.php` refreshes each competitor every 12 hours; there is also an Update button.

Paste any profile or page link; the network is detected from it (or chosen in the dropdown).

| Network | How it reads other accounts |
|---|---|
| YouTube | YouTube Data API through `YOUTUBE_API_KEY` or any connected YouTube channel |
| Bluesky | Public Bluesky API, no setup |
| Mastodon | Public API of the account's server, no setup |
| Instagram | Business Discovery through a connected Facebook Page linked to an Instagram professional account (needs `instagram_basic` and `pages_read_engagement` in the Facebook Login configuration); works for other professional accounts |
| Facebook Pages | A connected Page's token; needs Meta to approve **Page Public Content Access** for the app |
| Threads | Profile Discovery API through the user's Threads connection; needs Meta to approve `threads_profile_discovery`, then `STATS_PERMISSIONS=instagram,threads,threads-discovery` and a reconnect |
| TikTok, LinkedIn, Pinterest, X | Listed but disabled: no official API for other accounts' stats (X also charges per read) |

## X (removed)

X was removed in November 2026: its API charges for every post and every read, with no free tier. Migration `018` moved waiting X posts to Drafts with a note and removed X connections. `X_CLIENT_ID` and `X_CLIENT_SECRET` are no longer used.

## Evergreen recycling

Mark a sent post **Recycle** (Publish → Sent). `app/Evergreen.php` runs inside `bin/publish.php`: once an hour per channel it fills free posting slots in the next 3 days with copies of that channel's evergreen posts, oldest first, when the channel's gap has passed (Channel settings → Evergreen Recycling: off, 2 weeks, monthly (default), 2 or 3 months). A slot is free when nothing is planned within 45 minutes of it. Copies are normal planned posts (`recycled_from` points to the original) and count toward Free plan scheduling caps. Migration `020`.

## Branded reports

Account → Branded reports (Essentials and Team): brand name, color and logo (PNG/JPG/WebP under 512 KB, stored in `storage/branding/`) on the printable Insights report, which now includes follower, view, reaction, comment and engagement totals, top posts and best times. Each account gets a private client link `/r/{token}` (period switcher, Save as PDF; "New link" revokes the old one) and can email the report every Monday (last 7 days) or on the 1st (last month) to up to 5 addresses, after 08:00 in the user's time zone, from `bin/publish.php`. White label leaves atwebtech off the report and the email. Links stop working if the account drops to Free. Migration `021`.

## Media Library

`/app/library` lists every ready upload with size, date and how many posts use it, filtered by images, videos or unused. Upload many files at once (same chunked upload as the composer); they're marked "kept" (`media.in_library`) so `Media::cleanup()` never removes them. **Create post** opens the composer with the file attached (`/app/publish/new?media={id}`). Delete is refused for files used by drafts, scheduled or evergreen posts. Storage limit: 2 GB per account. Migration `022`.

## Team accounts

Team plan only (`app/Team.php`, migration `023`). The owner (or an admin) invites people from `/app/team` with an email, a role and channel access. The invite link (`/join/{token}`, single use, 7 days, only a hash is stored) is emailed when mail is set up and shown once on the page. The invitee signs up or logs in **with the invited email** and accepts; they skip onboarding and land in the owner's workspace.

How it works: `Auth::user()` returns the owner's row (plus `team_role`, `team_channels`, `person_*`) when the session has `_ws` set to a workspace the person belongs to, so every existing query stays scoped to the owner. `Auth::person()` is always the signed-in person. Account, two-factor, theme, billing, log out and welcome pages always use the person's own account. People with their own workspace switch between workspaces from the account menu; after sign-in, someone with no channels of their own opens the workspace they joined.

| Role | Can | Can't |
|---|---|---|
| Admin | everything in the workspace, invite editors and contributors | billing; only the owner adds or changes admins |
| Editor | create, schedule and publish posts, approve, reply to comments, competitors, feeds, hashtags, library, evergreen | connect or change channels, channel settings, time zone, UTM, branded reports, link in bio, team |
| Contributor | write drafts and send them for approval (scheduling turns into "send for approval"), ideas, templates, uploads | schedule, retry, bulk delete, approve, reply, everything above |

`Team::guard()` runs before every route (`public/index.php`) and enforces the table by path. Channel access (all channels, or a list) filters `Channels::forUser/find`, post lists and counts, Insights, best times, approvals and the Community inbox via `Team::channelSql()`; posts with no channel stay visible. New posts record `created_by`, and approvals record the teammate's name. If the owner leaves the Team plan, teammates lose access until they upgrade again. Up to 50 members and pending invites per workspace. Clients who only approve posts don't need an account: they use review links from Publish → Approvals.

## Carousels

A post can have up to 10 photos (composer → **Add photos** under the first photo). The first stays in `posts.media_id`; the rest are stored in order in `posts.extra_media` as `,12,34,` (migration `024`, helpers `Media::extraIds/storeExtra/usedBySql`). Instagram, Threads and Facebook publish a native carousel / multi-photo post, LinkedIn a multi-image post, Pinterest a carousel Pin (2–5 photos), Bluesky and Mastodon up to 4 photos. YouTube and TikTok take one file. Carousels are photos only.

## Bluesky and Mastodon

`app/OpenSocial.php`, migration `025`. Both publish, report followers and post stats, and feed replies and mentions into Community (with replies sent from atwebtech).

- **Bluesky** connects with the handle and an **app password** at `/app/channels/add/bluesky`. atwebtech exchanges it for a session (`createSession`) and stores only the sealed access and refresh tokens, never the password. Up to 300 characters and 4 photos; photos over ~1 MB are resized to JPEG; links and hashtags become clickable facets.
- **Mastodon** uses OAuth on the person's server (`/app/channels/add/mastodon`). atwebtech registers itself once per server (`mastodon_apps`, secret sealed). Up to 500 characters and 4 photos or a video. Because CSP `form-action` can't list every server, the hand-off to the server's login uses a small page with a meta refresh.
- Server addresses typed by users are only called over HTTPS after checking they resolve to a public IP, and the connection is pinned to that IP (no internal-network requests).

## Client workspaces

Team plan, `/app/workspaces` (account menu → Client workspaces), migration `026`. Each client workspace is a `users` row with `parent_id` = the owner and no login (unroutable email, unusable password hash); the owner is a `team_members` row with role `owner`, so switching, roles, channel access and invites from Team all work per client. `Channels::allowance()` uses the parent's plan, and `Channels::familyCount()` counts channels across the owner and all client workspaces against the plan's channel limit. Up to 25 per account. Deleting one (type its name) removes its channels, posts and stats.

## API, webhooks, installable app, browser extension

- **REST API** (`app/Api.php`, migration `027`, docs at `/developers`): paid plans; keys created under account menu → API & webhooks (admins); only a SHA-256 hash is stored. `GET /api/v1/me|channels|posts|posts/{id}`, `POST /api/v1/posts`, `DELETE /api/v1/posts/{id}`; 120 requests a minute per key. `.htaccess` passes the `Authorization` header to PHP.
- **Webhooks**: `post.published`, `post.failed`, `comment.received`, queued in `webhook_events` and delivered by `bin/publish.php` with an HMAC-SHA256 signature (`X-Atwebtech-Signature`), 5 retries, endpoint paused after 20 failures in a row; public HTTPS hosts only, pinned to the checked IP. Works with Zapier / Make / n8n webhook triggers.
- **Installable app (PWA)**: `public/manifest.webmanifest`, `public/sw.js` (offline page only; workspace pages are never cached), shortcuts, and a share target so "Share → atwebtech" on a phone opens the composer.
- **Browser extension**: `extension/` (Manifest V3, not deployed). Toolbar button and right-click menu open the composer with the page or selected text. Load unpacked to try; publishing to the Chrome Web Store is a manual step (see `extension/README.md`).

**Hashtag Performance** (Insights): `Metrics::hashtags()` ranks hashtags used in 2+ posts in the last 90 days by engagement against each channel's average.

## Password reset, Account and Workspace settings

- **Forgot password** (`app/Passwords.php`, migration `028`): `/forgot` emails a link (`/reset/{token}`, single use, 60 minutes, only a hash stored). The answer is the same whether or not the address has an account; requests are rate-limited per IP and per address. It needs outgoing email (`MAIL_ENABLED`); without it the page says to contact the team.
- Changing a password (by reset or in Account) sets `users.password_changed_at`. `Auth::user()` compares it with the session's copy, so **every other session is signed out**.
- **Account** (`/app/account`) is personal: name, password, email notification choices, two-factor.
- **Workspace settings** (`/app/settings`, admins): link tracking (UTM) and branded reports. They apply to the workspace you're in, so each client workspace has its own report branding.

## Notifications

`app/Notify.php`. People get an in-app notification (`/app/notifications`, unread count in the sidebar) and an email unless they turned that kind off in Account:

| Kind | When | Who |
|---|---|---|
| `post_failed` | a post fails for good | owner, admins and editors with access to the channel, and the post's author |
| `channel_reconnect` | a post fails because the channel needs reconnecting (once per channel per 24 hours) | same |
| `approval_needed` | someone sends a post for approval | owner, admins, editors (not the sender) |
| `approval_decided` | a post is approved or sent back, in the app or from a review link | the post's author |

Opening a notification switches to its workspace first. Sending never throws, so publishing can't fail because of it.

## Saved replies and Duplicate

- **Saved replies** (Community → Saved replies): name + text, picked from a menu under any comment to fill the reply box. Free plan: 1, paid: unlimited (as on the pricing page).
- **Duplicate** (Drafts and Sent): copies a post, including its photos, to a new draft and opens it so the channel, text or time can be changed.

## Automations

`app/Automations.php`, migration `029`, page `/app/automations` (admins set up; paid plans). Each automation chooses what happens to its posts: saved to Drafts, sent for approval, or scheduled into the channel's next free posting slot (`Automations::nextSlots`, 45-minute clearance; channels without a schedule use 10:00 daily).

| Automation | What it does | Runs |
|---|---|---|
| **Blog to social** (`feed`) | New articles in a followed feed become a post with the link for each chosen channel. Caption by the AI Assistant, or the article title. Starts from the next new article (`last_item_id`); up to 3 articles per run. | every 30 minutes |
| **Weekly AI plan** (`plan`) | `Assistant::posts()` writes N posts per channel for the next 7 days' free slots from the business description, and notifies editors when they're in Drafts or Approvals. Uses the daily AI allowance; if it runs out, the rest are written the next day. | every 6.5 days |
| **Auto-replies** (`reply`) | A new comment (under 24 hours old, from someone else) containing a keyword as a whole word gets the set reply. One reply per comment, 25 a day per workspace; marked "Auto-reply sent" in Community. | when comments are read |

Text networks only for feed and plan (LinkedIn, Facebook, Threads, Bluesky, Mastodon); the others need a photo or video. Automations run in `bin/publish.php` under their own lock (`automations.lock`) and pause when a workspace drops to Free.

Also for every plan:

- **Recurring posts**: the composer's Repeat menu (day, week, 2 weeks, month) stores `posts.repeat_rule`. When the post publishes, `Automations::repeatNext()` schedules the next one at the same local time and moves the rule to it.
- **Empty-queue alert** (`queue_low`): once a week per channel that posted in the last 14 days and has nothing scheduled.
- **Monday summary** (`weekly_digest`): after 08:00 on Mondays in the person's time zone: published last week, scheduled this week, failed, waiting for approval and unanswered comments, with a line per client workspace. Both are notifications people can turn off under Account.

## Workspace theme

`public/assets/css/theme.css` is loaded after `account.css` on every app page (`views/layout-app.php`) and holds the 2026 look. It redefines the design tokens for light and dark and restyles the shared pieces, so a new page gets the look by using the existing classes.

- **Layers:** sidebar `--a-bg` < canvas `--a-canvas` (`.ws-main`) < cards `--a-panel`. Status colors are tokens too: `--bad-*`, `--warn-*`, `--ok-*`, `--violet-*`, `--a-info-*`. Don't hard-code a light color in a component: that is what made cards white in dark mode.
- **Buttons (CTA rules):** one primary per view, `ws-btn--dark` (green). Secondary is plain `ws-btn`. `ws-btn--tint` is for the main action of a row that repeats down a list (Retry, Approve, Send reply). `ws-btn--danger` is red text that fills on hover. `ws-btn--ghost` is for tertiary actions.
- **Sidebar:** navigation is grouped by the `group` key in `app/data/workspace.php` (Content, Engage, Grow).
- **Home:** starts with what needs the person (failed posts, channels to reconnect, approvals, unanswered comments, empty queue, drafts), then quick actions, then real counts.

## Mobile app

`mobile-app-flutter/` is the iOS and Android app (Flutter); see its README. It is not deployed with the website (`.deployignore`). Server side (migration `030`):

- **Device tokens.** `POST /api/mobile/login|signup|two-factor` return a token (`amt_…`, only its hash is stored in `mobile_tokens`, 20 devices per person). `Auth::user()` accepts it from the `Authorization: Bearer` header; the workspace comes from `X-Workspace`. For those requests no PHP session is started (`$_SESSION` is a per-request array), `Security::verifyCsrf()` passes (a website can't forge the header), and `redirect()` answers with JSON (`Mobile::answerRedirect`: the flashed notice, or a 422 with the form errors). So the app posts to the same handlers as the website and gets the same rules.
- **Reads** for the app's screens are under `/api/mobile/*` in `app/Mobile.php` (bootstrap, posts, inbox, notifications, insights, automations, library, account).
- **Handoff.** `POST /api/mobile/handoff {next}` returns a single-use, 90-second link (`/m/open/{code}`) that signs the browser in and opens that page, for the screens the app shows from the site and for Stripe checkout.
- **Push.** `app/Push.php` sends every `Notify::send()` notification to the person's phones through Firebase Cloud Messaging when `storage/firebase-service-account.json` exists (or `FIREBASE_SERVICE_ACCOUNT` points to it). Dead device addresses are dropped.
- A password change or reset deletes the person's app tokens (other devices are signed out).

## Cron jobs (production)

| Schedule | Command | Purpose |
|---|---|---|
| `* * * * *` | `php bin/publish.php` | Recycle evergreen posts, publish due posts, then refresh network stats, competitors and the Community inbox, email due branded reports, deliver webhooks, and run automations |
| `15 * * * *` | `php bin/feeds.php` | Check followed feeds |
| `0 14 * * 1` | `php bin/trends.php` | Refresh the Trending list (run by GitHub Actions, `trends.yml`, no server cron needed) |
| `* * * * *` | `/usr/local/php82/bin/php bin/publish.php` | The publisher, as a DirectAdmin cron job (set Nov 2026). Each run stamps `storage/logs/publish.heartbeat` (start) and `publish.finished` (end); the admin Posts page warns when the last run is over 5 minutes old. The script exits at once under PHP 8.5, because a second hidden 8.5 job on the host was dying mid-send and leaving posts stuck; set `PUBLISH_ALLOW_ANY_PHP=1` to run it locally on 8.5. The earlier GitHub Actions backup was removed because GitHub ran it only every few hours. |

## AI Assistant

The composer's AI Assistant writes a draft from a short brief using OpenAI's Chat Completions API. The call is made from the server, and the key never reaches the browser.

- Set `OPENAI_API_KEY` in `.env` to switch it on. With no key, the panel says the assistant is off. `OPENAI_MODEL` defaults to `gpt-4o-mini`.
- Each user gets 6 generations a minute and `AI_DAILY_LIMIT` (default 30) per 24 hours. OpenAI bills every generation to your account.
- The system prompt tells the model not to invent statistics, prices, reviews, awards or guarantees, and to leave `[placeholders]` for missing facts. The result is shown as plain text, and the user chooses whether to use it.
- Prompts and replies aren't stored or logged.
- `OPENAI_TEST_BASE` points the call at a local fake for tests and is ignored in production.

## Pricing

Plans, per-channel rates, the volume rate, the comparison table and the pricing FAQ live in `app/data/pricing.php`. Totals are calculated in `app/Pricing.php` and mirrored in `public/assets/js/app.js`, so change both if the formula changes. Without JavaScript the channel and billing controls submit as a normal `GET` form. When Stripe is set up (below), paid plan buttons go to `/upgrade`, which sends guests to sign up first and then to checkout. Without Stripe, they offer "Get notified", which saves the email and plan to the waitlist. IP addresses are never stored; only a keyed hash is kept for rate limiting.

Free plan limits come from `free_channels`, `free_scheduled` (scheduled posts per channel) and `free_ideas` in `app/data/pricing.php`, enforced in `Channels::allowance()`, `Channels::scheduledCap()` and `Channels::ideaCap()`.

## Billing (Stripe)

Paid plans are sold with Stripe Checkout and managed in the Stripe customer portal. Code: `app/Billing.php` (Stripe API, webhook) and `app/BillingHandler.php` (pages). Customers use **Plan & billing** (`/app/billing`) in the workspace account menu.

- **How prices work:** there is nothing to create in the Stripe dashboard. Each subscription has one line item for channels 1 to 10 at the plan rate and, above 10 channels, a second one at the volume rate, both from `app/data/pricing.php`. Yearly charges 10 months. One Stripe product per plan ("atwebtech Essentials", "atwebtech Team") is created on first use and remembered in `billing_products`. Changing prices in `pricing.php` applies to new checkouts and plan changes; existing subscribers keep their price until they change plan.
- **Plan changes:** choosing another plan, interval or channel count on `/app/billing` updates the live subscription, prorated. Card, invoices and cancellation are in the Stripe portal ("Manage billing").
- **Access:** a subscription that is `active`, `trialing` or `past_due` unlocks the plan, with as many channels as were paid for. When it ends, the account goes back to Free. A plan set by an admin under `/admin/subscribers` still works as a complimentary plan for anyone without a Stripe subscription.
- **Data:** migration `010` adds `users.stripe_customer_id`, `subscriptions`, `billing_products` and `stripe_events` (processed webhook IDs, so retries are ignored). Card details never reach this server.

**Setup:**
1. In the [Stripe dashboard](https://dashboard.stripe.com/), copy the secret key (*Developers → API keys*) into `STRIPE_SECRET_KEY`. Start with test mode (`sk_test_...`).
2. Under *Developers → Webhooks*, add the endpoint `https://atwebtech.us/stripe/webhook` with these events: `checkout.session.completed`, `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted`, `customer.subscription.paused`, `customer.subscription.resumed`, `invoice.paid`, `invoice.payment_failed`. Copy its signing secret into `STRIPE_WEBHOOK_SECRET`.
3. Under *Settings → Billing → Customer portal*, turn on: update payment methods, view invoices, and cancel subscriptions (at the end of the billing period). Leave plan switching off; that happens in atwebtech.
4. Optional: set up Stripe Tax and your US sales-tax registrations, then set `STRIPE_AUTOMATIC_TAX=true`.
5. Test with card `4242 4242 4242 4242`. Locally, forward webhooks with the Stripe CLI: `stripe listen --forward-to localhost:8000/stripe/webhook`, and use the `whsec_...` it prints.
6. To go live, repeat steps 1 to 3 in live mode with the live keys.

`STRIPE_TEST_BASE` points API calls at a local fake server for automated tests. It is ignored when `APP_ENV=production`.

## Demo content

All interactive demos (calendar, idea board, inbox, analytics, AI chat) run in the browser using the fictional sample workspace in `app/data/demo.php`. Nothing from the demos is sent to the server or written to the database, and each demo is labelled on the page.

## Licenses

- Figtree and Plus Jakarta Sans fonts: SIL Open Font License (`public/assets/fonts/LICENSE-*`)
- Phosphor icons: MIT (`app/icons/ui/LICENSE-phosphor.txt`)
- Simple Icons brand glyphs: CC0 (`app/icons/brands/`). Platform names and logos belong to their owners; atwebtech does not claim affiliation.
