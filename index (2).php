<?php
session_start();

// ==========================================
// 1. CONEXIÓN A LA BASE DE DATOS
// ==========================================
$host = getenv("MYSQLHOST") ?: (getenv("DB_HOST") ?: "localhost");
$usuario_db = getenv("MYSQLUSER") ?: (getenv("DB_USERNAME") ?: "root");
$contrasena_db = getenv("MYSQLPASSWORD") ?: (getenv("DB_PASSWORD") ?: "");
$base_datos = getenv("MYSQLDATABASE") ?: (getenv("DB_DATABASE") ?: "naranja_wallet");
$puerto = (int)(getenv("MYSQLPORT") ?: (getenv("DB_PORT") ?: 3306));

mysqli_report(MYSQLI_REPORT_OFF);

$conexion = new mysqli($host, $usuario_db, $contrasena_db, $base_datos, $puerto);

if ($conexion->connect_errno) {
    error_log("Error de conexión MySQL ({$conexion->connect_errno}): {$conexion->connect_error}");
    http_response_code(500);
    die("No se pudo conectar con la base de datos.");
}

$conexion->set_charset("utf8mb4");

// --- BLOQUE TEMPORAL PARA REPARAR LA CONTRASEÑA DEMO ---
// Entra con: demo@campitos.edu.mx / password123
$correoDemo = "demo@campitos.edu.mx";
$passwordDemo = "password123";
$hashReal = password_hash($passwordDemo, PASSWORD_DEFAULT);

$stmtFix = $conexion->prepare(
    "UPDATE usuarios SET password_hash = ? WHERE correo = ? AND id = 1"
);
if ($stmtFix) {
    $stmtFix->bind_param("ss", $hashReal, $correoDemo);
    $stmtFix->execute();
    $stmtFix->close();
}
// --- FIN DEL BLOQUE TEMPORAL ---

// ==========================================
// 2. CERRAR SESIÓN
// ==========================================
if (isset($_GET["logout"])) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
    header("Location: index.php");
    exit;
}

$mensaje = "";
$tipo_mensaje = "exito";
$error_login = "";

// ==========================================
// 3. PROCESAR INICIO DE SESIÓN
// ==========================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "login") {
    $correo = trim($_POST["correo"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($correo === "" || $password === "") {
        $error_login = "Ingresa tu correo y contraseña.";
    } else {
        $stmt = $conexion->prepare("SELECT id, nombre, password_hash FROM usuarios WHERE correo = ? LIMIT 1");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($userRow && password_verify($password, $userRow["password_hash"])) {
            session_regenerate_id(true);
            $_SESSION["usuario_id"] = (int)$userRow["id"];
            header("Location: index.php");
            exit;
        } else {
            $error_login = "Correo o contraseña incorrectos.";
        }
    }
}

// ==========================================
// 4. PANTALLA DE LOGIN (SI NO HAY SESIÓN)
// ==========================================
if (empty($_SESSION["usuario_id"])):
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mercadito Campitos | Iniciar sesión</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f4f6; color: #222; font-family: Arial, Helvetica, sans-serif; line-height: 1.4; }
        .barra { height: 64px; background: #181818; color: #fff; display: flex; align-items: center; justify-content: space-between; padding: 0 24px; border-bottom: 3px solid #e8721c; }
        .marca { color: #fff; text-decoration: none; font-size: 19px; font-weight: bold; }
        .marca b { font-weight: normal; color: #f28d3b; }
        .marca-icono { display: inline-flex; width: 28px; height: 28px; align-items: center; justify-content: center; background: #e8721c; border-radius: 6px; margin-right: 8px; font-size: 13px; color: #fff; }
        .usuario { font-size: 13px; color: #d4d4d4; }
        .usuario a { color: #f28d3b; text-decoration: none; }
        .contenedor { max-width: 1080px; margin: 28px auto; padding: 0 18px; }
        .seccion { margin-top: 22px; background: #fff; border: 1px solid #dcdcdc; border-radius: 8px; padding: 22px; }
        .encabezado-seccion { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; gap: 10px; flex-wrap: wrap; }
        .encabezado-seccion h2 { font-size: 18px; margin: 0; color: #1c1c1c; }
        .encabezado-seccion span { font-size: 12px; color: #666; }
        .datos-cuenta { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
        .datos-cuenta div { display: flex; flex-direction: column; gap: 4px; }
        .datos-cuenta span { font-size: 12px; color: #666; }
        .datos-cuenta strong { font-size: 14px; color: #222; }
        .alerta { padding: 12px 14px; background: #e8f5ec; border: 1px solid #b7dfc4; color: #1e6334; border-radius: 6px; margin-bottom: 14px; font-size: 13px; }
        .alerta-error { background: #fdeceb; border-color: #f3c2be; color: #9c2c22; }
        form { display: flex; flex-direction: column; gap: 8px; margin-top: 10px; }
        label { font-size: 13px; color: #444; }
        input { padding: 10px 12px; border: 1px solid #c9c9c9; border-radius: 6px; font-size: 14px; font-family: inherit; width: 100%; }
        input:focus { outline: none; border-color: #e8721c; }
        .primario { background: #e8721c; border: 1px solid #cf6212; color: #fff; padding: 11px 14px; border-radius: 6px; font-weight: bold; font-size: 14px; cursor: pointer; margin-top: 6px; }
        .primario:hover { background: #d46515; }
        .nota { font-size: 12px; color: #666; margin-top: 10px; }
        @media (max-width: 700px) { .datos-cuenta { grid-template-columns: 1fr; } .barra { padding: 0 14px; } }
    </style>
</head>
<body>
<header class="barra">
    <a class="marca" href="index.php"><span class="marca-icono">EP</span> Mercado <b>Campitos</b></a>
    <span class="usuario">
        <a href="#creadores">Creadores</a> · Proyecto Web Final
    </span>
</header>

<main class="contenedor">
    <section class="seccion" style="max-width: 430px; margin: 24px auto;">
        <div class="encabezado-seccion">
            <h2>Iniciar sesión</h2>
            <span>Cuenta escolar</span>
        </div>

        <?php if ($error_login !== ""): ?>
            <div class="alerta alerta-error"><?= htmlspecialchars($error_login) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="accion" value="login">
            <label>Correo electrónico</label>
            <input type="email" name="correo" value="<?= htmlspecialchars($_POST["correo"] ?? "demo@campitos.edu.mx") ?>" required>

            <label>Contraseña</label>
            <input type="password" name="password" placeholder="••••••••••" required>

            <button class="primario">Entrar</button>
        </form>
        <p class="nota">Demo: <b>demo@campitos.edu.mx</b> / <b>password123</b></p>
    </section>

    <section class="seccion" id="creadores" style="max-width: 720px; margin: 20px auto;">
        <div class="encabezado-seccion">
            <h2>Creadores del Proyecto</h2>
            <span>Autoría de la bina</span>
        </div>
        <div class="datos-cuenta">
            <div><span>Integrante 1</span><strong>Fabian Emir Pineda Hernandez</strong></div>
            <div><span>Integrante 2</span><strong>Santiago Valentin Encarnacion Francisco</strong></div>
        </div>
    </section>
</main>
</body>
</html>
<?php
exit;
endif;

// ==========================================
// 5. FUNCIONES AUXILIARES Y OPERACIONES CRUD
// ==========================================
$usuario_id = (int)$_SESSION["usuario_id"];

function obtenerSaldo($conexion, $usuario_id) {
    $stmt = $conexion->prepare("SELECT saldo FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $resultado = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $resultado ? (float)$resultado["saldo"] : 0;
}

function registrarActividad($conexion, $usuario_id, $tipo, $descripcion, $monto) {
    $stmt = $conexion->prepare(
        "INSERT INTO movimientos (usuario_id, tipo, descripcion, monto) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("issd", $usuario_id, $tipo, $descripcion, $monto);
    $stmt->execute();
    $stmt->close();
}

function guardarContactoFrecuente($conexion, $usuario_id, $clabe, $alias) {
    $aliasLimpio = trim($alias);
    if ($aliasLimpio === "") {
        $aliasLimpio = "CLABE *" . substr($clabe, -4);
    }
    $stmt = $conexion->prepare(
        "INSERT INTO contactos_frecuentes (usuario_id, alias, clabe, veces_enviado)
         VALUES (?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE
             alias = IF(TRIM(?) <> '', TRIM(?), alias),
             veces_enviado = veces_enviado + 1"
    );
    $stmt->bind_param("issss", $usuario_id, $aliasLimpio, $clabe, $alias, $alias);
    $stmt->execute();
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    // CRUD (Update): Editar descripción de un movimiento
    if ($accion === "editar_movimiento") {
        $movId = (int)($_POST["movimiento_id"] ?? 0);
        $nuevaDesc = trim($_POST["descripcion"] ?? "");
        if ($movId <= 0 || $nuevaDesc === "") {
            $mensaje = "Escribe una descripción válida para actualizar el movimiento.";
            $tipo_mensaje = "error";
        } else {
            $stmt = $conexion->prepare(
                "UPDATE movimientos SET descripcion = ? WHERE id = ? AND usuario_id = ?"
            );
            $stmt->bind_param("sii", $nuevaDesc, $movId, $usuario_id);
            $stmt->execute();
            $afectadas = $stmt->affected_rows;
            $stmt->close();

            if ($afectadas > 0) {
                $mensaje = "Movimiento actualizado correctamente.";
            } else {
                $mensaje = "No se encontró el movimiento o no hubo cambios.";
                $tipo_mensaje = "error";
            }
        }
    }
    // CRUD (Delete + Reembolso): Cancelar operación, devolver fondos a la cuenta y borrar de la BD
    elseif ($accion === "reembolsar_movimiento") {
        $movId = (int)($_POST["movimiento_id"] ?? 0);
        if ($movId <= 0) {
            $mensaje = "Operación no válida para reembolso.";
            $tipo_mensaje = "error";
        } else {
            $conexion->begin_transaction();
            try {
                $stmtGet = $conexion->prepare(
                    "SELECT tipo, monto FROM movimientos WHERE id = ? AND usuario_id = ? FOR UPDATE"
                );
                $stmtGet->bind_param("ii", $movId, $usuario_id);
                $stmtGet->execute();
                $movRow = $stmtGet->get_result()->fetch_assoc();
                $stmtGet->close();

                if (!$movRow) {
                    throw new Exception("No se encontró la operación o ya fue reembolsada.");
                }

                $montoMov = (float)$movRow["monto"];
                $saldoActual = obtenerSaldo($conexion, $usuario_id);
                $ajusteSaldo = -$montoMov;

                if ($saldoActual + $ajusteSaldo < 0) {
                    throw new Exception("No tienes saldo suficiente para revertir este ingreso.");
                }

                $stmtSaldo = $conexion->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
                $stmtSaldo->bind_param("di", $ajusteSaldo, $usuario_id);
                $stmtSaldo->execute();
                $stmtSaldo->close();

                $stmtDel = $conexion->prepare("DELETE FROM movimientos WHERE id = ? AND usuario_id = ?");
                $stmtDel->bind_param("ii", $movId, $usuario_id);
                $stmtDel->execute();
                $stmtDel->close();

                $conexion->commit();

                if ($montoMov < 0) {
                    $mensaje = "Reembolso exitoso: se devolvieron $" . number_format(abs($montoMov), 2) . " MXN a tu cuenta y se eliminó la operación.";
                } else {
                    $mensaje = "Operación de ingreso cancelada: se ajustaron $" . number_format($montoMov, 2) . " MXN y se borró el registro.";
                }
            } catch (Exception $e) {
                $conexion->rollback();
                $mensaje = $e->getMessage();
                $tipo_mensaje = "error";
            }
        }
    }
    // CRUD (Update): Editar alias de contacto frecuente
    elseif ($accion === "editar_contacto") {
        $contactoId = (int)($_POST["contacto_id"] ?? 0);
        $nuevoAlias = trim($_POST["alias"] ?? "");
        if ($contactoId <= 0 || $nuevoAlias === "") {
            $mensaje = "Ingresa un alias válido para el contacto.";
            $tipo_mensaje = "error";
        } else {
            $stmt = $conexion->prepare(
                "UPDATE contactos_frecuentes SET alias = ? WHERE id = ? AND usuario_id = ?"
            );
            $stmt->bind_param("sii", $nuevoAlias, $contactoId, $usuario_id);
            $stmt->execute();
            $stmt->close();
            $mensaje = "Contacto frecuente actualizado.";
        }
    }
    // CRUD (Delete): Eliminar contacto frecuente
    elseif ($accion === "eliminar_contacto") {
        $contactoId = (int)($_POST["contacto_id"] ?? 0);
        if ($contactoId > 0) {
            $stmt = $conexion->prepare(
                "DELETE FROM contactos_frecuentes WHERE id = ? AND usuario_id = ?"
            );
            $stmt->bind_param("ii", $contactoId, $usuario_id);
            $stmt->execute();
            $stmt->close();
            $mensaje = "Contacto frecuente eliminado.";
        }
    }
    // CRUD (Create): Operaciones principales de saldo
    elseif ($accion === "ingresar" || $accion === "retirar" || $accion === "transferir" || $accion === "recargar" || $accion === "comprar") {
        $monto = isset($_POST["monto"]) ? (float)$_POST["monto"] : 0;

        if ($monto <= 0 || $monto > 100000) {
            $mensaje = "Ingresa una cantidad válida.";
            $tipo_mensaje = "error";
        } else {
            $conexion->begin_transaction();
            try {
                $saldo = obtenerSaldo($conexion, $usuario_id);

                if ($accion === "ingresar") {
                    $stmt = $conexion->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
                    $stmt->bind_param("di", $monto, $usuario_id);
                    $stmt->execute();
                    $stmt->close();
                    registrarActividad($conexion, $usuario_id, "Ingreso", "Ingreso de dinero a la cuenta", $monto);
                    $mensaje = "El ingreso de demostración se realizó correctamente.";
                } elseif ($accion === "retirar") {
                    if ($monto > $saldo) throw new Exception("No tienes saldo suficiente.");
                    $stmt = $conexion->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
                    $stmt->bind_param("di", $monto, $usuario_id);
                    $stmt->execute();
                    $stmt->close();
                    registrarActividad($conexion, $usuario_id, "Retiro", "Retiro de dinero (simulado)", -$monto);
                    $mensaje = "El retiro de demostración se realizó correctamente.";
                } elseif ($accion === "comprar") {
                    $concepto = trim($_POST["concepto"] ?? "Compra en Mercadito Campitos");
                    if ($concepto === "") $concepto = "Compra en Mercadito Campitos";
                    if ($monto > $saldo) throw new Exception("No tienes saldo suficiente para realizar esta compra.");
                    $stmt = $conexion->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
                    $stmt->bind_param("di", $monto, $usuario_id);
                    $stmt->execute();
                    $stmt->close();
                    registrarActividad($conexion, $usuario_id, "Compra", $concepto, -$monto);
                    $mensaje = "Compra registrada correctamente. Puedes solicitar reembolso en tu historial si lo deseas.";
                } elseif ($accion === "transferir") {
                    $contactoSeleccionado = trim($_POST["contacto_frecuente"] ?? "");
                    $clabeInput = trim($_POST["clabe"] ?? "");
                    $clabe = $clabeInput !== "" ? $clabeInput : $contactoSeleccionado;
                    $alias = trim($_POST["alias_contacto"] ?? "");

                    if (!preg_match('/^[0-9]{18}$/', $clabe)) throw new Exception("La CLABE debe contener 18 números.");
                    if ($monto > $saldo) throw new Exception("No tienes saldo suficiente.");

                    $stmt = $conexion->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
                    $stmt->bind_param("di", $monto, $usuario_id);
                    $stmt->execute();
                    $stmt->close();

                    guardarContactoFrecuente($conexion, $usuario_id, $clabe, $alias);
                    registrarActividad($conexion, $usuario_id, "Transferencia", "Transferencia simulada a CLABE " . $clabe, -$monto);
                    $mensaje = "La transferencia simulada quedó registrada.";
                } elseif ($accion === "recargar") {
                    $telefono = trim($_POST["telefono"] ?? "");
                    if (!preg_match('/^[0-9]{10}$/', $telefono)) throw new Exception("Escribe un teléfono de 10 dígitos.");
                    if ($monto > $saldo) throw new Exception("No tienes saldo suficiente.");
                    $stmt = $conexion->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
                    $stmt->bind_param("di", $monto, $usuario_id);
                    $stmt->execute();
                    $stmt->close();
                    registrarActividad($conexion, $usuario_id, "Recarga", "Recarga simulada al número " . $telefono, -$monto);
                    $mensaje = "La recarga de demostración quedó registrada.";
                }
                $conexion->commit();
            } catch (Exception $e) {
                $conexion->rollback();
                $mensaje = $e->getMessage();
                $tipo_mensaje = "error";
            }
        }
    }
}

// ==========================================
// 6. CONSULTAR DATOS ACTUALIZADOS PARA LA VISTA
// ==========================================
$consulta = $conexion->prepare("SELECT nombre, saldo, clabe, tarjeta_demo, nip_demo FROM usuarios WHERE id = ?");
$consulta->bind_param("i", $usuario_id);
$consulta->execute();
$usuario = $consulta->get_result()->fetch_assoc();
$consulta->close();

if (!$usuario) {
    header("Location: index.php?logout=1");
    exit;
}

$contactosStmt = $conexion->prepare(
    "SELECT id, alias, clabe, veces_enviado FROM contactos_frecuentes WHERE usuario_id = ? ORDER BY veces_enviado DESC, alias ASC"
);
$contactosStmt->bind_param("i", $usuario_id);
$contactosStmt->execute();
$contactos = $contactosStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$contactosStmt->close();

$historial = $conexion->prepare(
    "SELECT id, tipo, descripcion, monto, fecha FROM movimientos WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 20"
);
$historial->bind_param("i", $usuario_id);
$historial->execute();
$actividades = $historial->get_result();
$historial->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mercadito Campitos | Mi cuenta</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f4f6; color: #222; font-family: Arial, Helvetica, sans-serif; line-height: 1.4; }
        .barra { height: 64px; background: #181818; color: #fff; display: flex; align-items: center; justify-content: space-between; padding: 0 24px; border-bottom: 3px solid #e8721c; }
        .marca { color: #fff; text-decoration: none; font-size: 19px; font-weight: bold; }
        .marca b { font-weight: normal; color: #f28d3b; }
        .marca-icono { display: inline-flex; width: 28px; height: 28px; align-items: center; justify-content: center; background: #e8721c; border-radius: 6px; margin-right: 8px; font-size: 13px; color: #fff; }
        .usuario { font-size: 13px; color: #d4d4d4; }
        .usuario a { color: #f28d3b; text-decoration: none; }
        .contenedor { max-width: 1080px; margin: 28px auto; padding: 0 18px; }

        .bienvenida { background: #1f1f1f; color: #fff; border-radius: 8px; padding: 24px; display: flex; justify-content: space-between; align-items: center; gap: 20px; border: 1px solid #2e2e2e; }
        .sobre-titulo { font-size: 11px; letter-spacing: 1px; color: #f28d3b; font-weight: bold; margin: 0 0 6px; }
        .bienvenida h1 { font-size: 24px; margin: 0 0 6px; }
        .bienvenida p { color: #cfcfcf; margin: 0; font-size: 14px; }
        .saldo { min-width: 230px; background: #292929; border: 1px solid #3d3d3d; border-radius: 8px; padding: 15px 18px; display: flex; flex-direction: column; gap: 5px; }
        .saldo span { font-size: 12px; color: #bdbdbd; }
        .saldo strong { font-size: 25px; color: #fff; }
        .saldo small { font-size: 12px; color: #bdbdbd; font-weight: normal; }
        .saldo .etiqueta { color: #f29d52; font-size: 11px; }

        .seccion { margin-top: 22px; }
        .encabezado-seccion { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; gap: 10px; flex-wrap: wrap; }
        .encabezado-seccion h2 { font-size: 18px; margin: 0; color: #1c1c1c; }
        .encabezado-seccion span { font-size: 12px; color: #666; }

        .acciones { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
        .accion { min-height: 92px; background: #fff; border: 1px solid #dcdcdc; border-radius: 8px; color: #222; text-decoration: none; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; gap: 8px; padding: 14px; font-size: 13px; font-weight: bold; font-family: inherit; cursor: pointer; }
        .accion:hover { border-color: #e8721c; background: #fffaf6; }
        .icono { width: 28px; height: 28px; display: grid; place-items: center; border-radius: 6px; background: #fff0e3; color: #d96411; font-size: 16px; font-weight: bold; }

        .resumen { background: #fff; border: 1px solid #dcdcdc; border-radius: 8px; padding: 18px 20px; }
        .datos-cuenta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
        .datos-cuenta div { display: flex; flex-direction: column; gap: 4px; }
        .datos-cuenta span { font-size: 12px; color: #666; }
        .datos-cuenta strong { font-size: 14px; color: #222; overflow-wrap: anywhere; }

        .tabla-contenedor { background: #fff; border: 1px solid #dcdcdc; border-radius: 8px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 700px; }
        th, td { text-align: left; padding: 12px 14px; border-bottom: 1px solid #e9e9e9; font-size: 13px; }
        th { background: #f8f9fa; color: #555; font-weight: bold; }
        tr:last-child td { border-bottom: 0; }
        .positivo { color: #1e7a3e; font-weight: bold; }
        .negativo { color: #b83b28; font-weight: bold; }
        .vacio { text-align: center; color: #666; padding: 22px; }

        .alerta { padding: 12px 14px; background: #e8f5ec; border: 1px solid #b7dfc4; color: #1e6334; border-radius: 6px; margin-top: 16px; font-size: 13px; }
        .alerta-error { background: #fdeceb; border-color: #f3c2be; color: #9c2c22; }

        footer { text-align: center; color: #666; font-size: 12px; padding: 26px 0; }
        footer a { color: #d96411; text-decoration: none; }
        .pista-secreta { color: #666; cursor: pointer; user-select: none; padding: 0 2px; }
        .pista-secreta:hover { color: #222; }

        .modal { display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.55); z-index: 20; align-items: center; justify-content: center; padding: 16px; }
        .modal.activo { display: flex; }
        .modal-caja { background: #fff; border: 1px solid #d4d4d4; border-radius: 8px; width: 100%; max-width: 420px; padding: 22px; position: relative; }
        .modal-caja h2 { font-size: 19px; margin: 0 28px 6px 0; color: #1c1c1c; }
        .modal-caja p { font-size: 13px; color: #666; margin: 0 0 12px; }
        .cerrar { position: absolute; right: 14px; top: 10px; border: 0; background: none; font-size: 24px; color: #666; cursor: pointer; line-height: 1; }
        .cerrar:hover { color: #111; }
        .modal-caja form { display: flex; flex-direction: column; gap: 7px; margin-top: 10px; }
        label { font-size: 13px; color: #444; }
        .modal-caja input, .modal-caja select { padding: 10px 12px; border: 1px solid #c9c9c9; border-radius: 6px; font-size: 14px; font-family: inherit; width: 100%; margin-bottom: 6px; }
        input:focus, select:focus { outline: none; border-color: #e8721c; }
        .primario { background: #e8721c; border: 1px solid #cf6212; color: #fff; padding: 10px 14px; border-radius: 6px; font-weight: bold; font-size: 14px; cursor: pointer; }
        .primario:hover { background: #d46515; }

        .btn-tabla { padding: 6px 10px; border: 1px solid #c5c5c5; background: #f5f5f5; color: #222; border-radius: 5px; cursor: pointer; font-size: 12px; }
        .btn-tabla:hover { background: #e9e9e9; }
        .btn-reembolso { padding: 6px 10px; border: 1px solid #e2a49b; background: #fdeceb; color: #9c2c22; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: bold; }
        .btn-reembolso:hover { background: #fbd7d4; }
        .input-tabla { padding: 6px 8px; border: 1px solid #c9c9c9; border-radius: 5px; font-size: 12px; font-family: inherit; }

        .tarjeta-demo { background: #232323; color: #fff; border: 1px solid #3c3c3c; border-radius: 8px; padding: 18px; margin: 14px 0 10px; min-height: 145px; display: flex; flex-direction: column; justify-content: space-between; }
        .tarjeta-demo > span { font-size: 11px; color: #f29d52; letter-spacing: 1px; }
        .tarjeta-demo strong { font-size: 18px; letter-spacing: 2px; }
        .tarjeta-demo div { display: flex; justify-content: space-between; font-size: 11px; color: #ccc; }
        .dato-grande { font-size: 19px; color: #222; background: #f4f4f4; border: 1px solid #e0e0e0; padding: 12px; border-radius: 6px; overflow-wrap: anywhere; font-weight: bold; }
        .nota { font-size: 12px; color: #666; }

        .foto-easter { width: 100%; max-height: 420px; object-fit: cover; border-radius: 6px; border: 1px solid #dcdcdc; display: block; }

        @media (max-width: 900px) { .acciones { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 700px) {
            .contenedor { margin: 18px auto; padding: 0 14px; }
            .bienvenida { flex-direction: column; align-items: stretch; padding: 18px; }
            .saldo { min-width: 0; }
            .acciones { grid-template-columns: repeat(2, 1fr); }
            .datos-cuenta { grid-template-columns: 1fr; }
            .barra { padding: 0 14px; }
            .usuario { font-size: 11px; }
        }
    </style>
</head>
<body>
<header class="barra">
    <a class="marca" href="index.php"><span class="marca-icono">EP</span> Mercado <b>Campitos</b></a>
    <span class="usuario">
        Hola, <?= htmlspecialchars($usuario["nombre"]) ?> · <a href="#creadores">Creadores</a> · <a href="index.php?logout=1">Cerrar sesión</a>
    </span>
</header>

<main class="contenedor">
    <section class="bienvenida">
        <div>
            <p class="sobre-titulo">TU DINERO, EN UN SOLO LUGAR</p>
            <h1>Hola, <?= htmlspecialchars($usuario["nombre"]) ?></h1>
            <p>Administra tu cuenta, realiza compras y gestiona reembolsos de manera sencilla.</p>
        </div>
        <div class="saldo">
            <span>Dinero disponible</span>
            <strong>$<?= number_format((float)$usuario["saldo"], 2) ?> <small>MXN</small></strong>
            <span class="etiqueta">Proyecto Web Final · CRUD Completo</span>
        </div>
    </section>

    <?php if ($mensaje !== ""): ?>
        <div class="alerta <?= $tipo_mensaje === "error" ? "alerta-error" : "" ?>">
            <?= htmlspecialchars($mensaje) ?>
        </div>
    <?php endif; ?>

    <section class="seccion">
        <div class="encabezado-seccion">
            <h2>¿Qué quieres hacer?</h2>
            <span>Operaciones disponibles</span>
        </div>
        <div class="acciones">
            <button class="accion" data-modal="modal-ingresar"><span class="icono">+</span>Ingresar dinero</button>
            <button class="accion" data-modal="modal-comprar"><span class="icono">$</span>Registrar compra</button>
            <button class="accion" data-modal="modal-retirar"><span class="icono">-</span>Retirar</button>
            <button class="accion" data-modal="modal-transferir"><span class="icono">⇄</span>Transferencias</button>
            <button class="accion" data-modal="modal-recargar"><span class="icono">#</span>Recargar teléfono</button>
            <button class="accion" data-modal="modal-tarjeta"><span class="icono">[]</span>Ver tarjeta</button>
            <button class="accion" data-modal="modal-clabe"><span class="icono">@</span>Ver CLABE</button>
            <button class="accion" data-modal="modal-nip"><span class="icono">*</span>Buscar tu NIP</button>
            <a class="accion" href="#actividades"><span class="icono">↺</span>Reembolsos / Historial</a>
            <a class="accion" href="#creadores"><span class="icono">★</span>Creadores</a>
        </div>
    </section>

    <section class="seccion resumen">
        <div class="encabezado-seccion"><h2>Tu cuenta</h2><span>Información de demostración</span></div>
        <div class="datos-cuenta">
            <div><span>Nombre</span><strong><?= htmlspecialchars($usuario["nombre"]) ?></strong></div>
            <div><span>CLABE</span><strong><?= htmlspecialchars($usuario["clabe"]) ?></strong></div>
            <div><span>Tarjeta</span><strong>•••• •••• •••• <?= substr($usuario["tarjeta_demo"], -4) ?></strong></div>
        </div>
    </section>

    <section class="seccion" id="contactos">
        <div class="encabezado-seccion"><h2>Contactos frecuentes</h2><span>Gestionar alias o eliminar</span></div>
        <div class="tabla-contenedor">
            <table>
                <thead><tr><th>Alias</th><th>CLABE</th><th>Envíos</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php if (empty($contactos)): ?>
                    <tr><td colspan="4" class="vacio">Todavía no tienes contactos frecuentes.</td></tr>
                <?php else: foreach ($contactos as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c["alias"]) ?></td>
                        <td><?= htmlspecialchars($c["clabe"]) ?></td>
                        <td><?= (int)$c["veces_enviado"] ?></td>
                        <td>
                            <form method="POST" style="display:inline-flex; gap:6px; flex-wrap:wrap; margin:0;">
                                <input type="hidden" name="accion" value="editar_contacto">
                                <input type="hidden" name="contacto_id" value="<?= (int)$c["id"] ?>">
                                <input type="text" class="input-tabla" name="alias" value="<?= htmlspecialchars($c["alias"]) ?>" required style="max-width:140px;">
                                <button type="submit" class="btn-tabla">Guardar</button>
                            </form>
                            <form method="POST" style="display:inline; margin:0;">
                                <input type="hidden" name="accion" value="eliminar_contacto">
                                <input type="hidden" name="contacto_id" value="<?= (int)$c["id"] ?>">
                                <button type="submit" class="btn-tabla">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="seccion" id="actividades">
        <div class="encabezado-seccion">
            <h2>Últimos movimientos y Reembolsos</h2>
            <span>Edita la descripción o solicita reembolso para devolver fondos y borrar el registro</span>
        </div>
        <div class="tabla-contenedor">
            <table>
                <thead><tr><th>Actividad</th><th>Descripción</th><th>Fecha</th><th>Monto</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php if ($actividades->num_rows === 0): ?>
                    <tr><td colspan="5" class="vacio">Todavía no tienes movimientos registrados.</td></tr>
                <?php else: while ($mov = $actividades->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($mov["tipo"]) ?></strong></td>
                        <td><?= htmlspecialchars($mov["descripcion"]) ?></td>
                        <td><?= date("d/m/Y H:i", strtotime($mov["fecha"])) ?></td>
                        <td class="<?= $mov["monto"] >= 0 ? "positivo" : "negativo" ?>">
                            <?= $mov["monto"] >= 0 ? "+" : "-" ?>$<?= number_format(abs((float)$mov["monto"]), 2) ?>
                        </td>
                        <td>
                            <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                <form method="POST" style="display:inline-flex; gap:5px; margin:0;">
                                    <input type="hidden" name="accion" value="editar_movimiento">
                                    <input type="hidden" name="movimiento_id" value="<?= (int)$mov["id"] ?>">
                                    <input type="text" class="input-tabla" name="descripcion" value="<?= htmlspecialchars($mov["descripcion"]) ?>" required style="max-width:160px;">
                                    <button type="submit" class="btn-tabla">Actualizar</button>
                                </form>

                                <form method="POST" style="display:inline; margin:0;" onsubmit="return confirm('¿Deseas reembolsar/cancelar esta operación? Se devolverán los fondos y se borrará de la base de datos.');">
                                    <input type="hidden" name="accion" value="reembolsar_movimiento">
                                    <input type="hidden" name="movimiento_id" value="<?= (int)$mov["id"] ?>">
                                    <button type="submit" class="btn-reembolso">
                                        <?= $mov["monto"] < 0 ? "Reembolsar fondos" : "Cancelar ingreso" ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="seccion resumen" id="creadores">
        <div class="encabezado-seccion"><h2>Creadores del Proyecto Web</h2><span>Autoría de la bina</span></div>
        <div class="datos-cuenta" style="grid-template-columns: repeat(2, 1fr);">
            <div><span>Integrante 1</span><strong>Fabian Emir Pineda Hernandez</strong></div>
            <div><span>Integrante 2</span><strong>Santiago Valentin Encarnacion Francisco</strong></div>
        </div>
    </section>

    <footer>
        Mercadito Campitos · Desarrollado por <b>Fabian Emir Pineda Hernandez</b> y <b>Santiago Valentin Encarnacion Francisco</b> · <a href="#creadores">Creadores</a><span class="pista-secreta" id="disparador-secreto" title="">·</span>
    </footer>
</main>

<!-- ==========================================
     7. VENTANAS MODALES DE OPERACIONES
     ========================================== -->
<div class="modal" id="modal-ingresar">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>Ingresar dinero</h2>
        <p>Agrega saldo ficticio a tu cuenta.</p>
        <form method="POST">
            <input type="hidden" name="accion" value="ingresar">
            <label>Cantidad en pesos</label>
            <input type="number" name="monto" min="1" max="100000" step="0.01" required>
            <button class="primario">Confirmar ingreso</button>
        </form>
    </div>
</div>

<div class="modal" id="modal-comprar">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>Registrar compra</h2>
        <p>Realiza una compra con cargo a tu saldo disponible.</p>
        <form method="POST">
            <input type="hidden" name="accion" value="comprar">
            <label>Producto o concepto de compra</label>
            <input type="text" name="concepto" maxlength="100" placeholder="Ej. Audífonos, Despensa, Suscripción" required>
            <label>Monto de la compra ($ MXN)</label>
            <input type="number" name="monto" min="1" max="100000" step="0.01" required>
            <button class="primario">Pagar compra</button>
        </form>
    </div>
</div>

<div class="modal" id="modal-retirar">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>Retirar dinero</h2>
        <p>Se descontará del saldo de demostración.</p>
        <form method="POST">
            <input type="hidden" name="accion" value="retirar">
            <label>Cantidad en pesos</label>
            <input type="number" name="monto" min="1" step="0.01" required>
            <button class="primario">Confirmar retiro</button>
        </form>
    </div>
</div>

<div class="modal" id="modal-transferir">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>Realizar transferencia</h2>
        <p>Transferencia interna simulada; no envía dinero real.</p>
        <form method="POST">
            <input type="hidden" name="accion" value="transferir">

            <?php if (!empty($contactos)): ?>
                <label>Personas a las que más envías</label>
                <select name="contacto_frecuente" id="select-contacto-frecuente">
                    <option value="">-- Seleccionar contacto frecuente --</option>
                    <?php foreach ($contactos as $c): ?>
                        <option value="<?= htmlspecialchars($c["clabe"]) ?>">
                            <?= htmlspecialchars($c["alias"]) ?> (*<?= substr($c["clabe"], -4) ?> · <?= (int)$c["veces_enviado"] ?> envíos)
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <label>CLABE de destino (18 dígitos)</label>
            <input type="text" name="clabe" id="input-clabe-destino" maxlength="18" pattern="[0-9]{18}" required>

            <label>Nombre o alias para guardar en frecuentes (opcional)</label>
            <input type="text" name="alias_contacto" maxlength="80" placeholder="Ej. Mamá, Renta, Santiago">

            <label>Cantidad en pesos</label>
            <input type="number" name="monto" min="1" step="0.01" required>

            <button class="primario">Transferir</button>
        </form>
    </div>
</div>

<div class="modal" id="modal-recargar">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>Recargar teléfono</h2>
        <p>Registra una recarga ficticia.</p>
        <form method="POST">
            <input type="hidden" name="accion" value="recargar">
            <label>Número telefónico</label>
            <input type="tel" name="telefono" maxlength="10" pattern="[0-9]{10}" placeholder="10 dígitos" required>
            <label>Importe</label>
            <select name="monto">
                <option value="50">$50</option>
                <option value="100">$100</option>
                <option value="150">$150</option>
                <option value="200">$200</option>
            </select>
            <button class="primario">Confirmar recarga</button>
        </form>
    </div>
</div>

<div class="modal" id="modal-tarjeta">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>Mi tarjeta digital</h2>
        <div class="tarjeta-demo">
            <span>NARANJA WALLET</span>
            <strong>•••• •••• •••• <?= substr($usuario["tarjeta_demo"], -4) ?></strong>
            <div><span><?= htmlspecialchars($usuario["nombre"]) ?></span><span>DEMO</span></div>
        </div>
        <p class="nota">Tarjeta ficticia para presentación escolar. No se puede utilizar para compras reales.</p>
    </div>
</div>

<div class="modal" id="modal-clabe">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>Mi CLABE de demostración</h2>
        <p class="dato-grande"><?= htmlspecialchars($usuario["clabe"]) ?></p>
        <button class="primario copiar" data-copiar="<?= htmlspecialchars($usuario["clabe"]) ?>">Copiar CLABE</button>
        <p class="nota">No corresponde a una cuenta bancaria real.</p>
    </div>
</div>

<div class="modal" id="modal-nip">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>NIP de demostración</h2>
        <p class="dato-grande"><?= htmlspecialchars($usuario["nip_demo"]) ?></p>
        <p class="nota">Este NIP es ficticio. Nunca compartas el NIP de una tarjeta real.</p>
    </div>
</div>

<!-- Easter Egg -->
<div class="modal" id="modal-easter-egg">
    <div class="modal-caja">
        <button class="cerrar">×</button>
        <h2>Tacos Cruz Azul</h2>
        <p>Encontraste el easter egg.</p>
        <img src="tacos-cruz-azul.jpeg" alt="Tacos Cruz Azul" class="foto-easter">
    </div>
</div>

<!-- ==========================================
     8. JAVASCRIPT INTEGRADO
     ========================================== -->
<script>
document.querySelectorAll("[data-modal]").forEach((boton) => {
    boton.addEventListener("click", () => {
        const modal = document.getElementById(boton.dataset.modal);
        if (modal) modal.classList.add("activo");
    });
});

document.querySelectorAll(".cerrar").forEach((boton) => {
    boton.addEventListener("click", () => boton.closest(".modal").classList.remove("activo"));
});

document.querySelectorAll(".modal").forEach((modal) => {
    modal.addEventListener("click", (evento) => {
        if (evento.target === modal) modal.classList.remove("activo");
    });
});

document.querySelectorAll(".copiar").forEach((boton) => {
    boton.addEventListener("click", async () => {
        try {
            await navigator.clipboard.writeText(boton.dataset.copiar);
            boton.textContent = "¡Copiada!";
        } catch {
            boton.textContent = "No se pudo copiar";
        }
    });
});

const selectContacto = document.getElementById("select-contacto-frecuente");
const inputClabe = document.getElementById("input-clabe-destino");
if (selectContacto && inputClabe) {
    selectContacto.addEventListener("change", () => {
        if (selectContacto.value) {
            inputClabe.value = selectContacto.value;
        }
    });
}

const modalEaster = document.getElementById("modal-easter-egg");
const disparadorSecreto = document.getElementById("disparador-secreto");

if (disparadorSecreto && modalEaster) {
    disparadorSecreto.addEventListener("click", () => {
        modalEaster.classList.add("activo");
    });
}

document.addEventListener("keydown", (e) => {
    if (e.ctrlKey && e.shiftKey && e.key.toLowerCase() === "t" && modalEaster) {
        e.preventDefault();
        modalEaster.classList.toggle("activo");
    }
});
</script>
</body>
</html>
