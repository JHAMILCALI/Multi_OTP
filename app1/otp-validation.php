<?php
session_start();

// Verificar que el usuario está en proceso de OTP
if (!isset($_SESSION['pending_otp_user'])) {
    header("Location: login.php");
    exit();
}

$usuario = $_SESSION['pending_otp_user'];
$intentos = $_SESSION['otp_attempts'] ?? 0;
$max_intentos = $_SESSION['otp_max_attempts'] ?? 3;
$intentos_restantes = $max_intentos - $intentos;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validación OTP - Sistema Bancario</title>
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
            --warning-bg: #fef3c7;
            --warning-text: #92400e;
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

        .user-info {
            background: #f0f9ff;
            border-left: 4px solid #0284c7;
            padding: 10px 12px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 0.9rem;
        }

        .error {
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--error-bg);
            color: var(--error-text);
            font-size: 0.92rem;
        }

        .warning {
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--warning-bg);
            color: var(--warning-text);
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
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 1.2rem;
            outline: none;
            transition: border-color 0.2s ease;
            letter-spacing: 0.3em;
            text-align: center;
        }

        input:focus { 
            border-color: var(--accent);
        }

        input::placeholder {
            letter-spacing: normal;
        }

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

        .info-box {
            margin-top: 16px;
            padding: 12px;
            background: #f0f9ff;
            border-left: 4px solid #0284c7;
            border-radius: 4px;
            font-size: 0.85rem;
            color: #0c4a6e;
            line-height: 1.5;
        }

        .back-link {
            margin-top: 14px;
            text-align: center;
        }

        .back-link a {
            color: var(--accent);
            text-decoration: none;
            font-size: 0.9rem;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        .attempt-counter {
            font-weight: 700;
            color: var(--error-text);
        }
    </style>
</head>
<body>

<main class="card">
    <h1>🔐 Validación OTP</h1>
    <p class="subtitle">Completa el segundo factor de autenticación</p>

    <div class="user-info">
        👤 Usuario: <strong><?php echo htmlspecialchars($usuario); ?></strong>
    </div>

    <?php if (isset($_GET['error'])): ?>
        <?php if ($_GET['error'] === '1'): ?>
            <div class="error">
                ❌ Ingresa un código OTP válido (6 dígitos).
            </div>
        <?php elseif ($_GET['error'] === '2'): ?>
            <div class="error">
                ❌ Código OTP incorrecto.
                <div class="attempt-counter">
                    Intentos restantes: <?php echo $intentos_restantes; ?>/<?php echo $max_intentos; ?>
                </div>
            </div>
        <?php elseif ($_GET['error'] === '3'): ?>
            <div class="warning">
                ⚠️ Código OTP expirado. Por favor, ingresa el nuevo código.
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($intentos_restantes <= 1): ?>
        <div class="warning">
            ⚠️ Te queda <strong><?php echo $intentos_restantes; ?></strong> intento. Si fallas, deberás iniciar sesión nuevamente.
        </div>
    <?php endif; ?>

    <form method="POST" action="auth.php" autocomplete="off">
        <label for="otp">Código OTP</label>
        <input 
            id="otp" 
            type="text" 
            name="otp" 
            pattern="\d{6}" 
            maxlength="6"
            placeholder="000000"
            required 
            autofocus
            inputmode="numeric"
        >

        <input type="hidden" name="step" value="otp">

        <button type="submit">Validar</button>
    </form>

    <div class="info-box">
        <strong>ℹ️ Información:</strong>
        <ul style="margin: 6px 0; padding-left: 20px;">
            <li>Ingresa el código de 6 dígitos de tu aplicación de autenticación (Google Authenticator, Authy, etc.)</li>
            <li>El código expira en 30 segundos</li>
            <li>Tienes <strong><?php echo $intentos_restantes; ?> intento(s)</strong> restante(s)</li>
        </ul>
    </div>

    <div class="back-link">
        <a href="login.php">← Volver al login</a>
    </div>
</main>

</body>
</html>
