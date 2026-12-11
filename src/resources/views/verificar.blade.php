@extends('layouts.publico')

@section('titulo', 'Verificar documento')

@section('contenido')
    <div class="container py-5" style="max-width: 720px">
        <h1 class="h3 mb-1">Verificar un documento de Servicios Escolares</h1>
        <p class="text-body-secondary">Escanea el código QR del documento, escribe su código de verificación o sube el PDF tal como lo recibiste.</p>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        @if ($buscado)
            @if ($documento === null)
                <div class="alert alert-danger"><strong>No encontrado.</strong> {{ ($porArchivo ?? false) ? 'Este archivo no corresponde a ningún documento emitido (o fue modificado).' : 'No existe un documento con ese código.' }}</div>
            @elseif ($documento->revocado)
                <div class="alert alert-warning"><strong>Documento revocado.</strong> Fue emitido por la UPM pero ya no es válido.</div>
            @else
                <div class="alert alert-success"><strong>Documento válido.</strong> Emitido por Servicios Escolares de la Universidad Politécnica Mesoamericana.{{ ($porArchivo ?? false) ? ' El archivo es idéntico al emitido.' : '' }}</div>
            @endif
            @if ($documento)
                <dl class="row small">
                    <dt class="col-4">Documento</dt><dd class="col-8">{{ $documento->tipo === 'constancia_estudios' ? 'Constancia de estudios' : $documento->tipo }}</dd>
                    <dt class="col-4">Titular</dt><dd class="col-8">{{ $titular ?? '—' }}</dd>
                    <dt class="col-4">Folio del trámite</dt><dd class="col-8 folio">{{ $documento->folioTramite }}</dd>
                    <dt class="col-4">Emitido</dt><dd class="col-8">{{ $documento->emitidoEn->setTimezone(new DateTimeZone(config('escolares.zona_horaria')))->format('d/m/Y H:i') }}</dd>
                    <dt class="col-4">Código</dt><dd class="col-8 folio">{{ $documento->codigoVerificacion }}</dd>
                    <dt class="col-4">Huella SHA-256</dt><dd class="col-8 text-break folio">{{ $documento->sha256 }}</dd>
                </dl>
            @endif
        @endif

        <div class="row g-3 mt-2">
            <div class="col-md-6">
                <form method="POST" action="{{ route('verificar.buscar') }}" class="card card-body h-100">
                    @csrf
                    <label for="codigo" class="form-label">Código de verificación</label>
                    <input id="codigo" name="codigo" required maxlength="60" class="form-control mb-2 folio" placeholder="xxxxxxxx-xxxx-…">
                    <button class="btn btn-primary">Verificar código</button>
                </form>
            </div>
            <div class="col-md-6">
                <form method="POST" action="{{ route('verificar.archivo') }}" enctype="multipart/form-data" class="card card-body h-100">
                    @csrf
                    <label for="archivo" class="form-label">Archivo PDF</label>
                    <input type="file" id="archivo" name="archivo" accept=".pdf" required class="form-control mb-2">
                    <button class="btn btn-outline-primary">Verificar archivo</button>
                </form>
            </div>
        </div>
    </div>
@endsection
