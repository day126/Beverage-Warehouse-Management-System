<?php

namespace Tests\Unit;

use App\Support\CsvSanitizer;
use PHPUnit\Framework\TestCase;

class CsvSanitizerTest extends TestCase
{
    public function test_formula_diawali_equals_disanitasi(): void
    {
        $this->assertSame("'=1+1", CsvSanitizer::sanitize('=1+1'));
    }

    public function test_formula_diawali_plus_disanitasi(): void
    {
        $this->assertSame("'+1", CsvSanitizer::sanitize('+1'));
    }

    public function test_formula_diawali_minus_disanitasi(): void
    {
        $this->assertSame("'-1", CsvSanitizer::sanitize('-1'));
    }

    public function test_formula_diawali_at_disanitasi(): void
    {
        $this->assertSame("'@SUM(A1)", CsvSanitizer::sanitize('@SUM(A1)'));
    }

    public function test_teks_normal_tidak_disanitasi(): void
    {
        $this->assertSame('Hello', CsvSanitizer::sanitize('Hello'));
    }

    public function test_angka_normal_tidak_disanitasi(): void
    {
        $this->assertSame('123', CsvSanitizer::sanitize('123'));
    }

    public function test_string_kosong_tetap_kosong(): void
    {
        $this->assertSame('', CsvSanitizer::sanitize(''));
    }

    public function test_sanitize_row_mensanitasi_semua_elemen(): void
    {
        $row = ['normal', '=formula', '+plus', '123'];
        $result = CsvSanitizer::sanitizeRow($row);
        $this->assertSame(['normal', "'=formula", "'+plus", '123'], $result);
    }
}
