<?php

namespace DVB\Core\SDK\DTOs;

class VersionResponseDTO
{
    public function __construct(
        public readonly int $code,
        public readonly string $message,
        public readonly VersionDataDTO $data,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['code'] ?? 0,
            $data['message'] ?? '',
            VersionDataDTO::fromArray($data['data'] ?? [])
        );
    }
}