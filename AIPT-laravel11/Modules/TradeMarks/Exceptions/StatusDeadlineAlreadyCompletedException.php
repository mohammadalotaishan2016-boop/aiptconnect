<?php

namespace Modules\TradeMarks\Exceptions;

use RuntimeException;

/**
 * The status deadline was completed by someone else between loading the page and saving.
 * The controller turns it into an HTTP 409.
 */
class StatusDeadlineAlreadyCompletedException extends RuntimeException
{
    public function __construct(string $message = 'This status deadline has already been completed.')
    {
        parent::__construct($message);
    }
}
