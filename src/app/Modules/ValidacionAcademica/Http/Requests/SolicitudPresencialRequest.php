<?php

namespace App\Modules\ValidacionAcademica\Http\Requests;

use App\Core\Enums\Permiso;
use App\Modules\Solicitudes\Http\Requests\SolicitudIngresoRequest;

/**
 * Mismas validaciones que la solicitud en línea; la captura el personal de Servicios Escolares.
 */
class SolicitudPresencialRequest extends SolicitudIngresoRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permiso::TramitesCapturarPresencial->value);
    }

    public function messages(): array
    {
        return parent::messages() + [
            'privacidad.accepted' => 'Confirma que el aspirante revisó sus datos y aceptó el aviso de privacidad.',
        ];
    }
}
