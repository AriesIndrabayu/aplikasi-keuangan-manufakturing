<?php

namespace App\Services\Foundation;

class FoundationTestService
{
    public function process(array $data): array
    {
        return [
            'message' => $data['message'],
            'processed' => true,
        ];
    }
}
