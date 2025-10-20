<?php

namespace App\Logging;

use Monolog\Formatter\LineFormatter;
use Monolog\LogRecord;

class Utf8LineFormatter extends LineFormatter
{
    public function format(LogRecord $record): string
    {
        $output = parent::format($record);
        
        // Remove BOM if present
        $output = $this->removeBom($output);
        
        // Ensure UTF-8 encoding without BOM
        if (!mb_check_encoding($output, 'UTF-8')) {
            $output = mb_convert_encoding($output, 'UTF-8', 'auto');
        }
        
        // Force UTF-8 encoding and remove any BOM again
        $output = $this->removeBom($output);
        
        return $output;
    }
    
    private function removeBom(string $text): string
    {
        // Remove UTF-8 BOM
        if (substr($text, 0, 3) === "\xEF\xBB\xBF") {
            $text = substr($text, 3);
        }
        
        // Remove UTF-16 BOM
        if (substr($text, 0, 2) === "\xFF\xFE" || substr($text, 0, 2) === "\xFE\xFF") {
            $text = substr($text, 2);
        }
        
        return $text;
    }
    
    protected function normalize($data, int $depth = 0): mixed
    {
        $normalized = parent::normalize($data, $depth);
        
        if (is_string($normalized)) {
            // Ensure proper UTF-8 encoding for strings
            if (!mb_check_encoding($normalized, 'UTF-8')) {
                $normalized = mb_convert_encoding($normalized, 'UTF-8', 'auto');
            }
        }
        
        return $normalized;
    }
}