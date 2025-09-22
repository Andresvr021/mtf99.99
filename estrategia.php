<?php
session_start();

// Si no hay sesión, redirigir
if (!isset($_SESSION['usuario'])) {
    header("Location: mtf.php");
    exit();
}

// Conexión a la DB
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mtf";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener usuario en sesión
$sessionUser = $_SESSION['usuario'];

// Determinar usuario_id (maneja el caso en que la sesión no tenga 'id')
$usuario_id = null;
if (isset($sessionUser['id']) && is_numeric($sessionUser['id'])) {
    $usuario_id = (int)$sessionUser['id'];
} elseif (isset($sessionUser['nombre_de_usuario'])) {
    // Buscar id por nombre_de_usuario
    $nombre = $sessionUser['nombre_de_usuario'];
    $stmtId = $conn->prepare("SELECT id FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1");
    $stmtId->bind_param("s", $nombre);
    $stmtId->execute();
    $resId = $stmtId->get_result();
    if ($resId && $resId->num_rows === 1) {
        $rowId = $resId->fetch_assoc();
        $usuario_id = (int)$rowId['id'];
        // opcional: actualizar la sesión para la próxima vez
        $_SESSION['usuario']['id'] = $usuario_id;
    }
    $stmtId->close();
}

if (!$usuario_id) {
    // No se encontró id válido -> forzar logout/redirect
    session_unset();
    session_destroy();
    header("Location: mtf.php");
    exit();
}

// Manejo de POST: agregar o eliminar (respondiendo "ok" o "error")
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    $accion = $_POST['accion'];

    if ($accion === 'agregar') {
        // Validar/escapar entradas
        $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
        $monto_raw = isset($_POST['monto']) ? $_POST['monto'] : '0';
        $tipo = isset($_POST['tipo']) ? trim($_POST['tipo']) : 'movimientos';

        // Forzar tipos
        $monto = (float)$monto_raw;
        if ($descripcion === '' || !is_numeric($monto)) {
            http_response_code(400);
            exit("error");
        }

        $stmt = $conn->prepare("INSERT INTO entradas (usuario_id, descripcion, monto, tipo, fecha) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("isds", $usuario_id, $descripcion, $monto, $tipo);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            exit("ok");
        } else {
            http_response_code(500);
            exit("error");
        }
    }

    if ($accion === 'eliminar') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            http_response_code(400);
            exit("error");
        }
        $stmt = $conn->prepare("DELETE FROM entradas WHERE id = ? AND usuario_id = ?");
        $stmt->bind_param("ii", $id, $usuario_id);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            exit("ok");
        } else {
            http_response_code(500);
            exit("error");
        }
    }
}

// -------------------
// Obtener todas las entradas del usuario
// -------------------
$entradas = [];
$sql = "SELECT id, descripcion, monto, tipo, fecha FROM entradas WHERE usuario_id = ? ORDER BY fecha ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $entradas[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Estrategia de Meta Financiera</title>
  <link rel="icon" href="/MTF/MTF.png" type="image/png" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body { background-color:#000; color:#00f0ff; font-family:Arial, sans-serif; margin:0; padding:0; }
    .header { display:flex; justify-content:space-between; align-items:center; background-color:#001f26; padding:10px 20px; }
    .logo { font-size:26px; font-weight:bold; color:#00f0ff; cursor:pointer; text-decoration:none; transition:transform 0.3s ease; }
    .logo:hover { transform:scale(1.1); text-shadow:0 0 10px #00f0ff; }
    /* saludo del usuario a la derecha */
    .user-info { font-size:16px; color:#00f0ff; }
    h1 { text-align:center; margin:20px 0; color:#00f0ff; }
    .tabs { display:flex; justify-content:center; gap:10px; margin-bottom:20px; flex-wrap:wrap; }
    .tab-button { padding:10px 20px; background-color:#003d4d; border:none; color:white; cursor:pointer; border-radius:8px; }
    .tab-button.active { background-color:#00f0ff; color:#000; }
    .form-section { display:flex; justify-content:center; flex-wrap:wrap; gap:10px; margin:20px auto; max-width:700px; }
    input, button { padding:10px; border:none; border-radius:6px; font-size:16px; }
    input { width:200px; background-color:#001f26; color:#00f0ff; }
    .add-btn { background-color:#00f0ff; color:#000; cursor:pointer; }
    .entries { max-width:700px; margin:0 auto 30px auto; }
    .entry { background-color:#001f26; margin-top:10px; padding:10px; border-radius:6px; word-wrap:break-word; display:flex; justify-content:space-between; align-items:center; }
    .delete-btn { background:red; color:white; border:none; border-radius:5px; padding:5px 10px; cursor:pointer; }
    #grafico { max-width:800px; margin:40px auto; background-color:#001f26; padding:20px; border-radius:12px; }
    @media screen and (max-width:600px) { input { width:100%; } }
  </style>
</head>
<body>
  <div class="header">
    <a class="logo" href="bienvenido2.php">MTF</a>
    <!-- saludo al usuario -->
    <div class="user-info">
      Estrategias de <strong><?php echo htmlspecialchars($sessionUser['nombre_de_usuario']); ?></strong>
    </div>
  </div>

  <h1>Estrategia de Meta Financiera</h1>

  <div class="tabs">
    <button class="tab-button active" onclick="changeTab('movimientos', event)">Movimientos</button>
    <button class="tab-button" onclick="changeTab('inversiones', event)">Inversiones</button>
    <button class="tab-button" onclick="changeTab('metas', event)">Metas</button>
    <button class="tab-button" onclick="changeTab('ahorros', event)">Ahorros</button>
    <button class="tab-button" onclick="changeTab('historial', event)">Historial MTF</button>
  </div>

  <div class="form-section" id="formulario">
    <input type="text" id="descripcion" placeholder="Descripción completa" />
    <input type="number" id="monto" placeholder="Monto ($)" step="0.01" />
    <button class="add-btn" onclick="agregarEntrada()">Agregar</button>
  </div>

  <div class="entries" id="lista"></div>
  <div>
    <canvas id="grafico" height="400"></canvas>
  </div>

  <script>
    let datos = {
      movimientos: [],
      inversiones: [],
      metas: [],
      ahorros: []
    };
    let tipoActual = 'movimientos';
    let grafico;

    // Cargar las entradas desde PHP
    const entradasPHP = <?php echo json_encode($entradas, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    entradasPHP.forEach(e => {
      if (datos[e.tipo]) {
        datos[e.tipo].push(e);
      }
    });
    renderizar();

    function changeTab(tipo, e) {
      tipoActual = tipo;
      document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
      e.target.classList.add('active');
      document.getElementById('formulario').style.display = tipo === 'historial' ? 'none' : 'flex';
      renderizar();
    }

    function agregarEntrada() {
      const desc = document.getElementById('descripcion').value.trim();
      const monto = parseFloat(document.getElementById('monto').value);

      if (!desc || isNaN(monto)) return;

      fetch("", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `accion=agregar&descripcion=${encodeURIComponent(desc)}&monto=${monto}&tipo=${tipoActual}`
      }).then(res => res.text()).then(res => {
        if (res === "ok") location.reload();
        else alert("Error al guardar");
      }).catch(()=> alert("Error de red"));
    }

    function eliminarEntrada(id) {
      if (!confirm("¿Eliminar esta entrada?")) return;
      fetch("", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `accion=eliminar&id=${id}`
      }).then(res => res.text()).then(res => {
        if (res === "ok") location.reload();
        else alert("Error al eliminar");
      }).catch(()=> alert("Error de red"));
    }

    function renderizar() {
      const lista = document.getElementById('lista');
      lista.innerHTML = '';
      const mostrar = tipoActual === 'historial'
        ? [...datos.movimientos, ...datos.inversiones, ...datos.metas, ...datos.ahorros].sort((a, b) => new Date(a.fecha) - new Date(b.fecha))
        : datos[tipoActual];

      mostrar.forEach(entry => {
        const div = document.createElement('div');
        div.className = 'entry';
        div.innerHTML = `
          <div>
            <strong>${escapeHtml(entry.descripcion)}</strong>: $${parseFloat(entry.monto).toLocaleString("es-CO", { minimumFractionDigits: 2 })}<br>
            <small>${entry.fecha} — <em>${entry.tipo}</em></small>
          </div>
          <button class="delete-btn" onclick="eliminarEntrada(${entry.id})">Eliminar</button>
        `;
        lista.appendChild(div);
      });

      if (tipoActual !== 'historial') graficar(mostrar);
    }

    function graficar(data) {
      const ctx = document.getElementById('grafico').getContext('2d');
      if (grafico) grafico.destroy();

      const labels = data.map(d => d.descripcion);
      const valores = data.map(d => parseFloat(d.monto));

      grafico = new Chart(ctx, {
        type: 'line',
        data: {
          labels: labels,
          datasets: [{
            label: 'Monto ($)',
            data: valores,
            fill: false,
            borderColor: '#00f0ff',
            tension: 0.3,
            pointBackgroundColor: '#00f0ff',
            pointRadius: 5,
            pointHoverRadius: 8
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { labels: { color: '#00f0ff' } },
            tooltip: {
              callbacks: {
                label: (context) => `$${context.raw.toLocaleString("es-CO", { minimumFractionDigits: 2 })}`
              }
            }
          },
          scales: {
            x: { ticks: { color: '#00f0ff' }, grid: { color: '#003d4d' } },
            y: { ticks: { color: '#00f0ff' }, grid: { color: '#003d4d' } }
          }
        }
      });
    }

    // pequeña función para evitar inyección al mostrar texto en HTML
    function escapeHtml(text) {
      const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
      return String(text).replace(/[&<>"']/g, m => map[m]);
    }
  </script>
</body>
</html>
