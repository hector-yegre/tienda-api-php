<?php
namespace Models;

use Config\Database;
use PDO;

class Venta
{
    private $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

   public function registrarVenta($productoId, $compradorId, $cantidad =1)
    {
        try {
            
            $stmt = $this->db->prepare("INSERT INTO ventas (producto_id, comprador_id, cantidad, fecha) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$productoId, $compradorId, $cantidad]); 

            return true;
        } catch (PDOException $e) {
            file_put_contents(__DIR__ . '/../../logs/error_ventas.log', $e->getMessage());
            return false;
        }
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("
            SELECT v.id, v.fecha, 
                   p.nombre AS producto, 
                   u.nombre AS comprador
            FROM ventas v
            JOIN productos p ON v.producto_id = p.id
            JOIN usuarios u ON v.comprador_id = u.id
            WHERE v.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

  public function getVentasPorUsuario($usuarioId, $desde = null, $hasta = null)
{
    $sql = "
        SELECT v.id, v.fecha, v.cantidad,
               p.nombre AS producto,
               p.imagen,
               u.nombre AS comprador
        FROM ventas v
        JOIN productos p ON v.producto_id = p.id
        JOIN usuarios u ON v.comprador_id = u.id
        WHERE p.usuario_id = ?
    ";

    $params = [$usuarioId];

    if ($desde) {
        $sql .= " AND DATE(v.fecha) >= ?";
        $params[] = $desde;
    }

    if ($hasta) {
        $sql .= " AND DATE(v.fecha) <= ?";
        $params[] = $hasta;
    }

    $sql .= " ORDER BY v.fecha DESC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}


 public function getComprasPorUsuario($usuarioId, $fechaInicio = null, $fechaFin = null)
{
    $sql = "
        SELECT v.id, v.fecha,
               p.nombre AS producto,
               p.imagen,
               p.precio,
               v.cantidad,
               u.nombre AS vendedor
        FROM ventas v
        JOIN productos p ON v.producto_id = p.id
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE v.comprador_id = ?
    ";

    $params = [$usuarioId];

    if ($fechaInicio) {
        $sql .= " AND DATE(v.fecha) >= ?";
        $params[] = $fechaInicio;
    }

    if ($fechaFin) {
        $sql .= " AND DATE(v.fecha) <= ?";
        $params[] = $fechaFin;
    }

    $sql .= " ORDER BY v.fecha DESC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}



    
}
