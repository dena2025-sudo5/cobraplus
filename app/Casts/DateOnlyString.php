<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Carbon\Carbon;
use InvalidArgumentException;

class DateOnlyString implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        if (!$value) {
            return null;
        }

        return $value;
    }

    public function set($model, string $key, $value, array $attributes)
    {
        if (!$value) {
            return null;
        }

        try {
            // Se já é um objeto DateTime/Carbon, extrair a data
            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d');
            }
            
            // Se é string, validar o formato rigorosamente
            $date = Carbon::createFromFormat('Y-m-d', $value);
            
            if ($date->format('Y-m-d') !== $value) {
                throw new InvalidArgumentException("Data deve estar no formato Y-m-d, recebido: {$value}");
            }
            
            return $date->format('Y-m-d');
        } catch (\Exception $e) {
            throw new InvalidArgumentException(
                "Formato de data inválido para {$key}. Use Y-m-d (ex: 2025-05-01). Erro: " . $e->getMessage()
            );
        }
    }
}
