
<?php
session_start();
require_once "config/conexion.php";

if (!isset($_SESSION["id"]) || $_SESSION["rol"] != "administrador") {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: usuarios.php");
    exit();
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Usuario no válido.");
}

// Evitar que el administrador se desactive a sí mismo
if ($id == $_SESSION["id"]) {
    die("No puedes cambiar tu propio estado.");
}

// Consultar estado actual
$sql = $conexion->prepare(
    "SELECT estado FROM Usuarios WHERE id_usuario = ?"
);
$sql->execute([$id]);
$usuario = $sql->fetch();

if (!$usuario) {
    die("El usuario no existe.");
}

// Cambiar estado
$nuevo_estado = ($usuario["estado"] == "activo") ? "inactivo" : "activo";

$actualizar = $conexion->prepare(
    "UPDATE Usuarios SET estado = ? WHERE id_usuario = ?"
);

$actualizar->execute([$nuevo_estado, $id]);

header("Location: usuarios.php");
exit();
?>
