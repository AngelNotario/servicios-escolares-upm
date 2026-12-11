<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos que existen en todos los entornos (también producción). Idempotente.
 *
 * Regla 1 del prompt maestro: lo que el área no ha definido se siembra con valor NULL y
 * confirmado = false; nunca con un número inventado.
 */
class CatalogosBaseSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        // Modalidades (visita 22/10/2026, punto 6). Dual: materias en empresa o sitio externo.
        foreach ([
            ['escolarizada', 'Escolarizada', false],
            ['mixta', 'Mixta', false],
            ['dual', 'Dual', true],
        ] as [$clave, $nombre, $sede]) {
            // insertOrIgnore: si el administrador ya editó el registro, no se sobrescribe.
            DB::table('modalidades')->insertOrIgnore(['clave' => $clave] + [
                'nombre' => $nombre, 'requiere_sede_externa' => $sede, 'updated_at' => $ahora, 'created_at' => $ahora,
            ]);
        }

        // Tipos de documento base. La lista exacta por convocatoria se confirma con el SRG-14 y la convocatoria (P2, P28).
        foreach ([
            ['ACTA_NACIMIENTO', 'Acta de nacimiento', 'manual'],
            ['CURP', 'Constancia de CURP', 'curp'],
            ['CERT_BACHILLERATO', 'Certificado de bachillerato', 'qr'],
            ['INE', 'Identificación oficial (INE)', 'manual'],
            ['ID_MENOR_TUTOR', 'Identificación para menores de edad y del tutor (por confirmar, P28)', 'manual'],
            ['COMPROBANTE_DOMICILIO', 'Comprobante de domicilio', 'manual'],
            ['FOTOGRAFIA', 'Fotografía', 'manual'],
        ] as [$clave, $nombre, $verificacion]) {
            DB::table('tipos_documento')->insertOrIgnore(['clave' => $clave] + [
                'nombre' => $nombre, 'verificacion_sugerida' => $verificacion, 'activo' => true,
                'updated_at' => $ahora, 'created_at' => $ahora,
            ]);
        }

        // Parámetros académicos globales (doc 13). NULL = pendiente de definir por Servicios Escolares.
        foreach ([
            ['max_reprobadas_acumuladas', 'entero', '4', 'Materias reprobadas acumuladas que activan el proceso posterior a la reprobación definitiva', true, 'Visita UPM 22/10/2026, punto 11'],
            ['umbral_riesgo_reprobadas', 'entero', null, 'Reprobadas acumuladas a partir de las cuales se alerta riesgo (propuesta)', false, 'Doc 13 §4; P30'],
            ['dias_max_inicio_recuperacion', 'entero', null, 'Días máximos después de reinscribirse para iniciar el trámite de recuperación (X)', false, 'Visita punto 11; P30'],
            ['edad_mayoria', 'entero', '18', 'Edad a partir de la cual se exige INE propia', true, 'Visita UPM 22/10/2026, punto 9'],
            ['edad_fecha_corte', 'texto', 'fin_registro', 'Fecha a la que se calcula la edad: si cumple 18 dentro del periodo de registro se trata como mayor', false, 'Visita punto 9 (interpretación); P28'],
            ['escala_calificacion_maxima', 'decimal', '10', 'Calificación máxima de la escala oficial', true, 'Normas generales del Subsistema Tecnológico (2024), norma 25ª'],
            ['calificacion_minima_aprobatoria', 'decimal', '7', 'Calificación mínima para acreditar; menos de 7 se registra como 0 (no acreditada)', true, 'Normas, norma 25ª; Servicios Escolares, 11/12/2026'],
            ['creditos_minimos_cuatrimestre', 'decimal', null, 'Carga mínima de créditos por cuatrimestre', false, 'P32'],
            ['creditos_maximos_cuatrimestre', 'decimal', null, 'Carga máxima de créditos por cuatrimestre', false, 'P32'],
            ['dias_aviso_alertas', 'entero', null, 'Anticipación en días para alertas de plazos por vencer', false, 'P33'],
            ['meses_retencion_bitacoras', 'entero', null, 'Meses que las bitácoras permanecen en línea', false, 'P35'],
            ['plazo_certificado_meses', 'entero', '6', 'Meses, desde el ingreso, para entregar el certificado de bachillerato (inscripción condicionada)', true, 'Servicios Escolares, 11/12/2026; normas 9ª y 13ª'],
            ['asistencia_minima_porcentaje', 'entero', '70', 'Porcentaje mínimo de asistencia para tener derecho a evaluación', true, 'Concentrado DSE-RG-14'],
        ] as [$clave, $tipo, $valor, $descripcion, $confirmado, $fuente]) {
            $existe = DB::table('parametros_academicos')
                ->where('clave', $clave)->whereNull('plan_estudio_id')->whereNull('vigente_desde_periodo_id')->exists();
            if (! $existe) {
                DB::table('parametros_academicos')->insert([
                    'clave' => $clave, 'tipo' => $tipo, 'valor' => $valor, 'descripcion' => $descripcion,
                    'confirmado' => $confirmado, 'fuente' => $fuente, 'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
        }

        $this->call(MetricasSeeder::class);
    }
}
