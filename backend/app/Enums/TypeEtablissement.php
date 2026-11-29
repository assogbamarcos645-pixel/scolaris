<?php

namespace App\Enums;

enum TypeEtablissement: string
{
    case CEG = 'ceg';
    case CPEG = 'cpeg';
    case LYCEE = 'lycee';
    case AUTRE = 'autre';
}
