<?php

return [
    'advertising' => [
        'enabled' => filter_var(env('MODULE_ADVERTISING_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    ],
];
