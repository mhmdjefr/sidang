<?php

class PasswordPolicy
{
    public const MIN_LENGTH = 12;

    public static function validate($password)
    {
        if (!is_string($password)) {
            return 'Password tidak valid.';
        }

        $characterCount = preg_match_all('/./us', $password, $matches);
        if ($characterCount === false) {
            return 'Password tidak valid.';
        }
        if ($characterCount < self::MIN_LENGTH) {
            return 'Password minimal 12 karakter.';
        }
        if (!preg_match('/\p{Lu}/u', $password) || !preg_match('/\p{Ll}/u', $password)) {
            return 'Password harus mengandung huruf besar dan huruf kecil.';
        }
        if (!preg_match('/\p{Nd}/u', $password)) {
            return 'Password harus mengandung setidaknya satu angka.';
        }
        if (!preg_match('/[\p{P}\p{S}]/u', $password)) {
            return 'Password harus mengandung setidaknya satu simbol.';
        }

        return null;
    }
}
