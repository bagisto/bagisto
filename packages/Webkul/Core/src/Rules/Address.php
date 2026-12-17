<?php

namespace Webkul\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Address implements ValidationRule
{
    /**
     * Accept letters and marks of any script, digits, spaces, dashes and the punctuation a street
     * uses, up to 60 characters, and refuse angle brackets, double quotes, @, ; and =.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match("/^[\p{L}\p{M}\p{N}\s\p{Pd}'’,.\/#&()]{1,60}$/u", $value)) {
            $fail('core::validation.address')->translate();
        }
    }
}
