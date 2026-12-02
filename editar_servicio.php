
<?php
session_start();

if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

require_once "config/conexion.php";

$error = "";
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: servicios.php");
    exit();
}

// BUSCAR SERVICIO
$stmt = $conexion->prepare(
    "SELECT * FROM Servicios WHERE id_servicio = ?"
);
$stmt->execute([$id]);
$servicio = $stmt->fetch();

if (!$servicio) {
    header("Location: servicios.php");
    exit();
}

// ACTUALIZAR SERVICIO
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = trim($_POST["precio"] ?? "");

    if ($nombre === "" || $descripcion === "" || $precio === "") {

        $error = "Todos los campos son obligatorios.";

    } elseif (!is_numeric($precio) || $precio < 0) {

        $error = "Introduce un precio válido.";

    } else {

        try {

            $sql = "UPDATE Servicios
                    SET nombre = ?, descripcion = ?, precio = ?
                    WHERE id_servicio = ?";

            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $nombre,
                $descripcion,
                $precio,
                $id
            ]);

            header("Location: servicios.php");
            exit();

        } catch (PDOException $e) {

            $error = "No se pudo actualizar el servicio.";
        }
    }

    // Mantener los datos introducidos si hay un error
    $servicio["nombre"] = $nombre;
    $servicio["descripcion"] = $descripcion;
    $servicio["precio"] = $precio;
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar servicio</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>

<body>

<div class="contenedor">

    <aside class="menu-lateral">

        <div class="logo">GESTIÓN<span>PRO</span></div>

        <h4>Principal</h4>
        <a href="admin.php">⌂ Panel principal</a>

        <h4>Administración</h4>
        <a href="usuarios.php">♙ Usuarios</a>
        <a href="clientes.php">♧ Clientes</a>
        <a href="empleados.php">♧ Empleados</a>
        <a href="servicios.php" class="activo">▣ Servicios</a>
        <a href="#">▤ Solicitudes</a>
        <a href="#">◷ Historial</a>

        <h4>Sistema</h4>
        <a href="#">▥ Reportes</a>
        <a href="salir.php">⇥ Cerrar sesión</a>

    </aside>

    <main class="contenido">

        <header class="encabezado">
            <div>
                <h1>Editar servicio</h1>
                <p>Modifica la información del servicio seleccionado.</p>
            </div>

            <div class="usuario">
                Administrador
            </div>
        </header>

        <section class="seccion">

            <h2>Información del servicio</h2>

            <?php if ($error !== ""): ?>
                <p style="color:red; margin:15px 0;">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <p>Nombre del servicio</p>

                <input
                    type="text"
                    name="nombre"
                    maxlength="100"
                    value="<?= htmlspecialchars($servicio["nombre"]) ?>"
                    required
                >

                <p>Descripción</p>

                <textarea
                    name="descripcion"
                    rows="4"
                    required
                    style="width:100%; padding:12px; margin-bottom:15px;"
                ><?= htmlspecialchars($servicio["descripcion"]) ?></textarea>

                <p>Precio</p>

                <input
                    type="number"
                    name="precio"
                    min="0"
                    step="0.01"
                    value="<?= htmlspecialchars((string)$servicio["precio"]) ?>"
                    required
                >

                <br><br>

                <button type="submit" class="boton">
                    Guardar cambios
                </button>

                <a href="servicios.php" class="boton-accion boton-editar">
                    Cancelar
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
