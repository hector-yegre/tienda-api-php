<?php

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';

header("Access-Control-Allow-Origin: $origin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    //echo "Cargando: $file<br>";
    if (file_exists($file)) {
        require_once $file;
    }
});



use Core\Router;
use Controllers\ProductoController;
use Controllers\AuthController;
use Controllers\VentaController;
use Controllers\CarritoController;

// Instancia del router
$router = new Router();

// definicion de rutas
$router->get('/productos', [ProductoController::class, 'index']);
$router->get('/productos/{id}', [ProductoController::class, 'show']);
$router->get('/mis-productos', [ProductoController::class, 'misProductos']);
$router->post('/productos', [ProductoController::class, 'store']);
$router->put('/productos/{id}', [ProductoController::class, 'update']);
$router->delete('/productos/{id}', [ProductoController::class, 'destroy']);


//controladores de tutas de autheticacion
$router->post('/registro', [AuthController::class, 'registrar']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/login-jwt', [AuthController::class, 'loginJwt']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/verificar',[AuthController::class, 'verificarSesion']);



//grupo de rutas para ventas
$router->post('/ventas', [VentaController::class, 'registrarVenta']);
$router->get('/mis-ventas', [VentaController::class, 'misVentas']);
$router->get('/mis-compras', [VentaController::class, 'misCompras']);
$router->post('/pago-simulado', [VentaController::class, 'pagoSimulado']);


//rutas de carrito
$router->post('/carrito/agregar', [CarritoController::class, 'agregar']);
$router->get('/carrito', [CarritoController::class, 'ver']);
$router->post('/carrito/vaciar', [CarritoController::class, 'vaciar']);
$router->post('/carrito/comprar', [VentaController::class, 'comprarCarrito']);
$router->post('/carrito/eliminar', [CarritoController::class, 'eliminar']);
$router->post('/carrito/actualizar', [CarritoController::class, 'actualizarCantidad']);


// Limpiar el path base de la URI (ajustado para XAMPP)
$basePath = '/tienda-api/public'; // AJUSTA según tu carpeta real
$uri = str_replace($basePath, '', strtok($_SERVER['REQUEST_URI'], '?'));

// Despachar la petición
$router->dispatch($uri, $_SERVER['REQUEST_METHOD']);