<?php
session_start();

// Verificar que el usuario inició sesión
if (!isset($_SESSION["usuario"]) || !isset($_SESSION["usuario"]["id"])) {
    header("Location: mtf.php");
    exit();
}

$id_usuario = intval($_SESSION["usuario"]["id"]);
$nombre_usuario = $_SESSION["usuario"]["nombre_de_usuario"] ?? 'Usuario';

// Fondos actuales desde la sesión (convertidos a número real)
$fondos_actuales = $_SESSION["usuario"]["fondos"] ?? 0;
$fondos_actuales = floatval(str_replace(",", ".", $fondos_actuales));

// Conexión a la base de datos
$conn = new mysqli("localhost", "root", "", "mtf");
if ($conn->connect_errno) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$mensaje = null;

// Procesar formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($_POST['fondos']) || $_POST['fondos'] === "") {
        $mensaje = "⚠️ Ingrese un valor válido.";
    } else {
        $valor_raw = str_replace(",", ".", $_POST['fondos']);

        if (!is_numeric($valor_raw)) {
            $mensaje = "⚠️ El valor ingresado no es válido.";
        } else {
            $nuevo_fondo = round(floatval($valor_raw), 2);

            // Actualizar en la base de datos
            $sql = "UPDATE usuarios SET fondos = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("di", $nuevo_fondo, $id_usuario);

            if ($stmt->execute()) {
                // Actualizar también en la sesión
                $_SESSION["usuario"]["fondos"] = $nuevo_fondo;
                $fondos_actuales = $nuevo_fondo;
                $mensaje = "✅ Fondos actualizados correctamente.";
            } else {
                $mensaje = "❌ Error al actualizar: " . $stmt->error;
            }

            $stmt->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Actualizar Fondos - MTF</title>
<link rel="icon" href="/mtf/MTF.png" type="imagen/png">
<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: linear-gradient(135deg, #000010, #001f1f, #000010);
        background-size: 400% 400%;
        animation: fondoAnimado 20s ease infinite;
        color: white;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
    }
    @keyframes fondoAnimado {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }
    .card {
        background: rgba(0,0,0,0.5);
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 8px 25px rgba(0,255,255,0.2);
        width: 90%;
        max-width: 500px;
        text-align: center;
    }
    h2 {
        color: #00ffff;
        margin-bottom: 15px;
    }
    .fondos {
        font-size: 20px;
        margin: 15px 0;
        color: #00ffff;
    }
    input {
        width: 80%;
        padding: 10px;
        border-radius: 8px;
        border: 2px solid #00ffff;
        background: #000;
        color: #00ffff;
        font-size: 16px;
        text-align: center;
    }
    .btn {
        margin-top: 15px;
        padding: 10px 25px;
        border: 2px solid #00ffff;
        border-radius: 20px;
        background: transparent;
        color: #00ffff;
        font-weight: bold;
        cursor: pointer;
        transition: 0.3s;
    }
    .btn:hover {
        background: #00ffff;
        color: #000;
    }
    .mensaje {
        margin-top: 12px;
        font-size: 16px;
        color: #ffcc66;
    }
</style>
</head>
<body>
    <div class="card">
        <h2>Actualizar Fondos — <?php echo htmlspecialchars($nombre_usuario); ?></h2>
        <div class="fondos">
            Fondos actuales: 
            <?php echo number_format($fondos_actuales, 2, ',', '.'); ?> COP
        </div>
        <form method="POST">
            <input type="number" step="0.01" name="fondos" placeholder="Nuevo valor de fondos" required>
            <br>
            <button type="submit" class="btn">Guardar cambios</button>
            <button type="button" class="btn" onclick="window.location.href='bienvenido2.php'">Volver</button>
        </form>
        <div class="mensaje"><?php echo $mensaje ?? ""; ?></div>
    </div>
</body>
</html>
