<?php

namespace App\Enums;

enum PaymentChannelType: string
{
    case Gcash = 'gcash';
    case Maya = 'maya';
    case BankTransfer = 'bank_transfer';
}
