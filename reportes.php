
<?php
session_start();
require_once "config/conexion.php";

// =====================================
// VERIFICAR ACCESO DEL ADMINISTRADOR
// =====================================

if (
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "administrador"
) {
    header("Location: login.php");
    exit();
}

// =====================================
// TOTALES GENERALES
// =====================================

$totalUsuarios = (int) $conexion->query(
    "SELECT COUNT(*) FROM Usuarios"
)->fetchColumn();

$totalClientes = (int) $conexion->query(
    "SELECT COUNT(*) FROM Clientes"
)->fetchColumn();

$totalEmpleados = (int) $conexion->query(
    "SELECT COUNT(*) FROM Empleados"
)->fetchColumn();

$totalServicios = (int) $conexion->query(
    "SELECT COUNT(*) FROM Servicios"
)->fetchColumn();

// =====================================
// ESTADÍSTICAS DE SOLICITUDES
// =====================================

$sqlEstados = "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) AS pendientes,
        SUM(CASE WHEN estado = 'en_proceso' THEN 1 ELSE 0 END) AS en_proceso,
        SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) AS completadas,
        SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) AS canceladas
    FROM Solicitudes
";

$estadisticas = $conexion->query($sqlEstados)->fetch(PDO::FETCH_ASSOC);

$totalSolicitudes = (int)($estadisticas["total"] ?? 0);
$pendientes = (int)($estadisticas["pendientes"] ?? 0);
$enProceso = (int)($estadisticas["en_proceso"] ?? 0);
$completadas = (int)($estadisticas["completadas"] ?? 0);
$canceladas = (int)($estadisticas["canceladas"] ?? 0);

// =====================================
// SERVICIOS MÁS SOLICITADOS
// =====================================

$sqlServicios = "
    SELECT
        Servicios.id_servicio,
        Servicios.nombre,
        COUNT(Solicitudes.id_solicitud) AS total
    FROM Servicios
    LEFT JOIN Solicitudes
        ON Servicios.id_servicio = Solicitudes.id_servicio
    GROUP BY
        Servicios.id_servicio,
        Servicios.nombre
    ORDER BY total DESC, Servicios.nombre ASC
";

$serviciosSolicitados = $conexion->query(
    $sqlServicios
)->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// RENDIMIENTO POR EMPLEADO
// =====================================

$sqlEmpleados = "
    SELECT
        Empleados.id_empleado,
        Usuarios.nombre,
        Empleados.cedula,
        Empleados.cargo,

        COUNT(Solicitudes.id_solicitud) AS total,

        SUM(
            CASE
                WHEN Solicitudes.estado = 'pendiente'
                THEN 1 ELSE 0
            END
        ) AS pendientes,

        SUM(
            CASE
                WHEN Solicitudes.estado = 'en_proceso'
                THEN 1 ELSE 0
            END
        ) AS en_proceso,

        SUM(
            CASE
                WHEN Solicitudes.estado = 'completada'
                THEN 1 ELSE 0
            END
        ) AS completadas,

        SUM(
            CASE
                WHEN Solicitudes.estado = 'cancelada'
                THEN 1 ELSE 0
            END
        ) AS canceladas

    FROM Empleados

    INNER JOIN Usuarios
        ON Empleados.id_usuario = Usuarios.id_usuario

    LEFT JOIN Solicitudes
        ON Empleados.id_empleado = Solicitudes.id_empleado

    GROUP BY
        Empleados.id_empleado,
        Usuarios.nombre,
        Empleados.cedula,
        Empleados.cargo

    ORDER BY total DESC, Usuarios.nombre ASC
";

$solicitudesEmpleados = $conexion->query(
    $sqlEmpleados
)->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// CALCULAR PORCENTAJES DE RENDIMIENTO
// =====================================

foreach ($solicitudesEmpleados as &$empleado) {

    $empleado["total"] = (int)$empleado["total"];
    $empleado["pendientes"] = (int)$empleado["pendientes"];
    $empleado["en_proceso"] = (int)$empleado["en_proceso"];
    $empleado["completadas"] = (int)$empleado["completadas"];
    $empleado["canceladas"] = (int)$empleado["canceladas"];

    $empleado["porcentaje"] = $empleado["total"] > 0
        ? round(
            ($empleado["completadas"] / $empleado["total"]) * 100,
            1
        )
        : 0;
}

unset($empleado);

// =====================================
// DATOS PARA LOS GRÁFICOS
// =====================================

// Estados de solicitudes

$datosEstados = [
    $pendientes,
    $enProceso,
    $completadas,
    $canceladas
];

// Servicios con solicitudes para el gráfico

$serviciosGrafico = array_values(
    array_filter(
        $serviciosSolicitados,
        function ($servicio) {
            return (int)$servicio["total"] > 0;
        }
    )
);

$serviciosGrafico = array_slice($serviciosGrafico, 0, 7);

// Empleados para el gráfico

$empleadosGrafico = array_slice($solicitudesEmpleados, 0, 10);

// Preparar datos de empleados

$nombresEmpleados = [];
$completadasEmpleados = [];
$pendientesEmpleados = [];
$procesoEmpleados = [];

foreach ($empleadosGrafico as $empleado) {

    $nombresEmpleados[] = $empleado["nombre"];

    $completadasEmpleados[] = $empleado["completadas"];

    $pendientesEmpleados[] = $empleado["pendientes"];

    $procesoEmpleados[] = $empleado["en_proceso"];
}

// =====================================
// FORMATEAR INFORMACIÓN PARA JAVASCRIPT
// =====================================

$opcionesJSON = JSON_HEX_TAG
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
    | JSON_HEX_AMP;

$datosGraficoEstados = json_encode(
    $datosEstados,
    $opcionesJSON
);

$etiquetasServicios = json_encode(
    array_column($serviciosGrafico, "nombre"),
    $opcionesJSON
);

$datosServicios = json_encode(
    array_map("intval", array_column($serviciosGrafico, "total")),
    $opcionesJSON
);

$etiquetasEmpleados = json_encode(
    $nombresEmpleados,
    $opcionesJSON
);

$datosCompletadas = json_encode(
    $completadasEmpleados,
    $opcionesJSON
);

$datosPendientes = json_encode(
    $pendientesEmpleados,
    $opcionesJSON
);

$datosEnProceso = json_encode(
    $procesoEmpleados,
    $opcionesJSON
);

// =====================================
// FUNCIÓN PARA MOSTRAR TEXTO SEGURO
// =====================================

function escapar($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Reportes | GestiónPro</title>

    <link
        rel="stylesheet"
        href="assets/css/estilos.css"
    >

    <link
        rel="stylesheet"
        href="assets/css/reportes.css"
    >

    <!-- LIBRERÍA PARA GRÁFICOS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        /* =====================================
           GRÁFICOS ESTADÍSTICOS
        ===================================== */

        .graficos-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin-top: 20px;
        }

        .grafico-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 22px;
            min-width: 0;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .grafico-card h3 {
            color: #172b4d;
            font-size: 17px;
            margin: 0 0 7px;
        }

        .grafico-card p {
            color: #64748b;
            font-size: 13px;
            margin: 0 0 20px;
        }

        .grafico-contenedor {
            position: relative;
            width: 100%;
            height: 310px;
        }

        .grafico-completo {
            grid-column: 1 / -1;
        }

        /* =====================================
           TABLA DE RENDIMIENTO
        ===================================== */

        .rendimiento-tabla {
            min-width: 1000px;
        }

        .porcentaje-rendimiento {
            display: inline-block;
            min-width: 60px;
            text-align: center;
            padding: 7px 10px;
            border-radius: 20px;
            background: #dcfce7;
            color: #166534;
            font-weight: bold;
        }

        .sin-rendimiento {
            background: #f1f5f9;
            color: #64748b;
        }

        .grafico-nota {
            margin-top: 12px;
            color: #64748b;
            font-size: 12px;
        }

        @media (max-width: 850px) {

            .graficos-grid {
                grid-template-columns: 1fr;
            }

            .grafico-completo {
                grid-column: auto;
            }

            .grafico-contenedor {
                height: 280px;
            }

        }

    </style>

</head>

<body>

<div class="contenedor">

    <!-- =====================================
         MENÚ LATERAL
    ====================================== -->

    <aside class="menu-lateral">

        <h2>Administrador</h2>

        <a href="admin.php">Panel principal</a>

        <a href="usuarios.php">Usuarios</a>

        <a href="clientes.php">Clientes</a>

        <a href="empleados.php">Empleados</a>

        <a href="servicios.php">Servicios</a>

        <a href="solicitudes.php">Solicitudes</a>

        <a href="historial.php">Historial</a>

        <a href="reportes.php" class="activo">Reportes</a>

        <a href="salir.php">Cerrar sesión</a>

    </aside>

    <!-- =====================================
         CONTENIDO PRINCIPAL
    ====================================== -->

    <main class="contenido reportes-contenido">

        <!-- ENCABEZADO -->

        <header class="reportes-encabezado">

            <div>

                <span class="reportes-etiqueta">
                    GESTIÓN Y ANÁLISIS
                </span>

                <h1>Reportes y estadísticas</h1>

                <p>
                    Consulta los datos, las estadísticas y el rendimiento
                    general de tu sistema de gestión de servicios.
                </p>

            </div>

            <div class="reporte-fecha">

                <span class="fecha-icono">▦</span>

                <div>

                    <small>FECHA DE CONSULTA</small>

                    <strong><?= date("d/m/Y") ?></strong>

                </div>

            </div>

        </header>

        <!-- =====================================
             RESUMEN GENERAL
        ====================================== -->

        <section class="bloque-reportes">

            <div class="titulo-seccion">

                <div>

                    <h2>Resumen general</h2>

                    <p>Registros actuales del sistema</p>

                </div>

            </div>

            <div class="indicadores-grid">

                <article class="indicador-card indicador-usuarios">

                    <div class="indicador-superior">

                        <span class="indicador-icono">♙</span>

                        <span class="indicador-categoria">CUENTAS</span>

                    </div>

                    <h3>Total de usuarios</h3>

                    <strong class="indicador-valor">
                        <?= $totalUsuarios ?>
                    </strong>

                    <p>Cuentas registradas</p>

                </article>

                <article class="indicador-card indicador-clientes">

                    <div class="indicador-superior">

                        <span class="indicador-icono">♧</span>

                        <span class="indicador-categoria">CLIENTES</span>

                    </div>

                    <h3>Clientes registrados</h3>

                    <strong class="indicador-valor">
                        <?= $totalClientes ?>
                    </strong>

                    <p>Fichas de clientes</p>

                </article>

                <article class="indicador-card indicador-empleados">

                    <div class="indicador-superior">

                        <span class="indicador-icono">♟</span>

                        <span class="indicador-categoria">PERSONAL</span>

                    </div>

                    <h3>Empleados registrados</h3>

                    <strong class="indicador-valor">
                        <?= $totalEmpleados ?>
                    </strong>

                    <p>Fichas de empleados</p>

                </article>

                <article class="indicador-card indicador-servicios">

                    <div class="indicador-superior">

                        <span class="indicador-icono">▣</span>

                        <span class="indicador-categoria">CATÁLOGO</span>

                    </div>

                    <h3>Servicios registrados</h3>

                    <strong class="indicador-valor">
                        <?= $totalServicios ?>
                    </strong>

                    <p>Servicios en el registro</p>

                </article>

            </div>

        </section>

        <!-- =====================================
             ESTADO DE SOLICITUDES
        ====================================== -->

        <section class="bloque-reportes">

            <div class="titulo-seccion">

                <div>

                    <h2>Estado de las solicitudes</h2>

                    <p>
                        Distribución de las solicitudes registradas
                    </p>

                </div>

                <span class="total-general">
                    <?= $totalSolicitudes ?> solicitudes
                </span>

            </div>

            <div class="estados-grid">

                <article class="estado-card estado-total">

                    <span class="estado-indicador"></span>

                    <div>

                        <p>Total de solicitudes</p>

                        <strong><?= $totalSolicitudes ?></strong>

                    </div>

                </article>

                <article class="estado-card estado-pendiente">

                    <span class="estado-indicador"></span>

                    <div>

                        <p>Pendientes</p>

                        <strong><?= $pendientes ?></strong>

                    </div>

                </article>

                <article class="estado-card estado-proceso">

                    <span class="estado-indicador"></span>

                    <div>

                        <p>En proceso</p>

                        <strong><?= $enProceso ?></strong>

                    </div>

                </article>

                <article class="estado-card estado-completada">

                    <span class="estado-indicador"></span>

                    <div>

                        <p>Completadas</p>

                        <strong><?= $completadas ?></strong>

                    </div>

                </article>

                <article class="estado-card estado-cancelada">

                    <span class="estado-indicador"></span>

                    <div>

                        <p>Canceladas</p>

                        <strong><?= $canceladas ?></strong>

                    </div>

                </article>

            </div>

        </section>

        <!-- =====================================
             GRÁFICOS ESTADÍSTICOS
        ====================================== -->

        <section class="bloque-reportes">

            <div class="titulo-seccion">

                <div>

                    <h2>Gráficos estadísticos</h2>

                    <p>
                        Representación visual de los datos registrados
                        en GestiónPro.
                    </p>

                </div>

            </div>

            <div class="graficos-grid">

                <!-- GRÁFICO DE ESTADOS -->

                <article class="grafico-card">

                    <h3>Solicitudes por estado</h3>

                    <p>
                        Distribución de las solicitudes según su estado.
                    </p>

                    <div class="grafico-contenedor">

                        <canvas id="graficoEstados"></canvas>

                    </div>

                </article>

                <!-- GRÁFICO DE SERVICIOS -->

                <article class="grafico-card">

                    <h3>Servicios más solicitados</h3>

                    <p>
                        Los siete servicios con mayor cantidad
                        de solicitudes.
                    </p>

                    <div class="grafico-contenedor">

                        <canvas id="graficoServicios"></canvas>

                    </div>

                </article>

                <!-- GRÁFICO DE EMPLEADOS -->

                <article class="grafico-card grafico-completo">

                    <h3>Rendimiento por empleado</h3>

                    <p>
                        Comparación de solicitudes completadas,
                        pendientes y en proceso.
                    </p>

                    <div class="grafico-contenedor">

                        <canvas id="graficoEmpleados"></canvas>

                    </div>

                    <div class="grafico-nota">
                        Se muestran hasta los diez empleados con mayor
                        cantidad de solicitudes asignadas.
                    </div>

                </article>

            </div>

        </section>

        <!-- =====================================
             SERVICIOS MÁS SOLICITADOS
        ====================================== -->

        <section class="tabla-seccion">

            <div class="titulo-seccion">

                <div>

                    <h2>Servicios más solicitados</h2>

                    <p>
                        Cantidad de solicitudes agrupadas por servicio.
                    </p>

                </div>

                <span class="tabla-contador">
                    <?= count($serviciosSolicitados) ?> servicios
                </span>

            </div>

            <div class="tabla-responsive">

                <table class="tabla-profesional">

                    <thead>

                        <tr>

                            <th>Servicio</th>

                            <th>Total de solicitudes</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($serviciosSolicitados) > 0): ?>

                        <?php foreach ($serviciosSolicitados as $servicio): ?>

                            <tr>

                                <td>

                                    <div class="nombre-registro">

                                        <span class="registro-icono">▣</span>

                                        <strong>
                                            <?= escapar($servicio["nombre"]) ?>
                                        </strong>

                                    </div>

                                </td>

                                <td>

                                    <span class="cantidad-badge">
                                        <?= (int)$servicio["total"] ?>
                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="2" class="tabla-vacia">
                                No hay servicios registrados.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- =====================================
             RENDIMIENTO POR EMPLEADO
        ====================================== -->

        <section class="tabla-seccion">

            <div class="titulo-seccion">

                <div>

                    <h2>Rendimiento por empleado</h2>

                    <p>
                        Resumen de las solicitudes asignadas
                        y completadas por cada empleado.
                    </p>

                </div>

                <span class="tabla-contador">
                    <?= count($solicitudesEmpleados) ?> empleados
                </span>

            </div>

            <div class="tabla-responsive">

                <table class="tabla-profesional rendimiento-tabla">

                    <thead>

                        <tr>

                            <th>Empleado</th>

                            <th>Cédula</th>

                            <th>Cargo</th>

                            <th>Asignadas</th>

                            <th>Pendientes</th>

                            <th>En proceso</th>

                            <th>Completadas</th>

                            <th>Canceladas</th>

                            <th>Completadas (%)</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($solicitudesEmpleados) > 0): ?>

                        <?php foreach ($solicitudesEmpleados as $empleado): ?>

                            <tr>

                                <td>

                                    <div class="nombre-registro">

                                        <span class="empleado-icono">♟</span>

                                        <strong>
                                            <?= escapar($empleado["nombre"]) ?>
                                        </strong>

                                    </div>

                                </td>

                                <td>
                                    <?= escapar($empleado["cedula"]) ?>
                                </td>

                                <td>

                                    <span class="cargo-texto">
                                        <?= escapar($empleado["cargo"]) ?>
                                    </span>

                                </td>

                                <td>
                                    <span class="cantidad-badge">
                                        <?= $empleado["total"] ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $empleado["pendientes"] ?>
                                </td>

                                <td>
                                    <?= $empleado["en_proceso"] ?>
                                </td>

                                <td>
                                    <?= $empleado["completadas"] ?>
                                </td>

                                <td>
                                    <?= $empleado["canceladas"] ?>
                                </td>

                                <td>

                                    <span class="porcentaje-rendimiento <?= $empleado["total"] === 0 ? 'sin-rendimiento' : '' ?>">
                                        <?= number_format($empleado["porcentaje"], 1) ?>%
                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="9" class="tabla-vacia">
                                No hay empleados registrados.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p class="grafico-nota">
                El porcentaje representa la proporción de solicitudes
                completadas respecto al total de solicitudes asignadas
                a cada empleado. No equivale a una evaluación integral
                de su desempeño.
            </p>

        </section>

        <!-- =====================================
             PIE DE PÁGINA
        ====================================== -->

        <footer class="reportes-footer">

            GestiónPro · Módulo de reportes y estadísticas administrativas

        </footer>

    </main>

</div>

<!-- =====================================
     CONFIGURACIÓN DE LOS GRÁFICOS
====================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // DATOS RECIBIDOS DESDE PHP
    // =====================================

    const datosEstados = <?= $datosGraficoEstados ?>;

    const etiquetasServicios = <?= $etiquetasServicios ?>;

    const datosServicios = <?= $datosServicios ?>;

    const etiquetasEmpleados = <?= $etiquetasEmpleados ?>;

    const datosCompletadas = <?= $datosCompletadas ?>;

    const datosPendientes = <?= $datosPendientes ?>;

    const datosEnProceso = <?= $datosEnProceso ?>;

    // =====================================
    // CONFIGURACIÓN GENERAL
    // =====================================

    Chart.defaults.font.family = "Arial, sans-serif";

    Chart.defaults.color = "#64748b";

    // =====================================
    // GRÁFICO DE ESTADOS
    // =====================================

    const elementoEstados = document.getElementById(
        "graficoEstados"
    );

    if (elementoEstados) {

        new Chart(elementoEstados, {

            type: "doughnut",

            data: {

                labels: [
                    "Pendientes",
                    "En proceso",
                    "Completadas",
                    "Canceladas"
                ],

                datasets: [{

                    data: datosEstados,

                    backgroundColor: [
                        "#f59e0b",
                        "#6366f1",
                        "#16a34a",
                        "#ef4444"
                    ],

                    borderWidth: 2,

                    borderColor: "#ffffff"

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        position: "bottom"
                    },

                    tooltip: {
                        enabled: true
                    }

                }

            }

        });

    }

    // =====================================
    // GRÁFICO DE SERVICIOS
    // =====================================

    const elementoServicios = document.getElementById(
        "graficoServicios"
    );

    if (elementoServicios) {

        new Chart(elementoServicios, {

            type: "bar",

            data: {

                labels: etiquetasServicios,

                datasets: [{

                    label: "Solicitudes",

                    data: datosServicios,

                    backgroundColor: "#3b82f6",

                    borderRadius: 6,

                    maxBarThickness: 45

                }]

            },

            options: {

                indexAxis: "y",

                responsive: true,

                maintainAspectRatio: false,

                scales: {

                    x: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    }

                },

                plugins: {

                    legend: {
                        display: false
                    }

                }

            }

        });

    }

    // =====================================
    // GRÁFICO DE RENDIMIENTO POR EMPLEADO
    // =====================================

    const elementoEmpleados = document.getElementById(
        "graficoEmpleados"
    );

    if (elementoEmpleados) {

        new Chart(elementoEmpleados, {

            type: "bar",

            data: {

                labels: etiquetasEmpleados,

                datasets: [

                    {

                        label: "Completadas",

                        data: datosCompletadas,

                        backgroundColor: "#16a34a"

                    },

                    {

                        label: "Pendientes",

                        data: datosPendientes,

                        backgroundColor: "#f59e0b"

                    },

                    {

                        label: "En proceso",

                        data: datosEnProceso,

                        backgroundColor: "#6366f1"

                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                scales: {

                    x: {

                        stacked: true

                    },

                    y: {

                        stacked: true,

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    }

                },

                plugins: {

                    legend: {
                        position: "bottom"
                    }

                }

            }

        });

    }

});

</script>

</body>
</html>
