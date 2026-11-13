<?php

namespace App\Policies;

use App\Core\Enums\Permiso;
use App\Core\Models\Tramite;
use App\Models\User;

/** Un alumno solo ve sus trámites; el personal con «ver todos» ve cualquiera. */
class TramitePolicy
{
    public function view(User $user, Tramite $tramite): bool
    {
        if ($user->can(Permiso::TramitesVerTodos->value)) {
            return true;
        }

        return $user->can(Permiso::TramitesVerPropios->value) && $tramite->solicitante_id === $user->id;
    }
}
