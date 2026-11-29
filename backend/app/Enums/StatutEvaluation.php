<?php

namespace App\Enums;

enum StatutEvaluation: string
{
    case BROUILLON = 'brouillon';
    case VALIDEE = 'validee';
    case PUBLIEE = 'publiee';
}
