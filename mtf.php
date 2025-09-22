<?php
session_start();

// Conexión a la base de datos mtf
$servername = "localhost";
$username   = "root";   // cámbialo si tu usuario de MySQL es distinto
$password   = "";       // cámbialo si tu MySQL tiene contraseña
$dbname     = "mtf";

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre_usuario = trim($_POST["nombre_de_usuario"]);
    $contraseña     = trim($_POST["contraseña"]);

    // Consulta en la tabla usuarios
    $sql = "SELECT id, nombre_de_usuario, fondos FROM usuarios WHERE nombre_de_usuario = ? AND contraseña = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $nombre_usuario, $contraseña);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();

        // Guardar en sesión SOLO lo necesario
        $_SESSION["usuario"] = [
            "id" => $usuario["id"],
            "nombre_de_usuario" => $usuario["nombre_de_usuario"],
            "fondos" => $usuario["fondos"]
        ];

        header("Location: usuario.php"); // 🚀 va al intermediario
        exit();
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>MTF - Iniciar Sesión</title>
  <link rel="icon" href="/mtf/MTF.png" type="image/png">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body {
      margin:0;
      font-family: Arial, sans-serif;
      background: linear-gradient(135deg,#000010,#001f1f,#000010);
      height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      color:white;
    }
    .container {
      background: rgba(255,255,255,0.05);
      padding:30px;
      border-radius:12px;
      box-shadow:0 0 15px rgba(0,255,255,0.2);
      width:320px;
      text-align:center;
    }
    h2 {
      color:#00e5ff;
      margin-bottom:20px;
    }
    label {
      display:block;
      margin-top:15px;
      font-weight:bold;
      text-align:left;
    }
    input {
      width:100%;
      padding:10px;
      margin-top:5px;
      border:none;
      border-radius:8px;
      background:#1c2333;
      color:#00e5ff;
      font-size:16px;
    }
    button {
      width:100%;
      padding:12px;
      margin-top:20px;
      border:none;
      border-radius:8px;
      background-color:#00e5ff;
      color:#000;
      font-weight:bold;
      font-size:16px;
      cursor:pointer;
      transition: background-color .2s, transform .2s;
    }
    button:hover {
      background-color:#00bcd4;
      transform: scale(1.02);
    }
    .error {
      margin-top:15px;
      color:#ff4c4c;
      font-weight:bold;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>Iniciar Sesión</h2>
    <form method="POST" action="">
      <label>Nombre de usuario:</label>
      <input type="text" name="nombre_de_usuario" required>
      <label>Contraseña:</label>
      <input type="password" name="contraseña" required>
      <button type="submit">Ingresar</button>
      <!-- Botón de regresar -->
      <button type="button" onclick="window.location.href='bienvenida.php'">Regresar</button>
    </form>
    <?php if (!empty($error)): ?>
      <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
  </div>
</body>
</html>
