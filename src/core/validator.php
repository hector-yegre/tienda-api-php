<?php
namespace Core;

class Validator
{
    public static function validarProducto(array $data): array
    {
        $errores = [];

        if (!isset($data['nombre']) || trim($data['nombre']) === '') {
            $errores['nombre'] = 'El nombre es obligatorio.';
        }

        if (!isset($data['precio']) || !is_numeric($data['precio']) || $data['precio'] <= 0) {
            $errores['precio'] = 'El precio debe ser un número positivo.';
        }

        return $errores;
    }
}