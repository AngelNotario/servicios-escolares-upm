<?php

namespace App\Core\Enums;

enum EjeTramite: string
{
    case Ingreso = 'ingreso';
    case Reinscripcion = 'reinscripcion';
    case Calificaciones = 'calificaciones';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ingreso => 'Ingreso',
            self::Reinscripcion => 'Reinscripción',
            self::Calificaciones => 'Calificaciones',
        };
    }

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(fn (self $e) => $e->value, self::cases());
    }
}
