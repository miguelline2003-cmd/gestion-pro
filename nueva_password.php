
<?php
session_start();

require_once "config/conexion.php";

// ======================================
// VALIDAR TOKEN
// ======================================

$token = trim($_GET["token"] ?? $_POST["token"] ?? "");

$error = "";
$exito = "";

$tokenValido = false;
$id_usuario = null;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {

    $token_hash = hash("sha256", $token);

    $sql = $conexion->prepare(
        "SELECT id_recuperacion, id_usuario
         FROM Recuperacion_Password
         WHERE token_hash = ?
         AND usado = 0
         AND expira_en > NOW()
         LIMIT 1"
    );

    $sql->execute([$token_hash]);

    $recuperacion = $sql->fetch(PDO::FETCH_ASSOC);

    if ($recuperacion) {
        $tokenValido = true;
        $id_usuario = $recuperacion["id_usuario"];
    }
}

// ======================================
// TOKEN CSRF
// ======================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// ======================================
// PROCESAR NUEVA CONTRASEÑA
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $csrf)) {

        $error = "La solicitud no es válida. Recarga la página.";

    } elseif (!$tokenValido) {

        $error = "El enlace ha caducado, ya fue utilizado o no es válido.";

    } else {

        $clave = $_POST["clave"] ?? "";
        $confirmar = $_POST["confirmar"] ?? "";

        if (strlen($clave) < 8) {

            $error = "La contraseña debe tener al menos 8 caracteres.";

        } elseif ($clave !== $confirmar) {

            $error = "Las contraseñas no coinciden.";

        } else {

            try {

                $conexion->beginTransaction();

                // Volver a comprobar el token dentro de la transacción
                $verificar = $conexion->prepare(
                    "SELECT id_recuperacion, id_usuario
                     FROM Recuperacion_Password
                     WHERE token_hash = ?
                     AND usado = 0
                     AND expira_en > NOW()
                     LIMIT 1
                     FOR UPDATE"
                );

                $verificar->execute([
                    hash("sha256", $token)
                ]);

                $recuperacion = $verificar->fetch(PDO::FETCH_ASSOC);

                if (!$recuperacion) {

                    $conexion->rollBack();

                    $tokenValido = false;

                    $error = "El enlace ha caducado o ya fue utilizado.";

                } else {

                    // Guardar contraseña con hash seguro
                    $passwordHash = password_hash(
                        $clave,
                        PASSWORD_DEFAULT
                    );

                    $actualizar = $conexion->prepare(
                        "UPDATE Usuarios
                         SET password = ?
                         WHERE id_usuario = ?
                         AND estado = 'activo'"
                    );

                    $actualizar->execute([
                        $passwordHash,
                        $recuperacion["id_usuario"]
                    ]);

                    if ($actualizar->rowCount() !== 1) {

                        throw new Exception(
                            "No se pudo actualizar la contraseña."
                        );
                    }

                    // Marcar el token como utilizado
                    $marcar = $conexion->prepare(
                        "UPDATE Recuperacion_Password
                         SET usado = 1
                         WHERE id_recuperacion = ?"
                    );

                    $marcar->execute([
                        $recuperacion["id_recuperacion"]
                    ]);

                    // Invalidar otros tokens del mismo usuario
                    $invalidar = $conexion->prepare(
                        "DELETE FROM Recuperacion_Password
                         WHERE id_usuario = ?
                         AND id_recuperacion != ?"
                    );

                    $invalidar->execute([
                        $recuperacion["id_usuario"],
                        $recuperacion["id_recuperacion"]
                    ]);

                    $conexion->commit();

                    $tokenValido = false;
                    $exito = "Tu contraseña ha sido actualizada correctamente. Ya puedes iniciar sesión.";

                    // Evitar reutilizar el formulario
                    unset($_SESSION["csrf_token"]);
                }

            } catch (Throwable $e) {

                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }

                error_log(
                    "Error al restablecer contraseña: " . $e->getMessage()
                );

                $error = "Ocurrió un error al actualizar la contraseña. Inténtalo nuevamente.";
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

    <title>Nueva contraseña | GestiónPro</title>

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

            <h1>Nueva contraseña</h1>

            <p>
                Establece una contraseña nueva para tu cuenta.
            </p>

        </div>

        <?php if ($error !== ""): ?>

            <div class="error-message" role="alert">
                <span>!</span>
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($exito !== ""): ?>

            <div class="success-message" role="status">
                <?= htmlspecialchars($exito) ?>
            </div>

            <a href="login.php" class="login-button"
               style="display:block;text-align:center;text-decoration:none;">
                Ir al inicio de sesión
            </a>

        <?php elseif ($tokenValido): ?>

            <form method="POST" class="login-form">

                <input
                    type="hidden"
                    name="token"
                    value="<?= htmlspecialchars($token) ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                >

                <div class="form-group">

                    <label for="clave">
                        Nueva contraseña
                    </label>

                    <input
                        type="password"
                        id="clave"
                        name="clave"
                        placeholder="Mínimo 8 caracteres"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirmar">
                        Confirmar contraseña
                    </label>

                    <input
                        type="password"
                        id="confirmar"
                        name="confirmar"
                        placeholder="Repite tu contraseña"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <button type="submit" class="login-button">
                    Cambiar contraseña
                    <span>→</span>
                </button>

            </form>

        <?php elseif ($exito === ""): ?>

            <div class="error-message" role="alert">
                <span>!</span>
                El enlace de recuperación no es válido o ha caducado.
            </div>

            <a href="recuperar_password.php"
               class="login-button"
               style="display:block;text-align:center;text-decoration:none;">
                Solicitar otro enlace
            </a>

        <?php endif; ?>

    </section>

    <footer class="page-footer">
        © <?= date("Y") ?> GestiónPro · Sistema de gestión de servicios
    </footer>

</main>

</body>
</html>
