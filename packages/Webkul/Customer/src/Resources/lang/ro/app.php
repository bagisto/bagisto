<?php

return [
    'validations' => [
        'allowed-country' => [
            'not-allowed' => 'Acest magazin nu acceptă adrese din țara selectată.',
        ],

        'captcha' => [
            'captcha' => 'Ceva nu a mers bine! Vă rugăm să încercați din nou.',
            'required' => 'Vă rugăm să selectați CAPTCHA',
        ],

        'vat-id' => [
            'invalid-format' => 'Format cod fiscal invalid',
        ],
    ],
];
