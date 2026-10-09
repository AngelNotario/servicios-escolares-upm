<?php

namespace Tests\Unit\Core;

use App\Core\Enums\EstadoTramite as E;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Matriz completa de transiciones acordada en S1-03.
 */
class EstadoTramiteTest extends TestCase
{
    /**
     * @return array<string, array{E, E, bool}>
     */
    public static function transiciones(): array
    {
        $permitidas = [
            [E::Recibido, E::EnRevision],
            [E::Recibido, E::Rechazado],
            [E::EnRevision, E::Listo],
            [E::EnRevision, E::Rechazado],
            [E::Listo, E::Entregado],
        ];

        $casos = [];
        foreach (E::cases() as $de) {
            foreach (E::cases() as $a) {
                $esperado = in_array([$de, $a], $permitidas, true);
                $casos["{$de->value} → {$a->value}"] = [$de, $a, $esperado];
            }
        }

        return $casos;
    }

    #[DataProvider('transiciones')]
    public function test_matriz_de_transiciones(E $de, E $a, bool $esperado): void
    {
        $this->assertSame($esperado, $de->puedeIrA($a));
    }

    public function test_entregado_y_rechazado_son_finales(): void
    {
        $this->assertTrue(E::Entregado->esFinal());
        $this->assertTrue(E::Rechazado->esFinal());
        $this->assertFalse(E::Recibido->esFinal());
    }

    public function test_solo_el_rechazo_exige_motivo(): void
    {
        foreach (E::cases() as $estado) {
            $this->assertSame($estado === E::Rechazado, $estado->requiereMotivo(), $estado->value);
        }
    }
}
