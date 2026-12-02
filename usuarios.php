
<?php
session_start();
require_once "config/conexion.php";

if (!isset($_SESSION["id"]) || $_SESSION["rol"] != "administrador") {
    header("Location: login.php");
    exit();
}

$error = "";
$exito = "";

// REGISTRAR USUARIO
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";
    $rol = $_POST["rol"] ?? "";

    if ($nombre == "" || $correo == "" || $clave == "" || $rol == "") {
        $error = "Todos los campos son obligatorios.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no es válido.";

    } elseif (strlen($clave) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";

    } elseif (!in_array($rol, ["administrador", "empleado", "cliente"], true)) {
        $error = "El rol seleccionado no es válido.";

    } else {
        try {
            $sql = $conexion->prepare(
                "INSERT INTO Usuarios (nombre, correo, password, rol)
                 VALUES (?, ?, ?, ?)"
            );

            $sql->execute([
                $nombre,
                $correo,
                password_hash($clave, PASSWORD_DEFAULT),
                $rol
            ]);

            $exito = "Usuario registrado correctamente.";

        } catch (PDOException $e) {
            if ($e->getCode() == "23000") {
                $error = "Ese correo electrónico ya está registrado.";
            } else {
                $error = "No se pudo registrar el usuario.";
            }
        }
    }
}

// CONSULTAR USUARIOS
$sql = $conexion->query(
    "SELECT id_usuario, nombre, correo, rol, estado, fecha_creacion
     FROM Usuarios
     ORDER BY id_usuario DESC"
);

$usuarios = $sql->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de usuarios</title>
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>

<body>

<div class="contenedor">

    <aside class="menu-lateral">

        <div class="logo">GESTIÓN<span>PRO</span></div>

        <h4>Principal</h4>
        <a href="admin.php">⌂ Panel principal</a>

        <h4>Administración</h4>
        <a href="usuarios.php" class="activo">♙ Usuarios</a>
        <a href="clientes.php">♧ Clientes</a>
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
                <h1>Gestión de usuarios</h1>
                <p>Registra y administra los usuarios del sistema.</p>
            </div>

            <div class="usuario">
                Administrador: <?= htmlspecialchars($_SESSION["nombre"]) ?>
            </div>

        </header>

        <!-- REGISTRO -->
        <section class="seccion">

            <h2>Registrar nuevo usuario</h2>
            <p>Completa los datos para crear una cuenta.</p>

            <?php if ($error != ""): ?>
                <p style="color:#c33d3d; margin:15px 0;">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <?php if ($exito != ""): ?>
                <p style="color:#21845a; margin:15px 0;">
                    <?= htmlspecialchars($exito) ?>
                </p>
            <?php endif; ?>

            <form method="POST" style="margin-top:25px;">

                <div style="max-width:600px;">

                    <label style="display:block; margin-bottom:8px; color:#64748b; font-size:14px;">
                        Nombre completo
                    </label>

                    <input type="text" name="nombre"
                        required maxlength="100"
                        style="display:block; width:100%; padding:13px; margin-bottom:20px; border:1px solid #dce2eb; border-radius:9px; background:white; font-size:14px; box-sizing:border-box;">

                    <label style="display:block; margin-bottom:8px; color:#64748b; font-size:14px;">
                        Correo electrónico
                    </label>

                    <input type="email" name="correo"
                        required maxlength="150"
                        style="display:block; width:100%; padding:13px; margin-bottom:20px; border:1px solid #dce2eb; border-radius:9px; background:white; font-size:14px; box-sizing:border-box;">

                    <label style="display:block; margin-bottom:8px; color:#64748b; font-size:14px;">
                        Contraseña
                    </label>

                    <input type="password" name="clave"
                        required minlength="8"
                        style="display:block; width:100%; padding:13px; margin-bottom:20px; border:1px solid #dce2eb; border-radius:9px; background:white; font-size:14px; box-sizing:border-box;">

                    <label style="display:block; margin-bottom:8px; color:#64748b; font-size:14px;">
                        Rol del usuario
                    </label>

                    <select name="rol" required
                        style="display:block; width:100%; padding:13px; margin-bottom:22px; border:1px solid #dce2eb; border-radius:9px; background:white; font-size:14px; box-sizing:border-box;">

                        <option value="">Seleccionar rol</option>
                        <option value="administrador">Administrador</option>
                        <option value="empleado">Empleado</option>
                        <option value="cliente">Cliente</option>

                    </select>

                    <button type="submit" class="boton">
                        Registrar usuario
                    </button>

                </div>

            </form>

        </section>

        <br>

        <!-- LISTA DE USUARIOS -->
        <section class="seccion">

            <h2>Usuarios registrados</h2>

            <p id="contadorUsuarios">
                Total de usuarios: <?= count($usuarios) ?>
            </p>

            <!-- BUSCADOR AUTOMÁTICO -->
            <input
                type="search"
                id="buscarUsuario"
                placeholder="Buscar por nombre, correo, rol, estado o ID..."
                autocomplete="off"
                aria-label="Buscar usuarios"
                style="width:100%; max-width:500px; padding:12px; margin-top:15px;"
            >

            <div style="overflow-x:auto; margin-top:20px;">

                <table id="tablaUsuarios" style="width:100%; border-collapse:collapse; text-align:left;">

                    <thead>
                        <tr style="background:#edf2f8;">
                            <th style="padding:12px;">ID</th>
                            <th style="padding:12px;">Nombre</th>
                            <th style="padding:12px;">Correo</th>
                            <th style="padding:12px;">Rol</th>
                            <th style="padding:12px;">Estado</th>
                            <th style="padding:12px;">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($usuarios as $u): ?>

                            <tr class="fila-usuario">

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars((string)$u["id_usuario"]) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($u["nombre"]) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($u["correo"]) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($u["rol"]) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">
                                    <?= htmlspecialchars($u["estado"]) ?>
                                </td>

                                <td style="padding:12px; border-bottom:1px solid #eee;">

                                    <a href="editar_usuario.php?id=<?= htmlspecialchars((string)$u["id_usuario"]) ?>"
                                       class="boton-accion boton-editar">
                                        ✎ Editar
                                    </a>

                                    <?php if ($u["id_usuario"] != $_SESSION["id"]): ?>

                                        <form method="POST"
                                              action="estado_usuario.php"
                                              style="display:inline;">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?= htmlspecialchars((string)$u["id_usuario"]) ?>">

                                            <button type="submit"
                                                class="boton-accion <?= $u["estado"] == "activo" ? "boton-desactivar" : "boton-activar" ?>">

                                                <?= $u["estado"] == "activo" ? "Desactivar" : "Activar" ?>

                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (count($usuarios) == 0): ?>
                            <tr>
                                <td colspan="6" style="padding:15px;">
                                    No hay usuarios registrados.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <tr id="filaSinUsuarios" style="display:none;">
                            <td colspan="6" style="padding:15px;">
                                No se encontraron usuarios.
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const buscadorUsuario = document.getElementById("buscarUsuario");
    const tablaUsuarios = document.getElementById("tablaUsuarios");
    const contadorUsuarios = document.getElementById("contadorUsuarios");

    if (buscadorUsuario && tablaUsuarios) {

        const filas = tablaUsuarios.querySelectorAll(".fila-usuario");
        const filaSinUsuarios = document.getElementById("filaSinUsuarios");
        const total = filas.length;

        function buscarUsuarios() {

            const texto = buscadorUsuario.value.toLocaleLowerCase().trim();
            let encontrados = 0;

            filas.forEach(function (fila) {

                const contenido = fila.textContent.toLocaleLowerCase();
                const coincide = contenido.includes(texto);

                fila.style.display = coincide ? "" : "none";

                if (coincide) {
                    encontrados++;
                }
            });

            if (filaSinUsuarios) {
                filaSinUsuarios.style.display =
                    encontrados === 0 && total > 0 ? "" : "none";
            }

            if (contadorUsuarios) {
                contadorUsuarios.textContent =
                    "Mostrando " + encontrados + " de " + total + " usuarios";
            }
        }

        buscadorUsuario.addEventListener("input", buscarUsuarios);
        buscadorUsuario.addEventListener("search", buscarUsuarios);

        buscarUsuarios();
    }

});
</script>

</body>
</html>
