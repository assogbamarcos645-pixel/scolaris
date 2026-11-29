<?php

namespace App\Enums;

enum ModePaiement: string
{
    case ESPECES = 'especes';
    case MOBILE_MONEY = 'mobile_money';
    case VIREMENT = 'virement';
    case CHEQUE = 'cheque';
}
