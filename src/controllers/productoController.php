<?php
namespace Controllers;
use Models\Producto; // Asegúrate de que la ruta al modelo sea correcta
use Core\Validator; // Asegúrate de que la ruta al validador sea correcta
use Middleware\Auth;


class ProductoController
{
    private $producto;


    public function __construct()
    {
        $this->producto = new Producto(); // Instancia del modelo Producto   
    }

    public function index()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $pagina = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $limite = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : 10;
        $offset = ($pagina - 1) * $limite;

        $nombre = $_GET['q'] ?? '';
        $disponible = isset($_GET['disponible']) && $_GET['disponible'] == '1';

        $productos = $this->producto->getAllFiltrado($limite, $offset, $nombre, $disponible);
        $total = $this->producto->contarTotalFiltrado($nombre, $disponible);
        $totalPaginas = ceil($total / $limite);

        foreach ($productos as &$producto) {
            $producto['agotado'] = $producto['stock'] <= 0;
        }

        echo json_encode([
            'pagina_actual' => $pagina,
            'total_productos' => $total,
            'total_paginas' => $totalPaginas,
            'productos' => $productos
        ]);
    }

    public function show($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $resultado = $this->producto->getById($id);
        if (!$resultado) {
            http_response_code(404);
            echo json_encode(['error' => 'Producto no encontrado']);
            return;
        }
        echo json_encode(['producto' =>  $resultado]);
    }

    public function store()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $usuarioId = Auth::verificar(); // ✅ obtener ID del usuario autenticado

        // Supongamos que usas $_POST y $_FILES (formulario multipart)
        $nombre = $_POST['nombre'] ?? '';
        $precio = $_POST['precio'] ?? 0;
        $stock  = $_POST['stock'] ?? 0;

        // Guardar imagen si existe
        $imagen = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
            $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nombreImagen = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['imagen']['tmp_name'], __DIR__ . '/../../public/uploads/' . $nombreImagen);
            $imagen = $nombreImagen;
        }

        $this->producto->create([
            'nombre'     => $nombre,
            'precio'     => $precio,
            'stock'      => $stock,
            'imagen'     => $imagen,
            'usuario_id' => $usuarioId  // ✅ se agrega el usuario que publica el producto
        ]);

        echo json_encode(['mensaje' => 'Producto creado']);
    }

    public function update($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $productoExistente = $this->producto->getById($id);

        if (!$productoExistente) {
            http_response_code(404);
            echo json_encode(['error' => 'Producto no encontrado']);
            return;
        }

        $nombre = $_REQUEST['nombre'] ?? '';
        $precio = $_REQUEST['precio'] ?? '';
        $stock = $_REQUEST['stock'] ?? '';
        $data = ['nombre' => $nombre, 'precio' => $precio, 'stock' => $stock];
      

        $errores = Validator::validarProducto($data);
        if (!empty($errores)) {
            http_response_code(400);
            echo json_encode(['errores' => $errores]);
            return;
        }

        // Manejar nueva imagen
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nombreArchivo = uniqid() . '.' . $ext;

            $rutaDestino = __DIR__ . '/../../public/uploads/' . $nombreArchivo;
            move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino);

            // Eliminar imagen anterior si existe
            if (!empty($productoExistente['imagen'])) {
                $rutaAntigua = __DIR__ . '/../../public/uploads/' . $productoExistente['imagen'];
                if (file_exists($rutaAntigua)) {
                    unlink($rutaAntigua);
                }
            }

            $data['imagen'] = $nombreArchivo;
        } else {
            // Si no se envía imagen, conservar la actual
            $data['imagen'] = $productoExistente['imagen'];
        }

        $actualizado = $this->producto->update($id, $data);
        echo json_encode($actualizado);
    }
    public function destroy($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $ok = $this->producto->delete($id);
        if (!$ok) {
            http_response_code(404);
            echo json_encode(['error' => 'Producto no encontrado o error al eliminar']);
            return;
        }
        http_response_code(200); // Código de estado 200 OK
        echo json_encode(['mensaje' => "Producto $id eliminado"]);
    }

    
    public function misProductos()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $usuarioId = Auth::verificar();

        $misProductos = $this->producto->getByUserId($usuarioId);
        echo json_encode($misProductos);
    }
}
