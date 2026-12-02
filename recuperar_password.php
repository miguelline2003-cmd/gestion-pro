
<?php
session_start();

require_once "config/conexion.php";
require_once "config/correo.php";

// ======================================
// TOKEN CSRF
// ======================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$error = "";

// ======================================
// PROCESAR SOLICITUD
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $csrf)) {
        $error = "La solicitud no es válida. Recarga la página e inténtalo nuevamente.";

    } else {

        $correo = trim($_POST["correo"] ?? "");

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

            $error = "Introduce una dirección de correo válida.";

        } else {

            // Mensaje genérico para no revelar si existe una cuenta.
            $mensaje = "Si el correo está registrado y la cuenta está activa, recibirás instrucciones para recuperar tu contraseña.";

            try {

                // Buscar usuario activo
                $sql = $conexion->prepare(
                    "SELECT id_usuario, nombre, correo
                     FROM Usuarios
                     WHERE correo = ?
                     AND estado = 'activo'
                     LIMIT 1"
                );

                $sql->execute([$correo]);
                $usuario = $sql->fetch(PDO::FETCH_ASSOC);

                if ($usuario) {

                    // Generar token seguro
                    $token = bin2hex(random_bytes(32));

                    // Guardar únicamente el hash
                    $token_hash = hash("sha256", $token);

                    // Expiración de 30 minutos
                    $expira = date("Y-m-d H:i:s", time() + 1800);

                    // Invalidar solicitudes anteriores
                    $conexion->beginTransaction();

                    $eliminar = $conexion->prepare(
                        "DELETE FROM Recuperacion_Password
                         WHERE id_usuario = ?"
                    );

                    $eliminar->execute([
                        $usuario["id_usuario"]
                    ]);

                    // Registrar nueva solicitud
                    $insertar = $conexion->prepare(
                        "INSERT INTO Recuperacion_Password
                         (id_usuario, token_hash, expira_en, usado)
                         VALUES (?, ?, ?, 0)"
                    );

                    $insertar->execute([
                        $usuario["id_usuario"],
                        $token_hash,
                        $expira
                    ]);

                    $conexion->commit();

                    // Enlace de recuperación local
$enlace = "http://127.0.0.1:8012/gestion-servicios/nueva_password.php?token=" . urlencode($token);
                    // Enviar correo
                    $enviado = enviarCorreoRecuperacion(
                        $usuario["correo"],
                        $usuario["nombre"],
                        $enlace
                    );

                    // Si falla el envío, invalidar el token
                    if (!$enviado) {

                        $eliminarToken = $conexion->prepare(
                            "DELETE FROM Recuperacion_Password
                             WHERE token_hash = ?"
                        );

                        $eliminarToken->execute([$token_hash]);

                        error_log("No se pudo enviar el correo de recuperación.");
                    }
                }

            } catch (Throwable $e) {

                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }

                error_log("Error en recuperar_password.php: " . $e->getMessage());

                $error = "No se pudo procesar la solicitud. Inténtalo nuevamente.";
                $mensaje = "";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Recuperar contraseña | GestiónPro</title>

    <link rel="stylesheet" href="assets/css/login.css">
</head>

<body>

<main class="login-container">

    <div class="background-decoration decoration-one"></div>
    <div class="background-decoration decoration-two"></div>
    <div class="background-decoration decoration-three"></div>

    <section class="login-card">

        <div class="logo">
            <span>GP</span>
        </div>

        <div class="brand-name">
            GESTIÓN<span>PRO</span>
        </div>

        <div class="login-heading">
            <h1>Recuperar contraseña</h1>

            <p>
                Introduce tu correo electrónico para recibir
                instrucciones de recuperación.
            </p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="error-message" role="alert">
                <span>!</span>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($mensaje !== ""): ?>
            <div class="success-message" role="status">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="login-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <div class="form-group">

                <label for="correo">
                    Correo electrónico
                </label>

                <input
                    type="email"
                    id="correo"
                    name="correo"
                    placeholder="Ingresa tu correo electrónico"
                    autocomplete="email"
                    required
                >

            </div>

            <button type="submit" class="login-button">
                Enviar instrucciones
                <span>→</span>
            </button>

        </form>

        <div class="login-footer">
            <a href="login.php">Volver al inicio de sesión</a>
        </div>

    </section>

    <footer class="page-footer">
        © <?= date("Y") ?> GestiónPro · Sistema de gestión de servicios
    </footer>

</main>

</body>
</html>
