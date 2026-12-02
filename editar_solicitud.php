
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

if (!$id || $id <= 0) {
    header("Location: solicitudes.php");
    exit();
}

// BUSCAR SOLICITUD
$sql = $conexion->prepare(
    "SELECT * FROM Solicitudes WHERE id_solicitud = ?"
);
$sql->execute([$id]);
$solicitud = $sql->fetch();

if (!$solicitud) {
    die("La solicitud no existe.");
}

// CONSULTAR CLIENTES
$clientes = $conexion->query(
    "SELECT Clientes.id_cliente, Usuarios.nombre
     FROM Clientes
     INNER JOIN Usuarios
     ON Clientes.id_usuario = Usuarios.id_usuario
     ORDER BY Usuarios.nombre"
)->fetchAll();

// CONSULTAR SERVICIOS
$servicios = $conexion->query(
    "SELECT id_servicio, nombre, precio
     FROM Servicios
     ORDER BY nombre"
)->fetchAll();

// ACTUALIZAR SOLICITUD
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_cliente = filter_input(INPUT_POST, "id_cliente", FILTER_VALIDATE_INT);
    $id_servicio = filter_input(INPUT_POST, "id_servicio", FILTER_VALIDATE_INT);
    $descripcion = trim($_POST["descripcion"] ?? "");

    if (!$id_cliente || !$id_servicio || $descripcion === "") {

        $error = "Todos los campos son obligatorios.";

    } else {

        try {
            $conexion->beginTransaction();

            // VERIFICAR CLIENTE
            $verificar = $conexion->prepare(
                "SELECT id_cliente FROM Clientes WHERE id_cliente = ?"
            );
            $verificar->execute([$id_cliente]);

            // VERIFICAR SERVICIO
            $verificarServicio = $conexion->prepare(
                "SELECT id_servicio FROM Servicios WHERE id_servicio = ?"
            );
            $verificarServicio->execute([$id_servicio]);

            if (!$verificar->fetch()) {

                $error = "El cliente seleccionado no existe.";

            } elseif (!$verificarServicio->fetch()) {

                $error = "El servicio seleccionado no existe.";

            } else {

                $actualizar = $conexion->prepare(
                    "UPDATE Solicitudes
                     SET id_cliente = ?, id_servicio = ?, descripcion = ?
                     WHERE id_solicitud = ?"
                );

                $actualizar->execute([
                    $id_cliente,
                    $id_servicio,
                    $descripcion,
                    $id
                ]);

                $conexion->commit();

                header("Location: solicitudes.php");
                exit();
            }

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $error = "No se pudo actualizar la solicitud.";
        }
    }

    // ACTUALIZAR DATOS MOSTRADOS
    $solicitud["id_cliente"] = $id_cliente ?: $solicitud["id_cliente"];
    $solicitud["id_servicio"] = $id_servicio ?: $solicitud["id_servicio"];
    $solicitud["descripcion"] = $descripcion;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar solicitud</title>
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
        <a href="servicios.php">▣ Servicios</a>
        <a href="solicitudes.php" class="activo">▤ Solicitudes</a>
        <a href="#">◷ Historial</a>

        <h4>Sistema</h4>
        <a href="#">▥ Reportes</a>
        <a href="salir.php">⇥ Cerrar sesión</a>

    </aside>

    <main class="contenido">

        <header class="encabezado">
            <div>
                <h1>Editar solicitud</h1>
                <p>Modificar la información de la solicitud registrada.</p>
            </div>

            <div class="usuario">
                Administrador
            </div>
        </header>

        <section class="seccion">

            <h2>Modificar información</h2>

            <?php if ($error !== ""): ?>
                <p style="color:#c33d3d; margin:15px 0;">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form method="POST" style="margin-top:25px;">

                <p style="margin-bottom:8px;">Cliente</p>

                <select name="id_cliente" required
                    style="width:100%; max-width:600px; padding:12px; margin-bottom:18px;">

                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?= (int)$cliente["id_cliente"] ?>"
                            <?= (int)$solicitud["id_cliente"] === (int)$cliente["id_cliente"] ? "selected" : "" ?>>
                            <?= htmlspecialchars($cliente["nombre"]) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <p style="margin-bottom:8px;">Servicio</p>

                <select name="id_servicio" required
                    style="width:100%; max-width:600px; padding:12px; margin-bottom:18px;">

                    <?php foreach ($servicios as $servicio): ?>
                        <option value="<?= (int)$servicio["id_servicio"] ?>"
                            <?= (int)$solicitud["id_servicio"] === (int)$servicio["id_servicio"] ? "selected" : "" ?>>
                            <?= htmlspecialchars($servicio["nombre"]) ?>
                            - RD$ <?= number_format((float)$servicio["precio"], 2) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <p style="margin-bottom:8px;">Descripción</p>

                <textarea name="descripcion" rows="4" required
                    style="width:100%; max-width:600px; padding:12px; margin-bottom:22px;"><?= htmlspecialchars($solicitud["descripcion"]) ?></textarea>

                <div>
                    <button type="submit" class="boton-accion boton-editar">
                        Guardar cambios
                    </button>

                    <a href="solicitudes.php" class="boton-accion boton-desactivar">
                        Volver
                    </a>
                </div>

            </form>

        </section>

    </main>

</div>

</body>
</html>
