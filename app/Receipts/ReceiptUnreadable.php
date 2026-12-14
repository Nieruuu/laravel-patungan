<?php

namespace App\Receipts;

use RuntimeException;

/**
 * The receipt photo could not be read, so the host fills it in by hand.
 */
class ReceiptUnreadable extends RuntimeException {}
