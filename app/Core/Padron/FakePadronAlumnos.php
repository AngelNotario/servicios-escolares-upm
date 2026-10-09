<?php

namespace App\Core\Padron;

use App\Core\Contracts\PadronAlumnosContract;
use App\Core\Dto\AlumnoPadron;
use App\Core\Dto\CalificacionPadron;
use App\Core\Enums\EstatusAcademico;

/**
 * Padrón con DATOS FICTICIOS para desarrollo y pruebas mientras no hay acceso al real (S2-06).
 * Ninguna persona real: nombres y CURP inventados con formato válido.
 *
 * El estatus aquí es un dato fijo del ejemplo, NO un cálculo: el criterio real de
 * promovido / no promovido sigue pendiente (P10).
 */
class FakePadronAlumnos implements PadronAlumnosContract
{
    /** @var array<string, array{alumno: AlumnoPadron, estatus: EstatusAcademico, calificaciones: list<CalificacionPadron>}> */
    private array $alumnos;

    public function __construct()
    {
        $this->alumnos = [
            'DEMO0001' => [
                'alumno' => new AlumnoPadron('DEMO0001', 'Alumna Demo Uno', 'Ingeniería en Software', 4, 'XEXX010101MDFXXX01'),
                'estatus' => EstatusAcademico::Promovido,
                'calificaciones' => [
                    new CalificacionPadron('MAT-101', 'Materia de ejemplo A', 9.0, true),
                    new CalificacionPadron('MAT-102', 'Materia de ejemplo B', 8.5, true),
                ],
            ],
            'DEMO0002' => [
                'alumno' => new AlumnoPadron('DEMO0002', 'Alumno Demo Dos', 'Ingeniería Financiera', 2, 'XEXX010101HDFXXX02'),
                'estatus' => EstatusAcademico::NoPromovido,
                'calificaciones' => [
                    new CalificacionPadron('MAT-101', 'Materia de ejemplo A', 5.0, false),
                    new CalificacionPadron('MAT-102', 'Materia de ejemplo B', 7.0, true),
                ],
            ],
        ];
    }

    public function alumnoPorMatricula(string $matricula): ?AlumnoPadron
    {
        return $this->alumnos[$matricula]['alumno'] ?? null;
    }

    public function calificaciones(string $matricula, string $periodo): array
    {
        return $this->alumnos[$matricula]['calificaciones'] ?? [];
    }

    public function estatusAcademico(string $matricula, string $periodo): EstatusAcademico
    {
        return $this->alumnos[$matricula]['estatus'] ?? EstatusAcademico::SinDatos;
    }
}
