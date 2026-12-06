<?php

class CredentialHelper
{
    public static function generateTemporaryPassword()
    {
        return rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    }
}
