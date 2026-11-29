<?php

namespace App\Enums;

enum TypeEvaluation: string
{
    case INTERROGATION = 'interrogation';
    case DEVOIR = 'devoir';
    case EXAMEN_BLANC = 'examen_blanc';
}
