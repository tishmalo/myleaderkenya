<?php

return [
    /*
    | Largest video file an admin may upload, in megabytes. PHP's own
    | upload_max_filesize and post_max_size (and the web server's body limit)
    | must allow at least this much, or the upload fails before Laravel.
    */
    'max_upload_mb' => (int) env('VIDEO_MAX_UPLOAD_MB', 200),

    // Videos on each page of the public timeline.
    'per_page' => 24,
];
