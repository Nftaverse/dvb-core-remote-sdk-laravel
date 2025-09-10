<?php

namespace DVB\Core\SDK\DTOs;

class VersionDataDTO
{
    public function __construct(
        public readonly string $api_version,
        public readonly string $core_version,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['api_version'] ?? '',
            $data['core_version'] ?? ''
        );
    }
}