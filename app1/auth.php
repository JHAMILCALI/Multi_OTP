<?php
session_start();
require_once "conexion.php";
require_once "logs.php";

$auditor = new AuditoriaLogger($conn);

// PASO 1: Validar credenciales (usuario y contraseña)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['step']) && $_POST['step'] === 'credentials') {
    $usuario = isset($_POST["usuario"]) ? trim($_POST["usuario"]) : "";
    $passwordPlano = isset($_POST["password"]) ? $_POST["password"] : "";

    if ($usuario === "" || $passwordPlano === "") {
        $auditor->loginFallido($usuario, 'Campos incompletos');
        header("Location: login.php?error=2");
        exit();
    }

    $password = sha1($passwordPlano);

    $stmt = $conn->prepare("SELECT id, usuario FROM usuarios WHERE usuario = ? AND password = ?");
    $stmt->bind_param("ss", $usuario, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Credenciales correctas - Pasar a validación OTP
        $_SESSION['pending_otp_user'] = $usuario;
        $_SESSION['pending_otp_id'] = $row['id'];
        $_SESSION['otp_attempts'] = 0;
        $_SESSION['otp_max_attempts'] = 3;
        
        $auditor->registrar(
            'login',
            'validar_credenciales',
            'exitoso',
            'Credenciales válidas, esperando OTP',
            ['usuario' => $usuario]
        );
        
        header("Location: otp-validation.php");
        exit();
    }

    // Credenciales incorrectas
    $auditor->loginFallido($usuario, 'Credenciales inválidas');
    header("Location: login.php?error=1");
    exit();
}

// PASO 2: Validar OTP
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['step']) && $_POST['step'] === 'otp') {
    if (!isset($_SESSION['pending_otp_user'])) {
        header("Location: login.php");
        exit();
    }

    $usuario = $_SESSION['pending_otp_user'];
    $otp = isset($_POST['otp']) ? trim($_POST['otp']) : "";

    if ($otp === "") {
        $_SESSION['otp_attempts']++;
        header("Location: otp-validation.php?error=1");
        exit();
    }

    // Validar OTP con MultiOTP via ws.php
    $ws_response = validarOTPconMultiOTP($usuario, $otp);

    if ($ws_response['ok']) {
        // OTP válido - Login exitoso
        $_SESSION["usuario"] = $usuario;
        $_SESSION["usuario_id"] = $_SESSION['pending_otp_id'];
        
        // Limpiar variables de OTP
        unset($_SESSION['pending_otp_user']);
        unset($_SESSION['pending_otp_id']);
        unset($_SESSION['otp_attempts']);
        unset($_SESSION['otp_max_attempts']);
        
        $auditor->loginExitoso($usuario);
        $auditor->otpExitoso($usuario);
        
        header("Location: dashboard.php");
        exit();
    } else {
        // OTP inválido
        $_SESSION['otp_attempts']++;
        
        if ($_SESSION['otp_attempts'] >= $_SESSION['otp_max_attempts']) {
            // Máximos intentos alcanzados
            $auditor->registrar(
                'login',
                'validar_otp',
                'fallido',
                'Máximo de intentos de OTP alcanzado',
                ['usuario' => $usuario, 'intentos' => $_SESSION['otp_attempts']],
                null,
                'otp_bloqueado'
            );
            
            session_destroy();
            header("Location: login.php?error=4");
            exit();
        }
        
        $auditor->otpFallido($usuario, $_SESSION['otp_attempts']);
        header("Location: otp-validation.php?error=2");
        exit();
    }
}

/**
 * Función auxiliar para validar OTP con MultiOTP
 */
function validarOTPconMultiOTP($usuario, $otp) {
    require_once __DIR__ . '/ws.php';
    return validarOTPviaHTTP($usuario, $otp);
}

header("Location: login.php");
exit();
?>
