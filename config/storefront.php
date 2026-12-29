<?php

return [
    // ইমেইলের রিসেট লিংক ওয়েবসাইটের (Vue) যে ঠিকানায় খুলবে
    'url' => rtrim(env('STOREFRONT_URL', 'http://localhost:5173'), '/'),
    'reset_minutes' => 60,
];
