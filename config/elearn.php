<?php

/**
 * ការកំណត់ផ្សេងៗរបស់ eLearn
 */
return [

    // តំណបណ្តាញសង្គមក្នុង Footer — ទុកទទេ = មិនបង្ហាញ icon នោះ
    'social' => [
        'facebook' => env('ELEARN_FACEBOOK_URL'),
        'telegram' => env('ELEARN_TELEGRAM_URL'),
        'youtube'  => env('ELEARN_YOUTUBE_URL'),
    ],

    // អ៊ីមែលទំនាក់ទំនងជំនួយ (បង្ហាញក្នុងទំព័រ Help) — ទុកទទេ = មិនបង្ហាញ
    'support_email' => env('ELEARN_SUPPORT_EMAIL'),

];
