<?php

namespace App;

use Carbon\Carbon;

class Url
{
    public function __construct(
        public ?int $id = null,
        public ?string $name = null,
        public ?string $createdAt = null
    ) {
    }

    public static function fromArray(array $postData): self
    {
        return new self(
            id: $postData['id'] ?? null,
            name: $postData['name'] ?? null,
            createdAt: $postData['created_at'] ?? null,
        );
    }

    public function getFormattedCreatedAt(): string
    {
        return Carbon::parse($this->createdAt)->translatedFormat('Y-m-d h:i:s');
    }
}
