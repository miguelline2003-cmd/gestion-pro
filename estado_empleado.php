
<?php
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    header("Location: login.php");
    exit();
}

require_once "config/conexion.php";

// Solo permitir solicitudes POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: empleados.php");
    exit();
}

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: empleados.php");
    exit();
}

$id = (int) $_POST['id'];

try {

    // Buscar el estado actual del empleado
    $sql = "SELECT Usuarios.id_usuario, Usuarios.estado
            FROM Empleados
            INNER JOIN Usuarios
            ON Empleados.id_usuario = Usuarios.id_usuario
            WHERE Empleados.id_empleado = ?";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([$id]);

    $empleado = $stmt->fetch();

    if (!$empleado) {
        header("Location: empleados.php");
        exit();
    }

    // Cambiar el estado
    $nuevo_estado = ($empleado['estado'] === 'activo')
        ? 'inactivo'
        : 'activo';

    $sql = "UPDATE Usuarios
            SET estado = ?
            WHERE id_usuario = ?";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([
        $nuevo_estado,
        $empleado['id_usuario']
    ]);

    header("Location: empleados.php");
    exit();

} catch (PDOException $e) {

    die("Error al cambiar el estado del empleado.");
}
?>
