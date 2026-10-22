<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo de métricas (punto 8, docs 10 y 13). Todas confirmada = false hasta validarlas con el área (P5).
 * Cada una nace de datos que ya captura el sistema: no hay captura adicional.
 */
class MetricasSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();
        $metricas = [
            // Trámites
            ['tiempo_validacion', 'Tiempo promedio de validación', 'Horas hábiles de revisión por trámite, sin contar la espera del alumno', 'promedio(fin_revision - inicio_revision - tiempo_en_espera)', 'tramite_historial', 'horas', 'semanal', 'tramites'],
            ['tiempo_emision', 'Tiempo de solicitud a documento listo', 'Desde recibido hasta listo para entrega', 'promedio(listo_para_entrega - recibido)', 'tramite_historial', 'horas', 'semanal', 'tramites'],
            ['tramites_por_estado', 'Trámites abiertos por estado y eje', 'Conteo de trámites no finales', 'conteo agrupado por estado y eje', 'tramites', 'tramites', 'diaria', 'tramites'],
            ['tasa_rechazo', 'Tasa de rechazo', 'Rechazados sobre cerrados', 'rechazados / cerrados × 100', 'tramite_historial', '%', 'mensual', 'tramites'],
            ['tasa_espera_informacion', 'Trámites con información pedida', 'Trámites que pasaron por espera de información', 'con espera / cerrados × 100', 'tramite_historial', '%', 'mensual', 'tramites'],
            ['tasa_cancelacion', 'Tasa de cancelación', 'Cancelados sobre cerrados', 'cancelados / cerrados × 100', 'tramite_historial', '%', 'mensual', 'tramites'],
            ['fuera_de_plazo', 'Trámites fuera de plazo', 'Trámites abiertos que exceden dias_atencion', 'conteo', 'tramites, tipos_tramite', 'tramites', 'diaria', 'tramites'],
            // Ingreso
            ['preregistros_por_carrera', 'Pre-registros por carrera y modalidad', 'Aspirantes por convocatoria', 'conteo agrupado', 'preregistros', 'aspirantes', 'diaria', 'ingreso'],
            ['conversion_preregistro_registro', 'Conversión de pre-registro a registro', 'Aspirantes aceptados que completan el registro', 'registros completos / preregistros aceptados × 100', 'preregistros, registros', '%', 'por_periodo', 'ingreso'],
            ['certificados_sospechosos', 'Certificados de bachillerato sospechosos o falsos', 'Casos detectados por la verificación', 'conteo por estado_verificacion', 'certificados_bachillerato', 'certificados', 'semanal', 'ingreso'],
            ['cambios_carrera', 'Cambios de carrera en el ingreso', 'Solicitudes y aprobaciones', 'conteo por estado', 'cambios_carrera', 'solicitudes', 'por_periodo', 'ingreso'],
            // Académico
            ['aprobacion_por_materia', 'Aprobación por materia', 'Acreditadas sobre inscritas por materia, grupo, docente y modalidad', 'acreditadas / inscritas × 100', 'inscripciones_materia, grupos', '%', 'por_periodo', 'academico'],
            ['alumnos_por_situacion', 'Alumnos por situación académica', 'Regular, irregular, en riesgo, reprobación acumulada', 'conteo agrupado', 'alumnos', 'alumnos', 'diaria', 'academico'],
            ['extraordinarios', 'Extraordinarios presentados y aprobados', 'Por materia y periodo', 'conteo y aprobados / presentados × 100', 'actas, calificaciones', '%', 'por_periodo', 'academico'],
            ['recuperaciones_a_tiempo', 'Recuperaciones iniciadas a tiempo', 'Iniciadas antes del límite sobre total', 'iniciadas a tiempo / total × 100', 'recuperaciones', '%', 'por_periodo', 'academico'],
            ['avance_creditos', 'Avance promedio en créditos', 'Por cohorte y carrera', 'promedio(creditos_acumulados / total_creditos) × 100', 'alumnos, planes_estudio', '%', 'por_periodo', 'academico'],
            ['actas_a_tiempo', 'Actas cerradas a tiempo', 'Cerradas antes de fin_captura', 'a tiempo / total × 100', 'actas, periodos', '%', 'por_periodo', 'academico'],
            ['reinscripcion_completa', 'Reinscripción completa', 'Alumnos que terminaron la reinscripción', 'completas / esperadas × 100', 'reinscripciones', '%', 'por_periodo', 'academico'],
            ['promovidos', 'Promovidos / no promovidos', 'Por carrera y cuatrimestre (criterio P10)', 'promovidos / total × 100', 'alumnos, inscripciones_materia', '%', 'por_periodo', 'academico'],
            // Alertas y seguridad
            ['alertas_atendidas', 'Alertas atendidas', 'Atendidas sobre generadas, por tipo', 'atendidas / generadas × 100', 'alertas', '%', 'semanal', 'alertas'],
            ['intentos_fallidos', 'Inicios de sesión fallidos', 'Por día e IP', 'conteo', 'bitacora_autenticacion', 'eventos', 'diaria', 'seguridad'],
        ];

        foreach ($metricas as [$clave, $nombre, $descripcion, $formula, $fuente, $unidad, $periodicidad, $modulo]) {
            DB::table('metricas_definiciones')->updateOrInsert(['clave' => $clave], [
                'nombre' => $nombre, 'descripcion' => $descripcion, 'formula' => $formula, 'fuente' => $fuente,
                'unidad' => $unidad, 'periodicidad' => $periodicidad, 'modulo' => $modulo,
                'updated_at' => $ahora, 'created_at' => $ahora,
            ]);
        }
    }
}
