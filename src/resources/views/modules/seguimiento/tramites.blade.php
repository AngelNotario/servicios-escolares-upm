@extends('layouts.app')

@section('titulo', 'Mis trámites')

@section('contenido')
    <h1 class="h3 mb-4">Mis trámites</h1>

    <section class="card">
        <div class="card-body">
            @include('modules.seguimiento.partials.tabla-tramites', ['tramites' => $tramites])
        </div>
    </section>

    <div class="mt-3">{{ $tramites->links() }}</div>
@endsection
