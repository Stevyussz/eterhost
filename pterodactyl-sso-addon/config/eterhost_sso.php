<?php

return [
    /*
    |--------------------------------------------------------------------------
    | EterHost 1-Click SSO Configuration (Pterodactyl Panel Side)
    |--------------------------------------------------------------------------
    | Place this file at: /var/www/pterodactyl/config/eterhost_sso.php
    | Set ETERHOST_PTERO_SSO_ENABLED=true and the EXACT SAME 32+ char
    | ETERHOST_PTERO_SSO_SECRET in both Paymenter .env and Pterodactyl .env.
    */
    'enabled' => filter_var(env('ETERHOST_PTERO_SSO_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'secret' => trim((string) env('ETERHOST_PTERO_SSO_SECRET', '')),
    'billing_url' => rtrim((string) env('ETERHOST_BILLING_URL', 'https://billing.eterverse.my.id'), '/'),
];
