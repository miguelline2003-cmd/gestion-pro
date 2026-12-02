
<?php
session_start();
require_once "config/conexion.php";

if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

$mensaje = $_SESSION["mensaje_solicitud"] ?? "";
unset($_SESSION["mensaje_solicitud"]);

$error = "";

$estados = [
    "pendiente",
    "en_proceso",
    "completada",
    "cancelada"
];

// CONSULTAR CLIENTES
$clientes = $conexion->query(
    "SELECT
        Clientes.id_cliente,
        Clientes.cedula,
        Usuarios.nombre,
        Usuarios.estado
     FROM Clientes
     INNER JOIN Usuarios
        ON Clientes.id_usuario = Usuarios.id_usuario
     ORDER BY Usuarios.nombre"
)->fetchAll();

// CONSULTAR SERVICIOS
$servicios = $conexion->query(
    "SELECT id_servicio, nombre, precio, estado
     FROM Servicios
     ORDER BY nombre"
)->fetchAll();

// CONSULTAR EMPLEADOS
$empleados = $conexion->query(
    "SELECT
        Empleados.id_empleado,
        Empleados.cedula,
        Usuarios.nombre,
        Usuarios.estado
     FROM Empleados
     INNER JOIN Usuarios
        ON Empleados.id_usuario = Usuarios.id_usuario
     WHERE Usuarios.rol = 'empleado'
     ORDER BY Usuarios.nombre"
)->fetchAll();

// =====================================
// GUARDAR SOLICITUD
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_solicitud = filter_input(INPUT_POST, "id_solicitud", FILTER_VALIDATE_INT);
    $id_cliente = filter_input(INPUT_POST, "id_cliente", FILTER_VALIDATE_INT);
    $id_servicio = filter_input(INPUT_POST, "id_servicio", FILTER_VALIDATE_INT);

    $id_empleado = ($_POST["id_empleado"] ?? "") === ""
        ? null
        : filter_var($_POST["id_empleado"], FILTER_VALIDATE_INT);

    $descripcion = trim($_POST["descripcion"] ?? "");
    $estado = $_POST["estado"] ?? "";

    if (
        !$id_cliente ||
        !$id_servicio ||
        $descripcion === "" ||
        !in_array($estado, $estados, true) ||
        (($id_empleado !== null) && !$id_empleado)
    ) {

        $error = "Verifica los campos del formulario.";

    } else {

        try {

            // VERIFICAR CLIENTE
            $stmt = $conexion->prepare(
                "SELECT Clientes.id_cliente, Usuarios.estado
                 FROM Clientes
                 INNER JOIN Usuarios
                 ON Clientes.id_usuario = Usuarios.id_usuario
                 WHERE Clientes.id_cliente = ?"
            );

            $stmt->execute([$id_cliente]);
            $cliente = $stmt->fetch();

            // VERIFICAR SERVICIO
            $stmt = $conexion->prepare(
                "SELECT id_servicio, estado
                 FROM Servicios
                 WHERE id_servicio = ?"
            );

            $stmt->execute([$id_servicio]);
            $servicio = $stmt->fetch();

            // OBTENER DATOS ANTERIORES SI ES EDICIÓN
            $anterior = null;

            if ($id_solicitud) {

                $stmt = $conexion->prepare(
                    "SELECT *
                     FROM Solicitudes
                     WHERE id_solicitud = ?"
                );

                $stmt->execute([$id_solicitud]);
                $anterior = $stmt->fetch();
            }

            if (!$cliente || !$servicio) {

                $error = "El cliente o servicio seleccionado no existe.";

            } elseif (
                !$id_solicitud &&
                ($cliente["estado"] !== "activo" ||
                 $servicio["estado"] !== "activo")
            ) {

                $error = "Para registrar una solicitud, el cliente y el servicio deben estar activos.";

            } elseif ($id_solicitud && !$anterior) {

                $error = "La solicitud que intentas editar no existe.";

            } else {

                // VERIFICAR EMPLEADO SI SE SELECCIONÓ UNO
                $empleadoValido = true;

                if ($id_empleado !== null) {

                    $stmt = $conexion->prepare(
                        "SELECT Empleados.id_empleado, Usuarios.estado
                         FROM Empleados
                         INNER JOIN Usuarios
                         ON Empleados.id_usuario = Usuarios.id_usuario
                         WHERE Empleados.id_empleado = ?
                         AND Usuarios.rol = 'empleado'"
                    );

                    $stmt->execute([$id_empleado]);
                    $empleado = $stmt->fetch();

                    if (!$empleado) {

                        $empleadoValido = false;

                    } elseif (
                        $empleado["estado"] !== "activo" &&
                        (!$anterior || (int)$anterior["id_empleado"] !== (int)$id_empleado)
                    ) {

                        $empleadoValido = false;
                    }
                }

                if (!$empleadoValido) {

                    $error = "El empleado seleccionado no está disponible.";

                } else {

                    $conexion->beginTransaction();

                    if ($id_solicitud) {

                        // ACTUALIZAR SOLICITUD
                        $stmt = $conexion->prepare(
                            "UPDATE Solicitudes
                             SET id_cliente = ?,
                                 id_servicio = ?,
                                 id_empleado = ?,
                                 descripcion = ?,
                                 estado = ?
                             WHERE id_solicitud = ?"
                        );

                        $stmt->execute([
                            $id_cliente,
                            $id_servicio,
                            $id_empleado,
                            $descripcion,
                            $estado,
                            $id_solicitud
                        ]);

                        // REGISTRAR CAMBIO DE EMPLEADO
                        if (
                            (int)($anterior["id_empleado"] ?? 0) !==
                            (int)($id_empleado ?? 0)
                        ) {

                            $stmt = $conexion->prepare(
                                "INSERT INTO Historial
                                 (id_solicitud, id_empleado, comentario, fecha)
                                 VALUES (?, ?, ?, NOW())"
                            );

                            $stmt->execute([
                                $id_solicitud,
                                $id_empleado,
                                $id_empleado === null
                                    ? "Se retiró la asignación del empleado."
                                    : "Se asignó o cambió el empleado responsable."
                            ]);
                        }

                        // REGISTRAR CAMBIO DE ESTADO
                        if ($anterior["estado"] !== $estado) {

                            $stmt = $conexion->prepare(
                                "INSERT INTO Historial
                                 (id_solicitud, id_empleado, comentario, fecha)
                                 VALUES (?, NULL, ?, NOW())"
                            );

                            $stmt->execute([
                                $id_solicitud,
                                "Estado cambiado a: " . $estado
                            ]);
                        }

                        $_SESSION["mensaje_solicitud"] =
                            "Solicitud actualizada correctamente.";

                    } else {

                        // REGISTRAR NUEVA SOLICITUD
                        $stmt = $conexion->prepare(
                            "INSERT INTO Solicitudes
                             (id_cliente, id_servicio, id_empleado, descripcion, estado, fecha_solicitud)
                             VALUES (?, ?, ?, ?, ?, NOW())"
                        );

                        $stmt->execute([
                            $id_cliente,
                            $id_servicio,
                            $id_empleado,
                            $descripcion,
                            $estado
                        ]);

                        $nuevoId = $conexion->lastInsertId();

                        // REGISTRAR ASIGNACIÓN INICIAL EN HISTORIAL
                        if ($id_empleado !== null) {

                            $stmt = $conexion->prepare(
                                "INSERT INTO Historial
                                 (id_solicitud, id_empleado, comentario, fecha)
                                 VALUES (?, ?, ?, NOW())"
                            );

                            $stmt->execute([
                                $nuevoId,
                                $id_empleado,
                                "Empleado asignado al registrar la solicitud."
                            ]);
                        }

                        $_SESSION["mensaje_solicitud"] =
                            "Solicitud registrada correctamente.";
                    }

                    $conexion->commit();

                    header("Location: solicitudes.php");
                    exit();
                }
            }

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $error = "No se pudo guardar la solicitud.";
        }
    }
}

// =====================================
// CARGAR SOLICITUD PARA EDITAR
// =====================================

$solicitudEditar = null;

if (isset($_GET["editar"])) {

    $idEditar = filter_var($_GET["editar"], FILTER_VALIDATE_INT);

    if ($idEditar) {

        $stmt = $conexion->prepare(
            "SELECT *
             FROM Solicitudes
             WHERE id_solicitud = ?"
        );

        $stmt->execute([$idEditar]);
        $solicitudEditar = $stmt->fetch();

        if (!$solicitudEditar) {
            $error = "No se encontró la solicitud.";
        }
    }
}

// =====================================
// CONSULTAR SOLICITUDES
// =====================================

$sql = "SELECT
            Solicitudes.id_solicitud,
            Usuarios.nombre AS cliente,
            Clientes.cedula AS cedula_cliente,
            Servicios.nombre AS servicio,
            Solicitudes.descripcion,
            Solicitudes.estado,
            Solicitudes.fecha_solicitud,
            Empleado.nombre AS empleado_asignado,
            Empleados.cedula AS cedula_empleado
        FROM Solicitudes
        INNER JOIN Clientes
            ON Solicitudes.id_cliente = Clientes.id_cliente
        INNER JOIN Usuarios
            ON Clientes.id_usuario = Usuarios.id_usuario
        INNER JOIN Servicios
            ON Solicitudes.id_servicio = Servicios.id_servicio
        LEFT JOIN Empleados
            ON Solicitudes.id_empleado = Empleados.id_empleado
        LEFT JOIN Usuarios AS Empleado
            ON Empleados.id_usuario = Empleado.id_usuario
        ORDER BY Solicitudes.id_solicitud DESC";

$solicitudes = $conexion->query($sql)->fetchAll();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de solicitudes</title>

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
        <a href="historial.php">◷ Historial</a>

        <h4>Sistema</h4>
        <a href="reportes.php">▥ Reportes</a>
        <a href="salir.php">⇥ Cerrar sesión</a>

    </aside>

    <main class="contenido">

        <header class="encabezado">

            <div>
                <h1>Gestión de solicitudes</h1>
                <p>Registra, edita y administra las solicitudes.</p>
            </div>

            <div class="usuario">
                Administrador
            </div>

        </header>

        <?php if ($mensaje !== ""): ?>

            <p style="color:green; margin:15px 0; font-weight:bold;">
                <?= htmlspecialchars($mensaje) ?>
            </p>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <p style="color:red; margin:15px 0; font-weight:bold;">
                <?= htmlspecialchars($error) ?>
            </p>

        <?php endif; ?>

        <!-- FORMULARIO ÚNICO -->

        <section class="seccion">

            <h2>
                <?= $solicitudEditar
                    ? "Editar solicitud #" . (int)$solicitudEditar["id_solicitud"]
                    : "Registrar nueva solicitud" ?>
            </h2>

            <form method="POST" id="formulario-solicitud">

                <input
                    type="hidden"
                    name="id_solicitud"
                    value="<?= $solicitudEditar ? (int)$solicitudEditar["id_solicitud"] : "" ?>"
                >

                <p>Seleccionar cliente</p>

                <select
                    name="id_cliente"
                    required
                    style="width:100%; padding:12px; margin-bottom:15px;"
                >

                    <option value="">Selecciona un cliente</option>

                    <?php foreach ($clientes as $cliente): ?>

                        <option
                            value="<?= (int)$cliente["id_cliente"] ?>"
                            <?= $solicitudEditar &&
                                (int)$solicitudEditar["id_cliente"] === (int)$cliente["id_cliente"]
                                ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars($cliente["nombre"]) ?>
                            - Cédula: <?= htmlspecialchars($cliente["cedula"]) ?>
                            <?= $cliente["estado"] !== "activo" ? "(Inactivo)" : "" ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <p>Seleccionar servicio</p>

                <select
                    name="id_servicio"
                    required
                    style="width:100%; padding:12px; margin-bottom:15px;"
                >

                    <option value="">Selecciona un servicio</option>

                    <?php foreach ($servicios as $servicio): ?>

                        <option
                            value="<?= (int)$servicio["id_servicio"] ?>"
                            <?= $solicitudEditar &&
                                (int)$solicitudEditar["id_servicio"] === (int)$servicio["id_servicio"]
                                ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars($servicio["nombre"]) ?>
                            - RD$ <?= number_format((float)$servicio["precio"], 2) ?>
                            <?= $servicio["estado"] !== "activo" ? "(Inactivo)" : "" ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <p>Descripción de la solicitud</p>

                <textarea
                    name="descripcion"
                    rows="4"
                    required
                    style="width:100%; padding:12px; margin-bottom:15px;"
                ><?= htmlspecialchars($solicitudEditar["descripcion"] ?? "") ?></textarea>

                <p>Asignar empleado</p>

                <select
                    name="id_empleado"
                    style="width:100%; padding:12px; margin-bottom:15px;"
                >

                    <option value="">Sin asignar</option>

                    <?php foreach ($empleados as $empleado): ?>

                        <option
                            value="<?= (int)$empleado["id_empleado"] ?>"
                            <?= $solicitudEditar &&
                                (int)($solicitudEditar["id_empleado"] ?? 0) === (int)$empleado["id_empleado"]
                                ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars($empleado["nombre"]) ?>
                            - Cédula: <?= htmlspecialchars($empleado["cedula"]) ?>
                            <?= $empleado["estado"] !== "activo" ? "(Inactivo)" : "" ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <p>Estado de la solicitud</p>

                <select
                    name="estado"
                    required
                    style="width:100%; padding:12px; margin-bottom:20px;"
                >

                    <option
                        value="pendiente"
                        <?= !$solicitudEditar || $solicitudEditar["estado"] === "pendiente" ? "selected" : "" ?>
                    >
                        Pendiente
                    </option>

                    <option
                        value="en_proceso"
                        <?= $solicitudEditar && $solicitudEditar["estado"] === "en_proceso" ? "selected" : "" ?>
                    >
                        En proceso
                    </option>

                    <option
                        value="completada"
                        <?= $solicitudEditar && $solicitudEditar["estado"] === "completada" ? "selected" : "" ?>
                    >
                        Completada
                    </option>

                    <option
                        value="cancelada"
                        <?= $solicitudEditar && $solicitudEditar["estado"] === "cancelada" ? "selected" : "" ?>
                    >
                        Cancelada
                    </option>

                </select>

                <button type="submit" class="boton">
                    <?= $solicitudEditar ? "Guardar cambios" : "Registrar solicitud" ?>
                </button>

                <?php if ($solicitudEditar): ?>

                    <a
                        href="solicitudes.php"
                        class="boton-accion"
                        style="display:inline-block; text-decoration:none; margin-left:10px;"
                    >
                        Cancelar edición
                    </a>

                <?php endif; ?>

            </form>

        </section>

        <br>

        <!-- TABLA DE RESULTADOS -->

        <section class="seccion">

            <h2>Solicitudes registradas</h2>

            <p id="contadorSolicitudes">
                Mostrando <?= count($solicitudes) ?> de <?= count($solicitudes) ?> solicitudes
            </p>

            <!-- BUSCADOR AUTOMÁTICO -->

            <input
                type="search"
                id="buscarSolicitud"
                placeholder="Buscar por ID, cliente, cédula, servicio, empleado, estado o fecha..."
                autocomplete="off"
                aria-label="Buscar solicitudes"
                style="width:100%; box-sizing:border-box; padding:16px 18px; font-size:17px; min-height:55px; border-radius:8px; margin-top:15px;"
            >

            <div style="overflow-x:auto; margin-top:20px;">

                <table
                    id="tablaSolicitudes"
                    style="width:100%; min-width:1400px; border-collapse:collapse; text-align:left; font-size:16px;"
                >

                    <tr style="background:#edf2f8;">

                        <th style="padding:16px;">ID</th>
                        <th style="padding:16px;">Cliente</th>
                        <th style="padding:16px;">Cédula cliente</th>
                        <th style="padding:16px;">Servicio</th>
                        <th style="padding:16px;">Descripción</th>
                        <th style="padding:16px;">Estado</th>
                        <th style="padding:16px;">Empleado asignado</th>
                        <th style="padding:16px;">Cédula empleado</th>
                        <th style="padding:16px;">Fecha</th>
                        <th style="padding:16px;">Acciones</th>

                    </tr>

                    <?php foreach ($solicitudes as $s): ?>

                        <?php

                        $colores = [
                            "pendiente" => "#f0a52b",
                            "en_proceso" => "#2878df",
                            "completada" => "#21845a",
                            "cancelada" => "#c33d3d"
                        ];

                        $colorEstado = $colores[$s["estado"]] ?? "#555";

                        $nombreEstado = ucfirst(
                            str_replace("_", " ", $s["estado"])
                        );

                        ?>

                        <tr class="fila-solicitud">

                            <td style="padding:16px; border-bottom:1px solid #eee;">
                                <?= (int)$s["id_solicitud"] ?>
                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["cliente"]) ?>
                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["cedula_cliente"]) ?>
                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["servicio"]) ?>
                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["descripcion"]) ?>
                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">

                                <span style="
                                    display:inline-block;
                                    background:<?= $colorEstado ?>;
                                    color:white;
                                    padding:7px 11px;
                                    border-radius:6px;
                                    font-weight:bold;
                                ">
                                    <?= htmlspecialchars($nombreEstado) ?>
                                </span>

                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["empleado_asignado"] ?? "Sin asignar") ?>
                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["cedula_empleado"] ?? "Sin asignar") ?>
                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">
                                <?= htmlspecialchars($s["fecha_solicitud"]) ?>
                            </td>

                            <td style="padding:16px; border-bottom:1px solid #eee;">

                                <a
                                    href="solicitudes.php?editar=<?= (int)$s["id_solicitud"] ?>#formulario-solicitud"
                                    class="boton-accion boton-editar"
                                    style="display:inline-block; text-decoration:none;"
                                >
                                    Editar
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (count($solicitudes) > 0): ?>

                        <tr id="filaSinSolicitudes" style="display:none;">

                            <td colspan="10" style="padding:16px;">
                                No se encontraron solicitudes.
                            </td>

                        </tr>

                    <?php else: ?>

                        <tr>

                            <td colspan="10" style="padding:16px;">
                                No hay solicitudes registradas.
                            </td>

                        </tr>

                    <?php endif; ?>

                </table>

            </div>

        </section>

    </main>

</div>

<!-- BUSCADOR AUTOMÁTICO DE SOLICITUDES -->

<script>
document.addEventListener("DOMContentLoaded", function () {

    const buscador = document.getElementById("buscarSolicitud");
    const tabla = document.getElementById("tablaSolicitudes");
    const contador = document.getElementById("contadorSolicitudes");
    const filaSinSolicitudes = document.getElementById("filaSinSolicitudes");

    if (buscador && tabla) {

        const filas = tabla.querySelectorAll(".fila-solicitud");
        const total = filas.length;

        function buscarSolicitudes() {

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

            if (filaSinSolicitudes) {

                filaSinSolicitudes.style.display =
                    encontrados === 0 && total > 0 ? "" : "none";

            }

            if (contador) {

                contador.textContent =
                    "Mostrando " + encontrados + " de " + total + " solicitudes";

            }

        }

        buscador.addEventListener("input", buscarSolicitudes);
        buscador.addEventListener("search", buscarSolicitudes);

        buscarSolicitudes();

    }

});
</script>

</body>
</html>
