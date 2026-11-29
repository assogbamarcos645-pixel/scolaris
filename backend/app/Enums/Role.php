<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'admin';
    case DIRECTEUR = 'directeur';
    case ENSEIGNANT = 'enseignant';
    case PARENT = 'parent';
}
