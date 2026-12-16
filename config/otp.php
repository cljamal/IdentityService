<?php

return [

    /*
    | How phone OTP codes reach the user: "ucaller" (flash call, the code is
    | the last 4 digits of the calling number) or "log" (writes the SMS text
    | to the log; local dev and tests).
    */
    'driver' => env('OTP_DRIVER', 'ucaller'),

    /*
    | Numbers that always get code 1111 and no real delivery (store review,
    | QA). Comma-separated, any format: OTP_TEST_PHONES=+998901234567,998...
    */
    'test_phones' => array_values(array_filter(array_map(
        fn ($p) => preg_replace('/\D/', '', $p),
        explode(',', (string) env('OTP_TEST_PHONES', '')),
    ))),

    'ucaller' => [
        'service_id' => env('UCALLER_SERVICE_ID'),
        'key' => env('UCALLER_KEY'),
        'url' => env('UCALLER_URL', 'https://api.ucaller.ru/v1.0'),
    ],

];
