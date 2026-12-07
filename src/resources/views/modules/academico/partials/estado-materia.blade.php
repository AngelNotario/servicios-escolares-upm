@php($colores = ['acreditada' => 'success', 'regularizada' => 'success', 'no_acreditada' => 'warning', 'extraordinario' => 'warning', 'reprobada_definitiva' => 'danger', 'baja' => 'dark'])
<span class="badge text-bg-{{ $colores[$estado] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $estado)) }}</span>
