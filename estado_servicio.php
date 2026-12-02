
<?php
session_start();

if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

require_once "config/conexion.php";

// SOLO PERMITIR SOLICITUDES POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: servicios.php");
    exit();
}

// VALIDAR ID
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: servicios.php");
    exit();
}

try {

    // CONSULTAR ESTADO ACTUAL
    $sql = "SELECT estado FROM Servicios WHERE id_servicio = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->execute([$id]);

    $servicio = $stmt->fetch();

    if (!$servicio) {
        header("Location: servicios.php");
        exit();
    }

    // CAMBIAR ESTADO
    $nuevoEstado = ($servicio["estado"] === "activo")
        ? "inactivo"
        : "activo";

    $sql = "UPDATE Servicios
            SET estado = ?
            WHERE id_servicio = ?";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([$nuevoEstado, $id]);

    header("Location: servicios.php");
    exit();

} catch (PDOException $e) {

    die("Error al cambiar el estado del servicio.");
}
