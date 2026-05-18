<?php
// src/index.php - Aplicación del Banco Sudcaliforniano (Panel de Banca Digital)
session_start();

// Conexión a la base de datos (Apunta a la IP interna del contenedor de MySQL)
$conn = new mysqli("mysql_vulnerable_db", "root", "admin", "banco_seguro");

$error = "";

// Manejo de Login (Vulnerable a Bypass por Inyección SQL)
if (isset($_POST['login'])) {
  $user = $_POST['user'];
  $pass = $_POST['pass'];

  // VULNERABILIDAD: Concatena directamente las entradas en el query
  $sql = "SELECT id, nombre_completo, username FROM usuarios_web WHERE username = '$user' AND password = '$pass'";
  $result = $conn->query($sql);

  if ($result && $result->num_rows > 0) {
    $_SESSION['usuario'] = $result->fetch_assoc();
  } else {
    $error = "Acceso denegado. Verifique sus credenciales.";
  }
}

// Cerrar sesión
if (isset($_GET['logout'])) {
  session_destroy();
  header("Location: index.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Banco Sudcaliforniano | Banca Digital</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f0f2f5;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .navbar {
      background-color: #004a99;
    }

    .navbar-brand,
    .nav-link {
      color: white !important;
    }

    .card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .btn-primary {
      background-color: #004a99;
      border: none;
    }

    .btn-primary:hover {
      background-color: #003366;
    }
  </style>
</head>

<body>

  <nav class="navbar navbar-expand-lg mb-4">
    <div class="container">
      <a class="navbar-brand" href="#">
        <strong>BANCO SUDCALIFORNIANO</strong>
      </a>
      <?php if (isset($_SESSION['usuario'])): ?>
        <div class="d-flex align-items-center">
          <span class="text-white me-3">Hola, <?php echo htmlspecialchars($_SESSION['usuario']['nombre_completo']); ?></span>
          <a href="?logout=1" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
        </div>
      <?php endif; ?>
    </div>
  </nav>

  <div class="container">
    <?php if (!isset($_SESSION['usuario'])): ?>
      <!-- VISTA DE LOGIN: Vulnerable a Bypass (Vector 2: Configuración/Lógica) -->
      <div class="row justify-content-center">
        <div class="col-md-5 mt-5">
          <div class="card p-4">
            <h3 class="text-center mb-4">Banca en Línea</h3>
            <form method="POST">
              <div class="mb-3">
                <label class="form-label">Nombre de Usuario</label>
                <input type="text" name="user" class="form-control" placeholder="Ej: luis_gonzalez" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" name="pass" class="form-control" placeholder="••••••••" required>
              </div>
              <?php if ($error): ?>
                <div class="alert alert-danger p-2 small"><?php echo $error; ?></div>
              <?php endif; ?>
              <button type="submit" name="login" class="btn btn-primary w-100">Iniciar Sesión</button>
            </form>
          </div>
        </div>
      </div>

    <?php else: ?>
      <!-- PANEL INTERNO: PANEL DE MOVIMIENTOS BANCARIOS (Vulnerable a inyección UNION y sqlmap) -->
      <div class="row">
        <div class="col-md-8">
          <div class="card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <h5 class="mb-0">Historial de Movimientos</h5>

              <form method="GET" class="d-flex w-50">
                <input type="text" name="search" class="form-control form-control-sm me-2" placeholder="Buscar movimientos...">
                <button type="submit" class="btn btn-sm btn-secondary">Buscar</button>
              </form>
            </div>

            <div class="table-responsive">
              <table class="table table-hover">
                <thead>
                  <tr>
                    <th>Fecha</th>
                    <th>Concepto</th>
                    <th class="text-end">Importe</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $uid = $_SESSION['usuario']['id'];
                  $search = isset($_GET['search']) ? $_GET['search'] : '';

                  // VULNERABILIDAD CRÍTICA: Inyección SQL vía parámetro 'search' (Entrada de sqlmap y LOAD_FILE)
                  $query = "SELECT fecha, descripcion, monto FROM movimientos WHERE usuario_id = $uid AND descripcion LIKE '%$search%'";

                  $movs = $conn->query($query);
                  if ($movs && $movs->num_rows > 0):
                    while ($row = $movs->fetch_assoc()): ?>
                      <tr>
                        <td><?php echo ($row['fecha']) ? date('d/m/Y', strtotime($row['fecha'])) : 'N/A'; ?></td>
                        <td><?php echo $row['descripcion']; ?></td>
                        <td class="text-end <?php echo $row['monto'] < 0 ? 'text-danger' : 'text-success'; ?>">
                          <strong><?php echo ($row['monto'] < 0 ? '- ' : '+ ') . '$' . abs($row['monto']); ?></strong>
                        </td>
                      </tr>
                    <?php endwhile;
                  else: ?>
                    <tr>
                      <td colspan="3" class="text-center text-muted">No se encontraron registros para su búsqueda o la consulta SQL falló.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-md-4">
          <div class="card p-4 mb-3">
            <small class="text-muted text-uppercase">Resumen de Cuenta</small>
            <?php
            $res = $conn->query("SELECT SUM(monto) as total FROM movimientos WHERE usuario_id = $uid");
            $total = ($res) ? $res->fetch_assoc()['total'] : 0;
            ?>
            <h2 class="mt-2 text-primary">$<?php echo number_format($total, 2); ?></h2>
            <hr>
            <p class="small text-muted mb-0">Cuenta de Débito Clásica</p>
          </div>

          <div class="alert alert-info small shadow-sm">
            <strong>Nota del sistema:</strong> Para consultas de auditoría de servidor, utilice las herramientas de búsqueda avanzada en el panel lateral.
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php $conn->close(); ?>
