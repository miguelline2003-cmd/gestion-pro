
<?php
session_start();
require_once "config/conexion.php";

// Verificar que sea un empleado autenticado
if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "empleado") {
    header("Location: login.php");
    exit();
}

$id_usuario = $_SESSION["id"];

// Obtener el ID del empleado
$stmt = $conexion->prepare(
    "SELECT id_empleado
     FROM Empleados
     WHERE id_usuario = ?"
);
$stmt->execute([$id_usuario]);
$empleado = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$empleado) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$id_empleado = (int)$empleado["id_empleado"];

// Obtener ID de la solicitud
$id_solicitud = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id_solicitud || $id_solicitud < 1) {
    header("Location: empleado.php");
    exit();
}

$estados = [
    "pendiente",
    "en_proceso",
    "completada",
    "cancelada"
];

$error = "";
$mensaje = $_SESSION["mensaje_gestion"] ?? "";
unset($_SESSION["mensaje_gestion"]);

$comentario = "";
$estadoSeleccionado = "";

// Procesar actualización
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $estadoSeleccionado = $_POST["estado"] ?? "";
    $comentario = trim($_POST["comentario"] ?? "");

    if (!in_array($estadoSeleccionado, $estados, true)) {

        $error = "Selecciona un estado válido.";

    } elseif ($comentario === "") {

        $error = "Debes escribir un comentario sobre el trabajo realizado.";

    } else {

        try {

            $conexion->beginTransaction();

            // Bloquear y comprobar la solicitud, su empleado y su estado
            $stmt = $conexion->prepare(
                "SELECT id_empleado, estado
                 FROM Solicitudes
                 WHERE id_solicitud = ?
                 FOR UPDATE"
            );

            $stmt->execute([$id_solicitud]);
            $solicitudComprobar = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$solicitudComprobar) {

                $conexion->rollBack();
                $error = "La solicitud no existe.";

            } elseif (
                (int)$solicitudComprobar["id_empleado"] !== $id_empleado
            ) {

                $conexion->rollBack();
                $error = "No tienes permiso para modificar esta solicitud.";

            } elseif (
                in_array(
                    $solicitudComprobar["estado"],
                    ["completada", "cancelada"],
                    true
                )
            ) {

                $conexion->rollBack();
                $error = "Esta solicitud ya está cerrada y no permite más modificaciones.";

            } else {

                // Actualizar estado
                $stmt = $conexion->prepare(
                    "UPDATE Solicitudes
                     SET estado = ?
                     WHERE id_solicitud = ?
                     AND id_empleado = ?"
                );

                $stmt->execute([
                    $estadoSeleccionado,
                    $id_solicitud,
                    $id_empleado
                ]);

                // Registrar comentario y cambio en el historial
                $textoHistorial =
                    "Estado: " .
                    str_replace("_", " ", $estadoSeleccionado) .
                    ". Comentario: " .
                    $comentario;

                $stmt = $conexion->prepare(
                    "INSERT INTO Historial
                     (id_solicitud, id_empleado, comentario, fecha)
                     VALUES (?, ?, ?, NOW())"
                );

                $stmt->execute([
                    $id_solicitud,
                    $id_empleado,
                    $textoHistorial
                ]);

                $conexion->commit();

                $_SESSION["mensaje_gestion"] =
                    "Solicitud actualizada y comentario registrado correctamente.";

                header("Location: gestionar_solicitud.php?id=" . $id_solicitud);
                exit();
            }

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $error = "No se pudo actualizar la solicitud.";
        }
    }
}

// Consultar datos de la solicitud
$stmt = $conexion->prepare(
    "SELECT
        Solicitudes.id_solicitud,
        Solicitudes.estado,
        Solicitudes.descripcion,
        Solicitudes.fecha_solicitud,
        Cliente.nombre AS cliente,
        Clientes.cedula AS cedula_cliente,
        Servicios.nombre AS servicio,
        Solicitudes.id_empleado
     FROM Solicitudes
     INNER JOIN Clientes
        ON Solicitudes.id_cliente = Clientes.id_cliente
     INNER JOIN Usuarios AS Cliente
        ON Clientes.id_usuario = Cliente.id_usuario
     INNER JOIN Servicios
        ON Solicitudes.id_servicio = Servicios.id_servicio
     WHERE Solicitudes.id_solicitud = ?"
);

$stmt->execute([$id_solicitud]);
$solicitud = $stmt->fetch(PDO::FETCH_ASSOC);

// Comprobar nuevamente los permisos
if (
    !$solicitud ||
    (int)$solicitud["id_empleado"] !== $id_empleado
) {
    header("Location: empleado.php");
    exit();
}

// Determinar si la solicitud está cerrada
$bloqueada = in_array(
    $solicitud["estado"],
    ["completada", "cancelada"],
    true
);

// Si no hubo error de validación, usar el estado actual
if ($_SERVER["REQUEST_METHOD"] !== "POST" || $estadoSeleccionado === "") {
    $estadoSeleccionado = $solicitud["estado"];
}

?>

<!DOCTYPE html>
<html lang="es">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestionar solicitud</title>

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
            padding: 30px;
        }

        .contenedor {
            max-width: 850px;
            margin: auto;
        }

        .tarjeta {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 20px;
        }

        h1 {
            margin-bottom: 10px;
        }

        .dato {
            margin-top: 15px;
            line-height: 1.6;
        }

        label {
            display: block;
            font-weight: bold;
            margin: 20px 0 8px;
        }

        select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
        }

        textarea {
            resize: vertical;
        }

        .boton {
            display: inline-block;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
            margin-top: 20px;
        }

        .volver {
            background: #64748b;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }

        .exito {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }

        .bloqueada {
            background: #f1f5f9;
            color: #334155;
            padding: 18px;
            border-radius: 6px;
            margin-top: 25px;
            line-height: 1.6;
        }

    </style>

</head>

<body>

<div class="contenedor">

    <div class="tarjeta">

        <h1>Gestionar solicitud #<?= (int)$solicitud["id_solicitud"] ?></h1>

        <p>Actualiza el estado y registra los avances del servicio.</p>

        <?php if ($mensaje !== ""): ?>

            <div class="exito">
                <?= htmlspecialchars($mensaje) ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <div class="dato">
            <strong>Cliente:</strong>
            <?= htmlspecialchars($solicitud["cliente"]) ?>
        </div>

        <div class="dato">
            <strong>Cédula:</strong>
            <?= htmlspecialchars($solicitud["cedula_cliente"]) ?>
        </div>

        <div class="dato">
            <strong>Servicio:</strong>
            <?= htmlspecialchars($solicitud["servicio"]) ?>
        </div>

        <div class="dato">
            <strong>Descripción:</strong>
            <?= htmlspecialchars($solicitud["descripcion"]) ?>
        </div>

        <div class="dato">
            <strong>Estado actual:</strong>
            <?= htmlspecialchars(ucwords(str_replace("_", " ", $solicitud["estado"]))) ?>
        </div>

        <?php if ($bloqueada): ?>

            <div class="bloqueada">

                <strong>Solicitud cerrada.</strong>

                <p>
                    Esta solicitud está
                    <?= htmlspecialchars($solicitud["estado"] === "completada" ? "completada" : "cancelada") ?>.
                    Ya no se permiten modificaciones ni nuevos comentarios.
                </p>

                <a href="empleado.php" class="boton volver">
                    Volver al panel
                </a>

            </div>

        <?php else: ?>

            <form method="POST">

                <label for="estado">Actualizar estado</label>

                <select name="estado" id="estado" required>

                    <option value="pendiente"
                        <?= $estadoSeleccionado === "pendiente" ? "selected" : "" ?>>
                        Pendiente
                    </option>

                    <option value="en_proceso"
                        <?= $estadoSeleccionado === "en_proceso" ? "selected" : "" ?>>
                        En proceso
                    </option>

                    <option value="completada"
                        <?= $estadoSeleccionado === "completada" ? "selected" : "" ?>>
                        Completada
                    </option>

                    <option value="cancelada"
                        <?= $estadoSeleccionado === "cancelada" ? "selected" : "" ?>>
                        Cancelada
                    </option>

                </select>

                <label for="comentario">Comentario o avance del servicio</label>

                <textarea
                    name="comentario"
                    id="comentario"
                    rows="5"
                    placeholder="Describe el trabajo realizado o el avance del servicio..."
                    required><?= htmlspecialchars($comentario) ?></textarea>

                <button type="submit" class="boton">
                    Guardar cambios
                </button>

                <a href="empleado.php" class="boton volver">
                    Volver al panel
                </a>

            </form>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
