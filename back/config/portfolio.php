<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Owner
    |--------------------------------------------------------------------------
    | Where new contact-form messages are emailed to.
    */
    'owner_email' => env('PORTFOLIO_OWNER_EMAIL', env('MAIL_FROM_ADDRESS')),

    // Shown in the header of the emails.
    'brand' => env('PORTFOLIO_BRAND', 'Sherif Ashraf'),
    'brand_ar' => env('PORTFOLIO_BRAND_AR', 'شريف أشرف'),

    // Confirm to visitors that their message arrived.
    'auto_reply' => (bool) env('PORTFOLIO_AUTO_REPLY', true),
    // Tell them again when the owner marks their message as read.
    'read_reply' => (bool) env('PORTFOLIO_READ_REPLY', true),

    /*
    |--------------------------------------------------------------------------
    | Frontend
    |--------------------------------------------------------------------------
    | Comma-separated list is allowed. Also used by CORS (config/cors.php).
    */
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    // The built site: Laravel serves project pages by filling front/dist/project.html.
    'front_dist' => env('PORTFOLIO_FRONT_DIST', base_path('../front/dist')),

    /*
    |--------------------------------------------------------------------------
    | Public API paging
    |--------------------------------------------------------------------------
    */
    'projects' => [
        // page size of the public list when the site doesn't ask for one (?per_page=)
        'per_page' => (int) env('PORTFOLIO_PUBLIC_PER_PAGE', 24),
        'max_per_page' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard paging
    |--------------------------------------------------------------------------
    | The dashboard lets the owner pick the page size (?per_page=) up to the max.
    */
    'admin' => [
        'per_page' => 20,
        'max_per_page' => 100,
    ],

];
