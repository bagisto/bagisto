<?php

namespace Webkul\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Address implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        /**
         * Letters and combining marks of any script, digits (full-width ones included),
         * spaces, dashes and the punctuation street addresses use, such as "St.",
         * "12/3", "#12-34" and "l'Église". Angle brackets, double quotes, @, ; and = stay out.
         */
        if (! preg_match("/^[\p{L}\p{M}\p{N}\s\p{Pd}'’,.\/#&()]{1,60}$/u", $value)) {
            $fail('core::validation.address')->translate();
        }
    }
}
