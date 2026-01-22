<?php
namespace Controllers;

use Middleware\Auth;
use Models\Producto;
use Models\Venta;

class CarritoController
{
    private $producto;
    private $venta;

    public function __construct()
    {
        $this->producto = new Producto();
        $this->venta = new Venta();
    }

    public function agregar()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $usuarioId = Auth::verificar();

        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['producto_id']) || !isset($data['cantidad'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Faltan campos: producto_id y cantidad']);
            return;
        }

        $productoId = intval($data['producto_id']);
        $cantidad = max(1, intval($data['cantidad']));

        $producto = $this->producto->getById($productoId);

        if (!$producto) {
            http_response_code(404);
            echo json_encode(['error' => 'Producto no encontrado']);
            return;
        }

        if ($cantidad > $producto['stock']) {
            http_response_code(400);
            echo json_encode(['error' => 'La cantidad solicitada supera el stock disponible']);
            return;
        }

        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        $carritoActual = $_SESSION['carrito'][$productoId] ?? 0;
        $nuevaCantidad = $carritoActual + $cantidad;

        if ($nuevaCantidad > $producto['stock']) {
            http_response_code(400);
            echo json_encode(['error' => 'No puedes tener más en el carrito que el stock disponible']);
            return;
        }

        $_SESSION['carrito'][$productoId] = $nuevaCantidad;

        echo json_encode(['mensaje' => 'Producto agregado al carrito']);
    }

    public function ver()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $usuarioId = Auth::verificar();

        $carrito = $_SESSION['carrito'] ?? [];

        if (empty($carrito)) {
            echo json_encode(['carrito' => [], 'total_carrito' => 0]);
            return;
        }

        $productosEnCarrito = [];
        $total = 0;

        foreach ($carrito as $productoId => $cantidad) {
            $producto = $this->producto->getById($productoId);
            if (!$producto) continue;

            $subtotal = round($producto['precio'] * $cantidad, 2);
            $total += $subtotal;

            $productosEnCarrito[] = [
                'id'       => $producto['id'],
                'nombre'   => $producto['nombre'],
                'precio'   => $producto['precio'],
                'imagen'   => $producto['imagen'],
                'stock'    => $producto['stock'],
                'cantidad' => $cantidad,
                'subtotal' => $subtotal
            ];
        }

        echo json_encode([
            'carrito' => $productosEnCarrito,
            'total_carrito' => round($total, 2)
        ]);
    }

    public function vaciar()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $usuarioId = Auth::verificar();

        $_SESSION['carrito'] = [];
        echo json_encode(['mensaje' => 'Carrito vaciado']);
    }

    public function eliminar()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $usuarioId = Auth::verificar();

        $data = json_decode(file_get_contents("php://input"), true);
        if (!isset($data['producto_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Debe especificar producto_id']);
            return;
        }

        $productoId = $data['producto_id'];
        unset($_SESSION['carrito'][$productoId]);

        echo json_encode(['mensaje' => 'Producto eliminado del carrito']);
    }

    public function actualizarCantidad()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $usuarioId = \Middleware\Auth::verificar();
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['producto_id'], $data['cantidad'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Debe enviar producto_id y cantidad']);
        return;
    }

    $productoId = intval($data['producto_id']);
    $cantidad = max(0, intval($data['cantidad']));

    $producto = $this->producto->getById($productoId);

    if (!$producto) {
        http_response_code(404);
        echo json_encode(['error' => 'Producto no encontrado']);
        return;
    }

    if ($cantidad > $producto['stock']) {
        http_response_code(400);
        echo json_encode(['error' => 'La cantidad solicitada supera el stock disponible']);
        return;
    }

    if ($cantidad === 0) {
        unset($_SESSION['carrito'][$productoId]);
    } else {
        $_SESSION['carrito'][$productoId] = $cantidad;
    }

    // Calcular nuevo subtotal y total
    $nuevoSubtotal = round($producto['precio'] * $cantidad, 2);
    $totalCarrito = 0;

    foreach ($_SESSION['carrito'] as $id => $cant) {
        $p = $this->producto->getById($id);
        if ($p) {
            $totalCarrito += $p['precio'] * $cant;
        }
    }

    echo json_encode([
    'mensaje' => 'Cantidad actualizada',
    'nuevo_subtotal' => $nuevoSubtotal,
    'total_carrito' => round($totalCarrito, 2),
    'stock_disponible' => $producto['stock']
]);
}


    public function comprar()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $usuarioId = Auth::verificar();

        $carrito = $_SESSION['carrito'] ?? [];

        if (empty($carrito)) {
            echo json_encode(['error' => 'Carrito vacío']);
            return;
        }

        $ventas = [];

        foreach ($carrito as $productoId => $cantidad) {
            $producto = $this->producto->getById($productoId);

            if (!$producto || $producto['usuario_id'] == $usuarioId || $producto['stock'] < $cantidad) {
                continue; // producto inválido
            }

            $exito = $this->venta->registrarVenta($productoId, $usuarioId);

            if ($exito) {
                $this->producto->reducirStock($productoId, $cantidad);
                $ventas[] = [
                    'producto_id' => $productoId,
                    'cantidad' => $cantidad,
                    'fecha' => date('Y-m-d H:i:s')
                ];
            }
        }

        $_SESSION['carrito'] = [];

        echo json_encode([
            'mensaje' => 'Compra completada',
            'ventas' => $ventas
        ]);
    }
}
