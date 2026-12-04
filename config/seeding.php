<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seeded Privileged Accounts
    |--------------------------------------------------------------------------
    |
    | Credentials used by DatabaseSeeder to create the initial staff and
    | administrator accounts. Passwords are intentionally left empty so no
    | credential value is committed; the seeder generates a temporary one
    | and prints it to the console when these entries are unset.
    |
    */

    'staff' => [
        'username' => env('SEED_STAFF_USERNAME', 'staff'),
        'full_name' => env('SEED_STAFF_FULL_NAME', 'Seeded Staff'),
        'email' => env('SEED_STAFF_EMAIL'),
        'password' => env('SEED_STAFF_PASSWORD'),
    ],

    'admin' => [
        'username' => env('SEED_ADMIN_USERNAME', 'admin'),
        'full_name' => env('SEED_ADMIN_FULL_NAME', 'Seeded Admin'),
        'email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],

];
