<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\CashManagement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentSequenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $prefix = (string) $this->document_type;

        return [
            'id' => $this->id,
            'document_type' => $this->document_type,
            'document_year' => (int) $this->document_year,
            'last_number' => (int) $this->last_number,
            'next_number' => (int) $this->last_number + 1,
            'last_document_number' => (int) $this->last_number > 0
                ? sprintf('%s-%04d-%06d', $prefix, $this->document_year, $this->last_number)
                : null,
            'next_document_number' => sprintf(
                '%s-%04d-%06d',
                $prefix,
                $this->document_year,
                (int) $this->last_number + 1
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
