<?php
// ======================================
// CONFIGURACIÓN DE LA CONEXIÓN
// ======================================
$host = "localhost";
$user = "sakila";          // Usuario
$password = "1234";        // Contraseña
$database = "sakila";

// Crear conexión
$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) { die("Error de conexión: " . $conn->connect_error); }
$conn->set_charset("utf8mb4");

// ======================================
/* MANEJO DE ACCIONES: actualizar / agregar / eliminar */
// ======================================
$mensaje = ""; $alertType = "info";

function limpiar($s) { return trim($s ?? ""); }

// --- ACTUALIZAR ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "actualizar") {
    $actor_id   = (int)($_POST["actor_id"] ?? 0);
    $first_name = limpiar($_POST["first_name"] ?? "");
    $last_name  = limpiar($_POST["last_name"] ?? "");

    if ($actor_id > 0 && $first_name !== "" && $last_name !== "") {
        $sql = "UPDATE actor SET first_name=?, last_name=?, last_update=NOW() WHERE actor_id=?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ssi", $first_name, $last_name, $actor_id);
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $mensaje = "✅ Actor #$actor_id actualizado correctamente.";
                $alertType = "success";
            } else {
                $mensaje = "⚠️ No se encontró el actor con ID $actor_id o no hubo cambios.";
                $alertType = "warning";
            }
            $stmt->close();
        } else {
            $mensaje = "❌ Error al preparar la actualización.";
            $alertType = "danger";
        }
    } else {
        $mensaje = "⚠️ Completa ID, Nombre y Apellido.";
        $alertType = "warning";
    }
}

// --- AGREGAR ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "agregar") {
    $first_name = limpiar($_POST["first_name_add"] ?? "");
    $last_name  = limpiar($_POST["last_name_add"] ?? "");

    if ($first_name !== "" && $last_name !== "") {
        $sql = "INSERT INTO actor (first_name, last_name, last_update) VALUES (?, ?, NOW())";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ss", $first_name, $last_name);
            if ($stmt->execute()) {
                $nuevoId = $stmt->insert_id;
                $mensaje = "✅ Actor agregado con ID #$nuevoId.";
                $alertType = "success";
            } else {
                $mensaje = "❌ Error al agregar: " . htmlspecialchars($stmt->error);
                $alertType = "danger";
            }
            $stmt->close();
        } else {
            $mensaje = "❌ No se pudo preparar el INSERT.";
            $alertType = "danger";
        }
    } else {
        $mensaje = "⚠️ Nombre y Apellido son requeridos para agregar.";
        $alertType = "warning";
    }
}

// --- ELIMINAR ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "eliminar") {
    $actor_id = (int)($_POST["actor_id_del"] ?? 0);

    if ($actor_id > 0) {
        // Nota: En Sakila, actor puede estar relacionado en film_actor (puede fallar por FK).
        $sql = "DELETE FROM actor WHERE actor_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $actor_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $mensaje = "🗑️ Actor #$actor_id eliminado.";
                    $alertType = "success";
                } else {
                    $mensaje = "⚠️ No existe el actor con ID $actor_id.";
                    $alertType = "warning";
                }
            } else {
                // Posible restricción de llave foránea
                $mensaje = "❌ No se pudo eliminar. Es posible que el actor esté relacionado con películas (restricción de FK).";
                $alertType = "danger";
            }
            $stmt->close();
        } else {
            $mensaje = "❌ No se pudo preparar el DELETE.";
            $alertType = "danger";
        }
    } else {
        $mensaje = "⚠️ Proporciona un ID válido para eliminar.";
        $alertType = "warning";
    }
}

// ======================================
// CONSULTA LISTA (vista rápida)
// ======================================
$sqlLista = "SELECT actor_id, first_name, last_name, last_update FROM actor ORDER BY actor_id ASC ";
$result = $conn->query($sqlLista);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sakila - CRUD de Actores</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container my-5">
    <h1 class="text-center text-primary mb-4">🎬 Sakila — Actores</h1>

    <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $alertType; ?> text-center" role="alert">
            <?php echo $mensaje; ?>
        </div>
    <?php endif; ?>

    <!-- ===================== -->
    <!-- FORMULARIO: ACTUALIZAR (arriba) -->
    <!-- ===================== -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <h5 class="card-title text-center">Actualizar Actor</h5>
            <form method="POST" class="row g-3">
                <input type="hidden" name="accion" value="actualizar">
                <div class="col-md-2">
                    <label class="form-label" for="actor_id">ID</label>
                    <input type="number" class="form-control" id="actor_id" name="actor_id" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="first_name">Nombre</label>
                    <input type="text" class="form-control" id="first_name" name="first_name" maxlength="45" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="last_name">Apellido</label>
                    <input type="text" class="form-control" id="last_name" name="last_name" maxlength="45" required>
                </div>
                <div class="col-12 text-center">
                    <button type="submit" class="btn btn-success">Actualizar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================== -->
    <!-- FORMULARIO: AGREGAR -->
    <!-- ===================== -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <h5 class="card-title text-center">Agregar Nuevo Actor</h5>
            <form method="POST" class="row g-3">
                <input type="hidden" name="accion" value="agregar">
                <div class="col-md-6">
                    <label class="form-label" for="first_name_add">Nombre</label>
                    <input type="text" class="form-control" id="first_name_add" name="first_name_add" maxlength="45" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="last_name_add">Apellido</label>
                    <input type="text" class="form-control" id="last_name_add" name="last_name_add" maxlength="45" required>
                </div>
                <div class="col-12 text-center">
                    <button type="submit" class="btn btn-primary">Agregar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================== -->
    <!-- FORMULARIO: ELIMINAR -->
    <!-- ===================== -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <h5 class="card-title text-center">Eliminar Actor</h5>
            <form method="POST" class="row g-3">
                <input type="hidden" name="accion" value="eliminar">
                <div class="col-md-4">
                    <label class="form-label" for="actor_id_del">ID</label>
                    <input type="number" class="form-control" id="actor_id_del" name="actor_id_del" required>
                </div>
                <div class="col-12 text-center">
                    <button type="submit" class="btn btn-danger">Eliminar</button>
                </div>
            </form>
            <p class="text-muted small mt-2 mb-0">
               </p>
        </div>
    </div>

    <!-- ===================== -->
    <!-- LISTA DE ACTORES -->
    <!-- ===================== -->
    <div class="card shadow">
        <div class="card-body">
            <h5 class="card-title text-center mb-3">Primeros 10 Actores</h5>
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover text-center">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Apellido</th>
                                <th>Última Actualización</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()):
                                $aid = (int)$row['actor_id'];
                                $fn  = htmlspecialchars($row['first_name']);
                                $ln  = htmlspecialchars($row['last_name']);
                                $lu  = htmlspecialchars($row['last_update']);
                            ?>
                                <tr>
                                    <td><?php echo $aid; ?></td>
                                    <td><?php echo $fn; ?></td>
                                    <td><?php echo $ln; ?></td>
                                    <td><small class="text-muted"><?php echo $lu; ?></small></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center">No se encontraron registros.</div>
            <?php endif; ?>
            <p class="text-center text-muted mt-2"></p>
        </div>
    </div>
</div>

</body>
</html>
<?php
// Cerrar conexión
$conn->close();
?>
