<?php

namespace App\Enums;

/**
 * The life of a bill, in order.
 */
enum BillStatus: string
{
    case Processing = 'processing'; // the AI is reading the photo
    case Review = 'review';         // the host checks the items
    case Open = 'open';             // friends pick what they ate
    case Locked = 'locked';         // amounts are final, people pay
}
