<?php

namespace App\Enums;

enum TypeEvaluation: string
{
    case INTERROGATION = 'interrogation';
    case DEVOIR = 'devoir';
    case COMPOSITION = 'composition';
    case EXAMEN_BLANC = 'examen_blanc';
}
