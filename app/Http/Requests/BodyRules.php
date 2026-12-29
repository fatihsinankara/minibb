<?php

namespace App\Http\Requests;

use Closure;

class BodyRules
{
    /** @return list<mixed> */
    public static function get(): array
    {
        return ['required', 'string', 'min:2', 'max:20000', function (string $attribute, mixed $value, Closure $fail): void {
            // The column is TEXT: its limit is in bytes, not characters.
            if (strlen($value) > 65535) {
                $fail(__('forum.body_too_long'));
            }
        }];
    }
}
