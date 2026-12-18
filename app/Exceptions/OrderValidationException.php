<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when an order cannot be approved or rejected due to status or expiration rules (FR-14, FR-15).
 */
class OrderValidationException extends RuntimeException {}
