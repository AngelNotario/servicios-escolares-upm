<?php

namespace App\Modules\Academico\Services;

use Illuminate\Support\Facades\DB;

/**
 * Lectura de `parametros_academicos` (regla 14: umbrales y plazos nunca fijos en el código).
 * Hoy se leen los valores generales (sin plan ni periodo); cuando haya valores por periodo
 * o por plan, se resuelve aquí sin tocar a quien los usa.
 */
class ParametrosAcademicos
{
    /** @var array<string, string|null> */
    private array $cache = [];

    public function valor(string $clave): ?string
    {
        if (! array_key_exists($clave, $this->cache)) {
            $this->cache[$clave] = DB::table('parametros_academicos')
                ->where('clave', $clave)
                ->whereNull('plan_estudio_id')
                ->whereNull('vigente_desde_periodo_id')
                ->value('valor');
        }

        return $this->cache[$clave];
    }

    public function numero(string $clave): ?float
    {
        $valor = $this->valor($clave);

        return $valor === null || $valor === '' ? null : (float) $valor;
    }

    public function entero(string $clave): ?int
    {
        $valor = $this->numero($clave);

        return $valor === null ? null : (int) $valor;
    }

    /** Escala máxima y mínima aprobatoria (P24). Ambas hacen falta para capturar calificaciones. */
    public function escalaDefinida(): bool
    {
        return $this->numero('escala_calificacion_maxima') !== null
            && $this->numero('calificacion_minima_aprobatoria') !== null;
    }

    public function olvidar(): void
    {
        $this->cache = [];
    }
}
