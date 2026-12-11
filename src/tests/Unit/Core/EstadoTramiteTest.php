<?php

namespace Tests\Unit\Core;

use App\Core\Enums\EstadoTramite as E;
use App\Core\Enums\Permiso as P;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Matriz completa de transiciones: 7 estados acordados en la reunión (S1-03, docs/05).
 */
class EstadoTramiteTest extends TestCase
{
    /** Transición => permiso. Lo marcado (P17) es provisional hasta la entrevista S1-10. */
    private const PERMITIDAS = [
        'recibido>en_revision' => P::TramitesTomarRevision,
        'recibido>rechazado' => P::TramitesValidar,
        'recibido>cancelado' => P::TramitesCancelar,                       // P17
        'en_revision>espera_informacion' => P::TramitesPedirInformacion,
        'en_revision>listo_para_entrega' => P::TramitesValidar,
        'en_revision>rechazado' => P::TramitesValidar,
        'en_revision>cancelado' => P::TramitesCancelar,                    // P17
        'espera_informacion>en_revision' => P::TramitesCompletarInformacion,
        'espera_informacion>cancelado' => P::TramitesCancelar,             // P17
        'listo_para_entrega>entregado' => P::TramitesEntregar,
    ];

    /**
     * @return array<string, array{E, E}>
     */
    public static function todas(): array
    {
        $casos = [];
        foreach (E::cases() as $de) {
            foreach (E::cases() as $a) {
                $casos["{$de->value} → {$a->value}"] = [$de, $a];
            }
        }

        return $casos;
    }

    public function test_son_exactamente_siete_estados(): void
    {
        $this->assertSame(
            ['recibido', 'en_revision', 'espera_informacion', 'listo_para_entrega', 'entregado', 'rechazado', 'cancelado'],
            E::valores(),
        );
    }

    #[DataProvider('todas')]
    public function test_matriz_de_transiciones_y_permisos(E $de, E $a): void
    {
        $esperado = self::PERMITIDAS["{$de->value}>{$a->value}"] ?? null;

        $this->assertSame($esperado !== null, $de->puedeIrA($a));
        $this->assertSame($esperado, $de->permisoPara($a));
    }

    public function test_estados_finales(): void
    {
        foreach (E::cases() as $estado) {
            $esFinal = in_array($estado, [E::Entregado, E::Rechazado, E::Cancelado], true);
            $this->assertSame($esFinal, $estado->esFinal(), $estado->value);
        }
    }

    public function test_motivo_obligatorio_al_rechazar_pedir_informacion_y_cancelar(): void
    {
        foreach (E::cases() as $estado) {
            $exige = in_array($estado, [E::Rechazado, E::EsperaInformacion, E::Cancelado], true);
            $this->assertSame($exige, $estado->requiereMotivo(), $estado->value);
        }
    }

    public function test_desde_listo_para_entrega_no_se_cancela(): void
    {
        // El documento ya se emitió; cancelarlo requeriría revocarlo (M4). Provisional P17.
        $this->assertFalse(E::ListoParaEntrega->puedeIrA(E::Cancelado));
    }
}
