<?php

namespace App\Core\Contracts;

use App\Core\Dto\DocumentoEmitidoDto;
use App\Core\Models\Tramite;
use App\Models\User;

/**
 * M4 · Emisión y verificación de documentos (S1-06, ADR-002). Implementación prevista en Sprint 5:
 * App\Modules\Documentos\Services\EmisionDocumentoService.
 */
interface EmisionDocumentoContract
{
    public function emitir(Tramite $tramite, string $tipo, User $emisor): DocumentoEmitidoDto;

    public function verificarPorCodigo(string $codigo): ?DocumentoEmitidoDto;

    /** Calcula el SHA-256 del archivo subido y lo busca entre los documentos emitidos. */
    public function verificarPorArchivo(string $rutaTemporal): ?DocumentoEmitidoDto;
}
