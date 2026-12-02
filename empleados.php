
<?php
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    header("Location: login.php");
    exit();
}

require_once "config/conexion.php";

$mensaje = "";

$datos = [
    "id_usuario" => "",
    "cargo" => "",
    "cedula" => "",
    "telefono" => ""
];

// REGISTRAR FICHA DE EMPLEADO
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $datos = [
        "id_usuario" => trim($_POST["id_usuario"] ?? ""),
        "cargo" => trim($_POST["cargo"] ?? ""),
        "cedula" => trim($_POST["cedula"] ?? ""),
        "telefono" => trim($_POST["telefono"] ?? "")
    ];

    $id_usuario = filter_var($datos["id_usuario"], FILTER_VALIDATE_INT);
    $cargo = $datos["cargo"];
    $cedula = $datos["cedula"];
    $telefono = preg_replace('/\D/', '', $datos["telefono"]);

    if (strlen($telefono) === 10) {
        $telefono = substr($telefono, 0, 3) . "-" .
                    substr($telefono, 3, 3) . "-" .
                    substr($telefono, 6, 4);
    }

    $datos["telefono"] = $telefono;

    if (!$id_usuario || $cargo === "" || $cedula === "" || $telefono === "") {
        $mensaje = "Completa todos los campos.";

    } elseif (!preg_match('/^\d{3}-\d{7}-\d$/', $cedula)) {
        $mensaje = "La cédula debe tener el formato 000-0000000-0.";

    } elseif (!preg_match('/^\d{3}-\d{3}-\d{4}$/', $telefono)) {
        $mensaje = "El teléfono debe contener exactamente 10 dígitos.";

    } elseif (!preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $cargo)) {
        $mensaje = "El cargo debe contener letras.";

    } else {

        try {
            $conexion->beginTransaction();

            $sql = "SELECT U.id_usuario
                    FROM Usuarios U
                    LEFT JOIN Empleados E ON U.id_usuario = E.id_usuario
                    WHERE U.id_usuario = ?
                      AND U.rol = 'empleado'
                      AND U.estado = 'activo'
                      AND E.id_empleado IS NULL
                    LIMIT 1";

            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_usuario]);

            if (!$stmt->fetch()) {
                $mensaje = "La cuenta seleccionada no está disponible o ya tiene una ficha de empleado.";
                $conexion->rollBack();

            } else {

                $sql = "SELECT cedula, telefono
                        FROM Identificaciones
                        WHERE cedula = ? OR telefono = ?
                        LIMIT 1";

                $stmt = $conexion->prepare($sql);
                $stmt->execute([$cedula, $telefono]);

                $duplicado = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($duplicado) {

                    if ($duplicado["cedula"] === $cedula) {
                        $mensaje = "Esta cédula ya está registrada.";
                    } else {
                        $mensaje = "Este teléfono ya está registrado.";
                    }

                    $conexion->rollBack();

                } else {

                    $sql = "INSERT INTO Empleados
                            (id_usuario, cedula, cargo, telefono)
                            VALUES (?, ?, ?, ?)";

                    $stmt = $conexion->prepare($sql);
                    $stmt->execute([$id_usuario, $cedula, $cargo, $telefono]);

                    $id_empleado = $conexion->lastInsertId();

                    $sql = "INSERT INTO Identificaciones
                            (cedula, telefono, tipo, id_persona)
                            VALUES (?, ?, 'empleado', ?)";

                    $stmt = $conexion->prepare($sql);
                    $stmt->execute([$cedula, $telefono, $id_empleado]);

                    $conexion->commit();

                    $mensaje = "Ficha de empleado registrada correctamente.";

                    $datos = [
                        "id_usuario" => "",
                        "cargo" => "",
                        "cedula" => "",
                        "telefono" => ""
                    ];
                }
            }

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            if ($e->getCode() == "23000") {
                $mensaje = "La cuenta, cédula o teléfono ya están registrados.";
            } else {
                $mensaje = "Error al registrar la ficha del empleado.";
            }
        }
    }
}

// CUENTAS DISPONIBLES
$sql = "SELECT U.id_usuario, U.nombre, U.correo
        FROM Usuarios U
        LEFT JOIN Empleados E ON U.id_usuario = E.id_usuario
        WHERE U.rol = 'empleado'
          AND U.estado = 'activo'
          AND E.id_empleado IS NULL
        ORDER BY U.nombre ASC";

$stmt = $conexion->query($sql);
$cuentas_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// EMPLEADOS REGISTRADOS
$sql = "SELECT
            Empleados.id_empleado,
            Usuarios.nombre,
            Usuarios.correo,
            Empleados.cedula,
            Empleados.cargo,
            Empleados.telefono,
            Usuarios.estado
        FROM Empleados
        INNER JOIN Usuarios
            ON Empleados.id_usuario = Usuarios.id_usuario
        ORDER BY Empleados.id_empleado DESC";

$stmt = $conexion->query($sql);
$empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de empleados</title>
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
        <a href="empleados.php" class="activo">♧ Empleados</a>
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
                <h1>Gestión de empleados</h1>
                <p>Completa los datos de las cuentas de empleados registradas.</p>
            </div>

            <div class="usuario">Administrador</div>

        </header>

        <section class="seccion">

            <h2>Completar ficha de empleado</h2>

            <?php if ($mensaje !== ""): ?>
                <p style="margin:15px 0;">
                    <?= htmlspecialchars($mensaje) ?>
                </p>
            <?php endif; ?>

            <?php if (count($cuentas_disponibles) > 0): ?>

                <form method="POST" id="formularioEmpleado">

                    <p>Seleccionar cuenta de empleado</p>

                    <select name="id_usuario" required>
                        <option value="">Selecciona un empleado</option>

                        <?php foreach ($cuentas_disponibles as $cuenta): ?>
                            <option
                                value="<?= htmlspecialchars((string)$cuenta['id_usuario']) ?>"
                                <?= $datos['id_usuario'] == $cuenta['id_usuario'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($cuenta['nombre']) ?>
                                - <?= htmlspecialchars($cuenta['correo']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <p>Cédula</p>

                    <input
                        type="text"
                        name="cedula"
                        id="cedula"
                        placeholder="000-0000000-0"
                        maxlength="13"
                        pattern="[0-9]{3}-[0-9]{7}-[0-9]"
                        value="<?= htmlspecialchars($datos['cedula']) ?>"
                        oninput="formatearCedula(this)"
                        inputmode="numeric"
                        required
                    >

                    <p>Cargo</p>

                    <input
                        type="text"
                        name="cargo"
                        id="cargo"
                        required
                        maxlength="100"
                        value="<?= htmlspecialchars($datos['cargo']) ?>"
                    >

                    <p>Teléfono</p>

                    <input
                        type="text"
                        name="telefono"
                        id="telefono"
                        placeholder="809-000-0000"
                        maxlength="12"
                        pattern="[0-9]{3}-[0-9]{3}-[0-9]{4}"
                        value="<?= htmlspecialchars($datos['telefono']) ?>"
                        oninput="formatearTelefono(this)"
                        inputmode="numeric"
                        required
                    >

                    <br><br>

                    <button type="submit" class="boton">
                        Registrar ficha de empleado
                    </button>

                </form>

            <?php else: ?>

                <p style="margin:15px 0;">
                    No hay cuentas de empleado pendientes de completar.
                </p>

            <?php endif; ?>

        </section>

        <br>

        <section class="seccion">

            <h2>Lista de empleados</h2>

            <p id="contadorEmpleados">
                Total de empleados: <?= count($empleados) ?>
            </p>

            <!-- BUSCADOR AUTOMÁTICO -->
            <input
                type="search"
                id="buscarEmpleado"
                placeholder="Buscar por nombre, cédula, correo, cargo, teléfono o estado..."
                autocomplete="off"
                aria-label="Buscar empleados"
                style="width:100%; max-width:500px; padding:12px; margin-top:15px;"
            >

            <div style="overflow-x:auto; margin-top:20px;">

                <table id="tablaEmpleados" style="width:100%; border-collapse:collapse; text-align:left;">

                    <thead>
                        <tr style="background:#edf2f8;">
                            <th style="padding:12px;">ID</th>
                            <th style="padding:12px;">Nombre</th>
                            <th style="padding:12px;">Cédula</th>
                            <th style="padding:12px;">Correo</th>
                            <th style="padding:12px;">Cargo</th>
                            <th style="padding:12px;">Teléfono</th>
                            <th style="padding:12px;">Estado</th>
                            <th style="padding:12px;">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($empleados as $e): ?>

                            <tr class="fila-empleado">

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars((string)$e['id_empleado']) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($e['nombre']) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($e['cedula'] ?? '') ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($e['correo']) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($e['cargo']) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($e['telefono']) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($e['estado'] ?? '') ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">

                                    <a
                                        href="editar_empleado.php?id=<?= (int)$e['id_empleado'] ?>"
                                        class="boton-accion boton-editar"
                                    >
                                        ✎ Editar
                                    </a>

                                    <form
                                        method="POST"
                                        action="estado_empleado.php"
                                        style="display:inline;"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$e['id_empleado'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="boton-accion <?= $e['estado'] === 'activo' ? 'boton-desactivar' : 'boton-activar' ?>"
                                        >
                                            <?= $e['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?>
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (count($empleados) === 0): ?>
                            <tr>
                                <td colspan="8" style="padding:12px;">
                                    No hay empleados registrados.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <tr id="filaSinEmpleados" style="display:none;">
                            <td colspan="8" style="padding:12px;">
                                No se encontraron empleados.
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script src="assets/js/mi_java.js?v=6"></script>

</body>
</html>
