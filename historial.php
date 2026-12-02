
<?php
session_start();
require_once "config/conexion.php";

if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

// CONSULTAR HISTORIAL DE SOLICITUDES
$sql = "SELECT
            Historial.id_historial,
            Historial.id_solicitud,
            Historial.comentario,
            Historial.fecha,
            Cliente.nombre AS cliente,
            Servicios.nombre AS servicio,
            Empleado.nombre AS empleado
        FROM Historial
        INNER JOIN Solicitudes
            ON Historial.id_solicitud = Solicitudes.id_solicitud
        INNER JOIN Clientes
            ON Solicitudes.id_cliente = Clientes.id_cliente
        INNER JOIN Usuarios AS Cliente
            ON Clientes.id_usuario = Cliente.id_usuario
        INNER JOIN Servicios
            ON Solicitudes.id_servicio = Servicios.id_servicio
        LEFT JOIN Empleados
            ON Historial.id_empleado = Empleados.id_empleado
        LEFT JOIN Usuarios AS Empleado
            ON Empleados.id_usuario = Empleado.id_usuario
        ORDER BY Historial.fecha DESC";

$historial = $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Historial de solicitudes</title>

    <link rel="stylesheet" href="assets/css/estilos.css">

    <style>
        .tabla-historial {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
            table-layout: fixed;
            text-align: left;
            font-size: 16px;
        }

        .tabla-historial th {
            background: #edf2f8;
            color: #334155;
            padding: 16px;
            text-align: left;
            font-size: 15px;
            border-bottom: 2px solid #dbe3ed;
        }

        .tabla-historial td {
            padding: 16px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            font-size: 15px;
            overflow-wrap: anywhere;
            line-height: 1.6;
        }

        .tabla-historial tbody tr:hover {
            background: #f8fafc;
        }

        .tabla-historial th:nth-child(1),
        .tabla-historial td:nth-child(1) {
            width: 8%;
        }

        .tabla-historial th:nth-child(2),
        .tabla-historial td:nth-child(2) {
            width: 9%;
        }

        .tabla-historial th:nth-child(3),
        .tabla-historial td:nth-child(3) {
            width: 12%;
        }

        .tabla-historial th:nth-child(4),
        .tabla-historial td:nth-child(4) {
            width: 11%;
        }

        .tabla-historial th:nth-child(5),
        .tabla-historial td:nth-child(5) {
            width: 12%;
        }

        .tabla-historial th:nth-child(6),
        .tabla-historial td:nth-child(6) {
            width: 30%;
        }

        .tabla-historial th:nth-child(7),
        .tabla-historial td:nth-child(7) {
            width: 18%;
        }

        .comentario-historial {
            white-space: normal;
            overflow-wrap: anywhere;
            line-height: 1.7;
        }

        .fecha-historial {
            white-space: normal;
            font-size: 14px;
            color: #475569;
        }

        .sin-registros {
            text-align: center;
            padding: 30px !important;
            color: #64748b;
        }

        .total-historial {
            margin: 12px 0 20px;
            color: #64748b;
        }

        .buscador-historial {
            width: 100%;
            box-sizing: border-box;
            padding: 16px 18px;
            font-size: 17px;
            min-height: 55px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        @media (max-width: 900px) {
            .tabla-historial {
                min-width: 1100px;
            }
        }
    </style>
</head>

<body>

<div class="contenedor">

    <aside class="menu-lateral">
        <h2>Administrador</h2>

        <a href="admin.php">Panel principal</a>
        <a href="usuarios.php">Usuarios</a>
        <a href="clientes.php">Clientes</a>
        <a href="empleados.php">Empleados</a>
        <a href="servicios.php">Servicios</a>
        <a href="solicitudes.php">Solicitudes</a>
        <a href="historial.php" class="activo">Historial</a>
        <a href="salir.php">Cerrar sesión</a>
    </aside>

    <main class="contenido">

        <header class="encabezado">
            <h1>Historial de solicitudes</h1>
            <p>Consulta los movimientos realizados en las solicitudes.</p>
        </header>

        <section class="seccion">

            <h2>Movimientos registrados</h2>

            <p class="total-historial">
                Total de movimientos: <?= count($historial) ?>
            </p>

            <input
                type="search"
                id="buscarHistorial"
                class="buscador-historial"
                placeholder="Buscar por ID, solicitud, cliente, servicio, empleado, comentario o fecha..."
                autocomplete="off"
                aria-label="Buscar movimientos del historial"
            >

            <p id="contadorHistorial" class="total-historial"></p>

            <div style="overflow-x:auto; width:100%;">

                <table class="tabla-historial" id="tablaHistorial">

                    <thead>
                        <tr>
                            <th>ID historial</th>
                            <th>Solicitud</th>
                            <th>Cliente</th>
                            <th>Servicio</th>
                            <th>Empleado</th>
                            <th>Comentario</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($historial) > 0): ?>

                        <?php foreach ($historial as $h): ?>

                            <tr class="fila-historial">

                                <td>
                                    <?= htmlspecialchars($h["id_historial"]) ?>
                                </td>

                                <td>
                                    #<?= htmlspecialchars($h["id_solicitud"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($h["cliente"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($h["servicio"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($h["empleado"] ?? "Sin asignar") ?>
                                </td>

                                <td class="comentario-historial">
                                    <?= htmlspecialchars($h["comentario"]) ?>
                                </td>

                                <td class="fecha-historial">
                                    <?= htmlspecialchars($h["fecha"]) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <tr id="filaSinHistorial" style="display:none;">
                            <td colspan="7" class="sin-registros">
                                No se encontraron movimientos.
                            </td>
                        </tr>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="sin-registros">
                                Todavía no hay movimientos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const buscador = document.getElementById("buscarHistorial");
    const tabla = document.getElementById("tablaHistorial");
    const contador = document.getElementById("contadorHistorial");
    const filaSinHistorial = document.getElementById("filaSinHistorial");

    if (buscador && tabla) {

        const filas = tabla.querySelectorAll(".fila-historial");
        const total = filas.length;

        function buscarHistorial() {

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

            if (filaSinHistorial) {
                filaSinHistorial.style.display =
                    encontrados === 0 && total > 0 ? "" : "none";
            }

            if (contador) {
                contador.textContent =
                    "Mostrando " + encontrados + " de " + total + " movimientos";
            }
        }

        buscador.addEventListener("input", buscarHistorial);
        buscador.addEventListener("search", buscarHistorial);

        buscarHistorial();
    }

});
</script>

</body>
</html>
