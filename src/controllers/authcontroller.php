<?php
namespace Controllers;

use Models\Usuario;
use Core\JwtHelper;

class AuthController
{
    private $usuario;

    public function __construct()
    {
        $this->usuario = new Usuario();
    }

    public function registrar()
    {
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['nombre'], $data['email'], $data['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Faltan campos']);
            return;
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'Email inválido']);
            return;
        }

        try {
            $nuevo = $this->usuario->registrar($data);
            echo json_encode(['usuario' => $nuevo]);
        } catch (\PDOException $e) {
            http_response_code(409);
            echo json_encode(['error' => 'El correo ya está registrado']);
        }
    }
 
    public function login()
    {
        if (session_status() === PHP_SESSION_NONE) {
        session_start();
         }

         

            $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['email'], $data['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Faltan credenciales']);
            return;
        }

        $usuario = $this->usuario->login($data['email'], $data['password']);

        if ($usuario) {
            $_SESSION['usuario_id'] = $usuario['id'];
            
            file_put_contents(__DIR__ . '/../../logs/login_debug.log', print_r($_SESSION, true));
            file_put_contents(__DIR__ . '/../../logs/verificar_debug.log', 'ID: ' . session_id() . ' | ' . print_r($_SESSION, true));

            echo json_encode(['mensaje' => 'Login exitoso', 'usuario' => $usuario]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Credenciales incorrectas']);
        }
    }

    public function logout()
    {
        session_start();
        session_destroy();
        echo json_encode(['mensaje' => 'Sesión cerrada']);
    }


    //login usando JWT
   

    public function loginJwt()
    {
        $data = json_decode(file_get_contents("php://input"), true);
        $usuario = $this->usuario->login($data['email'], $data['password']);

        if ($usuario) {
            $token = JwtHelper::generar(['usuario_id' => $usuario['id'], 'exp' => time() + 3600]);
            echo json_encode(['token' => $token]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Credenciales incorrectas']);
        }
    }

    public function verificarSesion()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
       // var_dump($_SESSION);
        file_put_contents(__DIR__ . '/../../logs/verificar_debug.log', 'ID: ' . session_id() . ' | ' . print_r($_SESSION, true));

        if (isset($_SESSION['usuario_id'])) {
            echo json_encode([
                'autenticado' => true,
                'usuario_id' => $_SESSION['usuario_id']
            ]);
        } else {
            echo json_encode(['autenticado' => false]);
        }
    }

}
