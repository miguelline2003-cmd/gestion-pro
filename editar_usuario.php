
<?php
session_start();
require_once "config/conexion.php";

if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

$error = "";
$exito = "";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("ID de usuario no válido.");
}

// Buscar usuario
$sql = $conexion->prepare(
    "SELECT id_usuario, nombre, correo, rol
     FROM Usuarios
     WHERE id_usuario = ?"
);
$sql->execute([$id]);
$usuario = $sql->fetch();

if (!$usuario) {
    die("El usuario no existe.");
}

// Actualizar usuario
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $rol = $_POST["rol"] ?? "";

    if ($nombre === "" || $correo === "") {
        $error = "Completa todos los campos.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo no es válido.";
    } elseif (!in_array($rol, ["administrador", "empleado", "cliente"], true)) {
        $error = "El rol seleccionado no es válido.";
    } elseif ($id == $_SESSION["id"] && $rol !== "administrador") {
        $error = "No puedes cambiar tu propio rol de administrador.";
    } else {
        try {
            $actualizar = $conexion->prepare(
                "UPDATE Usuarios
                 SET nombre = ?, correo = ?, rol = ?
                 WHERE id_usuario = ?"
            );

            $actualizar->execute([$nombre, $correo, $rol, $id]);

            $exito = "Usuario actualizado correctamente.";

            $sql->execute([$id]);
            $usuario = $sql->fetch();

        } catch (PDOException $e) {
            if ($e->getCode() === "23000") {
                $error = "Ese correo ya pertenece a otro usuario.";
            } else {
                $error = "No se pudo actualizar el usuario.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar usuario</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>

<div class="contenedor">

    <aside class="menu-lateral">
        <div class="logo">GESTIÓN<span>PRO</span></div>

        <h4>Principal</h4>
        <a href="admin.php">⌂ Panel principal</a>

        <h4>Administración</h4>
        <a href="usuarios.php" class="activo">♙ Usuarios</a>

        <a href="salir.php">⇥ Cerrar sesión</a>
    </aside>

    <main class="contenido">

        <header class="encabezado">
            <div>
                <h1>Editar usuario</h1>
                <p>Modifica la información del usuario seleccionado.</p>
            </div>

            <div class="usuario">
                Administrador
            </div>
        </header>

        <section class="seccion">

            <h2>Información del usuario</h2>
            <p style="margin-bottom:25px;">
                Actualiza los datos y guarda los cambios.
            </p>

            <?php if ($error !== ""): ?>
                <p style="color:#c33d3d; margin-bottom:15px;">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <?php if ($exito !== ""): ?>
                <p style="color:#21845a; margin-bottom:15px;">
                    <?= htmlspecialchars($exito) ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <p>Nombre completo</p>
                <input
                    type="text"
                    name="nombre"
                    value="<?= htmlspecialchars($usuario["nombre"]) ?>"
                    required
                    maxlength="100"
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:20px;"
                >

                <p>Correo electrónico</p>
                <input
                    type="email"
                    name="correo"
                    value="<?= htmlspecialchars($usuario["correo"]) ?>"
                    required
                    maxlength="150"
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:20px;"
                >

                <p>Rol del usuario</p>
                <select
                    name="rol"
                    required
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:25px;"
                >
                    <option value="administrador" <?= $usuario["rol"] === "administrador" ? "selected" : "" ?>>Administrador</option>
                    <option value="empleado" <?= $usuario["rol"] === "empleado" ? "selected" : "" ?>>Empleado</option>
                    <option value="cliente" <?= $usuario["rol"] === "cliente" ? "selected" : "" ?>>Cliente</option>
                </select>

                <br>

                <button type="submit" class="boton-accion boton-editar">
                    Guardar cambios
                </button>

                <a href="usuarios.php" class="boton-accion boton-desactivar">
                    Volver
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
