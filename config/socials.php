<?php

/*
| The site's own social accounts, shown on the home page. Each platform has
| the label people see and its Font Awesome icon. "custom" is for any other
| page or link an admin adds.
*/
return [
    'platforms' => [
        'facebook' => ['label' => 'Facebook', 'icon' => 'fab fa-facebook-f'],
        'x' => ['label' => 'X', 'icon' => 'fab fa-x-twitter'],
        'linkedin' => ['label' => 'LinkedIn', 'icon' => 'fab fa-linkedin-in'],
        'instagram' => ['label' => 'Instagram', 'icon' => 'fab fa-instagram'],
        'tiktok' => ['label' => 'TikTok', 'icon' => 'fab fa-tiktok'],
        'youtube' => ['label' => 'YouTube', 'icon' => 'fab fa-youtube'],
        'whatsapp_channel' => ['label' => 'WhatsApp Channel', 'icon' => 'fab fa-whatsapp'],
        'telegram' => ['label' => 'Telegram', 'icon' => 'fab fa-telegram'],
        'threads' => ['label' => 'Threads', 'icon' => 'fab fa-threads'],
        'palscity' => ['label' => 'Palscity', 'icon' => 'fas fa-globe'],
        'custom' => ['label' => 'Other page', 'icon' => 'fas fa-link'],
    ],

    // Platforms listed, ready for a link, on a fresh install.
    'defaults' => ['facebook', 'x', 'linkedin', 'instagram', 'tiktok', 'youtube', 'whatsapp_channel', 'palscity'],
];
