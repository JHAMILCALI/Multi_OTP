<?php
session_start();
require_once "conexion.php";
require_once "logs.php";

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit();
}

$auditor = new AuditoriaLogger($conn);

// Obtener estadísticas de auditoría
$eventos_hoy = $conn->query("SELECT COUNT(*) as cnt FROM auditoria WHERE DATE(fecha_hora) = CURDATE() AND usuario = '" . $conn->real_escape_string($_SESSION['usuario']) . "'")->fetch_assoc()['cnt'];
$fallos_hoy = $conn->query("SELECT COUNT(*) as cnt FROM auditoria WHERE DATE(fecha_hora) = CURDATE() AND usuario = '" . $conn->real_escape_string($_SESSION['usuario']) . "' AND resultado = 'fallido'")->fetch_assoc()['cnt'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Bancario Seguro</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f7fb;
            color: #1b2a41;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        header {
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        h1 {
            margin: 0;
            font-size: 1.8rem;
            color: #0f766e;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-badge {
            background: #dcfce7;
            color: #166534;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .card {
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .card h2 {
            margin-top: 0;
            font-size: 1.3rem;
            color: #0f766e;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card p {
            margin: 12px 0;
            color: #5f6c80;
            line-height: 1.6;
        }

        .module-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin: 16px 0;
        }

        .module-link {
            display: block;
            padding: 16px;
            background: linear-gradient(135deg, #0f766e 0%, #115e59 100%);
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            text-align: center;
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
        }

        .module-link:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(15, 118, 110, 0.2);
        }

        .module-link.secondary {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        }

        .module-link.secondary:hover {
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
        }

        .module-link.danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .module-link.danger:hover {
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin: 16px 0;
        }

        .stat {
            background: #f0f9ff;
            padding: 12px;
            border-radius: 8px;
            border-left: 4px solid #0284c7;
        }

        .stat-number {
            font-size: 1.6rem;
            font-weight: 700;
            color: #0f766e;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #5f6c80;
            margin-top: 4px;
        }

        .info-box {
            background: #fffbeb;
            border-left: 4px solid #d97706;
            padding: 12px;
            border-radius: 6px;
            margin: 12px 0;
            font-size: 0.9rem;
            color: #78350f;
        }

        .success-box {
            background: #dcfce7;
            border-left: 4px solid #16a34a;
            padding: 12px;
            border-radius: 6px;
            margin: 12px 0;
            font-size: 0.9rem;
            color: #166534;
        }

        .button-group {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        button {
            padding: 10px 20px;
            background: #0f766e;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.2s;
        }

        button:hover {
            background: #115e59;
        }

        button.danger {
            background: #dc2626;
        }

        button.danger:hover {
            background: #b91c1c;
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <div>
            <h1>🏦 Sistema Bancario Seguro</h1>
            <p style="margin: 8px 0 0 0; color: #5f6c80;">Con autenticación de doble factor (2FA) y auditoría completa</p>
        </div>
        <div class="user-info">
            <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION["usuario"]); ?></span>
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="danger" style="margin: 0;">Cerrar Sesión</button>
            </form>
        </div>
    </header>

    <div class="grid">
        <!-- Bienvenida y estado -->
        <div class="card">
            <h2>🎉 ¡Bienvenido!</h2>
            <?php if (isset($_GET['error']) && $_GET['error'] === 'acceso_denegado'): ?>
            <div style="background: #fee2e2; border-left: 4px solid #dc2626; padding: 12px; border-radius: 6px; margin-bottom: 12px; font-size: 0.9rem; color: #7f1d1d;">
                ❌ <strong>Acceso denegado:</strong> Solo el administrador puede acceder a este módulo.
            </div>
            <?php endif; ?>
            <div class="success-box">
                ✅ Has iniciado sesión con seguridad usando autenticación de dos factores.
            </div>
            <p>Este sistema implementa:</p>
            <ul>
                <li>✅ Autenticación de doble factor (2FA) en login</li>
                <li>✅ Validación OTP en acciones críticas</li>
                <li>✅ Registro completo de auditoría</li>
                <li>✅ Cifrado y protección de datos</li>
            </ul>
        </div>

        <!-- Estadísticas de sesión -->
        <div class="card">
            <h2>📊 Tu Actividad Hoy</h2>
            <div class="stats">
                <div class="stat">
                    <div class="stat-number"><?php echo $eventos_hoy; ?></div>
                    <div class="stat-label">Eventos Registrados</div>
                </div>
                <div class="stat">
                    <div class="stat-number"><?php echo $fallos_hoy; ?></div>
                    <div class="stat-label">Intentos Fallidos</div>
                </div>
            </div>
            <div class="info-box">
                ℹ️ Todos tus eventos se registran en la auditoría del sistema para máxima seguridad y trazabilidad.
            </div>
        </div>
    </div>

    <!-- Módulos de la aplicación -->
    <div class="card">
        <h2>📋 Módulos Disponibles</h2>

        <h3 style="margin-top: 20px; color: #1b2a41;">Gestión Bancaria</h3>
        <div class="module-grid">
            <?php if ($_SESSION["usuario"] === "admin"): ?>
            <a href="usuarios.php" class="module-link">
                👥 Gestionar Usuarios<br>
                <small style="font-size: 0.8rem; opacity: 0.9;">(ABM de cuentas)</small>
            </a>
            <?php endif; ?>
            <a href="transferencias.php" class="module-link">
                💸 Transferencias<br>
                <small style="font-size: 0.8rem; opacity: 0.9;">(Transacciones)</small>
            </a>
        </div>

        <h3 style="margin-top: 20px; color: #1b2a41;">Administración y Seguridad</h3>
        <div class="module-grid">
            <?php if ($_SESSION["usuario"] === "admin"): ?>
            <a href="logs-viewer.php" class="module-link secondary">
                🔍 Ver Auditoría<br>
                <small style="font-size: 0.8rem; opacity: 0.9;">(Logs y eventos)</small>
            </a>
            <?php endif; ?>
            <a href="logout.php" class="module-link danger">
                🚪 Cerrar Sesión<br>
                <small style="font-size: 0.8rem; opacity: 0.9;">(Logout)</small>
            </a>
        </div>
    </div>

    <!-- Información de seguridad -->
    <div class="card">
        <h2>🔒 Información de Seguridad</h2>
        <p><strong>Sesión ID:</strong> <code style="background: #f3f4f6; padding: 2px 6px; border-radius: 3px;"><?php echo htmlspecialchars(session_id()); ?></code></p>
        <p><strong>IP Registrada:</strong> <code style="background: #f3f4f6; padding: 2px 6px; border-radius: 3px;"><?php echo $_SERVER['REMOTE_ADDR'] ?? 'DESCONOCIDA'; ?></code></p>
        <p><strong>Navegador:</strong> <code style="background: #f3f4f6; padding: 2px 6px; border-radius: 3px; font-size: 0.8rem;"><?php echo htmlspecialchars(substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 50)); ?>...</code></p>
        <div class="info-box">
            🔐 Cada acción que realices será registrada en los logs de auditoría para mantener un registro completo y seguro de todas las operaciones.
        </div>
    </div>
</div>

</body>
</html>

