<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/**
 * Shared strong-password policy for registration and password changes.
 */
class PasswordRules
{
    public const MAX_LENGTH = 32;

    public static function required(): array
    {
        return ['required', 'string', 'max:'.self::MAX_LENGTH, 'confirmed', self::policy()];
    }

    public static function requiredUnconfirmed(): array
    {
        return ['required', 'string', 'max:'.self::MAX_LENGTH, self::policy()];
    }

    public static function optional(): array
    {
        return ['nullable', 'string', 'max:'.self::MAX_LENGTH, self::policy()];
    }

    public static function optionalConfirmed(): array
    {
        return ['nullable', 'string', 'max:'.self::MAX_LENGTH, 'confirmed', self::policy()];
    }

    public static function policy(): Password
    {
        return Password::min(8)
            ->mixedCase()
            ->numbers()
            ->symbols();
    }

    public static function messages(string $field = 'password'): array
    {
        return [
            "{$field}.required" => 'Password is required.',
            "{$field}.min" => 'Password must be at least 8 characters.',
            "{$field}.max" => 'Password must not be more than '.self::MAX_LENGTH.' characters.',
            "{$field}.confirmed" => 'Password confirmation does not match.',
            "{$field}.mixed" => 'Password must include at least one uppercase and one lowercase letter.',
            "{$field}.numbers" => 'Password must include at least one number.',
            "{$field}.symbols" => 'Password must include at least one special character (e.g. @, #, $, %, &).',
        ];
    }

    public static function hint(): string
    {
        return '8 to '.self::MAX_LENGTH.' characters with uppercase, lowercase, number, and special character.';
    }
}
