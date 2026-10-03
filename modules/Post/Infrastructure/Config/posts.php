<?php

return [

    'video' => [
        /*
         * Sites whose videos may be linked in video posts, subdomains included (www., m., player.).
         * Comma-separated; an empty value allows any https URL.
         */
        'allowed_hosts' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('POST_VIDEO_ALLOWED_HOSTS', 'youtube.com,youtu.be,vimeo.com')),
        ))),
    ],

    'counters' => [
        /*
         * Seconds a cached like or comment count lives before it is recounted from the rows (D15.1). Bounds the
         * drift a lost cache update can cause.
         */
        'ttl' => (int) env('POST_COUNTERS_TTL', 3600),
    ],

];
