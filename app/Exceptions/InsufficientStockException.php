<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when item stock is insufficient during atomic order approval (FR-14, NFR-07).
 */
class InsufficientStockException extends RuntimeException
{
    public function __construct(
        public readonly string $itemName,
        public readonly int $availableQty,
    ) {
        parent::__construct(sprintf(
            'Insufficient stock for %s (available: %d).',
            $itemName,
            $availableQty,
        ));
    }
}
