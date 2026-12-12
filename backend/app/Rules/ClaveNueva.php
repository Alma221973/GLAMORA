<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ClaveNueva implements ValidationRule
{
    public const MINIMO = 5;
    public const MAX_BYTES = 72;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '' || mb_strlen($value) < self::MINIMO) {
            $fail('Usa al menos '.self::MINIMO.' caracteres.');
        } elseif (strlen($value) > self::MAX_BYTES || str_contains($value, "\0")) {
            $fail('Usa hasta 72 bytes y evita caracteres nulos. Las letras con tilde pueden ocupar más de un byte.');
        }
    }
}
