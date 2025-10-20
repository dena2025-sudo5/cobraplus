<?php

use App\Helpers\LogHelper;

if (!function_exists('debug_log')) {
    function debug_log(string $message, array $context = []): void
    {
        LogHelper::debugLog($message, $context);
    }
}

if (!function_exists('audit_log')) {
    function audit_log(string $message, array $context = []): void
    {
        LogHelper::auditLog($message, $context);
    }
}

if (!function_exists('security_log')) {
    function security_log(string $message, array $context = [], string $level = 'warning'): void
    {
        LogHelper::securityLog($message, $context, $level);
    }
}

if (!function_exists('operation_log')) {
    function operation_log(string $message, array $context = []): void
    {
        LogHelper::operationLog($message, $context);
    }
}

if (!function_exists('mask_phone')) {
    function mask_phone(string $phone): string
    {
        return LogHelper::maskPhone($phone);
    }
}

if (!function_exists('mask_email')) {
    function mask_email(string $email): string
    {
        return LogHelper::maskEmail($email);
    }
}

if (!function_exists('mask_document')) {
    function mask_document(string $document): string
    {
        return LogHelper::maskDocument($document);
    }
}

if (!function_exists('conditional_info')) {
    function conditional_info(string $message, array $context = [], bool $condition = null): void
    {
        LogHelper::conditionalInfo($message, $context, $condition);
    }
}

if (!function_exists('conditional_debug')) {
    function conditional_debug(string $message, array $context = []): void
    {
        LogHelper::conditionalDebug($message, $context);
    }
}
