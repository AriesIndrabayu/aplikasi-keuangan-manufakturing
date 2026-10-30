<?php

declare(strict_types=1);

return [
    'urls' => array_values(
        array_filter(
            array_map(
                'trim',
                explode(',', (string) env('FRONTEND_URLS', ''))
            )
        )
    ),
];
