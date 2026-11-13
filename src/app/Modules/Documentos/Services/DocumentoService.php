<?php

namespace App\Modules\Documentos\Services;

use App\Models\Documento;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Models\VerificacionDocumento;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Módulo 4 · Recepción y verificación de documentos.
 * - Los archivos van al disco privado (`local` → storage/app/private), nunca a public/.
 * - Se guarda el SHA-256 del archivo para detectar duplicados y alteraciones.
 * - Cada revisión queda en `verificaciones_documento` (solo inserción).
 */
class DocumentoService
{
    public const DISCO = 'local';

    public const MIMES = ['application/pdf', 'image/jpeg', 'image/png'];

    public const MAX_KB = 5120;

    public function recibir(Persona $persona, TipoDocumento $tipo, UploadedFile $archivo, string $origenTipo, int $origenId, User $subidoPor): Documento
    {
        $vigente = Documento::query()
            ->where('persona_id', $persona->id)
            ->where('tipo_documento_id', $tipo->id)
            ->where('origen_tipo', $origenTipo)
            ->where('origen_id', $origenId)
            ->whereIn('estado', ['pendiente', 'valido'])
            ->exists();
        if ($vigente) {
            throw ValidationException::withMessages([
                'archivo' => 'Ya entregaste este documento y está en revisión o validado. Solo puedes volver a subirlo si tiene observaciones.',
            ]);
        }

        $sha = hash_file('sha256', $archivo->getRealPath());
        $extension = $archivo->guessExtension() ?: 'bin';
        $ruta = $archivo->storeAs("documentos/{$persona->uuid}", Str::uuid().'.'.$extension, self::DISCO);

        if ($ruta === false) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo guardar el archivo. Intenta de nuevo.']);
        }

        return Documento::create([
            'persona_id' => $persona->id,
            'tipo_documento_id' => $tipo->id,
            'origen_tipo' => $origenTipo,
            'origen_id' => $origenId,
            'ruta' => $ruta,
            'mime' => (string) $archivo->getMimeType(),
            'tamano' => (int) $archivo->getSize(),
            'sha256' => $sha,
            'estado' => 'pendiente',
            'subido_por' => $subidoPor->id,
        ]);
    }

    /**
     * @param  'valido'|'rechazado'  $resultado
     */
    public function verificar(Documento $documento, string $resultado, ?string $observacion, User $por): Documento
    {
        $observacion = $observacion !== null ? trim($observacion) : null;
        if ($resultado === 'rechazado' && ($observacion === null || $observacion === '')) {
            throw ValidationException::withMessages(['observacion' => 'Indica qué debe corregir el aspirante.']);
        }

        return DB::transaction(function () use ($documento, $resultado, $observacion, $por): Documento {
            $actual = Documento::query()->whereKey($documento->getKey())->lockForUpdate()->firstOrFail();
            if ($actual->estado !== 'pendiente') {
                throw ValidationException::withMessages(['resultado' => 'Este documento ya fue revisado.']);
            }

            VerificacionDocumento::create([
                'documento_id' => $actual->id,
                'metodo' => 'manual',
                'resultado' => $resultado,
                'detalle' => $observacion ? ['observacion' => $observacion] : null,
                'verificado_por' => $por->id,
            ]);

            $actual->estado = $resultado;
            $actual->save();

            return $actual;
        });
    }

    public function existeArchivo(Documento $documento): bool
    {
        return Storage::disk(self::DISCO)->exists($documento->ruta);
    }
}
