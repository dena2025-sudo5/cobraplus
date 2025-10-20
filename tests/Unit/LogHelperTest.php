<?php

namespace Tests\Unit;

use App\Helpers\LogHelper;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

class LogHelperTest extends BaseTestCase
{
    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public function test_masks_password_in_portuguese(): void
    {
        $data = ['senha' => 'minha_senha_secreta'];
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('***MASKED***', $masked['senha']);
    }

    public function test_masks_password_in_english(): void
    {
        $data = ['password' => 'my_secret_password'];
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('***MASKED***', $masked['password']);
    }

    public function test_masks_password_confirmation(): void
    {
        $data = [
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'current_password' => 'old_secret'
        ];
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('***MASKED***', $masked['password']);
        $this->assertEquals('***MASKED***', $masked['password_confirmation']);
        $this->assertEquals('***MASKED***', $masked['current_password']);
    }

    public function test_masks_api_keys_and_tokens(): void
    {
        $data = [
            'api_key' => 'sk_live_abc123',
            'token' => 'bearer_token_xyz',
            'secret' => 'app_secret_key',
            'access_token' => 'access_abc123',
            'client_secret' => 'client_secret_xyz'
        ];
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('***MASKED***', $masked['api_key']);
        $this->assertEquals('***MASKED***', $masked['token']);
        $this->assertEquals('***MASKED***', $masked['secret']);
        $this->assertEquals('***MASKED***', $masked['access_token']);
        $this->assertEquals('***MASKED***', $masked['client_secret']);
    }

    public function test_masks_credit_card_info(): void
    {
        $data = [
            'card_number' => '4111111111111111',
            'cvv' => '123',
            'card_cvv' => '456'
        ];
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('***MASKED***', $masked['card_number']);
        $this->assertEquals('***MASKED***', $masked['cvv']);
        $this->assertEquals('***MASKED***', $masked['card_cvv']);
    }

    public function test_masks_phone_number(): void
    {
        $phone = '5511999887766';
        $masked = LogHelper::maskPhone($phone);
        
        $this->assertEquals('55***66', $masked);
    }

    public function test_masks_phone_in_array(): void
    {
        $data = ['phone' => '5511999887766', 'whatsapp' => '5521988776655'];
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('55***66', $masked['phone']);
        $this->assertEquals('55***55', $masked['whatsapp']);
    }

    public function test_masks_email(): void
    {
        $email = 'joao@example.com';
        $masked = LogHelper::maskEmail($email);
        
        $this->assertEquals('j**o@example.com', $masked);
    }

    public function test_masks_email_in_array(): void
    {
        $data = ['email' => 'usuario@example.com', 'e-mail' => 'admin@test.com'];
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('u*****o@example.com', $masked['email']);
        $this->assertEquals('a***n@test.com', $masked['e-mail']);
    }

    public function test_masks_cpf(): void
    {
        $cpf = '12345678900';
        $masked = LogHelper::maskDocument($cpf);
        
        $this->assertEquals('123*****900', $masked);
    }

    public function test_masks_cnpj(): void
    {
        $cnpj = '12345678000199';
        $masked = LogHelper::maskDocument($cnpj);
        
        $this->assertEquals('123********199', $masked);
    }

    public function test_masks_cpf_in_array(): void
    {
        $data = ['cpf' => '12345678900', 'cnpj' => '12345678000199'];
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('123*****900', $masked['cpf']);
        $this->assertEquals('123********199', $masked['cnpj']);
    }

    public function test_masks_nested_sensitive_data(): void
    {
        $data = [
            'user' => [
                'name' => 'João Silva',
                'senha' => 'senha123',
                'email' => 'joao@example.com',
                'phone' => '5511999887766'
            ],
            'payment' => [
                'card_number' => '4111111111111111',
                'cvv' => '123'
            ]
        ];
        
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('João Silva', $masked['user']['name']);
        $this->assertEquals('***MASKED***', $masked['user']['senha']);
        $this->assertEquals('j**o@example.com', $masked['user']['email']);
        $this->assertEquals('55***66', $masked['user']['phone']);
        $this->assertEquals('***MASKED***', $masked['payment']['card_number']);
        $this->assertEquals('***MASKED***', $masked['payment']['cvv']);
    }

    public function test_case_insensitive_masking(): void
    {
        $data = [
            'PASSWORD' => 'test123',
            'SENHA' => 'senha123',
            'Email' => 'test@example.com',
            'PHONE' => '5511999887766'
        ];
        
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals('***MASKED***', $masked['PASSWORD']);
        $this->assertEquals('***MASKED***', $masked['SENHA']);
        $this->assertEquals('t**t@example.com', $masked['Email']);
        $this->assertEquals('55***66', $masked['PHONE']);
    }

    public function test_handles_empty_values(): void
    {
        $this->assertEquals('', LogHelper::maskPhone(''));
        $this->assertEquals('', LogHelper::maskEmail(''));
        $this->assertEquals('', LogHelper::maskDocument(''));
    }

    public function test_handles_short_values(): void
    {
        $this->assertEquals('***12', LogHelper::maskPhone('12'));
        $this->assertEquals('12', LogHelper::maskEmail('12'));
        $this->assertEquals('**', LogHelper::maskDocument('12'));
    }

    public function test_preserves_non_sensitive_data(): void
    {
        $data = [
            'user_id' => 123,
            'name' => 'João Silva',
            'status' => 'active',
            'amount' => 99.90,
            'created_at' => '2025-10-02 12:00:00'
        ];
        
        $masked = LogHelper::maskSensitiveData($data);
        
        $this->assertEquals(123, $masked['user_id']);
        $this->assertEquals('João Silva', $masked['name']);
        $this->assertEquals('active', $masked['status']);
        $this->assertEquals(99.90, $masked['amount']);
        $this->assertEquals('2025-10-02 12:00:00', $masked['created_at']);
    }
}
