<?php

namespace App\Modules\Solicitudes\Http\Requests;

use App\Core\Enums\Permiso;
use App\Rules\Curp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validaciones de la solicitud de ingreso, en el servidor (las del prototipo vivían solo en el navegador).
 */
class SolicitudIngresoRequest extends FormRequest
{
    public const ENTIDADES = [
        'Aguascalientes', 'Baja California', 'Baja California Sur', 'Campeche', 'Chiapas', 'Chihuahua',
        'Ciudad de México', 'Coahuila', 'Colima', 'Durango', 'Estado de México', 'Guanajuato', 'Guerrero',
        'Hidalgo', 'Jalisco', 'Michoacán', 'Morelos', 'Nayarit', 'Nuevo León', 'Oaxaca', 'Puebla', 'Querétaro',
        'Quintana Roo', 'San Luis Potosí', 'Sinaloa', 'Sonora', 'Tabasco', 'Tamaulipas', 'Tlaxcala', 'Veracruz',
        'Yucatán', 'Zacatecas', 'Extranjero',
    ];

    private const NOMBRE = "regex:/^[\pL\s.'-]+$/u";

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permiso::TramitesCrear->value);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'curp' => strtoupper(trim((string) $this->input('curp'))),
            'correo' => strtolower(trim((string) $this->input('correo'))),
            'telefono' => preg_replace('/\D/', '', (string) $this->input('telefono')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:80', self::NOMBRE],
            'primer_apellido' => ['required', 'string', 'max:60', self::NOMBRE],
            'segundo_apellido' => ['nullable', 'string', 'max:60', self::NOMBRE],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1940-01-01'],
            'sexo' => ['required', Rule::in(['H', 'M'])],
            'curp' => ['required', 'string', 'size:18', new Curp($this->input('fecha_nacimiento'), $this->input('sexo'))],
            'correo' => ['required', 'email:rfc', 'max:150'],
            'telefono' => ['required', 'digits:10'],
            'entidad_residencia' => ['required', Rule::in(self::ENTIDADES)],
            'municipio_residencia' => ['required', 'string', 'max:100'],
            'domicilio' => ['required', 'string', 'max:200'],
            'codigo_postal' => ['required', 'digits:5'],
            'bachillerato_escuela' => ['required', 'string', 'max:150'],
            'bachillerato_promedio' => ['required', 'numeric', 'between:0,10', 'decimal:0,2'],
            'carrera_id' => ['required', 'integer', Rule::exists('carreras', 'id')->where('activa', true)],
            'modalidad_id' => ['required', 'integer', Rule::exists('carrera_modalidad', 'modalidad_id')->where('carrera_id', (int) $this->input('carrera_id'))],
            'privacidad' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nombres' => 'nombre(s)',
            'primer_apellido' => 'apellido paterno',
            'segundo_apellido' => 'apellido materno',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'curp' => 'CURP',
            'correo' => 'correo electrónico',
            'telefono' => 'teléfono celular',
            'entidad_residencia' => 'estado de residencia',
            'municipio_residencia' => 'municipio',
            'codigo_postal' => 'código postal',
            'bachillerato_escuela' => 'institución de procedencia',
            'bachillerato_promedio' => 'promedio de bachillerato',
            'carrera_id' => 'carrera',
            'modalidad_id' => 'modalidad',
            'privacidad' => 'aviso de privacidad',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'modalidad_id.exists' => 'La carrera elegida no se ofrece en esa modalidad.',
            'bachillerato_promedio.between' => 'El promedio debe estar entre 0 y 10.',
            'privacidad.accepted' => 'Debes confirmar tus datos y aceptar el aviso de privacidad.',
            'regex' => 'El campo :attribute solo admite letras, espacios, punto, apóstrofo y guion.',
        ];
    }
}
