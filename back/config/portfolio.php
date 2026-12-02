<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Owner
    |--------------------------------------------------------------------------
    | Where new contact-form messages are emailed to.
    */
    'owner_email' => env('PORTFOLIO_OWNER_EMAIL', env('MAIL_FROM_ADDRESS')),

    // Shown in the header of notification emails.
    'brand' => env('PORTFOLIO_BRAND', 'Sherif Ashraf'),

    /*
    |--------------------------------------------------------------------------
    | Frontend
    |--------------------------------------------------------------------------
    | Comma-separated list is allowed. Also used by CORS (config/cors.php).
    */
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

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
