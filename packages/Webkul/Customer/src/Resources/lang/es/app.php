<?php

return [
    'validations' => [
        'allowed-country' => [
            'not-allowed' => 'Esta tienda no acepta direcciones en el país seleccionado.',
        ],

        'captcha' => [
            'captcha' => '¡Algo salió mal! Inténtalo de nuevo.',
            'required' => 'Seleccione CAPTCHA',
        ],

        'vat-id' => [
            'invalid-format' => 'Formato de número de identificación fiscal inválido',
        ],
    ],
];
