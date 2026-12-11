@extends('layouts.app')

@section('titulo', 'Solicitud de ingreso')

@section('contenido')
    @php($presencial = $presencial ?? false)
    <div class="mb-4">
        @if ($presencial)
            <a href="{{ route('validacion.index') }}" class="small">← Bandeja de trámites</a>
            <h1 class="h3 mb-1">Solicitud de ingreso en ventanilla</h1>
            <p class="text-body-secondary mb-0">Captura los datos del aspirante que acude en persona. Si su correo no tiene cuenta, el sistema la crea con una contraseña temporal para que siga su folio en línea.</p>
        @else
            <h1 class="h3 mb-1">Solicitud de ingreso</h1>
            <p class="text-body-secondary mb-0">Completa el formulario para iniciar tu proceso de admisión.</p>
        @endif
    </div>

    @if ($convocatoria === null)
        <div class="alert alert-warning">
            <strong>No hay una convocatoria de ingreso abierta.</strong>
            Cuando Servicios Escolares publique la siguiente, aquí podrás enviar tu solicitud.
        </div>
    @elseif ($carreras->isEmpty())
        <div class="alert alert-warning">Todavía no hay carreras disponibles para esta convocatoria.</div>
    @else
        <div class="alert alert-info">
            <strong>{{ $convocatoria->nombre }}</strong> · periodo {{ $convocatoria->periodo->nombre }} ·
            recepción hasta el {{ $convocatoria->fecha_fin->translatedFormat('j \d\e F \d\e Y') }}.
            Verifica que tus datos sean correctos; los campos con <span class="text-danger">*</span> son obligatorios.
        </div>

        @if ($errors->any() && ! $errors->has('solicitud'))
            <div class="alert alert-danger" role="alert">Revisa los campos marcados en rojo.</div>
        @endif

        <form method="POST" action="{{ $presencial ? route('validacion.presencial.store') : route('alumno.ingreso.store') }}" novalidate>
            @csrf

            <section class="card mb-4">
                <div class="card-body">
                    <h2 class="h5 d-flex align-items-center gap-2 mb-3"><span class="seccion-numero">1</span> Datos personales</h2>
                    <div class="row g-3">
                        <x-campo nombre="nombres" etiqueta="Nombre(s)" requerido maxlength="80" autocomplete="given-name" :valor="$persona?->nombres" />
                        <x-campo nombre="primer_apellido" etiqueta="Apellido paterno" requerido maxlength="60" autocomplete="family-name" :valor="$persona?->primer_apellido" />
                        <x-campo nombre="segundo_apellido" etiqueta="Apellido materno" maxlength="60" :valor="$persona?->segundo_apellido" />
                        <x-campo nombre="curp" etiqueta="CURP" requerido maxlength="18" placeholder="18 caracteres" class="text-uppercase" :valor="$persona?->curp"
                                 ayuda="Se valida el formato, el dígito verificador y que coincida con tu fecha de nacimiento y sexo." />
                        <x-campo nombre="fecha_nacimiento" etiqueta="Fecha de nacimiento" tipo="date" requerido :valor="$persona?->fecha_nacimiento?->toDateString()" />
                        <div class="col-md-4">
                            <label for="sexo" class="form-label">Sexo <span class="text-danger">*</span></label>
                            <select id="sexo" name="sexo" class="form-select @error('sexo') is-invalid @enderror" required>
                                <option value="">Selecciona</option>
                                <option value="H" @selected(old('sexo', $persona?->sexo) === 'H')>Hombre</option>
                                <option value="M" @selected(old('sexo', $persona?->sexo) === 'M')>Mujer</option>
                            </select>
                            @error('sexo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mb-4">
                <div class="card-body">
                    <h2 class="h5 d-flex align-items-center gap-2 mb-3"><span class="seccion-numero">2</span> Datos de contacto</h2>
                    <div class="row g-3">
                        <x-campo nombre="correo" etiqueta="Correo electrónico" tipo="email" requerido maxlength="150" autocomplete="email" placeholder="ejemplo@correo.com" :valor="$persona?->correo ?? ($presencial ? null : auth()->user()->email)" />
                        <x-campo nombre="telefono" etiqueta="Teléfono celular" tipo="tel" requerido maxlength="10" inputmode="numeric" placeholder="10 dígitos" :valor="$persona?->telefono" />
                        <div class="col-md-4">
                            <label for="entidad_residencia" class="form-label">Estado de residencia <span class="text-danger">*</span></label>
                            <select id="entidad_residencia" name="entidad_residencia" class="form-select @error('entidad_residencia') is-invalid @enderror" required>
                                <option value="">Selecciona</option>
                                @foreach ($entidades as $entidad)
                                    <option value="{{ $entidad }}" @selected(old('entidad_residencia', $persona?->entidad_residencia) === $entidad)>{{ $entidad }}</option>
                                @endforeach
                            </select>
                            @error('entidad_residencia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <x-campo nombre="municipio_residencia" etiqueta="Municipio" requerido maxlength="100" :valor="$persona?->municipio_residencia" />
                        <x-campo nombre="domicilio" etiqueta="Domicilio" requerido maxlength="200" placeholder="Calle, número, colonia y localidad" columnas="col-md-8" :valor="$persona?->domicilio" />
                        <x-campo nombre="codigo_postal" etiqueta="Código postal" requerido maxlength="5" inputmode="numeric" :valor="$persona?->codigo_postal" />
                    </div>
                </div>
            </section>

            <section class="card mb-4">
                <div class="card-body">
                    <h2 class="h5 d-flex align-items-center gap-2 mb-3"><span class="seccion-numero">3</span> Datos académicos</h2>
                    <div class="row g-3">
                        <x-campo nombre="bachillerato_escuela" etiqueta="Institución de procedencia" requerido maxlength="150" columnas="col-md-8" />
                        <x-campo nombre="bachillerato_promedio" etiqueta="Promedio de bachillerato" tipo="number" requerido min="0" max="10" step="0.01" placeholder="Ej. 8.50" />
                        <div class="col-md-6">
                            <label for="carrera_id" class="form-label">Carrera solicitada <span class="text-danger">*</span></label>
                            <select id="carrera_id" name="carrera_id" class="form-select @error('carrera_id') is-invalid @enderror" required>
                                <option value="">Selecciona una carrera</option>
                                @foreach ($carreras as $carrera)
                                    <option value="{{ $carrera->id }}" data-modalidades='@json($carrera->modalidades->map(fn ($m) => ['id' => $m->id, 'nombre' => $m->nombre]))'
                                            @selected((int) old('carrera_id') === $carrera->id)>{{ $carrera->nombre }}</option>
                                @endforeach
                            </select>
                            @error('carrera_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="modalidad_id" class="form-label">Modalidad <span class="text-danger">*</span></label>
                            <select id="modalidad_id" name="modalidad_id" class="form-select @error('modalidad_id') is-invalid @enderror" required data-seleccionada="{{ old('modalidad_id') }}">
                                <option value="">Primero elige la carrera</option>
                            </select>
                            @error('modalidad_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <p class="form-text mb-0">Periodo de ingreso: <strong>{{ $convocatoria->periodo->nombre }}</strong> (según la convocatoria).</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mb-4">
                <div class="card-body">
                    <h2 class="h5 d-flex align-items-center gap-2 mb-3"><span class="seccion-numero">4</span> Confirmación de solicitud</h2>
                    <div class="form-check">
                        <input class="form-check-input @error('privacidad') is-invalid @enderror" type="checkbox" value="1" id="privacidad" name="privacidad" @checked(old('privacidad'))>
                        <label class="form-check-label" for="privacidad">
                            Confirmo que los datos proporcionados son correctos y acepto el tratamiento de mis datos
                            conforme al aviso de privacidad institucional. <span class="text-danger">*</span>
                        </label>
                        @error('privacidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Enviar solicitud</button>
                        <button type="reset" class="btn btn-outline-secondary">Limpiar formulario</button>
                    </div>
                </div>
            </section>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        // Modalidades según la carrera elegida (la regla real la valida el servidor).
        (() => {
            const carrera = document.getElementById('carrera_id');
            const modalidad = document.getElementById('modalidad_id');
            if (!carrera || !modalidad) return;

            const llenar = () => {
                const opcion = carrera.selectedOptions[0];
                const lista = opcion && opcion.dataset.modalidades ? JSON.parse(opcion.dataset.modalidades) : [];
                const elegida = modalidad.dataset.seleccionada;
                modalidad.innerHTML = '';
                modalidad.append(new Option(lista.length ? 'Selecciona' : 'Primero elige la carrera', ''));
                lista.forEach((m) => modalidad.append(new Option(m.nombre, m.id, false, String(m.id) === elegida)));
            };

            carrera.addEventListener('change', () => { modalidad.dataset.seleccionada = ''; llenar(); });
            llenar();

            const curp = document.getElementById('curp');
            curp?.addEventListener('input', () => { curp.value = curp.value.toUpperCase().replace(/\s/g, ''); });
        })();
    </script>
@endpush
