
<?php
session_start();

require_once "config/conexion.php";

// VERIFICAR SESIÓN
if (
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["rol"]) ||
    !in_array($_SESSION["rol"], ["cliente", "empleado"], true)
) {
    header("Location: login.php");
    exit();
}

$destino = $_SESSION["rol"] === "empleado"
    ? "empleado.php"
    : "cliente.php";

// VERIFICAR MÉTODO
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . $destino);
    exit();
}

// VERIFICAR TOKEN CSRF
if (
    !isset($_POST["csrf_token"], $_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    $_SESSION["mensaje_foto"] = "La solicitud no es válida. Inténtalo nuevamente.";
    header("Location: " . $destino);
    exit();
}

// VERIFICAR ARCHIVO
if (!isset($_FILES["foto"]) || $_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
    $_SESSION["mensaje_foto"] = "Debes seleccionar una fotografía válida.";
    header("Location: " . $destino);
    exit();
}

$archivo = $_FILES["foto"];

// LÍMITE DE 3 MB
$limite = 3 * 1024 * 1024;

if ($archivo["size"] > $limite) {
    $_SESSION["mensaje_foto"] = "La fotografía no puede superar los 3 MB.";
    header("Location: " . $destino);
    exit();
}

// COMPROBAR QUE SEA UNA IMAGEN REAL
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($archivo["tmp_name"]);

$tiposPermitidos = [
    "image/jpeg" => "jpg",
    "image/png" => "png",
    "image/webp" => "webp"
];

if (
    !isset($tiposPermitidos[$mime]) ||
    getimagesize($archivo["tmp_name"]) === false
) {
    $_SESSION["mensaje_foto"] = "Solo se permiten imágenes JPG, PNG o WEBP.";
    header("Location: " . $destino);
    exit();
}

// CREAR NOMBRE ALEATORIO
$extension = $tiposPermitidos[$mime];
$nombreArchivo = bin2hex(random_bytes(16)) . "." . $extension;

$carpeta = __DIR__ . "/uploads/perfiles/";

if (!is_dir($carpeta)) {
    $_SESSION["mensaje_foto"] = "No se encontró la carpeta de fotografías.";
    header("Location: " . $destino);
    exit();
}

$rutaFisica = $carpeta . $nombreArchivo;
$rutaBaseDatos = "uploads/perfiles/" . $nombreArchivo;

// MOVER IMAGEN
if (!move_uploaded_file($archivo["tmp_name"], $rutaFisica)) {
    $_SESSION["mensaje_foto"] = "No se pudo guardar la fotografía.";
    header("Location: " . $destino);
    exit();
}

try {

    // OBTENER FOTO ANTERIOR
    $consulta = $conexion->prepare(
        "SELECT foto_perfil
         FROM Usuarios
         WHERE id_usuario = ?"
    );

    $consulta->execute([$_SESSION["id"]]);
    $fotoAnterior = $consulta->fetchColumn();

    // ACTUALIZAR FOTO
    $actualizar = $conexion->prepare(
        "UPDATE Usuarios
         SET foto_perfil = ?
         WHERE id_usuario = ?
           AND rol = ?"
    );

    $actualizar->execute([
        $rutaBaseDatos,
        $_SESSION["id"],
        $_SESSION["rol"]
    ]);

    if ($actualizar->rowCount() !== 1) {
        throw new Exception("No se pudo actualizar la fotografía.");
    }

    // ELIMINAR FOTO ANTERIOR SI PERTENECE A LA CARPETA
    if (
        is_string($fotoAnterior) &&
        preg_match('/\Auploads\/perfiles\/[a-zA-Z0-9_-]+\.(jpg|png|webp)\z/i', $fotoAnterior)
    ) {
        $archivoAnterior = __DIR__ . "/" . $fotoAnterior;

        if (is_file($archivoAnterior)) {
            unlink($archivoAnterior);
        }
    }

    $_SESSION["mensaje_foto"] = "¡Tu fotografía de perfil se actualizó correctamente!";

} catch (Throwable $e) {

    // ELIMINAR LA NUEVA FOTO SI FALLÓ LA ACTUALIZACIÓN
    if (is_file($rutaFisica)) {
        unlink($rutaFisica);
    }

    $_SESSION["mensaje_foto"] = "Ocurrió un error al actualizar la fotografía.";
}

header("Location: " . $destino);
exit();
