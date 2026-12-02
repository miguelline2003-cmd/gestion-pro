
<?php
session_start();
require_once "config/conexion.php";

if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: login.php");
    exit();
}

$error = "";
$exito = "";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: clientes.php");
    exit();
}

// BUSCAR CLIENTE
$sql = $conexion->prepare(
    "SELECT
        Clientes.id_cliente,
        Clientes.id_usuario,
        Clientes.cedula,
        Usuarios.nombre,
        Usuarios.correo,
        Clientes.telefono,
        Clientes.direccion
     FROM Clientes
     INNER JOIN Usuarios
     ON Clientes.id_usuario = Usuarios.id_usuario
     WHERE Clientes.id_cliente = ?"
);

$sql->execute([$id]);
$cliente = $sql->fetch();

if (!$cliente) {
    die("El cliente no existe.");
}

// ACTUALIZAR CLIENTE
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $cedula = trim($_POST["cedula"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");

    // NORMALIZAR TELÉFONO
    $telefono = preg_replace('/\D/', '', $telefono);

    if (
        $nombre === "" ||
        $correo === "" ||
        $cedula === "" ||
        $telefono === "" ||
        $direccion === ""
    ) {

        $error = "Todos los campos son obligatorios.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $error = "El correo electrónico no es válido.";

    } elseif (!preg_match('/^\d{3}-\d{7}-\d$/', $cedula)) {

        $error = "La cédula debe tener el formato 000-0000000-0.";

    } elseif (!preg_match('/^\d{10}$/', $telefono)) {

        $error = "El teléfono debe contener exactamente 10 dígitos.";

    } else {

        // FORMATEAR TELÉFONO
        $telefono = substr($telefono, 0, 3) . "-" .
                    substr($telefono, 3, 3) . "-" .
                    substr($telefono, 6, 4);

        try {

            // COMPROBAR DUPLICADOS EN TODO EL SISTEMA
            $consulta = $conexion->prepare(
                "SELECT cedula, telefono
                 FROM Identificaciones
                 WHERE (cedula = ? OR telefono = ?)
                 AND NOT (tipo = 'cliente' AND id_persona = ?)"
            );

            $consulta->execute([
                $cedula,
                $telefono,
                $id
            ]);

            $duplicado = $consulta->fetch();

            if ($duplicado) {

                if ($duplicado["cedula"] === $cedula) {
                    $error = "Esta cédula ya pertenece a otra persona.";
                } else {
                    $error = "Este teléfono ya pertenece a otra persona.";
                }

            } else {

                $conexion->beginTransaction();

                // ACTUALIZAR USUARIO
                $actualizar_usuario = $conexion->prepare(
                    "UPDATE Usuarios
                     SET nombre = ?, correo = ?
                     WHERE id_usuario = ?"
                );

                $actualizar_usuario->execute([
                    $nombre,
                    $correo,
                    $cliente["id_usuario"]
                ]);

                // ACTUALIZAR CLIENTE
                $actualizar_cliente = $conexion->prepare(
                    "UPDATE Clientes
                     SET cedula = ?, telefono = ?, direccion = ?
                     WHERE id_cliente = ?"
                );

                $actualizar_cliente->execute([
                    $cedula,
                    $telefono,
                    $direccion,
                    $id
                ]);

                // ACTUALIZAR IDENTIFICACIÓN CENTRAL
                $actualizar_identificacion = $conexion->prepare(
                    "UPDATE Identificaciones
                     SET cedula = ?, telefono = ?
                     WHERE tipo = 'cliente' AND id_persona = ?"
                );

                $actualizar_identificacion->execute([
                    $cedula,
                    $telefono,
                    $id
                ]);

                if ($actualizar_identificacion->rowCount() === 0) {

                    $verificar = $conexion->prepare(
                        "SELECT id_identificacion
                         FROM Identificaciones
                         WHERE tipo = 'cliente' AND id_persona = ?"
                    );

                    $verificar->execute([$id]);

                    if (!$verificar->fetch()) {
                        throw new Exception(
                            "No se encontró la identificación central del cliente."
                        );
                    }
                }

                $conexion->commit();

                $exito = "Cliente actualizado correctamente.";

                // RECARGAR DATOS
                $sql->execute([$id]);
                $cliente = $sql->fetch();
            }

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            if ($e->getCode() === "23000") {

                $error = "La cédula, el teléfono o el correo ya están registrados.";

            } else {

                $error = "No se pudo actualizar el cliente. Verifica los datos.";
            }

        } catch (Exception $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar cliente</title>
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

        <header class="encabezado">
            <div>
                <h1>Editar cliente</h1>
                <p>Actualiza la información del cliente registrado.</p>
            </div>

            <div class="usuario">
                Administrador: <?= htmlspecialchars($_SESSION["nombre"]) ?>
            </div>
        </header>

        <section class="seccion">

            <h2>Modificar información</h2>
            <p>Completa los campos y guarda los cambios realizados.</p>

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

            <form method="POST" id="formularioEditarCliente" style="margin-top:25px;">

                <p style="margin-bottom:8px;">
                    <label>Nombre completo</label>
                </p>

                <input type="text" name="nombre"
                    value="<?= htmlspecialchars($cliente["nombre"]) ?>"
                    required maxlength="100"
                    style="width:100%; max-width:600px; padding:12px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:18px;">

                <p style="margin-bottom:8px;">
                    <label>Correo electrónico</label>
                </p>

                <input type="email" name="correo"
                    value="<?= htmlspecialchars($cliente["correo"]) ?>"
                    required maxlength="150"
                    style="width:100%; max-width:600px; padding:12px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:18px;">

                <p style="margin-bottom:8px;">
                    <label>Cédula dominicana</label>
                </p>

                <input type="text" name="cedula"
                    id="cedula"
                    value="<?= htmlspecialchars($cliente["cedula"]) ?>"
                    placeholder="000-0000000-0"
                    maxlength="13"
                    pattern="[0-9]{3}-[0-9]{7}-[0-9]"
                    title="Formato requerido: 000-0000000-0"
                    inputmode="numeric"
                    oninput="formatearCedula(this)"
                    required
                    style="width:100%; max-width:600px; padding:12px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:18px;">

                <p style="margin-bottom:8px;">
                    <label>Teléfono</label>
                </p>

                <input type="text" name="telefono"
                    id="telefono"
                    value="<?= htmlspecialchars($cliente["telefono"]) ?>"
                    required maxlength="12"
                    placeholder="809-000-0000"
                    inputmode="numeric"
                    oninput="formatearTelefono(this)"
                    style="width:100%; max-width:600px; padding:12px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:18px;">

                <p style="margin-bottom:8px;">
                    <label>Dirección</label>
                </p>

                <input type="text" name="direccion"
                    value="<?= htmlspecialchars($cliente["direccion"]) ?>"
                    required maxlength="255"
                    style="width:100%; max-width:600px; padding:12px; border:1px solid #dce2eb; border-radius:8px; margin-bottom:22px;">

                <div>

                    <button type="submit" class="boton-accion boton-editar">
                        Guardar cambios
                    </button>

                    <a href="clientes.php" class="boton-accion boton-desactivar">
                        Volver
                    </a>

                </div>

            </form>

        </section>

    </main>

</div>

<script src="assets/js/mi_java.js"></script>

</body>
</html>
