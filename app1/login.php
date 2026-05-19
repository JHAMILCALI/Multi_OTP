<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema Bancario Seguro</title>
    <style>
        :root {
            --bg: #f3f7fb;
            --card: #ffffff;
            --text: #1b2a41;
            --muted: #5f6c80;
            --accent: #0f766e;
            --accent-dark: #115e59;
            --error-bg: #fee2e2;
            --error-text: #991b1b;
            --success-bg: #dcfce7;
            --success-text: #166534;
            --border: #d9e2ec;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text);
            background: radial-gradient(circle at top right, #dff3ef 0%, var(--bg) 45%);
            display: grid;
            place-items: center;
            padding: 20px;
        }

        .card {
            width: 100%;
            max-width: 420px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 12px 30px rgba(27, 42, 65, 0.1);
        }

        h1 {
            margin: 0 0 8px;
            font-size: 1.6rem;
        }

        .subtitle {
            margin: 0 0 20px;
            color: var(--muted);
            font-size: 0.95rem;
        }

        .badge {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-left: 8px;
        }

        .error {
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--error-bg);
            color: var(--error-text);
            font-size: 0.92rem;
        }

        .success {
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--success-bg);
            color: var(--success-text);
            font-size: 0.92rem;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            font-weight: 600;
            font-size: 0.92rem;
        }

        input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.2s ease;
        }

        input:focus { border-color: var(--accent); }

        button {
            width: 100%;
            margin-top: 18px;
            border: none;
            border-radius: 10px;
            padding: 11px;
            background: var(--accent);
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        button:hover { background: var(--accent-dark); }

        .info {
            margin-top: 16px;
            padding: 10px;
            background: #f0f9ff;
            border-left: 4px solid #0284c7;
            border-radius: 4px;
            font-size: 0.85rem;
            color: #0c4a6e;
        }

        .test-users {
            margin-top: 14px;
            padding: 10px;
            background: #fffbeb;
            border-left: 4px solid #d97706;
            border-radius: 4px;
            font-size: 0.85rem;
            color: #78350f;
        }

        .test-users strong { display: block; margin-bottom: 6px; }
        .test-users p { margin: 4px 0; }
    </style>
</head>
<body>

<main class="card">
    <h1>Acceso al Sistema <span class="badge">2FA Activo</span></h1>
    <p class="subtitle">Autenticación con doble factor de seguridad</p>

    <?php if (isset($_GET['error'])): ?>
        <div class="error">
            <?php
            $error = $_GET['error'];
            if ($error === '1') {
                echo '❌ Usuario o contraseña incorrectos.';
            } elseif ($error === '2') {
                echo '❌ Completa todos los campos.';
            } elseif ($error === '3') {
                echo '❌ Usuario no encontrado.';
            } else {
                echo '❌ Error de autenticación.';
            }
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="success">
            ✅ Credenciales válidas. Ingresa tu código OTP para continuar.
        </div>
    <?php endif; ?>

    <!-- FORMULARIO DE LOGIN (credenciales) -->
    <?php if (!isset($_SESSION['pending_otp_user'])): ?>
        <form method="POST" action="auth.php" autocomplete="off">
            <label for="usuario">Usuario</label>
            <input id="usuario" type="text" name="usuario" placeholder="ej: admin" required autofocus>

            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password" placeholder="Tu contraseña" required>

            <button type="submit" name="step" value="credentials">Siguiente</button>
        </form>

        <div class="info">
            🔒 Este sistema utiliza <strong>autenticación de doble factor (2FA)</strong> para proteger tu cuenta.
        </div>

        <div class="test-users">
            <strong>👤 Usuarios de prueba:</strong>
            <p><strong>admin</strong> / <strong>admin</strong></p>
            <p><strong>ccuenca</strong> / <strong>ccuenca</strong></p>
        </div>
    <?php endif; ?>
</main>

</body>
</html>

