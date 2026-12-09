<?php

return [
    'token' => env('TRASYS_FVP_INTAKE_TOKEN'),
    'owner' => env('TRASYS_FVP_CRM_OWNER'),
    'source' => env('TRASYS_FVP_CRM_SOURCE'),
    'type' => env('TRASYS_FVP_CRM_TYPE'),
    'pipeline' => env('TRASYS_FVP_CRM_PIPELINE'),
    'stage' => env('TRASYS_FVP_CRM_STAGE'),
    'campaigns' => [
        'li-bolletta' => 'LinkedIn · Bolletta',
        'fb-autoconsumo' => 'Facebook · Autoconsumo',
        'ig-tetto' => 'Instagram · Copertura',
        'li-bolletta-ads' => 'LinkedIn Ads · Bolletta',
        'fb-autoconsumo-ads' => 'Facebook Ads · Autoconsumo',
        'ig-tetto-ads' => 'Instagram Ads · Copertura',
    ],
];
