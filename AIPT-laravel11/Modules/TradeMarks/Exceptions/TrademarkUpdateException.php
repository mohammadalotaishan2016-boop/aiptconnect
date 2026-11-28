<?php

namespace Modules\TradeMarks\Exceptions;

/**
 * Thrown when submitted trademark data is rejected before anything is saved.
 * The message is safe to show to the user.
 */
class TrademarkUpdateException extends \RuntimeException
{
}
