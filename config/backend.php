<?php

return [
    'sidebar' => [
        'brand' => [
            'name' => 'ML KENYA',
            'tagline' => 'THE KENYA. WE WANT',
            'logo' => 'images/myleader.png',
        ],

        'overview' => [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'icon' => 'fas fa-chart-line',
            'active' => ['dashboard'], 'permission' => 'dashboard.view',
        ],

        'sections' => [
            [
                'label' => 'Team',
                'items' => [
                    ['label' => 'Coordinators Guide', 'route' => 'coordinators-guide.index', 'icon' => 'fas fa-book-open', 'active' => ['coordinators-guide.*'], 'permission' => 'guide.view'],
                ],
            ],
            [
                'label' => 'Voter Management',
                'items' => [
                    ['label' => 'Voters', 'route' => 'users.index', 'icon' => 'fas fa-user-check', 'active' => ['users.*'], 'permission' => 'voters.view'],
                    ['label' => 'Voter Statistics', 'route' => 'dashboard.stats', 'icon' => 'fas fa-chart-pie', 'active' => ['dashboard.stats'], 'permission' => 'voters.view'],
                    ['label' => 'Voter Locations', 'route' => 'locations.index', 'icon' => 'fas fa-map', 'active' => ['locations.*'], 'permission' => 'voters.view'],
                    ['label' => 'Live Stat Figures', 'route' => 'live-stat-figures.index', 'icon' => 'fas fa-sliders', 'active' => ['live-stat-figures.*'], 'permission' => 'live-stats.view'],
                ],
            ],
            [
                'label' => 'Communications',
                'items' => [
                    ['label' => 'Contact Messages', 'route' => 'contact-messages.index', 'icon' => 'fas fa-envelope', 'active' => ['contact-messages.*'], 'permission' => 'contact-messages.view'],
                    ['label' => 'Voter Messages', 'route' => 'dashboard.messages', 'icon' => 'fas fa-comment-dots', 'active' => ['dashboard.messages', 'messages.*'], 'permission' => 'messages.view'],
                    ['label' => 'Create Message', 'route' => 'messages.create', 'icon' => 'fas fa-paper-plane', 'active' => ['messages.create'], 'permission' => 'messages.create'],
                    ['label' => 'Groups', 'route' => 'groups.create', 'icon' => 'fas fa-users', 'active' => ['groups.*'], 'permission' => 'messages.create'],
                    ['label' => 'SMS Balance Requests', 'route' => 'sms-balance-requests.index', 'icon' => 'fas fa-comment-sms', 'active' => ['sms-balance-requests.*'], 'permission' => 'messages.view'],
                    ['label' => 'Send Emails', 'route' => 'outreach.email', 'icon' => 'fas fa-envelope-open-text', 'active' => ['outreach.email'], 'permission' => 'messages.create'],
                    ['label' => 'Send SMS', 'route' => 'outreach.sms', 'icon' => 'fas fa-paper-plane', 'active' => ['outreach.sms'], 'permission' => 'messages.create'],
                ],
            ],
            [
                'label' => 'Aspirant Campaigns',
                'items' => [
                    ['label' => 'Candidates', 'route' => 'candidates.index', 'icon' => 'fas fa-id-badge', 'active' => ['candidates.*'], 'permission' => 'aspirants.view'],
                    ['label' => 'Duplicates', 'route' => 'candidate-duplicates.index', 'icon' => 'fas fa-clone', 'active' => ['candidate-duplicates.*'], 'permission' => 'aspirants.view'],
                    ['label' => 'Parliamentary Data', 'route' => 'parliament-members.index', 'icon' => 'fas fa-landmark-dome', 'active' => ['parliament-members.*'], 'permission' => 'aspirants.view'],
                    ['label' => 'Positions', 'route' => 'positions.index', 'icon' => 'fas fa-user-tie', 'active' => ['positions.*'], 'permission' => 'aspirants.view'],
                    ['label' => 'Campaign Priorities', 'route' => 'campaign-priority-categories.index', 'icon' => 'fas fa-bullseye', 'active' => ['campaign-priority-categories.*'], 'permission' => 'aspirants.view'],
                    ['label' => 'Campaign Tools', 'route' => 'campaign-tools.index', 'icon' => 'fas fa-bullhorn', 'active' => ['campaign-tools.*'], 'permission' => 'aspirants.view'],
                    ['label' => 'Campaign Tool Requests', 'route' => 'campaign-tool-requests.index', 'icon' => 'fas fa-lightbulb', 'active' => ['campaign-tool-requests.*'], 'permission' => 'campaign-tool-requests.view'],
                    ['label' => 'Support Groups', 'route' => 'support-group-types.index', 'icon' => 'fas fa-people-group', 'active' => ['support-group-types.*'], 'permission' => 'support-groups.view'],
                    ['label' => 'Website Requests', 'route' => 'campaign-website-requests.index', 'icon' => 'fas fa-globe', 'active' => ['campaign-website-requests.*'], 'permission' => 'aspirants.view'],
                    ['label' => 'Website Samples', 'route' => 'campaign-website-samples.index', 'icon' => 'fas fa-images', 'active' => ['campaign-website-samples.*'], 'permission' => 'aspirants.view'],
                ],
            ],
            [
                'label' => 'Aspirant Funding',
                'items' => [
                    ['label' => 'Funding Accounts', 'route' => 'funding.index', 'icon' => 'fas fa-hand-holding-dollar', 'active' => ['funding.index'], 'permission' => 'funding.view'],
                    ['label' => 'Contributions', 'route' => 'funding.contributions', 'icon' => 'fas fa-receipt', 'active' => ['funding.contributions*'], 'permission' => 'funding.view'],
                    ['label' => 'Withdrawals', 'route' => 'funding.withdrawals', 'icon' => 'fas fa-money-bill-transfer', 'active' => ['funding.withdrawals*'], 'permission' => 'funding.view'],
                    ['label' => 'Charges & Fees', 'route' => 'funding.charges', 'icon' => 'fas fa-percent', 'active' => ['funding.charges*'], 'permission' => 'funding.charges'],
                ],
            ],
            [
                'label' => 'Token Management',
                'items' => [
                    ['label' => 'Token Packages', 'route' => 'candidate-token-packages.index', 'icon' => 'fas fa-box', 'active' => ['candidate-token-packages.*'], 'permission' => 'tokens.view'],
                    ['label' => 'Kitty Types', 'route' => 'kitty-types.index', 'icon' => 'fas fa-piggy-bank', 'active' => ['kitty-types.*'], 'permission' => 'tokens.view'],
                    ['label' => 'Token Rates', 'route' => 'candidate-token-rates.index', 'icon' => 'fas fa-sliders', 'active' => ['candidate-token-rates.*'], 'permission' => 'tokens.view'],
                    ['label' => 'Payment Transactions', 'route' => 'candidate-token-purchases.index', 'icon' => 'fas fa-receipt', 'active' => ['candidate-token-purchases.*'], 'permission' => 'tokens.view'],
                    ['label' => 'Token Ledger', 'route' => 'candidate-token-ledger.index', 'icon' => 'fas fa-list', 'active' => ['candidate-token-ledger.*'], 'permission' => 'tokens.view'],
                ],
            ],
            [
                'label' => 'Public Content',
                'items' => [
                    ['label' => 'Frontend Pages', 'route' => 'frontend-pages.index', 'icon' => 'fas fa-file-alt', 'active' => ['frontend-pages.*'], 'permission' => 'frontend-pages.view'],
                    ['label' => 'Home Banners', 'route' => 'hero-banners.index', 'icon' => 'fas fa-images', 'active' => ['hero-banners.*'], 'permission' => 'frontend-pages.view'],
                    ['label' => 'System Socials', 'route' => 'system-socials.index', 'icon' => 'fas fa-share-nodes', 'active' => ['system-socials.*'], 'permission' => 'frontend-pages.view'],
                    ['label' => 'SEO Pages', 'route' => 'seo-pages.index', 'icon' => 'fas fa-magnifying-glass-chart', 'active' => ['seo-pages.*'], 'permission' => 'frontend-pages.view'],
                    ['label' => 'News', 'route' => 'news.index', 'icon' => 'fas fa-newspaper', 'active' => ['news.*'], 'permission' => 'news.view'],
                    ['label' => 'Videos', 'route' => 'videos.index', 'icon' => 'fas fa-video', 'active' => ['videos.index', 'videos.create', 'videos.edit'], 'permission' => 'videos.view'],
                    ['label' => 'Polls', 'route' => 'polls.index', 'icon' => 'fas fa-chart-simple', 'active' => ['polls.*', 'poll-comments.*'], 'permission' => 'polls.view'],
                    ['label' => 'Events', 'route' => 'events.index', 'icon' => 'fas fa-calendar-alt', 'active' => ['events.*'], 'permission' => 'events.view'],
                    ['label' => 'Pages & Links', 'route' => 'links.index', 'icon' => 'fas fa-link', 'active' => ['links.*'], 'permission' => 'links.view'],
                    ['label' => 'Sitemap', 'route' => 'sitemap.admin', 'icon' => 'fas fa-sitemap', 'active' => ['sitemap.*'], 'permission' => 'sitemap.view'],
                    ['label' => 'Add Link/Page', 'route' => 'links.create', 'icon' => 'fas fa-circle-plus', 'active' => ['links.create'], 'permission' => 'links.create'],
                    ['label' => 'Tags', 'route' => 'tags.index', 'icon' => 'fas fa-tags', 'active' => ['tags.*'], 'permission' => 'tags.view'],
                    ['label' => 'Public Pulse', 'route' => 'public-pulse.index', 'icon' => 'fas fa-wave-square', 'active' => ['public-pulse.*'], 'permission' => 'public-pulse.view'],
                    ['label' => 'Popular Content', 'route' => 'admin.popular', 'icon' => 'fas fa-fire', 'active' => ['admin.popular'], 'permission' => 'frontend-pages.view'],
                ],
            ],
            [
                'label' => 'Finance',
                'items' => [
                    ['label' => 'Payment Methods', 'route' => 'payment-methods.index', 'icon' => 'fas fa-credit-card', 'active' => ['payment-methods.*'], 'permission' => 'finance.view'],
                    ['label' => 'Donors', 'route' => 'donors.index', 'icon' => 'fas fa-hand-holding-heart', 'active' => ['donors.*'], 'permission' => 'finance.view'],
                ],
            ],
            [
                'label' => 'Political Structures',
                'items' => [
                    ['label' => 'Political Parties', 'route' => 'political-parties.index', 'icon' => 'fas fa-landmark', 'active' => ['political-parties.*'], 'permission' => 'parties.view'],
                    ['label' => 'Party Access & Claims', 'route' => 'party-management.index', 'icon' => 'fas fa-users-gear', 'active' => ['party-management.*'], 'permission' => 'parties.view'],
                    ['label' => 'Coalitions', 'route' => 'coalitions.index', 'icon' => 'fas fa-handshake', 'active' => ['coalitions.*'], 'permission' => 'parties.view'],
                ],
            ],
            [
                'label' => 'Geography Data',
                'items' => [
                    ['label' => 'Regional Blocs', 'route' => 'blocs.index', 'icon' => 'fas fa-layer-group', 'active' => ['blocs.*'], 'permission' => 'data.view'],
                    ['label' => 'Counties', 'route' => 'counties.index', 'icon' => 'fas fa-map', 'active' => ['counties.*'], 'permission' => 'data.view'],
                    ['label' => 'Constituencies', 'route' => 'constituencies.index', 'icon' => 'fas fa-map-marker-alt', 'active' => ['constituencies.*'], 'permission' => 'data.view'],
                    ['label' => 'Wards', 'route' => 'wards.index', 'icon' => 'fas fa-location-dot', 'active' => ['wards.*'], 'permission' => 'data.view'],
                    ['label' => 'Polling Stations', 'route' => 'dashboard.stations', 'icon' => 'fas fa-building-flag', 'active' => ['dashboard.stations', 'stations.*'], 'permission' => 'data.view'],
                ],
            ],
            [
                'label' => 'System Settings',
                'items' => [
                    ['label' => 'SMTP Settings', 'route' => 'admin.smtp', 'icon' => 'fas fa-envelope-circle-check', 'active' => ['admin.smtp'], 'permission' => 'settings.view'],
                    ['label' => 'Email Notifications', 'route' => 'notification-emails.index', 'icon' => 'fas fa-bell', 'active' => ['notification-emails.*'], 'permission' => 'settings.view'],
                    ['label' => 'reCAPTCHA Settings', 'route' => 'admin.recaptcha', 'icon' => 'fas fa-robot', 'active' => ['admin.recaptcha'], 'permission' => 'settings.view'],
                    ['label' => 'Tracking & Ads', 'route' => 'admin.tracking', 'icon' => 'fas fa-rectangle-ad', 'active' => ['admin.tracking'], 'permission' => 'settings.view'],
                    ['label' => 'Spam Filter Hub', 'route' => 'spam-filter.index', 'icon' => 'fas fa-shield-halved', 'active' => ['spam-filter.*'], 'permission' => 'settings.view'],
                    ['label' => 'Audit Log', 'route' => 'audits.index', 'icon' => 'fas fa-clock-rotate-left', 'active' => ['audits.*'], 'permission' => 'audit.superadmin', 'superadmin_only' => true],
                    ['label' => 'Admins, Roles & Permissions', 'route' => 'user-access.index', 'icon' => 'fas fa-user-shield', 'active' => ['user-access.*'], 'permission' => 'user-access.view'],
                ],
            ],
        ],
    ],
];
