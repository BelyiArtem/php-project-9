<?php

namespace App;

use Carbon\Carbon;

class UrlCheck
{
    public function __construct(
        public ?int $id = null,
        public ?int $urlId = null,
        public ?int $statusCode = null,
        public ?string $h1 = null,
        public ?string $title = null,
        public ?string $description = null,
        public ?string $createdAt = null
    ) {
    }

    public static function fromArray(array $postData): self
    {
        return new self(
            id: $postData['id'] ?? null,
            urlId: $postData['url_id'] ?? null,
            statusCode: $postData['status_code'] ?? null,
            h1: $postData['h1'] ?? null,
            title: $postData['title'] ?? null,
            description: $postData['description'] ?? null,
            createdAt: $postData['created_at'] ?? null,
        );
    }

    public function getFormattedCreatedAt(): string
    {
        return Carbon::parse($this->createdAt)->translatedFormat('Y-m-d h:i:s');
    }
}
