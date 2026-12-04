<?php

declare(strict_types=1);

function not_found(): never
{
    View::render('404', [], [
        'title' => 'Page not found | atwebtech',
        'description' => 'The page you were looking for could not be found.',
        'noindex' => true,
    ], 404);
}

function page(string $view, string $title, string $description, array $vars = [], array $meta = []): Closure
{
    return static fn () => View::render($view, $vars, ['title' => $title, 'description' => $description] + $meta);
}

$org = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'atwebtech',
    'url' => absolute_url('/'),
    'logo' => absolute_url('/assets/img/logo-mark-512.png'),
];

// The product itself, for search engines and AI answers: what it is, where it runs, and what it costs.
$software = (static function (): array {
    $offers = [];
    foreach (data('pricing')['plans'] ?? [] as $plan) {
        $offers[] = [
            '@type' => 'Offer',
            'name' => $plan['name'] . ' plan',
            'price' => (string) $plan['rate'],
            'priceCurrency' => 'USD',
            'description' => (int) $plan['rate'] === 0 ? 'Free for up to 3 channels' : '$' . $plan['rate'] . ' per channel per month',
            'url' => absolute_url('/pricing'),
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'atwebtech',
        'applicationCategory' => 'BusinessApplication',
        'applicationSubCategory' => 'Social media management',
        'operatingSystem' => 'Web, iOS, Android',
        'url' => absolute_url('/'),
        'description' => 'Social media scheduler for small businesses, creators and agencies: plan, schedule and publish to Facebook, Instagram, Threads, LinkedIn, YouTube, Pinterest, Bluesky and Mastodon from one calendar.',
        'offers' => $offers,
        'publisher' => ['@type' => 'Organization', 'name' => 'atwebtech', 'url' => absolute_url('/')],
    ];
})();

/** BreadcrumbList schema from [name, path] pairs, starting after Home. */
function breadcrumbs(array $trail): array
{
    $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url('/')]];
    foreach (array_values($trail) as $i => [$name, $path]) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => absolute_url($path)];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

return [
    ['GET', '/', static function () use ($org, $software): void {
        $flow = $_SESSION['_oauth'] ?? null;
        if (is_array($flow) && ($flow['provider'] ?? '') === 'tiktok' && (isset($_GET['code']) || isset($_GET['error']))) {
            ChannelHandler::callback('tiktok');
        }
        View::render('home', [], [
            'title' => 'atwebtech | Social media scheduler for small businesses',
            'description' => 'Social media scheduler for small businesses, creators and agencies: one calendar for eight networks, AI drafts and one inbox for comments. Free for 3 channels.',
            'schema' => [$org, $software, [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'atwebtech',
                'url' => absolute_url('/'),
            ]],
        ]);
    }],

    ['GET', '/demo', page('demo', 'Interactive product demo | atwebtech', 'Explore interactive demonstrations of the atwebtech calendar, idea board, inbox, analytics, and AI workflow using sample data.')],

    ['GET', '/features', page('features', 'Social media scheduling features | atwebtech', 'An overview of the atwebtech workspace: content planning, publishing, analytics, community inbox, collaboration, link in bio, and AI writing assistance.')],

    ['GET', '/features/{slug}', static function (string $slug): void {
        $feature = data('features')[$slug] ?? null;
        if (!$feature) {
            not_found();
        }
        View::render('feature', ['feature' => $feature, 'slug' => $slug], [
            'title' => $feature['meta_title'],
            'description' => $feature['meta_description'],
            'schema' => [breadcrumbs([['Features', '/features'], [(string) ($feature['label'] ?? $feature['meta_title']), '/features/' . $slug]])],
        ]);
    }],

    ['GET', '/integrations', page('integrations', 'Integrations and channel status | atwebtech', 'See which social channels atwebtech plans to support, and the current status of each integration.')],

    ['GET', '/solutions', page('solutions', 'Social media scheduling for creators, businesses and agencies | atwebtech', 'How atwebtech is designed for creators, small businesses, agencies, and marketing teams.')],

    ['GET', '/solutions/{slug}', static function (string $slug): void {
        $solution = data('solutions')[$slug] ?? null;
        if (!$solution) {
            not_found();
        }
        View::render('solution', ['solution' => $solution, 'slug' => $slug], [
            'title' => $solution['meta_title'],
            'description' => $solution['meta_description'],
        ]);
    }],

    ['GET', '/pricing', page('pricing', 'atwebtech pricing: free plan, then pay per channel', 'atwebtech pricing: free for up to 3 channels, then Essentials at $6 or Team at $12 per channel a month, billed monthly or yearly. No contract.', [], ['schema' => [$software]])],

    ['GET', '/resources', page('resources', 'Resources and guides | atwebtech', 'Practical, introductory guides on content calendars, adapting ideas for each channel, and choosing social metrics.')],

    ['GET', '/resources/{slug}', static function (string $slug) use ($org): void {
        $article = data('articles')[$slug] ?? null;
        if (!$article) {
            not_found();
        }
        View::render('article', ['article' => $article, 'slug' => $slug], [
            'title' => $article['title'] . ' | atwebtech',
            'description' => $article['description'],
            'type' => 'article',
            'schema' => [[
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $article['title'],
                'description' => $article['description'],
                'mainEntityOfPage' => absolute_url('/resources/' . $slug),
                'image' => absolute_url('/assets/img/og-default.png'),
                'author' => ['@type' => 'Organization', 'name' => 'atwebtech', 'url' => absolute_url('/')],
                'publisher' => $org,
            ], breadcrumbs([['Resources', '/resources'], [$article['title'], '/resources/' . $slug]])],
        ]);
    }],

    ['GET', '/guide', static function (): void {
        View::render('guides', ['guides' => data('guides')], ['title' => 'Video guides | atwebtech', 'description' => 'Short narrated videos with written steps and PDFs: create an account, connect your social accounts, schedule your first post, reply to comments and read your results.']);
    }],
    ['GET', '/guide/{slug}', static function (string $slug): void {
        $guides = data('guides');
        $at = array_search($slug, array_column($guides, 'slug'), true);
        if ($at === false) {
            not_found();
        }
        View::render('guide', ['guide' => $guides[$at], 'number' => $at + 1, 'previous' => $guides[$at - 1] ?? null, 'next' => $guides[$at + 1] ?? null], [
            'title' => $guides[$at]['title'] . ': video guide | atwebtech', 'description' => $guides[$at]['summary'] . ' A ' . $guides[$at]['seconds'] . '-second video with ' . count($guides[$at]['steps']) . ' written steps.',
            'schema' => [breadcrumbs([['Guide', '/guide'], [$guides[$at]['title'], '/guide/' . $slug]])],
        ]);
    }],

    ['GET', '/faq', page('faq', 'Frequently asked questions | atwebtech', 'Answers about what atwebtech is, who it is for, the demo, integration status, launch updates, and how to contact the team.', [], ['schema' => [[
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn (array $f): array => [
            '@type' => 'Question',
            'name' => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($f['a']), ENT_QUOTES | ENT_HTML5, 'UTF-8')))],
        ], data('faq')),
    ], breadcrumbs([['FAQ', '/faq']])]])],
    ['GET', '/about', page('about', 'About atwebtech: social media scheduling for small teams', 'atwebtech is built to make everyday social work simpler, with a focus on clarity, organization, and honest product status.')],
    ['GET', '/contact', page('contact', 'Contact | atwebtech', 'Send the atwebtech team a question, feedback, or partnership enquiry.')],
    ['GET', '/join', page('join', 'Join the waitlist | atwebtech', 'Join the atwebtech waitlist for product updates and early-access news.')],
    ['GET', '/joined', page('joined', 'You are on the list | atwebtech', 'Your atwebtech waitlist signup is confirmed.', [], ['noindex' => true])],
    ['GET', '/privacy', page('legal', 'Privacy policy | atwebtech', 'How atwebtech collects, uses, stores, and deletes information, including YouTube and other Google user data.', ['doc' => 'privacy'])],
    ['GET', '/data-deletion', page('legal', 'Data deletion | atwebtech', 'How to ask atwebtech to delete your account and data received from connected channels.', ['doc' => 'deletion'])],
    ['GET', '/terms', page('legal', 'Terms of use (draft) | atwebtech', 'Draft terms of use for atwebtech.us, pending owner and legal review.', ['doc' => 'terms'])],

    ['POST', '/waitlist', [FormHandler::class, 'waitlist']],
    ['POST', '/contact', [FormHandler::class, 'contact']],
    ['GET', '/chat', [Chatbot::class, 'state']],
    ['POST', '/chat', [Chatbot::class, 'message']],
    ['POST', '/chat/reset', [Chatbot::class, 'reset']],

    ['GET', '/signup', static function (): void {
        $next = Auth::safeNext($_GET['next'] ?? null);
        if (Auth::check()) {
            redirect($next ?? '/app');
        }
        View::render('auth', ['mode' => 'signup', 'next' => $next], ['title' => 'Create your account | atwebtech', 'description' => 'Create an atwebtech account.', 'layout' => 'app', 'noindex' => true]);
    }],
    ['POST', '/signup', [AccountHandler::class, 'signup']],
    ['GET', '/login', static function (): void {
        $next = Auth::safeNext($_GET['next'] ?? null);
        if (Auth::check()) {
            redirect($next ?? '/app');
        }
        TwoFactor::clearLogin();
        View::render('auth', ['mode' => 'login', 'next' => $next], ['title' => 'Log in | atwebtech', 'description' => 'Log in to your atwebtech account.', 'layout' => 'app', 'noindex' => true]);
    }],
    ['POST', '/login', [AccountHandler::class, 'login']],
    ['GET', '/forgot', static function (): void {
        View::render('password', ['mode' => 'forgot', 'token' => ''], ['title' => 'Reset your password | atwebtech', 'description' => 'Get a link to choose a new atwebtech password.', 'layout' => 'app', 'noindex' => true]);
    }],
    ['POST', '/forgot', [Passwords::class, 'request']],
    ['GET', '/reset/{token}', [Passwords::class, 'form']],
    ['POST', '/reset/{token}', [Passwords::class, 'reset']],
    ['GET', '/login/two-factor', static function (): void {
        if (Auth::check()) {
            redirect('/app');
        }
        $pending = TwoFactor::pendingLogin();
        if ($pending === null) {
            redirect('/login');
        }
        View::render('two-factor', ['email' => $pending['email']], [
            'title' => 'Authentication code | atwebtech',
            'description' => 'Enter the code from your authenticator app.',
            'layout' => 'app',
            'noindex' => true,
        ]);
    }],
    ['POST', '/login/two-factor', [AccountHandler::class, 'twoFactorLogin']],
    ['POST', '/logout', [AccountHandler::class, 'logout']],

    ['GET', '/welcome', static function (): void {
        $user = Auth::require();
        $onboarding = Auth::onboarding((int) $user['id']);
        if ($onboarding['completed_at'] !== null) {
            redirect('/app');
        }
        $steps = data('onboarding')['steps'];
        $step = (int) ($_GET['step'] ?? 0);
        if ($step !== 0 && !isset($steps[$step])) {
            redirect('/welcome');
        }
        View::render('welcome', ['user' => $user, 'onboarding' => $onboarding, 'step' => $step, 'steps' => $steps], [
            'title' => ($step === 0 ? 'Welcome' : $steps[$step]['title']) . ' | atwebtech',
            'description' => 'Set up your atwebtech workspace.',
            'layout' => 'app',
            'noindex' => true,
        ]);
    }],
    ['POST', '/welcome', [AccountHandler::class, 'onboardingStep']],

    ['GET', '/app', static function (): void {
        $user = Auth::require();
        $onboarding = Auth::onboarding((int) $user['id']);
        if ($onboarding['completed_at'] === null) {
            redirect('/welcome' . ((int) $onboarding['step'] > 0 ? '?step=' . ((int) $onboarding['step'] + 1) : ''));
        }
        if (is_array($_SESSION['_upgrade'] ?? null)) {
            $intent = $_SESSION['_upgrade'];
            unset($_SESSION['_upgrade']);
            redirect('/app/billing?' . http_build_query($intent));
        }
        View::render('app-home', ['user' => $user, 'onboarding' => $onboarding, 'section' => 'home'], [
            'title' => 'Home | atwebtech', 'description' => 'Your atwebtech workspace.', 'layout' => 'app', 'noindex' => true,
        ]);
    }],
    ['GET', '/app/create', static function (): void {
        $tab = Workspace::pick('tab', ['ideas', 'templates', 'hashtags', 'feeds']);
        Workspace::render('create', 'workspace/create', 'Create', static function (array $user) use ($tab): array {
            $uid = (int) $user['id'];
            return [
                'tab' => $tab,
                'view' => Workspace::pick('view', ['board', 'gallery']),
                'tag' => mb_substr(trim((string) ($_GET['tag'] ?? '')), 0, 24),
                'set' => Workspace::pick('set', ['discover', 'personal']),
                'category' => (string) ($_GET['category'] ?? ''),
                'network' => (string) ($_GET['network'] ?? ''),
                'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80),
                'board' => $tab === 'ideas' ? Workspace::board($uid) : null,
                'personal' => Workspace::personalTemplates($uid),
                'hashtagGroups' => $tab === 'hashtags' ? Hashtags::groups($uid) : [],
                'hashtagLimit' => Hashtags::limit($uid),
                'feeds' => $tab === 'feeds' ? Feeds::list($uid) : [],
                'feedItems' => $tab === 'feeds' ? Feeds::items($uid, (int) ($_GET['feed'] ?? 0)) : [],
                'feedLimit' => Feeds::limit($uid),
            ];
        });
    }],
    ['GET', '/app/create/idea', static function (): void {
        Workspace::render('create', 'workspace/idea-page', 'Idea', static function (array $user): array {
            $idea = isset($_GET['id']) ? Workspace::idea((int) $user['id'], (int) $_GET['id']) : null;
            if (isset($_GET['id']) && $idea === null) {
                not_found();
            }
            return ['idea' => $idea, 'group' => (int) ($_GET['group'] ?? 0)];
        });
    }],
    ['GET', '/app/publish', static function (): void {
        Workspace::render('publish', 'workspace/publish', 'Publish', static function (array $user, array $onboarding): array {
            $tab = Workspace::pick('tab', ['queue', 'drafts', 'approvals', 'failed', 'sent']);
            $view = Workspace::pick('view', ['list', 'calendar']);
            $uid = (int) $user['id'];
            return [
                'tab' => $tab,
                'view' => $view,
                'channel' => (string) ($_GET['channel'] ?? ''),
                'queue' => $tab === 'queue' && $view === 'list' ? Workspace::queue($user, $onboarding, max(2, min(14, (int) ($_GET['days'] ?? 2)))) : null,
                'week' => $tab === 'queue' && $view === 'calendar' ? Workspace::week($user, max(-52, min(52, (int) ($_GET['week'] ?? 0)))) : null,
                'drafts' => $tab === 'drafts' ? Workspace::drafts($uid) : ($tab === 'sent' ? Workspace::sent($uid) : []),
                'approvals' => $tab === 'approvals' ? Approvals::pending($uid) : [],
                'reviewLink' => $tab === 'approvals' ? Approvals::activeLink($uid) : null,
                'failed' => $tab === 'failed' ? Workspace::failed($uid) : [],
                'counts' => Workspace::counts($uid),
            ];
        });
    }],
    ['GET', '/app/publish/new', static function (): void {
        Workspace::render('publish', 'workspace/compose-page', 'New post', static function (array $user): array {
            $uid = (int) $user['id'];
            $target = (string) ($_GET['target'] ?? (isset($_GET['channel']) ? 'n:' . $_GET['channel'] : ''));
            $prefill = ['id' => 0, 'targets' => $target !== '' ? [$target] : [], 'body' => '', 'date' => (string) ($_GET['date'] ?? ''), 'time' => (string) ($_GET['time'] ?? ''), 'idea' => 0];
            if (isset($_GET['id'])) {
                $post = Workspace::post($uid, (int) $_GET['id']);
                if ($post === null) {
                    not_found();
                }
                $prefill = Workspace::composeData($post, Workspace::timezone($user), $uid) + ['idea' => (int) $post['idea_id']];
            } elseif (isset($_GET['media']) && ctype_digit((string) $_GET['media']) && ($picked = Media::ready($uid, (int) $_GET['media']))) {
                $prefill['media'] = Media::describe($picked);
            } elseif ((isset($_GET['text']) && is_string($_GET['text'])) || (isset($_GET['url']) && is_string($_GET['url']))) {
                // Also the target of "Share to atwebtech" from the installed app and the browser extension.
                $shared = array_filter([trim((string) ($_GET['title'] ?? '')), trim((string) ($_GET['text'] ?? '')), trim((string) ($_GET['url'] ?? ''))], static fn (string $v): bool => $v !== '');
                $prefill['body'] = mb_substr(implode("\n\n", array_unique($shared)), 0, 5000);
            } elseif (isset($_GET['idea']) && ($idea = Workspace::idea($uid, (int) $_GET['idea']))) {
                $prefill['body'] = trim($idea['title'] . "\n\n" . $idea['body']);
                $prefill['idea'] = (int) $idea['id'];
            } elseif (isset($_GET['template']) && ($template = WorkspaceHandler::findTemplate($uid, (string) $_GET['template']))) {
                $prefill['body'] = $template['prompt'];
                if (!empty($template['video'])) {
                    $prefill['video'] = $template['video'];
                } elseif (!empty($template['image'])) {
                    $prefill['image'] = $template['image'];
                }
                if (!empty($template['post_title'])) {
                    $prefill['title'] = $template['post_title'];
                }
            }
            return ['prefill' => $prefill];
        });
    }],
    ['GET', '/app/community', static function (): void {
        Workspace::render('community', 'workspace/community', 'Community', static function (array $user): array {
            $state = Workspace::pick('state', ['open', 'replied', 'done', 'all']);
            $view = Workspace::pick('view', ['post', 'list']);
            $channel = isset($_GET['channel']) && ctype_digit((string) $_GET['channel']) ? (int) $_GET['channel'] : null;
            $item = isset($_GET['item']) && is_string($_GET['item']) && preg_match('/^[A-Za-z0-9_.:-]{1,191}$/', $_GET['item']) ? $_GET['item'] : null;
            $page = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? max(1, (int) $_GET['page']) : 1;
            $draft = $_SESSION['_cm_draft'] ?? null;
            unset($_SESSION['_cm_draft']);
            return [
                'saved' => Community::savedReplies((int) $user['id']),
                'state' => $state, 'view' => $view, 'channelId' => $channel, 'item' => $item, 'page' => $page,
                'inbox' => Community::inbox((int) $user['id'], $channel, $state, $view === 'post' ? $item : null, $page),
                'problems' => Community::problems((int) $user['id']),
                'draft' => is_array($draft) ? $draft : null,
            ];
        });
    }],
    ['POST', '/app/community', [Community::class, 'handle']],
    ['POST', '/app/evergreen', [Evergreen::class, 'handle']],
    ['GET', '/app/channels/add/{provider}', [OpenSocial::class, 'form']],
    ['GET', '/app/developers', static function (): void {
        Workspace::render('team', 'workspace/developers', 'API & webhooks', static fn (array $user): array => Api::page((int) $user['id']));
    }],
    ['POST', '/app/developers', [Api::class, 'handle']],
    ['GET', '/developers', page('developers', 'API documentation | atwebtech', 'Schedule and read posts with the atwebtech REST API, and get webhooks when posts publish or comments arrive.')],
    ['POST', '/api/mobile/login', [Mobile::class, 'login']],
    ['POST', '/api/mobile/two-factor', [Mobile::class, 'twoFactor']],
    ['POST', '/api/mobile/signup', [Mobile::class, 'signup']],
    ['POST', '/api/mobile/forgot', [Mobile::class, 'forgot']],
    ['POST', '/api/mobile/logout', [Mobile::class, 'logout']],
    ['POST', '/api/mobile/device', [Mobile::class, 'device']],
    ['POST', '/api/mobile/handoff', [Mobile::class, 'handoff']],
    ['GET', '/m/open/{code}', [Mobile::class, 'open']],
    ['GET', '/api/mobile/bootstrap', [Mobile::class, 'bootstrap']],
    ['GET', '/api/mobile/posts', [Mobile::class, 'posts']],
    ['GET', '/api/mobile/posts/{id}', [Mobile::class, 'post']],
    ['GET', '/api/mobile/inbox', [Mobile::class, 'inbox']],
    ['GET', '/api/mobile/notifications', [Mobile::class, 'notifications']],
    ['POST', '/api/mobile/notifications/{id}/read', [Mobile::class, 'readNotification']],
    ['GET', '/api/mobile/insights', [Mobile::class, 'insights']],
    ['GET', '/api/mobile/automations', [Mobile::class, 'automations']],
    ['GET', '/api/mobile/library', [Mobile::class, 'library']],
    ['GET', '/api/mobile/account', [Mobile::class, 'account']],
    ['GET', '/api/v1/{resource}', [Api::class, 'dispatch']],
    ['POST', '/api/v1/{resource}', [Api::class, 'dispatch']],
    ['GET', '/api/v1/{resource}/{id}', [Api::class, 'dispatch']],
    ['DELETE', '/api/v1/{resource}/{id}', [Api::class, 'dispatch']],
    ['GET', '/app/library', static function (): void {
        Workspace::render('library', 'workspace/library', 'Media Library', static fn (array $user): array => Library::page((int) $user['id']));
    }],
    ['POST', '/app/library', [Library::class, 'handle']],
    ['GET', '/app/team', static function (): void {
        Workspace::render('team', 'workspace/team', 'Team', static fn (array $user): array => Team::page($user));
    }],
    ['POST', '/app/team', [Team::class, 'handle']],
    ['POST', '/app/workspace', [Team::class, 'switch']],
    ['GET', '/app/workspaces', static function (): void {
        Workspace::render('team', 'workspace/workspaces', 'Workspaces', static fn (array $user): array => ['clients' => Team::clientWorkspaces((int) $user['id']), 'plan' => Team::planAllows((int) $user['id']), 'isClient' => Channels::parentOf((int) $user['id']) !== null]);
    }],
    ['POST', '/app/workspaces', [Team::class, 'workspaces']],
    ['GET', '/join/{token}', [Team::class, 'join']],
    ['POST', '/join/{token}', [Team::class, 'accept']],
    ['GET', '/app/insights', static function (): void {
        Workspace::render('insights', 'workspace/insights', 'Insights', static function (array $user): array {
            $range = Workspace::pick('range', ['30d', '7d', 'mtd', 'last-month', 'custom']);
            $in = Workspace::insights($user, $range);
            $utc = new DateTimeZone('UTC');
            return ['insights' => $in, 'campaigns' => Reports::campaigns((int) $user['id'], $in['from']->setTimezone($utc)->format('Y-m-d H:i:s'), $in['to']->setTimezone($utc)->format('Y-m-d H:i:s'))];
        });
    }],
    ['GET', '/app/competitors', static function (): void {
        Workspace::render('competitors', 'workspace/competitors', 'Competitors', static function (array $user): array {
            $range = (int) Workspace::pick('range', ['30', '7', '90']);
            return ['range' => $range, 'rows' => Competitors::report((int) $user['id'], $range), 'limit' => Competitors::limit((int) $user['id'])];
        });
    }],
    ['POST', '/app/competitors', [Competitors::class, 'handle']],
    ['POST', '/app/ideas', [WorkspaceHandler::class, 'idea']],
    ['POST', '/app/ideas/move', [WorkspaceHandler::class, 'moveIdeas']],
    ['POST', '/app/groups', [WorkspaceHandler::class, 'group']],
    ['POST', '/app/posts', [WorkspaceHandler::class, 'post']],
    ['POST', '/app/posts/move', [WorkspaceHandler::class, 'movePost']],
    ['POST', '/app/templates', [WorkspaceHandler::class, 'template']],
    ['POST', '/account/timezone', [WorkspaceHandler::class, 'timezone']],
    ['GET', '/app/link-in-bio', static function (): void {
        Workspace::render('bio', 'workspace/bio', 'Link in Bio', static function (array $user): array {
            $page = Bio::page((int) $user['id']);
            return ['bioPage' => $page, 'bioLinks' => $page ? Bio::links((int) $page['id']) : [], 'suggested' => $page ? $page['handle'] : Bio::suggestHandle($user)];
        });
    }],
    ['POST', '/app/link-in-bio', [Bio::class, 'save']],
    ['POST', '/app/link-in-bio/links', [Bio::class, 'link']],
    ['GET', '/l/{handle}', [Bio::class, 'show']],
    ['GET', '/l/{handle}/{id}', [Bio::class, 'go']],
    ['POST', '/app/approvals', [Approvals::class, 'handle']],
    ['POST', '/app/hashtags', [Hashtags::class, 'handle']],
    ['GET', '/app/insights/export', [Reports::class, 'export']],
    ['POST', '/app/feeds', [Feeds::class, 'handle']],
    ['POST', '/app/account/password', [Passwords::class, 'change']],
    ['POST', '/app/account/profile', [Passwords::class, 'profile']],
    ['POST', '/app/account/delete', [Passwords::class, 'delete']],
    ['POST', '/app/account/notifications', [Notify::class, 'preferences']],
    ['GET', '/app/notifications', static function (): void {
        Workspace::render('notifications', 'workspace/notifications', 'Notifications', static fn (): array => Notify::page((array) Auth::person()));
    }],
    ['POST', '/app/notifications', [Notify::class, 'handle']],
    ['GET', '/app/notifications/open/{id}', [Notify::class, 'open']],
    ['GET', '/app/guide', static function (): void {
        Workspace::render('guide', 'workspace/guides', 'Guide', static fn (): array => ['guides' => data('guides')]);
    }],
    ['GET', '/app/guide/{slug}', static function (string $slug): void {
        $guides = data('guides');
        $at = array_search($slug, array_column($guides, 'slug'), true);
        if ($at === false) {
            redirect('/app/guide');
        }
        Workspace::render('guide', 'workspace/guide', $guides[$at]['title'], static fn (): array => [
            'guide' => $guides[$at], 'number' => $at + 1, 'previous' => $guides[$at - 1] ?? null, 'next' => $guides[$at + 1] ?? null,
        ]);
    }],
    ['GET', '/app/automations', static function (): void {
        Workspace::render('automations', 'workspace/automations', 'Automations', static fn (array $user): array => Automations::page($user));
    }],
    ['POST', '/app/automations', [Automations::class, 'handle']],
    ['GET', '/app/settings', static function (): void {
        Workspace::render('team', 'workspace/settings', 'Workspace settings', static fn (array $user): array => ['utm' => Utm::settings((int) $user['id'])]);
    }],
    ['POST', '/app/account/utm', [Utm::class, 'save']],
    ['POST', '/app/account/reports', [ClientReports::class, 'save']],
    ['GET', '/r/{token}', [ClientReports::class, 'shared']],
    ['GET', '/r/{token}/logo', [ClientReports::class, 'logo']],
    ['GET', '/review/{token}', [Approvals::class, 'show']],
    ['POST', '/review/{token}', [Approvals::class, 'decide']],
    ['GET', '/upgrade', [BillingHandler::class, 'upgrade']],
    ['GET', '/app/billing', static function (): void {
        if (in_app_ios()) {
            flash('notice', 'Plans can’t be changed in the app.');
            redirect('/app');
        }
        Workspace::render('billing', 'workspace/billing', 'Billing', static fn (array $user): array => BillingHandler::pageState($user));
    }],
    ['POST', '/app/billing/checkout', [BillingHandler::class, 'checkout']],
    ['GET', '/app/billing/success', [BillingHandler::class, 'success']],
    ['POST', '/app/billing/portal', [BillingHandler::class, 'portal']],
    ['POST', '/stripe/webhook', [Billing::class, 'webhook']],
    ['GET', '/app/account', static function (): void {
        Workspace::render('account', 'workspace/account', 'Account', static function (array $user): array {
            $off = Database::connection()->prepare('SELECT notify_off FROM users WHERE id = :id');
            $off->execute(['id' => (int) $user['id']]);
            return ['twoFactor' => TwoFactor::pageState((int) $user['id']), 'notifyOff' => (string) $off->fetchColumn()];
        });
    }],
    ['POST', '/app/account/two-factor/start', [AccountHandler::class, 'twoFactorStart']],
    ['POST', '/app/account/two-factor/cancel', [AccountHandler::class, 'twoFactorCancel']],
    ['POST', '/app/account/two-factor/confirm', [AccountHandler::class, 'twoFactorConfirm']],
    ['POST', '/app/account/two-factor/disable', [AccountHandler::class, 'twoFactorDisable']],
    ['POST', '/app/account/two-factor/recovery', [AccountHandler::class, 'twoFactorRecovery']],
    ['POST', '/app/account/two-factor/recovery/done', [AccountHandler::class, 'twoFactorRecoveryDone']],
    ['GET', '/app/channels', static function (): void {
        Workspace::render('channels', 'workspace/channels', 'Channels', static fn (array $user): array => ['connected' => Channels::forUser((int) $user['id'])]);
    }],
    ['POST', '/app/channels/connect/{provider}', [ChannelHandler::class, 'start']],
    ['GET', '/app/channels/callback/{provider}', [ChannelHandler::class, 'callback']],
    ['GET', '/app/channels/confirm', static function (): void {
        $user = Auth::require();
        $pending = ChannelHandler::pending();
        if ($pending === null) {
            redirect('/app/channels');
        }
        View::render('channel-confirm', ['user' => $user, 'pending' => $pending, 'connected' => Channels::forUser((int) $user['id'])], [
            'title' => 'Confirm your account | atwebtech', 'description' => 'Confirm the channel to connect.', 'layout' => 'app', 'noindex' => true,
        ]);
    }],
    ['POST', '/app/channels/confirm', [ChannelHandler::class, 'finish']],
    ['GET', '/app/channels/{id}', static function (string $id): void {
        if (!ctype_digit($id)) {
            not_found();
        }
        Workspace::render('channels', 'workspace/channel', 'Channel', static function (array $user, array $onboarding) use ($id): array {
            $uid = (int) $user['id'];
            $channel = Channels::find($uid, (int) $id);
            if ($channel === null) {
                not_found();
            }
            if (($_GET['setup'] ?? '') === 'schedule') {
                redirect('/app/channels/' . (int) $channel['id'] . '/settings');
            }
            $cid = (int) $channel['id'];
            $tab = Workspace::pick('tab', ['queue', 'drafts', 'approvals', 'failed', 'sent']);
            $view = Workspace::pick('view', ['list', 'calendar']);
            $days = max(28, min(ChannelHandler::QUEUE_DAYS, (int) ($_GET['days'] ?? 28)));
            return [
                'channel' => $channel,
                'setup' => Workspace::pick('setup', ['', 'goal', 'times', 'schedule', 'generate']),
                'tab' => $tab,
                'view' => $view,
                'days' => $days,
                'queue' => $tab === 'queue' && $view === 'list' ? Workspace::queue($user, $onboarding, $days, $cid) : null,
                'week' => $tab === 'queue' && $view === 'calendar' ? Workspace::week($user, max(-52, min(52, (int) ($_GET['week'] ?? 0))), $cid) : null,
                'posts' => match ($tab) {
                    'drafts' => Workspace::drafts($uid, $cid),
                    'sent' => Workspace::sent($uid, $cid),
                    'failed' => Workspace::failed($uid, $cid),
                    'approvals' => array_values(array_filter(Approvals::pending($uid), static fn (array $p): bool => (int) $p['channel_id'] === $cid)),
                    default => [],
                },
                'reviewLink' => $tab === 'approvals' ? Approvals::activeLink($uid) : null,
                'counts' => Workspace::counts($uid, $cid),
            ];
        });
    }],
    ['GET', '/app/channels/{id}/settings', [ChannelHandler::class, 'settings']],
    ['GET', '/app/channels/{id}/queue', [ChannelHandler::class, 'queueFragment']],
    ['GET', '/app/channels/{id}/community', static function (string $id): void {
        ChannelHandler::subPage($id, 'community');
    }],
    ['GET', '/app/channels/{id}/insights', static function (string $id): void {
        ChannelHandler::subPage($id, 'insights');
    }],
    ['POST', '/app/channels/{id}/goal', [ChannelHandler::class, 'goal']],
    ['POST', '/app/channels/{id}/schedule', [ChannelHandler::class, 'schedule']],
    ['POST', '/app/channels/{id}/intro', [ChannelHandler::class, 'closeIntro']],
    ['POST', '/app/channels/{id}/generate', [ChannelHandler::class, 'generate']],
    ['POST', '/app/channels/{id}/generate/step', [ChannelHandler::class, 'generateStep']],
    ['POST', '/app/channels/{id}/disconnect', [ChannelHandler::class, 'disconnect']],
    ['POST', '/app/channels/{id}/queue-tools', [QueueTools::class, 'handle']],
    ['POST', '/app/media', [Media::class, 'start']],
    ['POST', '/app/media/{id}/chunk', [Media::class, 'chunk']],
    ['POST', '/app/media/{id}/complete', [Media::class, 'complete']],
    ['GET', '/app/media/{id}', [Media::class, 'serve']],
    ['GET', '/media/ig/{id}/{exp}/{sig}', [Media::class, 'publicJpeg']],
    ['POST', '/app/ai/generate', [Assistant::class, 'generate']],
    ['GET', '/app/{slug}', static function (string $slug): void {
        $sections = data('workspace')['sections'];
        if (!isset($sections[$slug]['title'])) {
            not_found();
        }
        Workspace::render($slug, 'workspace/section', $sections[$slug]['label'], static fn (): array => ['info' => $sections[$slug]]);
    }],
    ['POST', '/app/survey', [AccountHandler::class, 'survey']],
    ['POST', '/app/checklist/close', [AccountHandler::class, 'closeChecklist']],
    ['POST', '/account/theme', [AccountHandler::class, 'theme']],

    ['GET', '/admin/login', static function (): void {
        if (Auth::staff()) {
            redirect('/admin');
        }
        View::render('admin-login', [], [
            'title' => 'Admin login | atwebtech',
            'description' => 'Sign in to the atwebtech admin panel.',
            'layout' => 'app',
            'noindex' => true,
        ]);
    }],
    ['POST', '/admin/login', [Admin::class, 'login']],
    ['GET', '/admin', static function (): void {
        $user = Auth::requireAdmin();
        $days = in_array((int) ($_GET['days'] ?? 30), [7, 30, 90], true) ? (int) ($_GET['days'] ?? 30) : 30;
        View::render('admin-crm', ['user' => $user, 'days' => $days, 'dash' => Crm::dashboard($days)], [
            'title' => 'CRM | atwebtech', 'description' => 'Leads, activity, and conversions.', 'layout' => 'app', 'noindex' => true, 'admin' => true,
        ]);
    }],
    ['GET', '/admin/crm/contacts', static function (): void {
        $user = Auth::requireAdmin();
        if (($_GET['export'] ?? '') === 'csv') {
            Crm::export($_GET);
        }
        View::render('admin-crm-contacts', ['user' => $user, 'rows' => Crm::filter($_GET), 'q' => $_GET], [
            'title' => 'Contacts | CRM | atwebtech', 'description' => 'All contacts.', 'layout' => 'app', 'noindex' => true, 'admin' => true,
        ]);
    }],
    ['GET', '/admin/crm/contacts/{id}', static function (string $id): void {
        $user = Auth::requireAdmin();
        $contact = ctype_digit($id) ? Crm::contact((int) $id) : null;
        if ($contact === null) {
            not_found();
        }
        View::render('admin-crm-contact', ['user' => $user, 'c' => $contact, 'timeline' => Crm::timeline($contact), 'followups' => Crm::followups('open', 50, (int) $contact['id'])], [
            'title' => $contact['email'] . ' | CRM | atwebtech', 'description' => 'Contact.', 'layout' => 'app', 'noindex' => true, 'admin' => true,
        ]);
    }],
    ['GET', '/admin/crm/followups', static function (): void {
        $user = Auth::requireAdmin();
        View::render('admin-crm-followups', ['user' => $user, 'due' => Crm::followups('due'), 'upcoming' => Crm::followups('upcoming'), 'done' => Crm::followups('done', 20)], [
            'title' => 'Follow-ups | CRM | atwebtech', 'description' => 'Follow-ups.', 'layout' => 'app', 'noindex' => true, 'admin' => true,
        ]);
    }],
    ['POST', '/admin/crm/action', [Crm::class, 'action']],
    ['GET', '/admin/messages', static function (): void {
        $user = Auth::requireAdmin();
        View::render('admin', [
            'user' => $user,
            'messages' => Admin::messages(),
            'selected' => null,
        ], [
            'title' => 'Messages | atwebtech',
            'description' => 'Contact form messages.',
            'layout' => 'app',
            'noindex' => true,
            'admin' => true,
        ]);
    }],
    ['GET', '/admin/messages/{id}', static function (string $id): void {
        if (!ctype_digit($id)) {
            not_found();
        }
        $user = Auth::requireAdmin();
        $selected = Admin::message((int) $id);
        if ($selected === null) {
            not_found();
        }
        View::render('admin', [
            'user' => $user,
            'messages' => Admin::messages(),
            'selected' => $selected,
        ], [
            'title' => $selected['name'] . ' | Messages | atwebtech',
            'description' => 'Contact form message.',
            'layout' => 'app',
            'noindex' => true,
            'admin' => true,
        ]);
    }],

    ['GET', '/admin/subscribers', static function (): void {
        $user = Auth::requireAdmin();
        View::render('admin-subscribers', [
            'user' => $user,
            'subscribers' => Admin::subscribers(),
            'selected' => null,
        ], [
            'title' => 'Subscribers | atwebtech',
            'description' => 'Waitlist emails for future updates.',
            'layout' => 'app',
            'noindex' => true,
            'admin' => true,
        ]);
    }],
    ['GET', '/admin/push', static function (): void {
        View::render('admin-push', ['user' => Auth::requireAdmin()] + Broadcasts::page(), [
            'title' => 'Push updates | atwebtech',
            'description' => 'Send an update to people using the atwebtech app.',
            'layout' => 'app',
            'noindex' => true,
            'admin' => true,
        ]);
    }],
    ['POST', '/admin/push', [Broadcasts::class, 'send']],
    ['GET', '/admin/reports', static function (): void {
        $user = Auth::requireAdmin();
        $rows = Database::connection()->query('SELECT r.*, u.email AS workspace_email FROM comment_reports r LEFT JOIN users u ON u.id = r.user_id ORDER BY r.handled_at IS NOT NULL, r.id DESC LIMIT 100')->fetchAll();
        View::render('admin-reports', ['user' => $user, 'rows' => $rows], [
            'title' => 'Reported comments | atwebtech', 'description' => 'Comments people reported from their inbox.', 'layout' => 'app', 'noindex' => true, 'admin' => true,
        ]);
    }],
    ['POST', '/admin/reports', static function (): void {
        Auth::requireAdmin();
        if (Security::verifyCsrf($_POST['_token'] ?? null)) {
            Database::connection()->prepare('UPDATE comment_reports SET handled_at = :now WHERE id = :id AND handled_at IS NULL')->execute(['now' => Database::now(), 'id' => (int) ($_POST['id'] ?? 0)]);
            flash('notice', 'Marked as handled.');
        }
        redirect('/admin/reports');
    }],
    ['GET', '/admin/knowledge', static function (): void {
        View::render('admin-knowledge', ['user' => Auth::requireAdmin(), 'knowledge' => Chatbot::knowledge()], [
            'title' => 'Chatbot knowledge | atwebtech',
            'description' => 'What the website chatbot knows.',
            'layout' => 'app',
            'noindex' => true,
            'admin' => true,
        ]);
    }],
    ['GET', '/admin/subscribers/{id}', static function (string $id): void {
        if (!ctype_digit($id)) {
            not_found();
        }
        $user = Auth::requireAdmin();
        $selected = Admin::subscriber((int) $id);
        if ($selected === null) {
            not_found();
        }
        View::render('admin-subscribers', [
            'user' => $user,
            'subscribers' => Admin::subscribers(),
            'selected' => $selected,
        ], [
            'title' => $selected['email'] . ' | Subscribers | atwebtech',
            'description' => 'Waitlist signup.',
            'layout' => 'app',
            'noindex' => true,
            'admin' => true,
        ]);
    }],
    ['GET', '/admin/users', [AdminAccounts::class, 'usersPage']],
    ['POST', '/admin/users/bulk', [AdminAccounts::class, 'bulkUsers']],
    ['GET', '/admin/users/{id}', [AdminAccounts::class, 'userPage']],
    ['GET', '/admin/channels', [AdminAccounts::class, 'channelsPage']],
    ['POST', '/admin/channels/bulk', [AdminAccounts::class, 'bulkChannels']],
    ['POST', '/admin/channels/{id}/pause', [AdminAccounts::class, 'togglePause']],
    ['GET', '/admin/posts', [AdminAccounts::class, 'postsPage']],
    ['POST', '/admin/posts/bulk', [AdminAccounts::class, 'bulkPosts']],
    ['GET', '/admin/posts/{id}', [AdminAccounts::class, 'postPage']],
    ['POST', '/admin/posts/{id}', [AdminAccounts::class, 'save']],
    ['POST', '/admin/posts/{id}/delete', [AdminAccounts::class, 'delete']],
    ['POST', '/admin/subscribers/{id}/plan', static function (string $id): void {
        if (!ctype_digit($id)) {
            not_found();
        }
        Auth::requireAdmin();
        if (!Security::verifyCsrf($_POST['_token'] ?? null)) {
            flash('notice', 'Your session expired. Refresh the page and try again.');
            redirect('/admin/subscribers/' . $id);
        }
        $plan = (string) ($_POST['plan'] ?? '');
        $billing = (string) ($_POST['billing'] ?? 'monthly');
        if (!Admin::setPlan((int) $id, $plan, $billing)) {
            flash('notice', 'That plan could not be saved.');
            redirect('/admin/subscribers/' . $id);
        }
        flash('notice', 'Plan updated.');
        redirect('/admin/subscribers/' . $id);
    }],

    ['GET', '/email/preview/confirm', static function (): void {
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex');
        header('Cache-Control: no-store');
        echo EmailTemplate::confirm(absolute_url('/signup'))['html'];
    }],

    ['GET', '/sitemap.xml', static function (): void {
        $paths = ['/', '/join', '/demo', '/features', '/integrations', '/solutions', '/pricing', '/resources', '/guide', '/faq', '/about', '/contact', '/privacy', '/data-deletion', '/terms', '/wordglow/', '/wordglow-privacy.html'];
        $paths[] = '/halcyon/';
        $paths[] = '/halcyon/press/';
        $paths[] = '/wordglow/press/';
        $paths[] = '/wordglow/words/';
        foreach (glob(BASE_PATH . '/public/wordglow/words/*/index.html') ?: [] as $f) {
            $paths[] = '/wordglow/words/' . basename(dirname($f)) . '/';
        }
        foreach (array_keys(data('features')) as $slug) {
            $paths[] = '/features/' . $slug;
        }
        foreach (array_keys(data('solutions')) as $slug) {
            $paths[] = '/solutions/' . $slug;
        }
        foreach (data('guides') as $g) {
            $paths[] = '/guide/' . $g['slug'];
        }
        foreach (array_keys(data('articles')) as $slug) {
            $paths[] = '/resources/' . $slug;
        }
        // WordGlow guides and word lists: public/wordglow/pages.json maps path => last-modified date.
        $dated = [];
        $manifest = json_decode((string) @file_get_contents(BASE_PATH . '/public/wordglow/pages.json'), true);
        foreach (is_array($manifest) ? $manifest : [] as $p => $meta) {
            $dated[$p] = is_array($meta) ? ($meta['lastmod'] ?? null) : null;
        }
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
        foreach ($paths as $p) {
            echo '  <url><loc>', e(absolute_url($p)), '</loc></url>', "\n";
        }
        foreach ($dated as $p => $lastmod) {
            echo '  <url><loc>', e(absolute_url($p)), '</loc>', $lastmod ? '<lastmod>' . e($lastmod) . '</lastmod>' : '', '</url>', "\n";
        }
        echo '</urlset>', "\n";
    }],

    ['GET', '/robots.txt', static function (): void {
        header('Content-Type: text/plain; charset=utf-8');
        if (is_public_site()) {
            echo "User-agent: Google-adstxt\nDisallow:\n\nUser-agent: *\nAllow: /\nAllow: /app-ads.txt\nAllow: /ads.txt\nDisallow: /app/\nDisallow: /app$\nDisallow: /admin\nDisallow: /welcome\nDisallow: /login\nDisallow: /signup\nDisallow: /email\nDisallow: /wordglow/admin\n\nSitemap: ", absolute_url('/sitemap.xml'), "\n";
        } else {
            echo "User-agent: *\nDisallow: /\n";
        }
    }],
];
