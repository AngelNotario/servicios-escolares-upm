<?php

namespace Tests\Unit\Rules;

use App\Rules\Curp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CurpTest extends TestCase
{
    /** CURP ficticia con dígito verificador correcto (nacido 1990-01-01, hombre, Chiapas). */
    public const VALIDA = 'PEPJ900101HCSRRN02';

    private function errores(string $curp, ?string $fecha = null, ?string $sexo = null): array
    {
        $errores = [];
        (new Curp($fecha, $sexo))->validate('curp', $curp, function (string $mensaje) use (&$errores) {
            $errores[] = $mensaje;
        });

        return $errores;
    }

    public function test_acepta_una_curp_valida_y_coherente(): void
    {
        $this->assertSame([], $this->errores(self::VALIDA, '1990-01-01', 'H'));
        $this->assertSame([], $this->errores(strtolower(self::VALIDA)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidas(): array
    {
        return [
            'muy corta' => ['PEPJ900101HCSRRN0'],
            'mes 13' => ['PEPJ901301HCSRRN02'],
            'entidad inexistente' => ['PEPJ900101HZZRRN02'],
            'dígito verificador incorrecto' => ['PEPJ900101HCSRRN05'],
        ];
    }

    #[DataProvider('invalidas')]
    public function test_rechaza_curp_invalida(string $curp): void
    {
        $this->assertNotEmpty($this->errores($curp));
    }

    public function test_rechaza_fecha_o_sexo_que_no_coinciden(): void
    {
        $this->assertSame(['La fecha de nacimiento no coincide con la CURP.'], $this->errores(self::VALIDA, '1991-01-01', 'H'));
        $this->assertSame(['El sexo indicado no coincide con la CURP.'], $this->errores(self::VALIDA, '1990-01-01', 'M'));
    }

    public function test_digito_verificador(): void
    {
        $this->assertSame(2, Curp::digitoVerificador('PEPJ900101HCSRRN0'));
        $this->assertSame(8, Curp::digitoVerificador('LOMA010203MCSPRN0'));
    }
}
