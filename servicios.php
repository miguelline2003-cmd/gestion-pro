
<?php
session_start();

if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

require_once "config/conexion.php";

$mensaje = "";
$error = "";

$datos = [
    "nombre" => "",
    "descripcion" => "",
    "precio" => ""
];

// REGISTRAR SERVICIO
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $datos = [
        "nombre" => trim($_POST["nombre"] ?? ""),
        "descripcion" => trim($_POST["descripcion"] ?? ""),
        "precio" => trim($_POST["precio"] ?? "")
    ];

    $nombre = $datos["nombre"];
    $descripcion = $datos["descripcion"];
    $precio = $datos["precio"];

    if ($nombre === "" || $descripcion === "" || $precio === "") {

        $error = "Todos los campos son obligatorios.";

    } elseif (!preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $nombre)) {

        $error = "El nombre del servicio debe contener letras.";

    } elseif (!preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $descripcion)) {

        $error = "La descripción debe contener letras.";

    } elseif (!is_numeric($precio) || !is_finite((float)$precio) || (float)$precio <= 0) {

        $error = "El precio debe ser un número mayor que cero.";

    } else {

        try {

            $sql = "INSERT INTO Servicios
                    (nombre, descripcion, precio, estado)
                    VALUES (?, ?, ?, 'activo')";

            $stmt = $conexion->prepare($sql);

            $stmt->execute([
                $nombre,
                $descripcion,
                $precio
            ]);

            $mensaje = "Servicio registrado correctamente.";

            $datos = [
                "nombre" => "",
                "descripcion" => "",
                "precio" => ""
            ];

        } catch (PDOException $e) {

            $error = "No se pudo registrar el servicio.";

        }
    }
}

// CONSULTAR SERVICIOS
$sql = "SELECT *
        FROM Servicios
        ORDER BY id_servicio DESC";

$stmt = $conexion->query($sql);
$servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de servicios</title>

    <link rel="stylesheet" href="assets/css/estilos.css">

</head>

<body>

<div class="contenedor">

    <!-- MENÚ LATERAL -->
    <aside class="menu-lateral">

        <div class="logo">GESTIÓN<span>PRO</span></div>

        <h4>Principal</h4>
        <a href="admin.php">⌂ Panel principal</a>

        <h4>Administración</h4>
        <a href="usuarios.php">♙ Usuarios</a>
        <a href="clientes.php">♧ Clientes</a>
        <a href="empleados.php">♧ Empleados</a>
        <a href="servicios.php" class="activo">▣ Servicios</a>
        <a href="solicitudes.php">▤ Solicitudes</a>
        <a href="historial.php">◷ Historial</a>

        <h4>Sistema</h4>
        <a href="reportes.php">▥ Reportes</a>
        <a href="salir.php">⇥ Cerrar sesión</a>

    </aside>

    <!-- CONTENIDO -->
    <main class="contenido">

        <header class="encabezado">

            <div>
                <h1>Gestión de servicios</h1>
                <p>Registra y administra los servicios de la empresa.</p>
            </div>

            <div class="usuario">
                Administrador
            </div>

        </header>

        <!-- FORMULARIO DE REGISTRO -->
        <section class="seccion">

            <h2>Registrar nuevo servicio</h2>

            <?php if ($mensaje !== ""): ?>

                <p style="color:green; margin:15px 0;">
                    <?= htmlspecialchars($mensaje) ?>
                </p>

            <?php endif; ?>

            <?php if ($error !== ""): ?>

                <p style="color:red; margin:15px 0;">
                    <?= htmlspecialchars($error) ?>
                </p>

            <?php endif; ?>

            <form method="POST" id="formularioServicio">

                <p>Nombre del servicio</p>

                <input
                    type="text"
                    name="nombre"
                    id="nombreServicio"
                    maxlength="100"
                    placeholder="Ejemplo: Masajes"
                    value="<?= htmlspecialchars($datos['nombre']) ?>"
                    required
                >

                <p>Descripción</p>

                <textarea
                    name="descripcion"
                    id="descripcionServicio"
                    rows="4"
                    maxlength="1000"
                    required
                    style="width:100%; padding:12px; margin-bottom:15px;"
                ><?= htmlspecialchars($datos['descripcion']) ?></textarea>

                <p>Precio</p>

                <input
                    type="number"
                    name="precio"
                    id="precioServicio"
                    min="0.01"
                    step="0.01"
                    placeholder="Ejemplo: 500"
                    value="<?= htmlspecialchars($datos['precio']) ?>"
                    required
                >

                <br><br>

                <button type="submit" class="boton">
                    Registrar servicio
                </button>

            </form>

        </section>

        <br>

        <!-- LISTA DE SERVICIOS -->
        <section class="seccion">

            <h2>Servicios registrados</h2>

            <p id="contadorServicios">
                Mostrando <?= count($servicios) ?> de <?= count($servicios) ?> servicios
            </p>

            <!-- BUSCADOR -->
            <input
                type="search"
                id="buscarServicio"
                placeholder="Buscar por nombre, descripción, precio, estado o ID..."
                autocomplete="off"
                aria-label="Buscar servicios"
                style="width:100%; max-width:500px; padding:12px; margin-top:15px;"
            >

            <div style="overflow-x:auto; margin-top:20px;">

                <table
                    id="tablaServicios"
                    style="width:100%; border-collapse:collapse; text-align:left;"
                >

                    <tr style="background:#edf2f8;">

                        <th style="padding:12px;">ID</th>
                        <th style="padding:12px;">Nombre</th>
                        <th style="padding:12px;">Descripción</th>
                        <th style="padding:12px;">Precio</th>
                        <th style="padding:12px;">Estado</th>
                        <th style="padding:12px;">Acciones</th>

                    </tr>

                    <?php foreach ($servicios as $s): ?>

                        <tr class="fila-servicio">

                            <td style="padding:12px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars((string)$s["id_servicio"]) ?>
                            </td>

                            <td style="padding:12px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["nombre"]) ?>
                            </td>

                            <td style="padding:12px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["descripcion"]) ?>
                            </td>

                            <td style="padding:12px; border-bottom:1px solid #eee;">
                                RD$ <?= number_format((float)$s["precio"], 2) ?>
                            </td>

                            <td style="padding:12px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["estado"]) ?>
                            </td>

                            <td style="padding:12px; border-bottom:1px solid #eee;">

                                <a
                                    href="editar_servicio.php?id=<?= urlencode($s["id_servicio"]) ?>"
                                    class="boton-accion boton-editar"
                                >
                                    ✎ Editar
                                </a>

                                <form
                                    method="POST"
                                    action="estado_servicio.php"
                                    style="display:inline;"
                                >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= htmlspecialchars((string)$s["id_servicio"]) ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="boton-accion <?= $s["estado"] === "activo" ? "boton-desactivar" : "boton-activar" ?>"
                                        onclick="return confirm('¿Deseas cambiar el estado de este servicio?');"
                                    >
                                        <?= $s["estado"] === "activo" ? "Desactivar" : "Activar" ?>
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr id="filaSinServicios" style="display:none;">
                        <td colspan="6" style="padding:12px;">
                            No se encontraron servicios.
                        </td>
                    </tr>

                    <?php if (count($servicios) === 0): ?>

                        <tr>
                            <td colspan="6" style="padding:12px;">
                                No hay servicios registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                </table>

            </div>

        </section>

    </main>

</div>

<!-- BUSCADOR AUTOMÁTICO DE SERVICIOS -->
<script>
document.addEventListener("DOMContentLoaded", function () {

    const buscador = document.getElementById("buscarServicio");
    const tabla = document.getElementById("tablaServicios");
    const contador = document.getElementById("contadorServicios");
    const filaSinServicios = document.getElementById("filaSinServicios");

    if (buscador && tabla) {

        const filas = tabla.querySelectorAll(".fila-servicio");
        const total = filas.length;

        function buscarServicios() {

            const texto = buscador.value.toLocaleLowerCase().trim();
            let encontrados = 0;

            filas.forEach(function (fila) {

                const contenido = fila.textContent.toLocaleLowerCase();
                const coincide = contenido.includes(texto);

                fila.style.display = coincide ? "" : "none";

                if (coincide) {
                    encontrados++;
                }

            });

            if (filaSinServicios) {
                filaSinServicios.style.display =
                    encontrados === 0 && total > 0 ? "" : "none";
            }

            if (contador) {
                contador.textContent =
                    "Mostrando " + encontrados + " de " + total + " servicios";
            }

        }

        buscador.addEventListener("input", buscarServicios);
        buscador.addEventListener("search", buscarServicios);

        buscarServicios();

    }

});
</script>

<script src="assets/js/mi_java.js"></script>

</body>
</html>
