<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');

require_once __DIR__ . '/conexion.php';

try {
    $conexion = conectarBD();
    $metodo = $_SERVER['REQUEST_METHOD'];

    // LEER
    if ($metodo == 'GET') {
        $query = $conexion->query("SELECT a.*, u.nombres_completos AS responsable_actual
            FROM armamento a
            LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario_actual
            ORDER BY a.marca, a.tipo_arma ASC");
        $armas = $query->fetchAll(PDO::FETCH_ASSOC);
        $usuarios = $conexion->query("SELECT id_usuario, nombres_completos, rol FROM usuarios WHERE estado = 'Activo' ORDER BY nombres_completos")->fetchAll(PDO::FETCH_ASSOC);
        $pendientes = $conexion->query("SELECT m.*, a.serie, a.tipo_arma, a.marca,
            origen.nombres_completos AS nombre_origen, destino.nombres_completos AS nombre_destino
            FROM movimiento_armamento m
            JOIN armamento a ON a.id_arma = m.id_arma
            LEFT JOIN usuarios origen ON origen.id_usuario = m.id_usuario_origen
            LEFT JOIN usuarios destino ON destino.id_usuario = m.id_usuario_destino
            WHERE m.estado = 'Pendiente'
            ORDER BY m.fecha_solicitud DESC")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["status" => "success", "data" => $armas, "usuarios" => $usuarios, "pendientes" => $pendientes]);
    } 
    
    // CREAR
    elseif ($metodo == 'POST') {
        $datos = json_decode(file_get_contents("php://input"), true);
        $accion = trim($datos['accion'] ?? '');

        if ($accion !== '') {
            $idArma = filter_var($datos['id_arma'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$idArma) {
                echo json_encode(["status" => "error", "mensaje" => "Selecciona un arma válida."]); exit;
            }
            $solicitante = trim($datos['solicitante'] ?? 'Sistema');
            $observaciones = trim($datos['observaciones'] ?? '');

            if ($accion === 'aprobar' || $accion === 'rechazar') {
                $idMovimiento = filter_var($datos['id_movimiento'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$idMovimiento) {
                    echo json_encode(["status" => "error", "mensaje" => "Movimiento no válido."]); exit;
                }
                $movimiento = $conexion->prepare("SELECT * FROM movimiento_armamento WHERE id_movimiento = ? AND estado = 'Pendiente'");
                $movimiento->execute([$idMovimiento]);
                $mov = $movimiento->fetch(PDO::FETCH_ASSOC);
                if (!$mov) {
                    echo json_encode(["status" => "error", "mensaje" => "El movimiento ya fue resuelto."]); exit;
                }
                if ($accion === 'rechazar') {
                    $resolver = $conexion->prepare("UPDATE movimiento_armamento SET estado='Rechazado', aprobado_por=?, fecha_resolucion=NOW(), observaciones=? WHERE id_movimiento=?");
                    $resolver->execute([$solicitante, $observaciones, $idMovimiento]);
                    echo json_encode(["status" => "success", "mensaje" => "Traslado rechazado."]); exit;
                }
                $conexion->beginTransaction();
                $resolver = $conexion->prepare("UPDATE movimiento_armamento SET estado='Aprobado', aprobado_por=?, fecha_resolucion=NOW(), observaciones=? WHERE id_movimiento=?");
                $resolver->execute([$solicitante, $observaciones, $idMovimiento]);
                if ($mov['destino'] === 'Personal') {
                    $conexion->prepare("UPDATE armamento SET estado='Entregada', id_usuario_actual=?, fecha_asignacion=NOW() WHERE id_arma=?")
                        ->execute([$mov['id_usuario_destino'], $mov['id_arma']]);
                } elseif ($mov['destino'] === 'Mantenimiento') {
                    $conexion->prepare("UPDATE armamento SET estado='Mantenimiento', id_usuario_actual=NULL, fecha_asignacion=NULL WHERE id_arma=?")
                        ->execute([$mov['id_arma']]);
                } else {
                    $conexion->prepare("UPDATE armamento SET estado='En Armería', id_usuario_actual=NULL, fecha_asignacion=NULL WHERE id_arma=?")
                        ->execute([$mov['id_arma']]);
                }
                $conexion->commit();
                echo json_encode(["status" => "success", "mensaje" => "Movimiento aprobado."]); exit;
            }

            $destino = trim($datos['destino'] ?? 'Consola');
            if (!in_array($destino, ['Personal','Consola','Mantenimiento'], true)) {
                echo json_encode(["status" => "error", "mensaje" => "Destino no válido."]); exit;
            }
            $destinoUsuario = null;
            if ($destino === 'Personal') {
                $destinoUsuario = filter_var($datos['id_usuario_destino'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$destinoUsuario) {
                    echo json_encode(["status" => "error", "mensaje" => "Selecciona el custodio de destino."]); exit;
                }
            }

            $actual = $conexion->prepare("SELECT id_usuario_actual FROM armamento WHERE id_arma=?");
            $actual->execute([$idArma]);
            $filaActual = $actual->fetch(PDO::FETCH_ASSOC);
            if (!$filaActual) {
                echo json_encode(["status" => "error", "mensaje" => "Arma no encontrada."]); exit;
            }
            $tipoMovimiento = $destino === 'Mantenimiento' ? 'Mantenimiento' : ($destino === 'Consola' ? 'Devolución' : 'Asignación');
            $conexion->beginTransaction();
            $insert = $conexion->prepare("INSERT INTO movimiento_armamento
                (id_arma,id_usuario_origen,id_usuario_destino,tipo_movimiento,destino,estado,observaciones,solicitado_por,aprobado_por,fecha_resolucion)
                VALUES (?,?,?,?,?,'Aprobado',?,?,?,NOW())");
            $insert->execute([$idArma, $filaActual['id_usuario_actual'], $destinoUsuario, $tipoMovimiento, $destino, $observaciones, $solicitante, $solicitante]);
            if ($destino === 'Personal') {
                $conexion->prepare("UPDATE armamento SET estado='Entregada', id_usuario_actual=?, fecha_asignacion=NOW() WHERE id_arma=?")
                    ->execute([$destinoUsuario, $idArma]);
            } elseif ($destino === 'Mantenimiento') {
                $conexion->prepare("UPDATE armamento SET estado='Mantenimiento', id_usuario_actual=NULL, fecha_asignacion=NULL WHERE id_arma=?")
                    ->execute([$idArma]);
            } else {
                $conexion->prepare("UPDATE armamento SET estado='En Armería', id_usuario_actual=NULL, fecha_asignacion=NULL WHERE id_arma=?")
                    ->execute([$idArma]);
            }
            $conexion->commit();
            echo json_encode(["status" => "success", "mensaje" => "Movimiento registrado y aplicado."]); exit;
        }
        
        // Asignamos las variables primero (esto soluciona el error)
        $serie = trim(strtoupper($datos['serie']));
        $tipo = trim($datos['tipo']);
        $marca = trim(strtoupper($datos['marca']));
        $calibre = trim(strtoupper($datos['calibre']));

        $check = $conexion->prepare("SELECT id_arma FROM armamento WHERE serie = :serie");
        $check->bindParam(':serie', $serie);
        $check->execute();
        
        if($check->rowCount() > 0) {
            echo json_encode(["status" => "error", "mensaje" => "El numero de serie ya existe."]); exit;
        }

        $insert = $conexion->prepare("INSERT INTO armamento (serie, tipo_arma, marca, calibre, estado) VALUES (:serie, :tipo, :marca, :calibre, 'En Armería')");
        $insert->bindParam(':serie', $serie);
        $insert->bindParam(':tipo', $tipo);
        $insert->bindParam(':marca', $marca);
        $insert->bindParam(':calibre', $calibre);
        $insert->execute();

        echo json_encode(["status" => "success", "mensaje" => "Arma registrada exitosamente."]);
    }
    
    // ACTUALIZAR (EDICIÓN COMPLETA)
    elseif ($metodo == 'PUT') {
        $datos = json_decode(file_get_contents("php://input"), true);
        
        // Asignamos las variables primero
        $id_arma = $datos['id_arma'];
        $serie = trim(strtoupper($datos['serie']));
        $tipo = trim($datos['tipo']);
        $marca = trim(strtoupper($datos['marca']));
        $calibre = trim(strtoupper($datos['calibre']));
        $estado = $datos['estado'];

        $update = $conexion->prepare("UPDATE armamento SET serie=:serie, tipo_arma=:tipo, marca=:marca, calibre=:calibre, estado=:estado WHERE id_arma=:id");
        $update->bindParam(':serie', $serie);
        $update->bindParam(':tipo', $tipo);
        $update->bindParam(':marca', $marca);
        $update->bindParam(':calibre', $calibre);
        $update->bindParam(':estado', $estado);
        $update->bindParam(':id', $id_arma);
        $update->execute();
        
        echo json_encode(["status" => "success", "mensaje" => "Registro del arma actualizado."]);
    }

    // ELIMINAR (DAR DE BAJA LÓGICA)
    elseif ($metodo == 'DELETE') {
        $datos = json_decode(file_get_contents("php://input"), true);
        $id_arma = $datos['id_arma'];
        
        $delete = $conexion->prepare("UPDATE armamento SET estado='Inactiva' WHERE id_arma=:id");
        $delete->bindParam(':id', $id_arma);
        $delete->execute();
        
        echo json_encode(["status" => "success", "mensaje" => "Arma dada de baja (Inactiva)."]);
    }

} catch(PDOException $e) {
    echo json_encode(["status" => "error", "mensaje" => "Error de BD"]);
}
?>
