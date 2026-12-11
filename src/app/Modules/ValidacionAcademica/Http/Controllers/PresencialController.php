<?php

namespace App\Modules\ValidacionAcademica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\Convocatoria;
use App\Modules\Solicitudes\Http\Requests\SolicitudIngresoRequest;
use App\Modules\ValidacionAcademica\Http\Requests\SolicitudPresencialRequest;
use App\Modules\ValidacionAcademica\Services\PresencialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Captura en ventanilla de una solicitud de ingreso (Servicios Escolares, 11/12/2026: la inscripción
 * puede ser en línea y presencial). Usa el mismo formulario y las mismas validaciones que el aspirante.
 */
class PresencialController extends Controller
{
    public function create(): View
    {
        return view('modules.solicitudes.ingreso', [
            'convocatoria' => Convocatoria::abierta()?->load('periodo'),
            'persona' => null,
            'carreras' => Carrera::query()->where('activa', true)->whereHas('modalidades')->with('modalidades')->orderBy('nombre')->get(),
            'entidades' => SolicitudIngresoRequest::ENTIDADES,
            'presencial' => true,
        ]);
    }

    public function store(SolicitudPresencialRequest $request, PresencialService $servicio): RedirectResponse
    {
        $convocatoria = Convocatoria::abierta();
        if ($convocatoria === null) {
            return back()->withInput()->withErrors(['solicitud' => 'No hay una convocatoria de ingreso abierta.']);
        }

        $resultado = $servicio->registrar($request->validated(), $convocatoria->load('periodo'), $request->user());
        $preregistro = $resultado['preregistro'];

        $mensaje = "Solicitud presencial registrada con folio {$preregistro->folio}.";
        if ($resultado['contrasena'] !== null) {
            $mensaje .= " Cuenta del aspirante: {$request->validated('correo')} · contraseña temporal {$resultado['contrasena']} (entrégala al aspirante; se muestra solo esta vez).";
        }

        return redirect()->route('validacion.show', $preregistro->tramite())->with('status', $mensaje);
    }
}
