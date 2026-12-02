
<?php
session_start();
require_once "config/conexion.php";

// VERIFICAR ADMINISTRADOR
if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

// SOLO PERMITIR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: solicitudes.php");
    exit();
}

// RECIBIR DATOS
$id_solicitud = filter_input(INPUT_POST, "id_solicitud", FILTER_VALIDATE_INT);
$id_empleado = filter_input(INPUT_POST, "id_empleado", FILTER_VALIDATE_INT);

if (!$id_solicitud || !$id_empleado) {
    $_SESSION["mensaje_solicitud"] = "Debes seleccionar una solicitud y un empleado.";
    header("Location: solicitudes.php");
    exit();
}

try {

    // VERIFICAR QUE EL EMPLEADO EXISTA Y ESTÉ ACTIVO
    $sql = "SELECT Empleados.id_empleado
            FROM Empleados
            INNER JOIN Usuarios
            ON Empleados.id_usuario = Usuarios.id_usuario
            WHERE Empleados.id_empleado = ?
            AND Usuarios.estado = 'activo'
            AND Usuarios.rol = 'empleado'";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([$id_empleado]);

    if (!$stmt->fetch()) {
        $_SESSION["mensaje_solicitud"] = "El empleado seleccionado no está disponible.";
        header("Location: solicitudes.php");
        exit();
    }

    // VERIFICAR QUE LA SOLICITUD EXISTA
    $stmt = $conexion->prepare(
        "SELECT id_solicitud FROM Solicitudes WHERE id_solicitud = ?"
    );
    $stmt->execute([$id_solicitud]);

    if (!$stmt->fetch()) {
        $_SESSION["mensaje_solicitud"] = "La solicitud no existe.";
        header("Location: solicitudes.php");
        exit();
    }

    // ASIGNAR EMPLEADO Y REGISTRAR EN HISTORIAL
    $conexion->beginTransaction();

    $stmt = $conexion->prepare(
        "UPDATE Solicitudes
         SET id_empleado = ?
         WHERE id_solicitud = ?"
    );

    $stmt->execute([$id_empleado, $id_solicitud]);

    $stmt = $conexion->prepare(
        "INSERT INTO Historial
         (id_solicitud, id_empleado, comentario, fecha)
         VALUES (?, ?, ?, NOW())"
    );

    $stmt->execute([
        $id_solicitud,
        $id_empleado,
        "Solicitud asignada a un empleado."
    ]);

    $conexion->commit();

    $_SESSION["mensaje_solicitud"] = "Empleado asignado correctamente.";

} catch (PDOException $e) {

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    $_SESSION["mensaje_solicitud"] = "No se pudo asignar el empleado.";
}

header("Location: solicitudes.php");
exit();
?>
