<?php

namespace App\Enums;

enum ExpenseStatus: string
{
    case Planned = 'planned';
    case Paid = 'paid';
}
