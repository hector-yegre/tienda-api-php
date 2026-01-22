<?php
namespace Models;

use Config\Database;
use PDO;

class Producto
{
    private $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function getAll()
    {
        $stmt = $this->db->query("SELECT * FROM productos");
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function create($data)
    {
        $stmt = $this->db->prepare("INSERT INTO productos (nombre, precio, stock, imagen, usuario_id) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['nombre'],
            $data['precio'],
            $data['stock'],
            $data['imagen'],
            $data['usuario_id']
        ]);
    }

    public function update($id, $data)
{
    $stmt = $this->db->prepare("UPDATE productos SET nombre = ?, precio = ?, stock = ?, imagen = ? WHERE id = ?");
    $stmt->execute([
        $data['nombre'],
        $data['precio'],
        $data['stock'],
        $data['imagen'],
        $id
    ]);
    return $this->getById($id);
}

    public function delete($id)
    {
        $imagen = $this->getById($id)['imagen'];
        $stmt = $this->db->prepare("DELETE FROM productos WHERE id = ?");
        if ($imagen) {
            $rutaImagen = __DIR__ . '/../../public/uploads/' . $imagen;
            if (file_exists($rutaImagen)) {
                unlink($rutaImagen); // Eliminar archivo de imagen
            }
        }
        return $stmt->execute([$id]);
    }

    public function getByUserId($usuarioId)
    {
        $stmt = $this->db->prepare("SELECT * FROM productos WHERE usuario_id = ?");
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll();
    }
   public function reducirStock($productoId, $cantidad = 1)
    {
        $stmt = $this->db->prepare("UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?");
        $stmt->execute([$cantidad, $productoId, $cantidad]);
        return $stmt->rowCount() > 0;
    }


    public function getAllPaginado($limit = 10, $offset = 0)
    {
        $stmt = $this->db->prepare("SELECT * FROM productos LIMIT ? OFFSET ?");
        $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(2, (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function contarTotal()
    {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM productos");
        return $stmt->fetch()['total'];
    }

public function getAllFiltrado($limit = 10, $offset = 0, $nombre = '', $soloDisponibles = false)
{
    $sql = "
        SELECT 
            p.*, 
            u.nombre AS vendedor_nombre, 
            u.email AS vendedor_email,
            p.creado_en
        FROM productos p
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE 1=1
    ";
    $params = [];

    if ($nombre !== '') {
        $sql .= " AND p.nombre LIKE ?";
        $params[] = "%$nombre%";
    }

    if ($soloDisponibles) {
        $sql .= " AND p.stock > 0";
    }

    $sql .= " ORDER BY p.creado_en DESC LIMIT ? OFFSET ?";
    $params[] = (int)$limit;
    $params[] = (int)$offset;

    $stmt = $this->db->prepare($sql);

    foreach ($params as $i => $value) {
        $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue($i + 1, $value, $type);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
    public function contarTotalFiltrado($nombre = '', $soloDisponibles = false)
    {
        $sql = "SELECT COUNT(*) as total FROM productos WHERE 1=1";
        $params = [];

        if ($nombre !== '') {
            $sql .= " AND nombre LIKE ?";
            $params[] = "%$nombre%";
        }

        if ($soloDisponibles) {
            $sql .= " AND stock > 0";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch()['total'];
    }

}
