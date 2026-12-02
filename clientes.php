
<?php
session_start();
require_once "config/conexion.php";

if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

$error = "";
$exito = "";

// =====================================
// REGISTRAR CLIENTE
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";
    $cedula = trim($_POST["cedula"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");

    $telefono = preg_replace('/\D/', '', $telefono);

    if (
        $nombre === "" ||
        $correo === "" ||
        $clave === "" ||
        $cedula === "" ||
        $telefono === "" ||
        $direccion === ""
    ) {
        $error = "Todos los campos son obligatorios.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no es válido.";

    } elseif (strlen($clave) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";

    } elseif (!preg_match('/^\d{3}-\d{7}-\d$/', $cedula)) {
        $error = "La cédula debe tener el formato dominicano 000-0000000-0.";

    } elseif (!preg_match('/^\d{10}$/', $telefono)) {
        $error = "El teléfono debe contener exactamente 10 dígitos.";

    } else {

        $telefono = substr($telefono, 0, 3) . "-" .
                    substr($telefono, 3, 3) . "-" .
                    substr($telefono, 6, 4);

        try {

            // COMPROBAR DUPLICADOS
            $consulta = $conexion->prepare(
                "SELECT cedula, telefono
                 FROM Identificaciones
                 WHERE cedula = ? OR telefono = ?"
            );

            $consulta->execute([$cedula, $telefono]);
            $duplicado = $consulta->fetch(PDO::FETCH_ASSOC);

            if ($duplicado) {

                if ($duplicado["cedula"] === $cedula) {
                    $error = "Esta cédula ya está registrada.";
                } elseif ($duplicado["telefono"] === $telefono) {
                    $error = "Este teléfono ya está registrado.";
                }

            } else {

                $conexion->beginTransaction();

                // REGISTRAR USUARIO
                $sql = $conexion->prepare(
                    "INSERT INTO Usuarios
                    (nombre, correo, password, rol)
                    VALUES (?, ?, ?, 'cliente')"
                );

                $sql->execute([
                    $nombre,
                    $correo,
                    password_hash($clave, PASSWORD_DEFAULT)
                ]);

                $id_usuario = $conexion->lastInsertId();

                // REGISTRAR CLIENTE
                $sql = $conexion->prepare(
                    "INSERT INTO Clientes
                    (id_usuario, cedula, telefono, direccion)
                    VALUES (?, ?, ?, ?)"
                );

                $sql->execute([
                    $id_usuario,
                    $cedula,
                    $telefono,
                    $direccion
                ]);

                $id_cliente = $conexion->lastInsertId();

                // REGISTRAR IDENTIFICACIÓN CENTRAL
                $sql = $conexion->prepare(
                    "INSERT INTO Identificaciones
                    (cedula, telefono, tipo, id_persona)
                    VALUES (?, ?, 'cliente', ?)"
                );

                $sql->execute([
                    $cedula,
                    $telefono,
                    $id_cliente
                ]);

                $conexion->commit();

                $exito = "Cliente registrado correctamente.";
            }

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            if ($e->getCode() === "23000") {
                $error = "La cédula, el teléfono o el correo ya están registrados.";
            } else {
                $error = "No se pudo registrar el cliente. Verifica los datos e inténtalo nuevamente.";
            }
        }
    }
}

// =====================================
// CONSULTAR TODOS LOS CLIENTES
// =====================================

$sql = $conexion->query(
    "SELECT
        Clientes.id_cliente,
        Usuarios.nombre,
        Usuarios.correo,
        Clientes.cedula,
        Clientes.telefono,
        Clientes.direccion,
        Usuarios.estado
     FROM Clientes
     INNER JOIN Usuarios
        ON Clientes.id_usuario = Usuarios.id_usuario
     ORDER BY Clientes.id_cliente DESC"
);

$clientes = $sql->fetchAll(PDO::FETCH_ASSOC);
$totalClientes = count($clientes);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de clientes</title>

    <link rel="stylesheet" href="assets/css/estilos.css">

    <style>

        .busqueda-clientes {
            display: flex;
            align-items: center;
            margin-top: 22px;
            margin-bottom: 20px;
        }

        .busqueda-clientes input {
            width: 100%;
            max-width: 520px;
            padding: 13px 15px;
            border: 1px solid #dce2eb;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
            background: #fff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .busqueda-clientes input:focus {
            border-color: #2874a6;
            box-shadow: 0 0 0 3px rgba(40, 116, 166, 0.10);
        }

        .contador-clientes {
            color: #64748b;
            font-size: 14px;
            margin-top: 10px;
        }

        .tabla-clientes th {
            padding: 13px;
            background: #edf2f8;
            color: #26364b;
            white-space: nowrap;
        }

        .tabla-clientes td {
            padding: 13px;
            border-bottom: 1px solid #eee;
        }

        .tabla-clientes tr:hover td {
            background: #f8fafc;
        }

        .sin-resultados {
            padding: 30px !important;
            text-align: center;
            color: #64748b;
        }

    </style>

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
        <a href="clientes.php" class="activo">♧ Clientes</a>
        <a href="empleados.php">♧ Empleados</a>
        <a href="servicios.php">▣ Servicios</a>
        <a href="solicitudes.php">▤ Solicitudes</a>
        <a href="historial.php">◷ Historial</a>

        <h4>Sistema</h4>
        <a href="reportes.php">▥ Reportes</a>
        <a href="salir.php">⇥ Cerrar sesión</a>

    </aside>

    <main class="contenido">

        <!-- ENCABEZADO -->

        <header class="encabezado">

            <div>
                <h1>Gestión de clientes</h1>
                <p>Registra y consulta los clientes de la empresa.</p>
            </div>

            <div class="usuario">
                Administrador:
                <?= htmlspecialchars($_SESSION["nombre"]) ?>
            </div>

        </header>

        <!-- REGISTRAR CLIENTE -->

        <section class="seccion">

            <h2>Registrar nuevo cliente</h2>

            <p style="margin-bottom:25px;">
                Completa los datos para incorporar un nuevo cliente.
            </p>

            <?php if ($error !== ""): ?>

                <p style="color:#c33d3d; margin:15px 0;">
                    <?= htmlspecialchars($error) ?>
                </p>

            <?php endif; ?>

            <?php if ($exito !== ""): ?>

                <p style="color:#21845a; margin:15px 0;">
                    <?= htmlspecialchars($exito) ?>
                </p>

            <?php endif; ?>

            <form method="POST" id="formularioCliente">

                <p>Nombre completo</p>

                <input
                    type="text"
                    name="nombre"
                    required
                    maxlength="100"
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:20px;"
                >

                <p>Correo electrónico</p>

                <input
                    type="email"
                    name="correo"
                    required
                    maxlength="150"
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:20px;"
                >

                <p>Contraseña</p>

                <input
                    type="password"
                    name="clave"
                    required
                    minlength="8"
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:20px;"
                >

                <p>Cédula dominicana</p>

                <input
                    type="text"
                    name="cedula"
                    id="cedula"
                    placeholder="000-0000000-0"
                    maxlength="13"
                    pattern="[0-9]{3}-[0-9]{7}-[0-9]"
                    title="Formato requerido: 000-0000000-0"
                    required
                    inputmode="numeric"
                    oninput="formatearCedula(this)"
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:20px;"
                >

                <p>Teléfono</p>

                <input
                    type="text"
                    name="telefono"
                    id="telefono"
                    required
                    maxlength="12"
                    placeholder="809-000-0000"
                    inputmode="numeric"
                    oninput="formatearTelefono(this)"
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:20px;"
                >

                <p>Dirección</p>

                <input
                    type="text"
                    name="direccion"
                    required
                    maxlength="255"
                    style="max-width:500px; padding:13px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:20px;"
                >

                <button type="submit" class="boton-accion boton-editar">
                    Registrar cliente
                </button>

            </form>

        </section>

        <br>

        <!-- LISTA DE CLIENTES -->

        <section class="seccion">

            <h2>Clientes registrados</h2>

            <p class="contador-clientes" id="contadorClientes">

                Total de clientes:
                <strong><?= $totalClientes ?></strong>

            </p>

            <!-- BÚSQUEDA AUTOMÁTICA -->

            <div class="busqueda-clientes">

                <input
                    type="search"
                    id="buscarCliente"
                    placeholder="Buscar por nombre, cédula, correo, teléfono o dirección..."
                    autocomplete="off"
                    aria-label="Buscar clientes"
                >

            </div>

            <!-- TABLA -->

            <div style="overflow-x:auto; margin-top:20px;">

                <table
                    class="tabla-clientes"
                    id="tablaClientes"
                    style="width:100%; border-collapse:collapse; text-align:left;"
                >

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Cédula</th>
                            <th>Correo</th>
                            <th>Teléfono</th>
                            <th>Dirección</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($totalClientes > 0): ?>

                            <?php foreach ($clientes as $c): ?>

                                <tr class="fila-cliente">

                                    <td>
                                        <?= htmlspecialchars((string)$c["id_cliente"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($c["nombre"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($c["cedula"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($c["correo"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($c["telefono"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($c["direccion"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($c["estado"]) ?>
                                    </td>

                                    <td>

                                        <a
                                            href="editar_cliente.php?id=<?= (int)$c["id_cliente"] ?>"
                                            class="boton-accion boton-editar"
                                        >
                                            ✎ Editar
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr id="filaSinClientes">

                                <td colspan="8" class="sin-resultados">
                                    Todavía no hay clientes registrados.
                                </td>

                            </tr>

                        <?php endif; ?>

                        <tr id="filaSinResultados" style="display:none;">

                            <td colspan="8" class="sin-resultados">
                                No se encontraron clientes que coincidan con tu búsqueda.
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script src="assets/js/mi_java.js?v=5"></script>

</body>
</html>
