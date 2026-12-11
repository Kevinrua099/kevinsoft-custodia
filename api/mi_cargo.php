<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/patrulla_actual.php';

try {
    $usuario = filter_input(INPUT_GET, 'usuario', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$usuario) {
        echo json_encode(['status' => 'error', 'mensaje' => 'Usuario no válido.']);
        exit;
    }

    $conexion = conectarBD();
    $patrulla = patrullaActual($conexion, $usuario);

    $qArmas = $conexion->prepare("SELECT serie, tipo_arma, marca, calibre
        FROM armamento
        WHERE id_usuario_actual = ? AND estado = 'Entregada'
        ORDER BY fecha_asignacion DESC");
    $qArmas->execute([$usuario]);
    $armas = $qArmas->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'patrulla' => $patrulla,
        'armas' => $armas,
    ]);
} catch (Throwable $e) {
    error_log('Error en mi_cargo.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'mensaje' => 'Error al consultar cargo actual.']);
}
