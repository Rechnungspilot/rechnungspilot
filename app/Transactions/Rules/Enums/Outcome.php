<?php

namespace App\Transactions\Rules\Enums;

enum Outcome
{
    case Assigned;
    case InvalidAmount;
    case Ambiguous;
    case AssignPayment;
    case CreateExpense;
    case MissingInvoice;
}
