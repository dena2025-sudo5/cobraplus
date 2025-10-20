<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class LogHelper
{
    public static function debugLog(string $message, array $context = []): void
    {
        if (config('app.debug')) {
            Log::channel('debug')->debug($message, self::maskSensitiveData($context));
        }
    }

    public static function auditLog(string $message, array $context = []): void
    {
        Log::channel('audit')->info($message, self::maskSensitiveData($context));
    }

    public static function securityLog(string $message, array $context = [], string $level = 'warning'): void
    {
        Log::channel('security')->{$level}($message, self::maskSensitiveData($context));
    }

    public static function operationLog(string $message, array $context = []): void
    {
        Log::channel('operations')->info($message, self::maskSensitiveData($context));
    }

    public static function maskSensitiveData(array $data): array
    {
        array_walk_recursive($data, function (&$value, $key) {
            $sensitiveKeys = [
                'password', 'senha', 'password_confirmation', 'password_current',
                'new_password', 'old_password', 'current_password', 'confirm_password',
                'token', 'secret', 'api_key', 'apikey', 'api_secret',
                'access_token', 'refresh_token', 'bearer', 'authorization',
                'credit_card', 'card_number', 'cvv', 'card_cvv', 'card_cvc',
                'private_key', 'pkey', 'secret_key', 'encryption_key',
                'client_secret', 'app_secret', 'webhook_secret'
            ];

            $key_lower = strtolower((string) $key);
            
            if (in_array($key_lower, $sensitiveKeys, true)) {
                $value = '***MASKED***';
            } elseif ($key_lower === 'phone' || $key_lower === 'telephone' || $key_lower === 'whatsapp') {
                $value = self::maskPhone((string) $value);
            } elseif ($key_lower === 'email' || $key_lower === 'e-mail') {
                $value = self::maskEmail((string) $value);
            } elseif ($key_lower === 'cpf' || $key_lower === 'cnpj') {
                $value = self::maskDocument((string) $value);
            }
        });

        return $data;
    }

    public static function maskPhone(string $phone): string
    {
        if (empty($phone)) {
            return $phone;
        }

        $clean = preg_replace('/\D/', '', $phone);
        $length = strlen($clean);

        if ($length < 4) {
            return '***' . $clean;
        }

        return substr($clean, 0, 2) . '***' . substr($clean, -2);
    }

    public static function maskEmail(string $email): string
    {
        if (empty($email) || !str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email);
        $localLength = strlen($local);

        if ($localLength <= 2) {
            $maskedLocal = str_repeat('*', $localLength);
        } else {
            $maskedLocal = $local[0] . str_repeat('*', $localLength - 2) . $local[$localLength - 1];
        }

        return $maskedLocal . '@' . $domain;
    }

    public static function maskDocument(string $document): string
    {
        if (empty($document)) {
            return $document;
        }

        $clean = preg_replace('/\D/', '', $document);
        $length = strlen($clean);

        if ($length < 4) {
            return str_repeat('*', $length);
        }

        return substr($clean, 0, 3) . str_repeat('*', $length - 6) . substr($clean, -3);
    }

    public static function conditionalInfo(string $message, array $context = [], bool $condition = null): void
    {
        $shouldLog = $condition ?? config('app.debug');
        
        if ($shouldLog) {
            Log::info($message, self::maskSensitiveData($context));
        }
    }

    public static function conditionalDebug(string $message, array $context = []): void
    {
        if (config('app.debug')) {
            Log::debug($message, self::maskSensitiveData($context));
        }
    }
}
