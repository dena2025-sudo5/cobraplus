<?php

namespace App\Services\Refactored\Contracts;

/**
 * Interface para cliente HTTP otimizado
 * Define contrato para comunicação com APIs externas
 */
interface ApiClientInterface
{
    /**
     * Executa requisição GET com cache automático
     */
    public function get(string $endpoint, array $params = [], int $timeout = 10): array;
    
    /**
     * Executa requisição POST com retry automático
     */
    public function post(string $endpoint, array $data = [], int $timeout = 30): array;
    
    /**
     * Executa requisição DELETE com timeout otimizado
     */
    public function delete(string $endpoint, int $timeout = 30): array;
    
    /**
     * Testa conectividade com a API
     */
    public function testConnection(): bool;
    
    /**
     * Limpa cache de requisições GET
     */
    public function clearCache(): void;
}