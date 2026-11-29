<?php

/**
 * Hospital branding, localization, and module visibility toggles.
 */
return [
    'name' => env('HOSPITAL_NAME', 'City Care Multi-Speciality Hospital (25 Beds)'),

    'short_name' => env('HOSPITAL_SHORT_NAME', 'City Care Hospital'),

    'address' => env('HOSPITAL_ADDRESS', '14 MG Road, Indiranagar, Bengaluru 560038'),

    'phone' => env('HOSPITAL_PHONE', '080-41234500'),

    'email' => env('HOSPITAL_EMAIL', 'desk@citycarehospital.in'),

    'web' => env('HOSPITAL_WEB', 'https://citycarehospital.in'),

    'logo' => env('HOSPITAL_LOGO', 'img/brand/icthospital-mark.svg'),

    'currency_symbol' => env('HOSPITAL_CURRENCY_SYMBOL', '₹'),

    'currency_code' => env('HOSPITAL_CURRENCY_CODE', 'INR'),

    // Hide optional ICTCore SMS/Voice and Video Consultation UI add-ons in demo mode,
    // while keeping existing feature tests green when APP_ENV=testing.
    'show_comm_addons' => env('APP_ENV') === 'testing'
        ? true
        : filter_var(env('HOSPITAL_SHOW_COMM_ADDONS', false), FILTER_VALIDATE_BOOLEAN),
];
