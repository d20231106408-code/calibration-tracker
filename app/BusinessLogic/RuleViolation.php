<?php
/**
 * BUSINESS LOGIC LAYER
 * Raised when an action breaks a business rule (wrong owner, record
 * no longer Pending, record not found...). Carries an HTTP status code.
 */

declare(strict_types=1);

namespace App\BusinessLogic;

use RuntimeException;

final class RuleViolation extends RuntimeException
{
    /** @var int */
    private $httpStatus;

    public function __construct(string $message, int $httpStatus = 409)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }
}
