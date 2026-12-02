
<?php
session_start();
require_once "config/conexion.php";

// VERIFICAR SESIÓN Y ROL
if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "empleado") {
    header("Location: login.php");
    exit();
}

$id_usuario = $_SESSION["id"];

// GENERAR TOKEN DE SEGURIDAD
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// MENSAJE DE FOTOGRAFÍA
$mensaje_foto = $_SESSION["mensaje_foto"] ?? "";
unset($_SESSION["mensaje_foto"]);

// OBTENER DATOS DEL EMPLEADO Y SU FOTOGRAFÍA
$sqlEmpleado = "SELECT
                    Empleados.id_empleado,
                    Usuarios.nombre,
                    Usuarios.foto_perfil
                FROM Empleados
                INNER JOIN Usuarios
                    ON Empleados.id_usuario = Usuarios.id_usuario
                WHERE Empleados.id_usuario = ?";

$stmtEmpleado = $conexion->prepare($sqlEmpleado);
$stmtEmpleado->execute([$id_usuario]);
$empleado = $stmtEmpleado->fetch(PDO::FETCH_ASSOC);

if (!$empleado) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$id_empleado = (int)$empleado["id_empleado"];
$nombre_empleado = $empleado["nombre"];
$foto_perfil = $empleado["foto_perfil"];

// OBTENER TODAS LAS SOLICITUDES
$sql = "SELECT
            Solicitudes.id_solicitud,
            Cliente.nombre AS cliente,
            Clientes.cedula AS cedula_cliente,
            Servicios.nombre AS servicio,
            Solicitudes.descripcion,
            Solicitudes.estado,
            Solicitudes.fecha_solicitud,
            Solicitudes.id_empleado,
            Empleado.nombre AS empleado_asignado,
            Empleados.cedula AS cedula_empleado
        FROM Solicitudes
        INNER JOIN Clientes
            ON Solicitudes.id_cliente = Clientes.id_cliente
        INNER JOIN Usuarios AS Cliente
            ON Clientes.id_usuario = Cliente.id_usuario
        INNER JOIN Servicios
            ON Solicitudes.id_servicio = Servicios.id_servicio
        LEFT JOIN Empleados
            ON Solicitudes.id_empleado = Empleados.id_empleado
        LEFT JOIN Usuarios AS Empleado
            ON Empleados.id_usuario = Empleado.id_usuario
        ORDER BY Solicitudes.fecha_solicitud DESC";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($solicitudes);

// INICIALES PARA EL AVATAR
$inicial = strtoupper(substr($nombre_empleado, 0, 1));
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel del empleado</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
            color: #333;
        }

        .contenedor {
            display: flex;
            min-height: 100vh;
        }

        .menu-lateral {
            width: 240px;
            background: #172b4d;
            color: white;
            padding: 25px 15px;
            flex-shrink: 0;
        }

        .logo {
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 35px;
            text-align: center;
        }

        .logo span {
            color: #38bdf8;
        }

        .menu-lateral h4 {
            color: #9caec8;
            font-size: 12px;
            margin: 25px 10px 12px;
            text-transform: uppercase;
        }

        .menu-lateral a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 5px;
        }

        .menu-lateral a.activo,
        .menu-lateral a:hover {
            background: #29466f;
        }

        .contenido {
            flex: 1;
            padding: 35px;
            min-width: 0;
        }

        .encabezado {
            margin-bottom: 25px;
        }

        .encabezado h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .tarjeta {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 25px;
        }

        .numero {
            font-size: 30px;
            font-weight: bold;
            color: #2563eb;
            margin-top: 10px;
        }

        /* PERFIL DEL EMPLEADO */
        .perfil {
            display: flex;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
        }

        .foto-perfil {
            width: 105px;
            height: 105px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #dbeafe;
            background: #e2e8f0;
        }

        .avatar-inicial {
            width: 105px;
            height: 105px;
            border-radius: 50%;
            background: #2563eb;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            font-weight: bold;
            border: 4px solid #dbeafe;
            flex-shrink: 0;
        }

        .perfil-info {
            flex: 1;
            min-width: 220px;
        }

        .perfil-info h2 {
            color: #172b4d;
            margin-bottom: 7px;
        }

        .perfil-info p {
            color: #64748b;
            margin-bottom: 15px;
        }

        .form-foto {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .form-foto input[type="file"] {
            max-width: 100%;
            padding: 8px;
            border: 1px solid #dbe2ea;
            border-radius: 6px;
            background: #f8fafc;
        }

        .boton-foto {
            border: none;
            background: #2563eb;
            color: white;
            padding: 10px 17px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .boton-foto:hover {
            background: #1d4ed8;
        }

        .mensaje-foto {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        /* BUSCADOR */
        .buscador-solicitudes {
            width: 100%;
            box-sizing: border-box;
            padding: 16px 18px;
            font-size: 17px;
            min-height: 55px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            margin: 18px 0;
            outline: none;
        }

        .buscador-solicitudes:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .contador-solicitudes {
            margin-bottom: 18px;
            color: #64748b;
            font-size: 14px;
        }

        .tabla-contenedor {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1400px;
            font-size: 15px;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #f8fafc;
            color: #475569;
            font-size: 14px;
            white-space: nowrap;
        }

        td {
            font-size: 14px;
            vertical-align: top;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        .estado,
        .acceso {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .pendiente {
            background: #fef3c7;
            color: #92400e;
        }

        .en_proceso {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .completada {
            background: #dcfce7;
            color: #166534;
        }

        .cancelada {
            background: #fee2e2;
            color: #991b1b;
        }

        .asignada {
            background: #dcfce7;
            color: #166534;
        }

        .consulta {
            background: #e2e8f0;
            color: #475569;
        }

        .sin-asignar {
            color: #64748b;
            font-style: italic;
        }

        .boton-gestionar {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            white-space: nowrap;
        }

        .boton-gestionar:hover {
            background: #1d4ed8;
        }

        .vacio {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        @media (max-width: 800px) {
            .contenedor {
                flex-direction: column;
            }

            .menu-lateral {
                width: 100%;
            }

            .contenido {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="contenedor">

    <aside class="menu-lateral">

        <div class="logo">GESTIÓN<span>PRO</span></div>

        <h4>Principal</h4>
        <a href="empleado.php" class="activo">⌂ Solicitudes</a>

        <h4>Cuenta</h4>
        <a href="salir.php">⇥ Cerrar sesión</a>

    </aside>

    <main class="contenido">

        <div class="encabezado">
            <h1>Solicitudes del negocio</h1>
            <p>
                Consulta las solicitudes y revisa qué empleado
                tiene asignado cada servicio.
            </p>
        </div>

        <?php if ($mensaje_foto !== ""): ?>
            <div class="mensaje-foto">
                <?= htmlspecialchars($mensaje_foto) ?>
            </div>
        <?php endif; ?>

        <!-- PERFIL Y FOTOGRAFÍA -->
        <div class="tarjeta">

            <div class="perfil">

                <?php if (!empty($foto_perfil)): ?>

                    <img
                        src="<?= htmlspecialchars($foto_perfil) ?>"
                        alt="Fotografía de perfil"
                        class="foto-perfil"
                    >

                <?php else: ?>

                    <div class="avatar-inicial">
                        <?= htmlspecialchars($inicial) ?>
                    </div>

                <?php endif; ?>

                <div class="perfil-info">

                    <h2><?= htmlspecialchars($nombre_empleado) ?></h2>

                    <p>Cuenta de empleado</p>

                    <form
                        action="actualizar_foto.php"
                        method="POST"
                        enctype="multipart/form-data"
                        class="form-foto"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                        >

                        <input
                            type="file"
                            name="foto"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >

                        <button type="submit" class="boton-foto">
                            <?= !empty($foto_perfil) ? "Cambiar fotografía" : "Subir fotografía" ?>
                        </button>

                    </form>

                    <small style="display:block; margin-top:8px; color:#64748b;">
                        Formatos permitidos: JPG, PNG y WEBP. Máximo 3 MB.
                    </small>

                </div>

            </div>

        </div>

        <!-- TOTAL DE SOLICITUDES -->
        <div class="tarjeta">

            <h3>Total de solicitudes registradas</h3>

            <div class="numero">
                <?= $total ?>
            </div>

        </div>

        <!-- LISTADO DE SOLICITUDES -->
        <div class="tarjeta">

            <h2>Listado de solicitudes</h2>

            <input
                type="search"
                id="buscarSolicitudEmpleado"
                class="buscador-solicitudes"
                placeholder="Buscar por ID, cliente, cédula, servicio, descripción, estado, empleado o fecha..."
                autocomplete="off"
                aria-label="Buscar solicitudes"
            >

            <p
                id="contadorSolicitudesEmpleado"
                class="contador-solicitudes"
            ></p>

            <div class="tabla-contenedor">

                <table id="tablaSolicitudesEmpleado">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Cédula cliente</th>
                            <th>Servicio</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Empleado asignado</th>
                            <th>Cédula empleado</th>
                            <th>Fecha</th>
                            <th>Acceso</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($total > 0): ?>

                            <?php foreach ($solicitudes as $solicitud): ?>

                                <?php

                                $asignada_a_mi =
                                    (int)$solicitud["id_empleado"] === $id_empleado;

                                $cerrada = in_array(
                                    $solicitud["estado"],
                                    ["completada", "cancelada"],
                                    true
                                );

                                ?>

                                <tr class="fila-solicitud-empleado">

                                    <td>
                                        <?= htmlspecialchars((string)$solicitud["id_solicitud"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($solicitud["cliente"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($solicitud["cedula_cliente"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($solicitud["servicio"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($solicitud["descripcion"]) ?>
                                    </td>

                                    <td>

                                        <span class="estado <?= htmlspecialchars($solicitud["estado"]) ?>">
                                            <?= htmlspecialchars(
                                                ucwords(
                                                    str_replace(
                                                        "_",
                                                        " ",
                                                        $solicitud["estado"]
                                                    )
                                                )
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <?php if ($solicitud["empleado_asignado"]): ?>

                                            <?= htmlspecialchars($solicitud["empleado_asignado"]) ?>

                                        <?php else: ?>

                                            <span class="sin-asignar">
                                                Sin asignar
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($solicitud["cedula_empleado"]): ?>

                                            <?= htmlspecialchars($solicitud["cedula_empleado"]) ?>

                                        <?php else: ?>

                                            <span class="sin-asignar">—</span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $solicitud["fecha_solicitud"] ?? ""
                                        ) ?>
                                    </td>

                                    <td>

                                        <?php if ($asignada_a_mi): ?>

                                            <span class="acceso asignada">
                                                Asignada a ti
                                            </span>

                                        <?php elseif ($solicitud["id_empleado"] === null): ?>

                                            <span class="acceso consulta">
                                                Sin asignar
                                            </span>

                                        <?php else: ?>

                                            <span class="acceso consulta">
                                                Solo consulta
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($asignada_a_mi && !$cerrada): ?>

                                            <a
                                                href="gestionar_solicitud.php?id=<?= (int)$solicitud["id_solicitud"] ?>"
                                                class="boton-gestionar"
                                            >
                                                Gestionar
                                            </a>

                                        <?php elseif ($asignada_a_mi && $cerrada): ?>

                                            <span class="sin-asignar">
                                                Solicitud cerrada
                                            </span>

                                        <?php else: ?>

                                            <span class="sin-asignar">
                                                Sin permisos
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <tr id="filaSinSolicitudesEmpleado" style="display:none;">
                                <td colspan="11" class="vacio">
                                    No se encontraron solicitudes.
                                </td>
                            </tr>

                        <?php else: ?>

                            <tr>
                                <td colspan="11" class="vacio">
                                    Todavía no hay solicitudes registradas.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>

<!-- BUSCADOR AUTOMÁTICO -->
<script>
document.addEventListener("DOMContentLoaded", function () {

    const buscador = document.getElementById("buscarSolicitudEmpleado");
    const tabla = document.getElementById("tablaSolicitudesEmpleado");
    const contador = document.getElementById("contadorSolicitudesEmpleado");
    const filaVacia = document.getElementById("filaSinSolicitudesEmpleado");

    if (!buscador || !tabla) {
        return;
    }

    const filas = tabla.querySelectorAll(".fila-solicitud-empleado");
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

        if (filaVacia) {
            filaVacia.style.display =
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

});
</script>

</body>
</html>
