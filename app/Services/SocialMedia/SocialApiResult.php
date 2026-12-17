<?php

namespace App\Services\SocialMedia;

use App\Enums\SyncLogStatus;

readonly class SocialApiResult
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public bool $success,
        public SyncLogStatus $status,
        public array $data = [],
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
        public ?int $retryAfterSeconds = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function ok(array $data = []): self
    {
        return new self(
            success: true,
            status: SyncLogStatus::Success,
            data: $data,
        );
    }

    public static function failure(
        SyncLogStatus $status,
        string $errorMessage,
        ?string $errorCode = null,
        ?int $retryAfterSeconds = null,
    ): self {
        return new self(
            success: false,
            status: $status,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
            retryAfterSeconds: $retryAfterSeconds,
        );
    }
}
