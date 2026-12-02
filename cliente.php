
<?php
session_start();
require_once "config/conexion.php";

// =====================================
// VERIFICAR ACCESO DEL CLIENTE
// =====================================

if (
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "cliente"
) {
    header("Location: login.php");
    exit();
}

$id_usuario = (int) $_SESSION["id"];

// GENERAR TOKEN DE SEGURIDAD
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mensaje = $_SESSION["mensaje_cliente"] ?? "";
unset($_SESSION["mensaje_cliente"]);

$mensaje_foto = $_SESSION["mensaje_foto"] ?? "";
unset($_SESSION["mensaje_foto"]);

$error = "";

// =====================================
// OBTENER DATOS DEL CLIENTE
// =====================================

$stmt = $conexion->prepare(
    "SELECT
        Clientes.id_cliente,
        Clientes.cedula,
        Clientes.telefono,
        Clientes.direccion,
        Usuarios.nombre,
        Usuarios.correo,
        Usuarios.estado,
        Usuarios.foto_perfil
     FROM Clientes
     INNER JOIN Usuarios
        ON Clientes.id_usuario = Usuarios.id_usuario
     WHERE Clientes.id_usuario = ?
       AND Usuarios.rol = 'cliente'
     LIMIT 1"
);

$stmt->execute([$id_usuario]);
$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cliente || $cliente["estado"] !== "activo") {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$id_cliente = (int) $cliente["id_cliente"];

$foto_perfil = $cliente["foto_perfil"] ?? "";

$inicial = mb_strtoupper(
    mb_substr($cliente["nombre"], 0, 1, "UTF-8"),
    "UTF-8"
);

// =====================================
// REGISTRAR NUEVA SOLICITUD
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // VALIDAR TOKEN CSRF
    if (
        !isset($_POST["csrf_token"], $_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {

        $error = "La solicitud no es válida. Recarga la página e inténtalo nuevamente.";

    } else {

        $id_servicio = filter_input(
            INPUT_POST,
            "id_servicio",
            FILTER_VALIDATE_INT
        );

        $descripcion = trim($_POST["descripcion"] ?? "");

        if (!$id_servicio || $descripcion === "") {

            $error = "Selecciona un servicio y escribe una descripción.";

        } elseif (mb_strlen($descripcion) > 2000) {

            $error = "La descripción no puede superar los 2000 caracteres.";

        } else {

            try {

                // VERIFICAR SERVICIO ACTIVO

                $stmt = $conexion->prepare(
                    "SELECT id_servicio
                     FROM Servicios
                     WHERE id_servicio = ?
                       AND estado = 'activo'
                     LIMIT 1"
                );

                $stmt->execute([$id_servicio]);
                $servicio = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$servicio) {

                    $error = "El servicio seleccionado no está disponible.";

                } else {

                    $conexion->beginTransaction();

                    // REGISTRAR SOLICITUD

                    $stmt = $conexion->prepare(
                        "INSERT INTO Solicitudes
                         (
                            id_cliente,
                            id_servicio,
                            id_empleado,
                            descripcion,
                            estado,
                            fecha_solicitud
                         )
                         VALUES (?, ?, NULL, ?, 'pendiente', NOW())"
                    );

                    $stmt->execute([
                        $id_cliente,
                        $id_servicio,
                        $descripcion
                    ]);

                    $nuevoId = $conexion->lastInsertId();

                    // REGISTRAR HISTORIAL INICIAL

                    $stmt = $conexion->prepare(
                        "INSERT INTO Historial
                         (id_solicitud, id_empleado, comentario, fecha)
                         VALUES (?, NULL, ?, NOW())"
                    );

                    $stmt->execute([
                        $nuevoId,
                        "Solicitud creada por el cliente. Estado inicial: pendiente."
                    ]);

                    $conexion->commit();

                    $_SESSION["mensaje_cliente"] =
                        "¡Tu solicitud fue registrada correctamente!";

                    header("Location: cliente.php#mis-solicitudes");
                    exit();
                }

            } catch (PDOException $e) {

                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }

                $error = "No fue posible registrar tu solicitud. Inténtalo nuevamente.";
            }
        }
    }
}

// =====================================
// CONSULTAR SERVICIOS ACTIVOS
// =====================================

$servicios = $conexion->query(
    "SELECT id_servicio, nombre, descripcion, precio
     FROM Servicios
     WHERE estado = 'activo'
     ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// CONSULTAR SOLICITUDES DEL CLIENTE
// =====================================

$stmt = $conexion->prepare(
    "SELECT
        Solicitudes.id_solicitud,
        Solicitudes.descripcion,
        Solicitudes.estado,
        Solicitudes.fecha_solicitud,
        Servicios.nombre AS servicio,
        Servicios.precio,
        Empleado.nombre AS empleado
     FROM Solicitudes
     INNER JOIN Servicios
        ON Solicitudes.id_servicio = Servicios.id_servicio
     LEFT JOIN Empleados
        ON Solicitudes.id_empleado = Empleados.id_empleado
     LEFT JOIN Usuarios AS Empleado
        ON Empleados.id_usuario = Empleado.id_usuario
     WHERE Solicitudes.id_cliente = ?
     ORDER BY Solicitudes.id_solicitud DESC"
);

$stmt->execute([$id_cliente]);
$solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// CONTAR SOLICITUDES POR ESTADO
// =====================================

$totalSolicitudes = count($solicitudes);
$pendientes = 0;
$enProceso = 0;
$completadas = 0;
$canceladas = 0;

foreach ($solicitudes as $solicitud) {

    switch ($solicitud["estado"]) {

        case "pendiente":
            $pendientes++;
            break;

        case "en_proceso":
            $enProceso++;
            break;

        case "completada":
            $completadas++;
            break;

        case "cancelada":
            $canceladas++;
            break;
    }
}

// =====================================
// CONSULTAR HISTORIAL DEL CLIENTE
// =====================================

$stmt = $conexion->prepare(
    "SELECT
        Historial.id_historial,
        Historial.id_solicitud,
        Historial.comentario,
        Historial.fecha,
        Empleado.nombre AS empleado
     FROM Historial
     INNER JOIN Solicitudes
        ON Historial.id_solicitud = Solicitudes.id_solicitud
     LEFT JOIN Empleados
        ON Historial.id_empleado = Empleados.id_empleado
     LEFT JOIN Usuarios AS Empleado
        ON Empleados.id_usuario = Empleado.id_usuario
     WHERE Solicitudes.id_cliente = ?
     ORDER BY Historial.fecha DESC, Historial.id_historial DESC"
);

$stmt->execute([$id_cliente]);
$historial = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// FUNCIONES DE PRESENTACIÓN
// =====================================

function escapar($valor) {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function nombreEstado($estado) {

    $nombres = [
        "pendiente" => "Pendiente",
        "en_proceso" => "En proceso",
        "completada" => "Completada",
        "cancelada" => "Cancelada"
    ];

    return $nombres[$estado] ?? ucfirst($estado);
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mi portal | GestiónPro</title>

    <link rel="stylesheet" href="assets/css/estilos.css">
    <link rel="stylesheet" href="assets/css/cliente.css">

    <style>
        /* FOTOGRAFÍA DEL PERFIL */

        .cliente-avatar {
            width: 52px;
            height: 52px;
            min-width: 52px;
            border-radius: 50%;
            overflow: hidden;
            background: #2563eb;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: bold;
        }

        .cliente-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .perfil-foto-contenedor {
            display: flex;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
            margin-bottom: 25px;
            padding: 20px;
            background: #f8fafc;
            border-radius: 12px;
        }

        .perfil-foto-grande {
            width: 115px;
            height: 115px;
            min-width: 115px;
            border-radius: 50%;
            overflow: hidden;
            background: #2563eb;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 42px;
            font-weight: bold;
            border: 4px solid #dbeafe;
        }

        .perfil-foto-grande img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .perfil-foto-info {
            flex: 1;
            min-width: 220px;
        }

        .perfil-foto-info h3 {
            margin-bottom: 8px;
            color: #172b4d;
        }

        .perfil-foto-info p {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .formulario-foto {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .formulario-foto input[type="file"] {
            max-width: 100%;
            padding: 9px;
            background: white;
            border: 1px solid #dbe2ea;
            border-radius: 7px;
        }

        .boton-subir-foto {
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 11px 18px;
            font-weight: bold;
            cursor: pointer;
        }

        .boton-subir-foto:hover {
            background: #1d4ed8;
        }

        .mensaje-foto-cliente {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .mensaje-foto-exito {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .mensaje-foto-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* BUSCADORES */

        .buscador-cliente {
            width: 100%;
            padding: 16px 18px;
            font-size: 16px;
            min-height: 55px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin-bottom: 12px;
            box-sizing: border-box;
            outline: none;
        }

        .buscador-cliente:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .contador-busqueda-cliente {
            color: #64748b;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .fila-sin-resultados-cliente td {
            text-align: center;
            padding: 25px;
            color: #64748b;
        }

        .tabla-cliente tbody tr:hover {
            background: #f8fafc;
        }
    </style>

</head>

<body class="pagina-cliente">

<div class="cliente-layout">

    <!-- MENÚ LATERAL -->

    <aside class="cliente-sidebar">

        <div class="cliente-logo">
            GESTIÓN<span>PRO</span>
            <small>PORTAL DEL CLIENTE</small>
        </div>

        <div class="cliente-perfil-menu">

            <div class="cliente-avatar">

                <?php if (!empty($foto_perfil)): ?>

                    <img
                        src="<?= escapar($foto_perfil) ?>"
                        alt="Foto de perfil"
                    >

                <?php else: ?>

                    <?= escapar($inicial) ?>

                <?php endif; ?>

            </div>

            <div>
                <strong><?= escapar($cliente["nombre"]) ?></strong>
                <small>Cliente</small>
            </div>

        </div>

        <nav class="cliente-navegacion">

            <span class="menu-titulo">MI ESPACIO</span>

            <a href="#inicio" class="menu-enlace activo">
                <span>⌂</span>
                Panel principal
            </a>

            <a href="#solicitar-servicio" class="menu-enlace">
                <span>＋</span>
                Solicitar servicio
            </a>

            <a href="#mis-solicitudes" class="menu-enlace">
                <span>▤</span>
                Mis solicitudes
            </a>

            <a href="#historial" class="menu-enlace">
                <span>◷</span>
                Mi historial
            </a>

            <a href="#mi-perfil" class="menu-enlace">
                <span>♙</span>
                Mi perfil
            </a>

            <span class="menu-titulo menu-sistema">SISTEMA</span>

            <a href="salir.php" class="menu-enlace cerrar-sesion">
                <span>⇥</span>
                Cerrar sesión
            </a>

        </nav>

        <div class="sidebar-pie">
            GestiónPro © <?= date("Y") ?>
            <small>Gestión de servicios</small>
        </div>

    </aside>

    <!-- CONTENIDO PRINCIPAL -->

    <main class="cliente-contenido">

        <header class="cliente-encabezado" id="inicio">

            <div>
                <span class="encabezado-etiqueta">PORTAL DEL CLIENTE</span>

                <h1>¡Hola, <?= escapar($cliente["nombre"]) ?>!</h1>

                <p>
                    Bienvenido a tu espacio personal.
                    Aquí puedes solicitar servicios y consultar su progreso.
                </p>
            </div>

            <div class="encabezado-derecha">

                <div class="fecha-actual">
                    <span>FECHA</span>
                    <strong><?= date("d/m/Y") ?></strong>
                </div>

                <a href="salir.php" class="boton-salir">
                    Cerrar sesión
                </a>

            </div>

        </header>

        <!-- MENSAJES -->

        <?php if ($mensaje !== ""): ?>

            <div class="alerta-cliente alerta-exito">
                <span>✓</span>
                <?= escapar($mensaje) ?>
            </div>

        <?php endif; ?>

        <?php if ($mensaje_foto !== ""): ?>

            <?php
            $es_error_foto = preg_match(
                '/^(La solicitud|Debes|La fotografía|Solo se permiten|No se pudo|No se encontró|Ocurrió)/i',
                $mensaje_foto
            );
            ?>

            <div class="mensaje-foto-cliente <?= $es_error_foto ? 'mensaje-foto-error' : 'mensaje-foto-exito' ?>">
                <?= escapar($mensaje_foto) ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="alerta-cliente alerta-error">
                <span>!</span>
                <?= escapar($error) ?>
            </div>

        <?php endif; ?>

        <!-- TARJETAS DE RESUMEN -->

        <section class="resumen-cliente">

            <article class="tarjeta-resumen">

                <div class="resumen-icono icono-azul">▤</div>

                <div>
                    <span>Total de solicitudes</span>
                    <strong><?= $totalSolicitudes ?></strong>
                    <small>Solicitudes registradas</small>
                </div>

            </article>

            <article class="tarjeta-resumen">

                <div class="resumen-icono icono-naranja">◷</div>

                <div>
                    <span>Pendientes</span>
                    <strong><?= $pendientes ?></strong>
                    <small>Esperando atención</small>
                </div>

            </article>

            <article class="tarjeta-resumen">

                <div class="resumen-icono icono-morado">↻</div>

                <div>
                    <span>En proceso</span>
                    <strong><?= $enProceso ?></strong>
                    <small>En atención actualmente</small>
                </div>

            </article>

            <article class="tarjeta-resumen">

                <div class="resumen-icono icono-verde">✓</div>

                <div>
                    <span>Completadas</span>
                    <strong><?= $completadas ?></strong>
                    <small>Servicios finalizados</small>
                </div>

            </article>

        </section>

        <!-- SOLICITAR SERVICIO -->

        <section class="panel-cliente" id="solicitar-servicio">

            <div class="panel-titulo">

                <div>
                    <span class="seccion-etiqueta">NUEVA SOLICITUD</span>
                    <h2>Solicitar un servicio</h2>
                    <p>Completa los datos para enviar tu solicitud.</p>
                </div>

                <div class="panel-icono">＋</div>

            </div>

            <?php if (count($servicios) > 0): ?>

                <form method="POST" class="formulario-cliente">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escapar($_SESSION["csrf_token"]) ?>"
                    >

                    <div class="campo-cliente">

                        <label for="id_servicio">Servicio que necesitas</label>

                        <select
                            name="id_servicio"
                            id="id_servicio"
                            required
                        >

                            <option value="">Selecciona un servicio</option>

                            <?php foreach ($servicios as $servicio): ?>

                                <option value="<?= (int)$servicio["id_servicio"] ?>">
                                    <?= escapar($servicio["nombre"]) ?>
                                    — RD$ <?= number_format((float)$servicio["precio"], 2) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="campo-cliente">

                        <label for="descripcion">
                            Describe lo que necesitas
                        </label>

                        <textarea
                            name="descripcion"
                            id="descripcion"
                            rows="5"
                            maxlength="2000"
                            placeholder="Explica qué servicio necesitas y proporciona los detalles importantes..."
                            required
                        ></textarea>

                    </div>

                    <div class="informacion-solicitud">
                        <span>ⓘ</span>
                        Tu solicitud se registrará como pendiente y será atendida por el personal.
                    </div>

                    <button type="submit" class="boton-cliente">
                        Enviar solicitud
                        <span>→</span>
                    </button>

                </form>

            <?php else: ?>

                <div class="sin-resultados">
                    Actualmente no hay servicios disponibles.
                    Inténtalo nuevamente más tarde.
                </div>

            <?php endif; ?>

        </section>

        <!-- MIS SOLICITUDES -->

        <section class="panel-cliente" id="mis-solicitudes">

            <div class="panel-titulo">

                <div>
                    <span class="seccion-etiqueta">SEGUIMIENTO</span>
                    <h2>Mis solicitudes</h2>
                    <p>Consulta el estado de los servicios que has solicitado.</p>
                </div>

                <div class="contador-panel">
                    <?= $totalSolicitudes ?> registros
                </div>

            </div>

            <?php if (count($solicitudes) > 0): ?>

                <input
                    type="search"
                    id="buscarMisSolicitudes"
                    class="buscador-cliente"
                    placeholder="Buscar por número, servicio, descripción, empleado, estado o fecha..."
                    autocomplete="off"
                    aria-label="Buscar mis solicitudes"
                >

                <p
                    id="contadorMisSolicitudes"
                    class="contador-busqueda-cliente"
                ></p>

                <div class="tabla-contenedor">

                    <table class="tabla-cliente" id="tablaMisSolicitudes">

                        <thead>
                            <tr>
                                <th>N.º</th>
                                <th>Servicio</th>
                                <th>Descripción</th>
                                <th>Empleado</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($solicitudes as $s): ?>

                                <tr class="fila-mis-solicitudes">

                                    <td>
                                        <strong>#<?= (int)$s["id_solicitud"] ?></strong>
                                    </td>

                                    <td>
                                        <?= escapar($s["servicio"]) ?>
                                    </td>

                                    <td class="descripcion-tabla">
                                        <?= escapar($s["descripcion"]) ?>
                                    </td>

                                    <td>
                                        <?= escapar($s["empleado"] ?? "Sin asignar") ?>
                                    </td>

                                    <td>
                                        <span class="estado estado-<?= escapar($s["estado"]) ?>">
                                            <?= escapar(nombreEstado($s["estado"])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= escapar(date(
                                            "d/m/Y",
                                            strtotime($s["fecha_solicitud"])
                                        )) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <tr id="sinMisSolicitudes" class="fila-sin-resultados-cliente" style="display:none;">
                                <td colspan="6">
                                    No se encontraron solicitudes.
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="sin-resultados">
                    <span>▤</span>
                    <strong>Todavía no tienes solicitudes.</strong>
                    <p>Cuando solicites un servicio, aparecerá aquí.</p>
                </div>

            <?php endif; ?>

        </section>

        <!-- HISTORIAL -->

        <section class="panel-cliente" id="historial">

            <div class="panel-titulo">

                <div>
                    <span class="seccion-etiqueta">ACTIVIDAD</span>
                    <h2>Mi historial</h2>
                    <p>Revisa los movimientos y actualizaciones de tus solicitudes.</p>
                </div>

                <div class="panel-icono">◷</div>

            </div>

            <?php if (count($historial) > 0): ?>

                <input
                    type="search"
                    id="buscarMiHistorial"
                    class="buscador-cliente"
                    placeholder="Buscar por solicitud, comentario, empleado o fecha..."
                    autocomplete="off"
                    aria-label="Buscar en mi historial"
                >

                <p
                    id="contadorMiHistorial"
                    class="contador-busqueda-cliente"
                ></p>

                <div class="tabla-contenedor">

                    <table class="tabla-cliente" id="tablaMiHistorial">

                        <thead>
                            <tr>
                                <th>Solicitud</th>
                                <th>Comentario</th>
                                <th>Empleado</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($historial as $h): ?>

                                <tr class="fila-mi-historial">

                                    <td>
                                        <strong>#<?= (int)$h["id_solicitud"] ?></strong>
                                    </td>

                                    <td class="descripcion-tabla">
                                        <?= escapar($h["comentario"]) ?>
                                    </td>

                                    <td>
                                        <?= escapar($h["empleado"] ?? "Sistema") ?>
                                    </td>

                                    <td>
                                        <?= escapar(date(
                                            "d/m/Y H:i",
                                            strtotime($h["fecha"])
                                        )) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <tr id="sinMiHistorial" class="fila-sin-resultados-cliente" style="display:none;">
                                <td colspan="4">
                                    No se encontraron movimientos.
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="sin-resultados">
                    No hay movimientos registrados todavía.
                </div>

            <?php endif; ?>

        </section>

        <!-- PERFIL -->

        <section class="panel-cliente perfil-cliente" id="mi-perfil">

            <div class="panel-titulo">

                <div>
                    <span class="seccion-etiqueta">INFORMACIÓN PERSONAL</span>
                    <h2>Mi perfil</h2>
                    <p>Información de tu cuenta registrada en GestiónPro.</p>
                </div>

                <div class="panel-icono">♙</div>

            </div>

            <!-- CAMBIAR FOTOGRAFÍA -->

            <div class="perfil-foto-contenedor">

                <div class="perfil-foto-grande">

                    <?php if (!empty($foto_perfil)): ?>

                        <img
                            src="<?= escapar($foto_perfil) ?>"
                            alt="Fotografía de perfil"
                        >

                    <?php else: ?>

                        <?= escapar($inicial) ?>

                    <?php endif; ?>

                </div>

                <div class="perfil-foto-info">

                    <h3>Fotografía de perfil</h3>

                    <p>
                        Personaliza tu cuenta con una fotografía.
                        Puedes cambiarla cuando quieras.
                    </p>

                    <form
                        action="actualizar_foto.php"
                        method="POST"
                        enctype="multipart/form-data"
                        class="formulario-foto"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escapar($_SESSION["csrf_token"]) ?>"
                        >

                        <input
                            type="file"
                            name="foto"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >

                        <button
                            type="submit"
                            class="boton-subir-foto"
                        >
                            <?= !empty($foto_perfil) ? "Cambiar fotografía" : "Subir fotografía" ?>
                        </button>

                    </form>

                    <small style="display:block; margin-top:9px; color:#64748b;">
                        JPG, PNG o WEBP. Tamaño máximo: 3 MB.
                    </small>

                </div>

            </div>

            <!-- DATOS DEL CLIENTE -->

            <div class="perfil-grid">

                <div class="dato-perfil">
                    <span>Nombre completo</span>
                    <strong><?= escapar($cliente["nombre"]) ?></strong>
                </div>

                <div class="dato-perfil">
                    <span>Correo electrónico</span>
                    <strong><?= escapar($cliente["correo"]) ?></strong>
                </div>

                <div class="dato-perfil">
                    <span>Cédula</span>
                    <strong><?= escapar($cliente["cedula"]) ?></strong>
                </div>

                <div class="dato-perfil">
                    <span>Teléfono</span>
                    <strong><?= escapar($cliente["telefono"]) ?></strong>
                </div>

                <div class="dato-perfil dato-direccion">
                    <span>Dirección</span>
                    <strong><?= escapar($cliente["direccion"]) ?></strong>
                </div>

            </div>

        </section>

        <footer class="cliente-footer">
            <strong>GESTIÓN<span>PRO</span></strong>
            <p>Tu espacio para gestionar y consultar tus servicios.</p>
        </footer>

    </main>

</div>

<!-- =====================================
     BUSCADORES AUTOMÁTICOS DEL CLIENTE
====================================== -->

<script>
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // BUSCADOR DE MIS SOLICITUDES
    // =====================================

    const buscadorSolicitudes =
        document.getElementById("buscarMisSolicitudes");

    const tablaSolicitudes =
        document.getElementById("tablaMisSolicitudes");

    const contadorSolicitudes =
        document.getElementById("contadorMisSolicitudes");

    const sinSolicitudes =
        document.getElementById("sinMisSolicitudes");

    if (buscadorSolicitudes && tablaSolicitudes) {

        const filas = tablaSolicitudes.querySelectorAll(
            ".fila-mis-solicitudes"
        );

        const total = filas.length;

        function filtrarSolicitudes() {

            const texto = buscadorSolicitudes.value
                .toLocaleLowerCase()
                .trim();

            let encontrados = 0;

            filas.forEach(function (fila) {

                const contenido = fila.textContent.toLocaleLowerCase();

                const coincide = contenido.includes(texto);

                fila.style.display = coincide ? "" : "none";

                if (coincide) {
                    encontrados++;
                }
            });

            if (sinSolicitudes) {
                sinSolicitudes.style.display =
                    encontrados === 0 && total > 0 ? "" : "none";
            }

            if (contadorSolicitudes) {
                contadorSolicitudes.textContent =
                    "Mostrando " + encontrados +
                    " de " + total + " solicitudes";
            }
        }

        buscadorSolicitudes.addEventListener(
            "input",
            filtrarSolicitudes
        );

        buscadorSolicitudes.addEventListener(
            "search",
            filtrarSolicitudes
        );

        filtrarSolicitudes();
    }

    // =====================================
    // BUSCADOR DE MI HISTORIAL
    // =====================================

    const buscadorHistorial =
        document.getElementById("buscarMiHistorial");

    const tablaHistorial =
        document.getElementById("tablaMiHistorial");

    const contadorHistorial =
        document.getElementById("contadorMiHistorial");

    const sinHistorial =
        document.getElementById("sinMiHistorial");

    if (buscadorHistorial && tablaHistorial) {

        const filas = tablaHistorial.querySelectorAll(
            ".fila-mi-historial"
        );

        const total = filas.length;

        function filtrarHistorial() {

            const texto = buscadorHistorial.value
                .toLocaleLowerCase()
                .trim();

            let encontrados = 0;

            filas.forEach(function (fila) {

                const contenido = fila.textContent.toLocaleLowerCase();

                const coincide = contenido.includes(texto);

                fila.style.display = coincide ? "" : "none";

                if (coincide) {
                    encontrados++;
                }
            });

            if (sinHistorial) {
                sinHistorial.style.display =
                    encontrados === 0 && total > 0 ? "" : "none";
            }

            if (contadorHistorial) {
                contadorHistorial.textContent =
                    "Mostrando " + encontrados +
                    " de " + total + " movimientos";
            }
        }

        buscadorHistorial.addEventListener(
            "input",
            filtrarHistorial
        );

        buscadorHistorial.addEventListener(
            "search",
            filtrarHistorial
        );

        filtrarHistorial();
    }

});
</script>

</body>
</html>
