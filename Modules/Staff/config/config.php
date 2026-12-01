<?php

return [
    'name' => 'Staff',

    'birthday_sms_enabled' => env('STAFF_BIRTHDAY_SMS_ENABLED', true),

    'birthday_sms_message' => env('STAFF_BIRTHDAY_SMS_MESSAGE', 'Happy Birthday {name}, on behalf of the management and team, we celebrate you today. Thank you for your dedication and contribution. Best wishes!'),
];
