<?php

// চাবি (key) কখনো কোডে নয়; সব .env থেকে আসে
return [
    'store_id'       => env('SSLCOMMERZ_STORE_ID'),
    'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
    'sandbox'        => filter_var(env('SSLCOMMERZ_SANDBOX', true), FILTER_VALIDATE_BOOLEAN),
    // পেমেন্টের পর কাস্টমারকে ওয়েবসাইটের (Vue) এই ঠিকানায় ফেরত পাঠানো হয়
    'frontend_url'   => rtrim(env('STOREFRONT_URL', 'http://localhost:5173'), '/'),
];
