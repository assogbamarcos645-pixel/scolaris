<?php

namespace App\Enums;

enum TypeInscription: string
{
    case NOUVELLE = 'nouvelle';
    case REINSCRIPTION = 'reinscription';
    case REDOUBLEMENT = 'redoublement';
    case TRANSFERT = 'transfert';
}
