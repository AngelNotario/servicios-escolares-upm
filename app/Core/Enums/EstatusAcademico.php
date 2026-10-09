<?php

namespace App\Core\Enums;

enum EstatusAcademico: string
{
    case Promovido = 'promovido';
    case NoPromovido = 'no_promovido';
    case SinDatos = 'sin_datos';
}
