
<?php
session_start();
require_once "config/conexion.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";

    $sql = $conexion->prepare(
        "SELECT * FROM Usuarios
         WHERE correo = ? AND estado = 'activo'"
    );

    $sql->execute([$correo]);
    $usuario = $sql->fetch();

    if ($usuario && password_verify($clave, $usuario["password"])) {
        session_regenerate_id(true);

        $_SESSION["id"] = $usuario["id_usuario"];
        $_SESSION["nombre"] = $usuario["nombre"];
        $_SESSION["rol"] = $usuario["rol"];

        if ($usuario["rol"] == "administrador") {
            header("Location: admin.php");
        } elseif ($usuario["rol"] == "empleado") {
            header("Location: empleado.php");
        } else {
            header("Location: cliente.php");
        }

        exit();
    } else {
        $error = "Correo o contraseña incorrectos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | GestiónPro</title>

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
                <h1>Iniciar sesión</h1>
                <p>Bienvenido. Ingresa tus datos para continuar.</p>
            </div>

            <?php if ($error != ""): ?>
                <div class="error-message" role="alert">
                    <span>!</span>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">

                <div class="form-group">
                    <label for="correo">Correo electrónico</label>

                    <input
                        type="email"
                        id="correo"
                        name="correo"
                        placeholder="Ingresa tu correo electrónico"
                        value="<?= htmlspecialchars($_POST["correo"] ?? "") ?>"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="clave">Contraseña</label>

                    <input
                        type="password"
                        id="clave"
                        name="clave"
                        placeholder="Ingresa tu contraseña"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="recuperar-password">
                    <a href="recuperar_password.php">¿Olvidaste tu contraseña?</a>
                </div>

                <button type="submit" class="login-button">
                    Entrar a mi cuenta
                    <span>→</span>
                </button>

            </form>

            <div class="login-footer">
                <span class="footer-line"></span>
                <p>Acceso seguro a GestiónPro</p>
                <span class="footer-line"></span>
            </div>

        </section>

        <footer class="page-footer">
            © <?= date("Y") ?> GestiónPro · Sistema de gestión de servicios
        </footer>

    </main>

</body>
</html>
