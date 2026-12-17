<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;

/**
 * A change that breaks a business rule (invalid bug transition, removing the last admin...).
 * The message is safe to show to the user.
 */
final class BusinessRuleException extends DomainException
{
}
