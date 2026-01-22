<?php
namespace Core;

class JwtHelper
{
    private static $clave = "secreta123"; 
    private static $alg = 'sha256';

    public static function generar($payload)
    {
        $header = base64_encode(json_encode(['alg' => self::$alg, 'typ' => 'JWT']));
        $body   = base64_encode(json_encode($payload));
        $firma  = hash_hmac(self::$alg, "$header.$body", self::$clave);
        return "$header.$body.$firma";
    }

    public static function verificar($token)
    {
        [$header, $body, $firma] = explode('.', $token);
        $firmaVerificada = hash_hmac(self::$alg, "$header.$body", self::$clave);

        if (hash_equals($firmaVerificada, $firma)) {
            return json_decode(base64_decode($body), true);
        }

        return false;
    }
}
