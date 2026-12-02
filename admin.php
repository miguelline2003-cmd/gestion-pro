
<?php
session_start();

require_once "config/conexion.php";

if (!isset($_SESSION["id"]) || $_SESSION["rol"] != "administrador") {
    header("Location: login.php");
    exit();
}

// Consultar estadísticas
$total_usuarios = $conexion->query("SELECT COUNT(*) FROM Usuarios")->fetchColumn();
$total_clientes = $conexion->query("SELECT COUNT(*) FROM Clientes")->fetchColumn();
$total_empleados = $conexion->query("SELECT COUNT(*) FROM Empleados")->fetchColumn();
$total_servicios = $conexion->query("SELECT COUNT(*) FROM Servicios")->fetchColumn();
$total_solicitudes = $conexion->query("SELECT COUNT(*) FROM Solicitudes")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>

<div class="contenedor">

    <aside class="menu-lateral">

        <div class="logo">
            GESTIÓN<span>PRO</span>
        </div>

        <h4>Principal</h4>
        <a href="admin.php" class="activo">⌂ Panel principal</a>

        <h4>Administración</h4>
        <a href="usuarios.php">♙ Usuarios</a>
        <a href="clientes.php">♧ Clientes</a>
        <a href="empleados.php">♧ Empleados</a>
        <a href="servicios.php">▣ Servicios</a>
        <a href="solicitudes.php">▤ Solicitudes</a>
        <a href="historial.php">◷ Historial</a>

        <h4>Sistema</h4>
        <a href="reportes.php">▥ Reportes</a>
        <a href="salir.php">⇥ Cerrar sesión</a>

    </aside>

    <main class="contenido">

        <header class="encabezado">
            <div>
                <h1>Panel de Administración</h1>
                <p>Resumen general del sistema empresarial</p>
            </div>

            <div class="usuario">
                Administrador: <?= htmlspecialchars($_SESSION["nombre"]) ?>
            </div>
        </header>

        <section class="tarjetas">

            <div class="tarjeta">
                <p>Usuarios registrados</p>
                <h2><?= $total_usuarios ?></h2>
            </div>

            <div class="tarjeta">
                <p>Clientes registrados</p>
                <h2><?= $total_clientes ?></h2>
            </div>

            <div class="tarjeta">
                <p>Empleados registrados</p>
                <h2><?= $total_empleados ?></h2>
            </div>

            <div class="tarjeta">
                <p>Servicios disponibles</p>
                <h2><?= $total_servicios ?></h2>
            </div>

            <div class="tarjeta">
                <p>Solicitudes recibidas</p>
                <h2><?= $total_solicitudes ?></h2>
            </div>

        </section>

        <section class="seccion">

            <h2>Bienvenido al sistema</h2>

            <p>
                Desde este panel podrás administrar los usuarios,
                clientes, empleados, servicios y solicitudes de la empresa.
            </p>

            <a href="usuarios.php" class="boton">Comenzar administración</a>

        </section>

    </main>

</div>

</body>
</html>
