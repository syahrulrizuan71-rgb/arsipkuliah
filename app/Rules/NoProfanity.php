<?php

namespace App\Rules;

use App\Support\ProfanityFilter;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoProfanity implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        if (ProfanityFilter::containsProfanity($value)) {
            $fail('Penjelasan tambahan terindikasi menggunakan bahasa yang tidak sopan. Mohon gunakan kata-kata yang baik dan objektif.');
        }
    }
}
