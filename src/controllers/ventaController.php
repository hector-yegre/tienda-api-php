<?php
namespace Controllers;

use Models\Venta;
use Models\Producto;
use Middleware\Auth;

class VentaController
{
    private $venta;
    private $producto;

    public function __construct()
    {
        $this->venta = new Venta();
        $this->producto = new Producto();
    }

    public function registrarVenta()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $compradorId = Auth::verificar();
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['producto_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Falta producto_id']);
            return;
        }

        $producto = $this->producto->getById($data['producto_id']);

        if (!$producto) {
            http_response_code(404);
            echo json_encode(['error' => 'Producto no encontrado']);
            return;
        }

        if ($producto['usuario_id'] == $compradorId) {
            http_response_code(400);
            echo json_encode(['error' => 'No puedes comprar tu propio producto']);
            return;
        }

        if ($producto['stock'] <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Producto sin stock']);
            return;
        }

        $stockReducido = $this->producto->reducirStock($producto['id']);

        if (!$stockReducido) {
            http_response_code(400);
            echo json_encode(['error' => 'No fue posible reducir stock']);
            return;
        }

       // $venta = $this->venta->registrarVenta($producto['id'], $compradorId);
        $cantidad = isset($data['cantidad']) ? (int)$data['cantidad'] : 1;
        $venta = $this->venta->registrarVenta($producto['id'], $compradorId, $cantidad);

        echo json_encode(['venta' => $venta]);
    }


   public function misVentas()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $usuarioId = \Middleware\Auth::verificar();

    $desde = $_GET['desde'] ?? null;
    $hasta = $_GET['hasta'] ?? null;

    $ventas = $this->venta->getVentasPorUsuario($usuarioId, $desde, $hasta);
    echo json_encode($ventas);
}

  public function misCompras()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $usuarioId = \Middleware\Auth::verificar();
    $fechaInicio = $_GET['fecha_inicio'] ?? null;
    $fechaFin = $_GET['fecha_fin'] ?? null;

    $compras = $this->venta->getComprasPorUsuario($usuarioId, $fechaInicio, $fechaFin);
    echo json_encode($compras);
}

    //metodo para simular una pasarela de pagos
   public function pagarSimulado()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $usuarioId = \Middleware\Auth::verificar();
    $productoId = json_decode(file_get_contents("php://input"), true)['producto_id'] ?? null;

    if (!$productoId) {
        echo json_encode(['error' => 'ID de producto requerido']);
        return;
    }

    $producto = $this->producto->getById($productoId);

    if (!$producto) {
        echo json_encode(['error' => 'Producto no válido']);
        return;
    }

    if ($producto['usuario_id'] == $usuarioId) {
        echo json_encode(['error' => 'No puedes comprar tu propio producto']);
        return;
    }

    if ($producto['stock'] <= 0) {
        echo json_encode(['error' => 'Producto sin stock']);
        return;
    }

    // 🔻 Registrar venta
    $ventaExitosa = $this->venta->registrarVenta($productoId, $usuarioId);

    if (!$ventaExitosa) {
        echo json_encode(['error' => 'No se pudo registrar la venta']);
        return;
    }

    // 🔻 Reducir stock
    $this->producto->reducirStock($productoId, 1);

    echo json_encode(['mensaje' => 'Compra realizada con éxito']);
}

public function comprarCarrito()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $usuarioId = \Middleware\Auth::verificar();

    if (empty($_SESSION['carrito'])) {
        http_response_code(400);
        echo json_encode(['error' => 'El carrito está vacío']);
        return;
    }

    $productos = $_SESSION['carrito'];
    $ventasRealizadas = [];

    foreach ($productos as $productoId => $cantidad) {
        $producto = $this->producto->getById($productoId);

        if (!$producto || $producto['usuario_id'] == $usuarioId || $producto['stock'] < $cantidad) {
            continue; // ignorar productos inválidos
        }

        $stockReducido = $this->producto->reducirStock($productoId, $cantidad);

        if ($stockReducido) {
            $ventaExitosa = $this->venta->registrarVenta($productoId, $usuarioId, $cantidad);
            if ($ventaExitosa) {
                $ventasRealizadas[] = [
                    'producto_id' => $productoId,
                    'cantidad' => $cantidad
                ];
            }
        }
    }

    $_SESSION['carrito'] = [];

    echo json_encode([
        'mensaje' => 'Compra completada',
        'ventas' => $ventasRealizadas
    ]);
}

    
}
