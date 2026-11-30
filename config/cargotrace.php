<?php

return [
    'delay_threshold_low' => (int) env('DELAY_THRESHOLD_LOW', 6),
    'delay_threshold_medium' => (int) env('DELAY_THRESHOLD_MEDIUM', 24),
    'supported_locales' => ['id', 'en'],
    'default_locale' => 'id',
];
