
<?php
session_start();

if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

require_once "config/conexion.php";

// SOLO PERMITIR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: solicitudes.php");
    exit();
}

// VALIDAR DATOS
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$nuevoEstado = $_POST["estado"] ?? "";

$estadosPermitidos = [
    "pendiente",
    "en_proceso",
    "completada",
    "cancelada"
];

if (!$id || $id <= 0 || !in_array($nuevoEstado, $estadosPermitidos, true)) {
    header("Location: solicitudes.php");
    exit();
}

try {

    $conexion->beginTransaction();

    // BUSCAR SOLICITUD
    $sql = "SELECT estado
            FROM Solicitudes
            WHERE id_solicitud = ?";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([$id]);

    $solicitud = $stmt->fetch();

    if (!$solicitud) {
        $conexion->rollBack();
        header("Location: solicitudes.php");
        exit();
    }

    $estadoAnterior = $solicitud["estado"];

    // COMPROBAR SI EL ESTADO CAMBIÓ
    if ($estadoAnterior !== $nuevoEstado) {

        // ACTUALIZAR SOLICITUD
        $sql = "UPDATE Solicitudes
                SET estado = ?
                WHERE id_solicitud = ?";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([$nuevoEstado, $id]);

        // REGISTRAR CAMBIO EN HISTORIAL
        $comentario = "Cambio de estado: "
                    . $estadoAnterior
                    . " → "
                    . $nuevoEstado;

        $sql = "INSERT INTO Historial
                (id_solicitud, id_empleado, comentario, fecha)
                VALUES (?, NULL, ?, NOW())";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([$id, $comentario]);
    }

    $conexion->commit();

    header("Location: solicitudes.php");
    exit();

} catch (PDOException $e) {

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    die("Error al actualizar la solicitud.");
}
