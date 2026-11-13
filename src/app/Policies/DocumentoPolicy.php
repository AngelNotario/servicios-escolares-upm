<?php

namespace App\Policies;

use App\Core\Enums\Permiso;
use App\Models\Documento;
use App\Models\User;

/** Un documento lo ve su dueño o el personal que verifica documentos. */
class DocumentoPolicy
{
    public function view(User $user, Documento $documento): bool
    {
        if ($user->can(Permiso::DocumentosVerificar->value)) {
            return true;
        }

        return $user->persona_id !== null && $documento->persona_id === $user->persona_id;
    }

    public function verificar(User $user, Documento $documento): bool
    {
        return $user->can(Permiso::DocumentosVerificar->value);
    }
}
