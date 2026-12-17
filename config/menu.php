<?php

return [
    'frontend' => [
        // [
        //     'label' => 'About',
        //     'route' => 'about.public',
        //     'active' => ['about.public'],
        // ],
        [
            'label' => 'Voter',
            'children' => [
                ['label' => 'Live stats', 'route' => 'live-stats.public', 'active' => ['live-stats.public']],
                ['label' => 'Download App', 'route' => 'download-app.public', 'active' => ['download-app.public']],
                ['label' => 'Coordinators Guide', 'route' => 'coordinators-guide.public', 'active' => ['coordinators-guide.public']],
            ],
        ],
        [
            'label' => 'Counties',
            'route' => 'counties.public',
            'active' => ['counties.public', 'county.show', 'aspirants.public.county'],
        ],
        [
            'label' => 'Aspirants',
            'route' => 'aspirants.public',
            'active' => ['aspirants.public', 'aspirants.public.*', 'aspirants.show'],
            'dynamic' => 'positions',
            'prepend_children' => [
                [
                    'label' => 'All Aspirants',
                    'route' => 'aspirants.public',
                    'active' => ['aspirants.public', 'aspirants.public.*', 'aspirants.show'],
                ],
            ],
        ],
        [
            'label' => 'News',
            'route' => 'news.public',
            'active' => ['news.public', 'news.public.show'],
        ],
        [
            'label' => 'Videos',
            'route' => 'videos.public',
            'active' => ['videos.public', 'videos.public.*'],
        ],
        [
            'label' => 'Events',
            'route' => 'events.public',
            'active' => ['events.public', 'events.show'],
        ],
        [
            'label' => 'Polls',
            'route' => 'polls.public',
            'active' => ['polls.public', 'poll.show'],
        ],
        [
            'label' => 'Contributions',
            'route' => 'campaign-funds.public',
            'active' => ['campaign-funds.public'],
        ],
        [
            'label' => 'Services',
            'route' => 'campaign-tools.public',
            'active' => ['campaign-tools.public', 'campaign-tools.show'],
            'dynamic' => 'campaign_tools',
        ],
        [
            'label' => 'Parties',
            'route' => 'parties.public',
            'active' => ['parties.public', 'parties.show', 'coalitions.public', 'coalitions.show'],
            'children' => [
                ['label' => 'Coalitions', 'route' => 'coalitions.public', 'active' => ['coalitions.public', 'coalitions.show']],
                ['label' => 'Political parties', 'route' => 'parties.public', 'active' => ['parties.public', 'parties.show']],
                ['label' => 'Partners', 'route' => 'landing', 'fragment' => 'partners'],
            ],
        ],
        [
            'label' => 'Contacts',
            'route' => 'contact.public',
            'active' => ['contact.public'],
        ],
    ],
];
