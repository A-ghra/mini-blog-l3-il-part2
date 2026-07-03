<?php

namespace Tests\Feature;

use App\Exceptions\LabPayException;
use App\Services\LabPayPhoneService;
use App\Support\LabPayOperator;
use Tests\TestCase;

class LabPayPhoneServiceTest extends TestCase
{
    public function test_valid_rdc_numbers_accepted(): void
    {
        $cases = [
            ['0811234567', 'mpesa'],
            ['+243811234567', 'mpesa'],
            ['243811234567', 'mpesa'],
            ['0814680761', 'mpesa'],
            ['+243814680761', 'mpesa'],
            ['0891234567', 'mpesa'],
            ['0899999999', 'mpesa'],
            ['0971234567', 'airtel_money'],
            ['0991234567', 'airtel_money'],
            ['+243991234567', 'airtel_money'],
            ['0841234567', 'orange_money'],
        ];

        foreach ($cases as [$phone, $operator]) {
            $result = LabPayPhoneService::validateOrFail($phone, $operator);
            $this->assertStringStartsWith('+243', $result['phone'], "Failed for {$phone}");
            $this->assertSame($operator, $result['operator'], "Failed for {$phone}");
        }
    }

    public function test_invalid_numbers_rejected(): void
    {
        $cases = [
            ['0711234567', 'mpesa'],
            ['123456', 'mpesa'],
            ['+254700123456', 'mpesa'],
            ['254700123456', 'mpesa'],
            ['abcdefghij', 'mpesa'],
            ['089123456789', 'mpesa'],
        ];

        foreach ($cases as [$phone, $operator]) {
            try {
                LabPayPhoneService::validateOrFail($phone, $operator);
                $this->fail("Expected rejection for {$phone}");
            } catch (LabPayException $exception) {
                $this->assertSame(LabPayPhoneService::INVALID_MESSAGE, $exception->getMessage());
            }
        }
    }

    public function test_validate_returns_bool(): void
    {
        $this->assertTrue(LabPayPhoneService::validate('0811234567', 'mpesa'));
        $this->assertFalse(LabPayPhoneService::validate('+254700123456', 'mpesa'));
    }

    public function test_auto_corrects_operator_on_mismatch(): void
    {
        $result = LabPayPhoneService::validateOrFail('0841234567', LabPayPhoneService::MPESA);

        $this->assertSame(LabPayPhoneService::ORANGE_MONEY, $result['operator']);
        $this->assertTrue($result['auto_corrected']);
        $this->assertSame('+243841234567', $result['phone']);
    }

    public function test_airtel_number_auto_corrects_from_mpesa_selection(): void
    {
        $result = LabPayPhoneService::validateOrFail('0971234567', LabPayPhoneService::MPESA);

        $this->assertSame(LabPayPhoneService::AIRTEL_MONEY, $result['operator']);
        $this->assertTrue($result['auto_corrected']);
    }

    public function test_normalization_local_to_e164(): void
    {
        $this->assertSame('+243991234567', LabPayPhoneService::normalizePhone('0991234567'));
    }

    public function test_normalization_243_without_plus(): void
    {
        $this->assertSame('+243811234567', LabPayPhoneService::normalizePhone('243811234567'));
    }

    public function test_detect_operator_mpesa(): void
    {
        $this->assertSame(LabPayPhoneService::MPESA, LabPayPhoneService::detectOperator('0811234567'));
    }

    public function test_detect_operator_orange(): void
    {
        $this->assertSame(LabPayPhoneService::ORANGE_MONEY, LabPayPhoneService::detectOperator('0841234567'));
    }

    public function test_detect_operator_airtel(): void
    {
        $this->assertSame(LabPayPhoneService::AIRTEL_MONEY, LabPayPhoneService::detectOperator('0971234567'));
    }

    public function test_legacy_operator_facade_delegates(): void
    {
        $this->assertSame('+243814680761', LabPayOperator::normalizePhone('0814680761'));
    }

    public function test_to_labpay_api_format_local_ten_digits(): void
    {
        $this->assertSame('0814680761', LabPayPhoneService::toLabPayApiFormat('0814680761'));
        $this->assertSame('0814680761', LabPayPhoneService::toLabPayApiFormat('+243814680761'));
        $this->assertSame(10, strlen(LabPayPhoneService::toLabPayApiFormat('+243814680761')));
    }
}
