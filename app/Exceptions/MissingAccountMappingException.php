<?php

namespace App\Exceptions;

use RuntimeException;

class MissingAccountMappingException extends RuntimeException
{
    public function __construct(
        public readonly string $mappingKey,
        public readonly array $triedCodes = [],
        public readonly ?int $tenantId = null
    ) {
        $codesText = !empty($triedCodes)
            ? ' Tried fallback codes: [' . implode(', ', $triedCodes) . '].'
            : '';

        $tenantText = $tenantId !== null ? " (tenant #{$tenantId})" : '';

        parent::__construct(
            "Missing account mapping for key '{$mappingKey}'{$tenantText}.{$codesText}"
        );
    }
}
