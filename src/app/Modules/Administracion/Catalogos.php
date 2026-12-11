<?php

namespace App\Modules\Administracion;

/**
 * Definición de los catálogos administrables (ADR-007: el diseño está sujeto a cambios).
 * Agregar un campo o un catálogo = agregar una entrada aquí (más su columna, con migración).
 *
 * Tipos de campo: text, textarea, url, date, number, bool, select (opciones fijas), relacion
 * (select desde otra tabla) y pivote (casillas de una tabla intermedia).
 *
 * @phpstan-type Campo array{nombre: string, etiqueta: string, tipo: string, reglas?: list<string>, opciones?: array<string, string>, tabla?: string, etiqueta_columna?: string, pivote?: array{tabla: string, local: string, foranea: string, extra?: array<string, mixed>}, ayuda?: string, solo_lectura?: bool, lista?: bool}
 * @phpstan-type Catalogo array{tabla: string, titulo: string, singular: string, descripcion: string, crear: bool, orden: list<array{0: string, 1: string}>, campos: list<Campo>}
 */
class Catalogos
{
    /**
     * @return array<string, Catalogo>
     */
    public static function todos(): array
    {
        return [
            'programas' => [
                'tabla' => 'carreras',
                'titulo' => 'Programas educativos',
                'singular' => 'programa',
                'descripcion' => 'Oferta educativa: nombre, salida TSU, modalidades y disponibilidad. Un programa sin modalidades no aparece en la solicitud de ingreso.',
                'crear' => true,
                'orden' => [['nombre', 'asc']],
                'campos' => [
                    ['nombre' => 'clave', 'etiqueta' => 'Clave', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:20'], 'lista' => true, 'ayuda' => 'Siglas internas del programa (ITIID, LCIA…).'],
                    ['nombre' => 'clave_dgp', 'etiqueta' => 'Clave oficial (DGP)', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]{6}$/'], 'lista' => true, 'ayuda' => 'Clave de carrera ante la Dirección General de Profesiones (6 dígitos).'],
                    ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:150'], 'lista' => true],
                    ['nombre' => 'nivel', 'etiqueta' => 'Nivel', 'tipo' => 'select', 'opciones' => ['ingenieria' => 'Ingeniería', 'licenciatura' => 'Licenciatura', 'tsu' => 'Técnico Superior Universitario', 'posgrado' => 'Posgrado'], 'reglas' => ['required'], 'lista' => true],
                    ['nombre' => 'salida_tsu', 'etiqueta' => 'Salida TSU', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:150'], 'lista' => true],
                    ['nombre' => 'clave_dgp_tsu', 'etiqueta' => 'Clave oficial de la salida TSU (DGP)', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]{6}$/']],
                    ['nombre' => 'modalidades', 'etiqueta' => 'Modalidades', 'tipo' => 'pivote', 'tabla' => 'modalidades', 'etiqueta_columna' => 'nombre', 'pivote' => ['tabla' => 'carrera_modalidad', 'local' => 'carrera_id', 'foranea' => 'modalidad_id'], 'lista' => true, 'ayuda' => 'Modalidades en que se ofrece. La Dirección General de Profesiones los registra como escolarizados.'],
                    ['nombre' => 'url_oficial', 'etiqueta' => 'Página oficial', 'tipo' => 'url', 'reglas' => ['nullable', 'url:https,http', 'max:300']],
                    ['nombre' => 'fuente', 'etiqueta' => 'Fuente del dato', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:150']],
                    ['nombre' => 'activa', 'etiqueta' => 'Disponible', 'tipo' => 'bool', 'lista' => true],
                ],
            ],
            'modalidades' => [
                'tabla' => 'modalidades',
                'titulo' => 'Modalidades',
                'singular' => 'modalidad',
                'descripcion' => 'Escolarizada, mixta, dual u otras que confirme la institución.',
                'crear' => true,
                'orden' => [['nombre', 'asc']],
                'campos' => [
                    ['nombre' => 'clave', 'etiqueta' => 'Clave', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:20', 'alpha_dash'], 'lista' => true],
                    ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:60'], 'lista' => true],
                    ['nombre' => 'requiere_sede_externa', 'etiqueta' => 'Requiere sede externa (dual)', 'tipo' => 'bool', 'lista' => true],
                ],
            ],
            'periodos' => [
                'tabla' => 'periodos',
                'titulo' => 'Periodos',
                'singular' => 'periodo',
                'descripcion' => 'Cuatrimestres y sus fechas límite. La clave sigue el formato de Servicios Escolares: año de dos dígitos y número de cuatrimestre (26-3 = septiembre–diciembre 2026).',
                'crear' => true,
                'orden' => [['fecha_inicio', 'desc']],
                'campos' => [
                    ['nombre' => 'clave', 'etiqueta' => 'Clave', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:20', 'regex:/^[0-9]{2}-[1-3]$/'], 'lista' => true, 'ayuda' => 'Formato AA-N: 27-1 (enero–abril), 27-2 (mayo–agosto), 27-3 (septiembre–diciembre).'],
                    ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:60'], 'lista' => true],
                    ['nombre' => 'fecha_inicio', 'etiqueta' => 'Inicio', 'tipo' => 'date', 'reglas' => ['required', 'date'], 'lista' => true],
                    ['nombre' => 'fecha_fin', 'etiqueta' => 'Fin', 'tipo' => 'date', 'reglas' => ['required', 'date', 'after:fecha_inicio'], 'lista' => true],
                    ['nombre' => 'inicio_registro', 'etiqueta' => 'Inicio de registro', 'tipo' => 'date', 'reglas' => ['nullable', 'date']],
                    ['nombre' => 'fin_registro', 'etiqueta' => 'Fin de registro', 'tipo' => 'date', 'reglas' => ['nullable', 'date', 'after_or_equal:inicio_registro']],
                    ['nombre' => 'inicio_reinscripcion', 'etiqueta' => 'Inicio de reinscripción', 'tipo' => 'date', 'reglas' => ['nullable', 'date']],
                    ['nombre' => 'fin_reinscripcion', 'etiqueta' => 'Fin de reinscripción', 'tipo' => 'date', 'reglas' => ['nullable', 'date', 'after_or_equal:inicio_reinscripcion']],
                    ['nombre' => 'inicio_captura', 'etiqueta' => 'Inicio de captura de calificaciones', 'tipo' => 'date', 'reglas' => ['nullable', 'date']],
                    ['nombre' => 'fin_captura', 'etiqueta' => 'Fin de captura de calificaciones', 'tipo' => 'date', 'reglas' => ['nullable', 'date', 'after_or_equal:inicio_captura']],
                    ['nombre' => 'limite_regularizacion', 'etiqueta' => 'Límite de regularización', 'tipo' => 'date', 'reglas' => ['nullable', 'date']],
                    ['nombre' => 'inicio_extraordinario', 'etiqueta' => 'Inicio de extraordinario', 'tipo' => 'date', 'reglas' => ['nullable', 'date']],
                    ['nombre' => 'fin_extraordinario', 'etiqueta' => 'Fin de extraordinario', 'tipo' => 'date', 'reglas' => ['nullable', 'date', 'after_or_equal:inicio_extraordinario']],
                    ['nombre' => 'estado', 'etiqueta' => 'Estado', 'tipo' => 'select', 'opciones' => ['planeado' => 'Planeado', 'en_curso' => 'En curso', 'cerrado' => 'Cerrado'], 'reglas' => ['required'], 'lista' => true],
                ],
            ],
            'convocatorias' => [
                'tabla' => 'convocatorias',
                'titulo' => 'Convocatorias',
                'singular' => 'convocatoria',
                'descripcion' => 'Fechas, condiciones y documentos de cada convocatoria. Lo publicado vale para esa convocatoria, no como regla permanente.',
                'crear' => true,
                'orden' => [['fecha_inicio', 'desc']],
                'campos' => [
                    ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:150'], 'lista' => true],
                    ['nombre' => 'periodo_id', 'etiqueta' => 'Periodo de ingreso', 'tipo' => 'relacion', 'tabla' => 'periodos', 'etiqueta_columna' => 'nombre', 'reglas' => ['required', 'integer', 'exists:periodos,id'], 'lista' => true],
                    ['nombre' => 'fecha_inicio', 'etiqueta' => 'Recepción desde', 'tipo' => 'date', 'reglas' => ['required', 'date'], 'lista' => true],
                    ['nombre' => 'fecha_fin', 'etiqueta' => 'Recepción hasta', 'tipo' => 'date', 'reglas' => ['required', 'date', 'after_or_equal:fecha_inicio'], 'lista' => true],
                    ['nombre' => 'descripcion', 'etiqueta' => 'Condiciones publicadas', 'tipo' => 'textarea', 'reglas' => ['nullable', 'string', 'max:5000'], 'ayuda' => 'Texto tal como lo publica la universidad (gratuidad, pase directo, costos…).'],
                    ['nombre' => 'url_oficial', 'etiqueta' => 'Página oficial', 'tipo' => 'url', 'reglas' => ['nullable', 'url:https,http', 'max:300']],
                    ['nombre' => 'documentos', 'etiqueta' => 'Documentos que pide', 'tipo' => 'pivote', 'tabla' => 'tipos_documento', 'etiqueta_columna' => 'nombre', 'pivote' => ['tabla' => 'convocatoria_documentos', 'local' => 'convocatoria_id', 'foranea' => 'tipo_documento_id', 'extra' => ['obligatorio' => true, 'aplica_a' => 'todos']], 'lista' => true],
                    ['nombre' => 'activa', 'etiqueta' => 'Publicada', 'tipo' => 'bool', 'lista' => true],
                ],
            ],
            'planes' => [
                'tabla' => 'planes_estudio',
                'titulo' => 'Planes de estudio',
                'singular' => 'plan de estudio',
                'descripcion' => 'Plan vigente de cada programa. Hace falta para asignar matrícula: el alumno queda inscrito en el plan activo de su programa.',
                'crear' => true,
                'orden' => [['vigente_desde', 'desc']],
                'campos' => [
                    ['nombre' => 'carrera_id', 'etiqueta' => 'Programa', 'tipo' => 'relacion', 'tabla' => 'carreras', 'etiqueta_columna' => 'nombre', 'reglas' => ['required', 'integer', 'exists:carreras,id'], 'lista' => true],
                    ['nombre' => 'clave', 'etiqueta' => 'Clave', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:30'], 'lista' => true],
                    ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:150'], 'lista' => true],
                    ['nombre' => 'vigente_desde', 'etiqueta' => 'Vigente desde', 'tipo' => 'date', 'reglas' => ['required', 'date'], 'lista' => true],
                    ['nombre' => 'vigente_hasta', 'etiqueta' => 'Vigente hasta', 'tipo' => 'date', 'reglas' => ['nullable', 'date', 'after_or_equal:vigente_desde']],
                    ['nombre' => 'total_cuatrimestres', 'etiqueta' => 'Cuatrimestres', 'tipo' => 'number', 'reglas' => ['required', 'integer', 'min:1', 'max:20'], 'lista' => true],
                    ['nombre' => 'total_creditos', 'etiqueta' => 'Créditos totales', 'tipo' => 'number', 'reglas' => ['required', 'numeric', 'min:1', 'max:9999'], 'lista' => true, 'ayuda' => 'Normas 29ª: 98.43 + 103.12 + 135.93 = 337.48 en licenciatura.'],
                    ['nombre' => 'activo', 'etiqueta' => 'Activo', 'tipo' => 'bool', 'lista' => true],
                ],
            ],
            'tramites' => [
                'tabla' => 'tipos_tramite',
                'titulo' => 'Tipos de trámite',
                'singular' => 'tipo de trámite',
                'descripcion' => 'Trámites que atiende Servicios Escolares y su plazo de atención (de 1 a 3 días hábiles según el trámite).',
                'crear' => false,
                'orden' => [['nombre', 'asc']],
                'campos' => [
                    ['nombre' => 'clave', 'etiqueta' => 'Clave', 'tipo' => 'text', 'solo_lectura' => true, 'lista' => true],
                    ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:150'], 'lista' => true],
                    ['nombre' => 'dias_atencion', 'etiqueta' => 'Plazo (días hábiles)', 'tipo' => 'number', 'reglas' => ['nullable', 'integer', 'min:1', 'max:30'], 'lista' => true, 'ayuda' => 'Se usa para calcular la fecha límite de cada etapa y marcar los trámites vencidos.'],
                    ['nombre' => 'activo', 'etiqueta' => 'Disponible', 'tipo' => 'bool', 'lista' => true],
                ],
            ],
            'tipos-documento' => [
                'tabla' => 'tipos_documento',
                'titulo' => 'Tipos de documento',
                'singular' => 'tipo de documento',
                'descripcion' => 'Documentos que se pueden pedir en una convocatoria o trámite.',
                'crear' => true,
                'orden' => [['nombre', 'asc']],
                'campos' => [
                    ['nombre' => 'clave', 'etiqueta' => 'Clave', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:30', 'alpha_dash'], 'lista' => true],
                    ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:120'], 'lista' => true],
                    ['nombre' => 'verificacion_sugerida', 'etiqueta' => 'Verificación sugerida', 'tipo' => 'select', 'opciones' => ['manual' => 'Manual', 'curp' => 'CURP', 'codigo_barras' => 'Código de barras', 'qr' => 'Código QR'], 'reglas' => ['required'], 'lista' => true],
                    ['nombre' => 'activo', 'etiqueta' => 'Activo', 'tipo' => 'bool', 'lista' => true],
                ],
            ],
            'formatos' => [
                'tabla' => 'formatos_enlaces',
                'titulo' => 'Formatos y enlaces',
                'singular' => 'formato o enlace',
                'descripcion' => 'Formatos descargables y enlaces oficiales con versión y vigencia. Se muestran en la página pública de oferta y convocatorias.',
                'crear' => true,
                'orden' => [['orden', 'asc'], ['nombre', 'asc']],
                'campos' => [
                    ['nombre' => 'clave', 'etiqueta' => 'Clave del formato', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:30'], 'lista' => true],
                    ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'text', 'reglas' => ['required', 'string', 'max:150'], 'lista' => true],
                    ['nombre' => 'tipo', 'etiqueta' => 'Tipo', 'tipo' => 'select', 'opciones' => ['formato' => 'Formato', 'enlace' => 'Enlace'], 'reglas' => ['required'], 'lista' => true],
                    ['nombre' => 'categoria', 'etiqueta' => 'Categoría', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:60'], 'lista' => true],
                    ['nombre' => 'version', 'etiqueta' => 'Versión', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:30']],
                    ['nombre' => 'descripcion', 'etiqueta' => 'Descripción', 'tipo' => 'textarea', 'reglas' => ['nullable', 'string', 'max:1000']],
                    ['nombre' => 'url', 'etiqueta' => 'Dirección (URL)', 'tipo' => 'url', 'reglas' => ['required', 'url:https,http', 'max:300']],
                    ['nombre' => 'vigente_desde', 'etiqueta' => 'Vigente desde', 'tipo' => 'date', 'reglas' => ['nullable', 'date']],
                    ['nombre' => 'vigente_hasta', 'etiqueta' => 'Vigente hasta', 'tipo' => 'date', 'reglas' => ['nullable', 'date', 'after_or_equal:vigente_desde']],
                    ['nombre' => 'orden', 'etiqueta' => 'Orden', 'tipo' => 'number', 'reglas' => ['required', 'integer', 'min:0', 'max:9999']],
                    ['nombre' => 'activo', 'etiqueta' => 'Publicado', 'tipo' => 'bool', 'lista' => true],
                ],
            ],
            'parametros' => [
                'tabla' => 'parametros_academicos',
                'titulo' => 'Parámetros académicos',
                'singular' => 'parámetro',
                'descripcion' => 'Umbrales y plazos (doc 13). Mientras un parámetro no tenga valor, la función que lo usa permanece deshabilitada; por ejemplo, la captura de calificaciones necesita la escala y la mínima aprobatoria.',
                'crear' => false,
                'orden' => [['clave', 'asc']],
                'campos' => [
                    ['nombre' => 'clave', 'etiqueta' => 'Clave', 'tipo' => 'text', 'solo_lectura' => true, 'lista' => true],
                    ['nombre' => 'descripcion', 'etiqueta' => 'Descripción', 'tipo' => 'text', 'solo_lectura' => true, 'lista' => true],
                    ['nombre' => 'tipo', 'etiqueta' => 'Tipo de dato', 'tipo' => 'text', 'solo_lectura' => true],
                    ['nombre' => 'valor', 'etiqueta' => 'Valor', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:255'], 'lista' => true, 'ayuda' => 'Vacío = pendiente de definir por Servicios Escolares.'],
                    ['nombre' => 'confirmado', 'etiqueta' => 'Confirmado por Servicios Escolares', 'tipo' => 'bool', 'lista' => true],
                    ['nombre' => 'fuente', 'etiqueta' => 'Fuente (documento, oficio, minuta)', 'tipo' => 'text', 'reglas' => ['nullable', 'string', 'max:120']],
                ],
            ],
        ];
    }

    /**
     * @return Catalogo
     */
    public static function obtener(string $slug): array
    {
        $catalogos = self::todos();
        abort_unless(isset($catalogos[$slug]), 404);

        return $catalogos[$slug];
    }
}
