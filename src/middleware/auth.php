<?php
namespace Middleware;

class Auth
{
    public static function verificar()
    {
       if (session_status() === PHP_SESSION_NONE) {
            session_start();
     }

        if (!isset($_SESSION['usuario_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Acceso no autorizado']);
            exit;
        }

        return $_SESSION['usuario_id'];
    }
}