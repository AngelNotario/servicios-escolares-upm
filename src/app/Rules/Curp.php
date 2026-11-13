<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * CURP válida: formato oficial con entidad de nacimiento, dígito verificador (algoritmo de RENAPO)
 * y, si se indican, coherencia con la fecha de nacimiento y el sexo capturados.
 * No consulta a RENAPO (sin servicio disponible, docs/sistema/09-documentos-verificacion.md §C).
 * Basada en las validaciones del prototipo de José Alberto (js/solicitud.js, js/curp.js).
 */
class Curp implements ValidationRule
{
    private const PATRON = '/^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HMX]'
        .'(AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)'
        .'[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/';

    private const DICCIONARIO = '0123456789ABCDEFGHIJKLMNÑOPQRSTUVWXYZ';

    public function __construct(
        private readonly ?string $fechaNacimiento = null,
        private readonly ?string $sexo = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $curp = strtoupper(trim((string) $value));

        if (! preg_match(self::PATRON, $curp)) {
            $fail('La CURP no tiene el formato oficial (18 caracteres).');

            return;
        }

        if (self::digitoVerificador($curp) !== (int) $curp[17]) {
            $fail('La CURP no es válida: el dígito verificador no coincide.');

            return;
        }

        if ($this->fechaNacimiento && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $this->fechaNacimiento, $f)) {
            if (substr($curp, 4, 6) !== substr($f[1], 2, 2).$f[2].$f[3]) {
                $fail('La fecha de nacimiento no coincide con la CURP.');

                return;
            }
        }

        if ($this->sexo && in_array($this->sexo, ['H', 'M'], true) && $curp[10] !== $this->sexo) {
            $fail('El sexo indicado no coincide con la CURP.');
        }
    }

    /** Dígito verificador (posición 18) calculado con los primeros 17 caracteres. */
    public static function digitoVerificador(string $curp): int
    {
        $suma = 0;
        for ($i = 0; $i < 17; $i++) {
            $valor = mb_strpos(self::DICCIONARIO, mb_substr($curp, $i, 1));
            $suma += ((int) $valor) * (18 - $i);
        }

        return (10 - $suma % 10) % 10;
    }
}
