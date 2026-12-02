
<?php
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'administrador') {
    header("Location: login.php");
    exit();
}

require_once "config/conexion.php";

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT) || (int)$_GET['id'] < 1) {
    header("Location: empleados.php");
    exit();
}

$id = (int) $_GET['id'];
$mensaje = "";

// BUSCAR EMPLEADO
$sql = "SELECT
            Empleados.id_empleado,
            Empleados.id_usuario,
            Empleados.cedula,
            Usuarios.nombre,
            Usuarios.correo,
            Empleados.cargo,
            Empleados.telefono
        FROM Empleados
        INNER JOIN Usuarios
            ON Empleados.id_usuario = Usuarios.id_usuario
        WHERE Empleados.id_empleado = ?";

$stmt = $conexion->prepare($sql);
$stmt->execute([$id]);
$empleado = $stmt->fetch();

if (!$empleado) {
    header("Location: empleados.php");
    exit();
}

// DATOS DEL FORMULARIO
$datos = [
    "nombre" => $empleado["nombre"],
    "correo" => $empleado["correo"],
    "cedula" => $empleado["cedula"] ?? "",
    "cargo" => $empleado["cargo"] ?? "",
    "telefono" => $empleado["telefono"] ?? ""
];

// ACTUALIZAR EMPLEADO
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $datos = [
        "nombre" => trim($_POST["nombre"] ?? ""),
        "correo" => trim($_POST["correo"] ?? ""),
        "cedula" => trim($_POST["cedula"] ?? ""),
        "cargo" => trim($_POST["cargo"] ?? ""),
        "telefono" => trim($_POST["telefono"] ?? "")
    ];

    $nombre = $datos["nombre"];
    $correo = $datos["correo"];
    $cedula = $datos["cedula"];
    $cargo = $datos["cargo"];

    // NORMALIZAR TELÉFONO
    $telefono = preg_replace('/\D/', '', $datos["telefono"]);

    if (strlen($telefono) === 10) {
        $telefono = substr($telefono, 0, 3) . "-" .
                    substr($telefono, 3, 3) . "-" .
                    substr($telefono, 6, 4);
    }

    $datos["telefono"] = $telefono;

    if (
        $nombre === "" ||
        $correo === "" ||
        $cedula === "" ||
        $cargo === "" ||
        $telefono === ""
    ) {

        $mensaje = "Todos los campos son obligatorios.";

    } elseif (!preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $nombre)) {

        $mensaje = "El nombre debe contener letras.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $mensaje = "El correo electrónico no es válido.";

    } elseif (!preg_match('/^\d{3}-\d{7}-\d$/', $cedula)) {

        $mensaje = "La cédula debe tener el formato 000-0000000-0.";

    } elseif (!preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $cargo)) {

        $mensaje = "El cargo debe contener letras.";

    } elseif (!preg_match('/^\d{3}-\d{3}-\d{4}$/', $telefono)) {

        $mensaje = "El teléfono debe contener exactamente 10 dígitos.";

    } else {

        try {

            // COMPROBAR DUPLICADOS EXCLUYENDO AL EMPLEADO ACTUAL
            $sql = "SELECT id_identificacion
                    FROM Identificaciones
                    WHERE (cedula = ? OR telefono = ?)
                    AND NOT (tipo = 'empleado' AND id_persona = ?)
                    LIMIT 1";

            $stmt = $conexion->prepare($sql);
            $stmt->execute([$cedula, $telefono, $id]);

            if ($stmt->fetch()) {

                $mensaje = "La cédula o el teléfono ya están registrados por otra persona.";

            } else {

                $conexion->beginTransaction();

                // ACTUALIZAR USUARIO
                $sql = "UPDATE Usuarios
                        SET nombre = ?, correo = ?
                        WHERE id_usuario = ?";

                $stmt = $conexion->prepare($sql);
                $stmt->execute([
                    $nombre,
                    $correo,
                    $empleado['id_usuario']
                ]);

                // ACTUALIZAR EMPLEADO
                $sql = "UPDATE Empleados
                        SET cedula = ?, cargo = ?, telefono = ?
                        WHERE id_empleado = ?";

                $stmt = $conexion->prepare($sql);
                $stmt->execute([
                    $cedula,
                    $cargo,
                    $telefono,
                    $id
                ]);

                // ACTUALIZAR IDENTIFICACIÓN CENTRAL
                $sql = "UPDATE Identificaciones
                        SET cedula = ?, telefono = ?
                        WHERE tipo = 'empleado' AND id_persona = ?";

                $stmt = $conexion->prepare($sql);
                $stmt->execute([
                    $cedula,
                    $telefono,
                    $id
                ]);

                // COMPROBAR QUE EXISTA LA IDENTIFICACIÓN
                $sql = "SELECT id_identificacion
                        FROM Identificaciones
                        WHERE tipo = 'empleado' AND id_persona = ?";

                $stmt = $conexion->prepare($sql);
                $stmt->execute([$id]);

                if (!$stmt->fetch()) {
                    throw new Exception("No se encontró la identificación central del empleado.");
                }

                $conexion->commit();

                header("Location: empleados.php");
                exit();
            }

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            if ($e->getCode() == "23000") {
                $mensaje = "El correo, la cédula o el teléfono ya están registrados.";
            } else {
                $mensaje = "Error al actualizar el empleado.";
            }

        } catch (Exception $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $mensaje = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar empleado</title>

    <link rel="stylesheet" href="assets/css/estilos.css">
</head>

<body>

<div class="contenedor">

    <!-- MENÚ LATERAL -->
    <aside class="menu-lateral">

        <div class="logo">GESTIÓN PRO</div>

        <nav>
            <a href="admin.php">Panel principal</a>
            <a href="usuarios.php">Usuarios</a>
            <a href="clientes.php">Clientes</a>
            <a href="empleados.php">Empleados</a>
            <a href="servicios.php">Servicios</a>
            <a href="solicitudes.php">Solicitudes</a>
            <a href="historial.php">Historial</a>
            <a href="reportes.php">Reportes</a>
            <a href="salir.php">Cerrar sesión</a>
        </nav>

    </aside>

    <!-- CONTENIDO -->
    <main class="contenido">

        <header class="encabezado">

            <h2>Editar empleado</h2>

            <div class="usuario">
                Administrador
            </div>

        </header>

        <section class="seccion">

            <h2>Modificar información</h2>

            <?php if ($mensaje !== ""): ?>

                <p style="
                    margin: 15px 0;
                    padding: 12px;
                    color: #dc2626;
                    background-color: #fee2e2;
                    border: 1px solid #fecaca;
                    border-radius: 6px;
                    font-weight: bold;
                ">
                    <?= htmlspecialchars($mensaje) ?>
                </p>

            <?php endif; ?>

            <form method="POST" id="formularioEditarEmpleado">

                <p>
                    <label>Nombre completo</label><br>

                    <input
                        type="text"
                        name="nombre"
                        id="nombre"
                        maxlength="100"
                        value="<?= htmlspecialchars($datos['nombre']) ?>"
                        required
                    >
                </p>

                <p>
                    <label>Correo electrónico</label><br>

                    <input
                        type="email"
                        name="correo"
                        id="correo"
                        maxlength="150"
                        value="<?= htmlspecialchars($datos['correo']) ?>"
                        required
                    >
                </p>

                <p>
                    <label>Cédula</label><br>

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
                </p>

                <p>
                    <label>Cargo</label><br>

                    <input
                        type="text"
                        name="cargo"
                        id="cargo"
                        maxlength="100"
                        value="<?= htmlspecialchars($datos['cargo']) ?>"
                        required
                    >
                </p>

                <p>
                    <label>Teléfono</label><br>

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
                </p>

                <button type="submit" class="boton">
                    Guardar cambios
                </button>

                <a href="empleados.php" class="boton">
                    Cancelar
                </a>

            </form>

        </section>

    </main>

</div>

<script src="assets/js/mi_java.js"></script>

</body>
</html>
