<?php

namespace App\Enums;

enum LienParente: string
{
    case PERE = 'pere';
    case MERE = 'mere';
    case TUTEUR = 'tuteur';
    case AUTRE = 'autre';
}
