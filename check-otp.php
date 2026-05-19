<?php
/**
 * API interna para validar OTP contra MultiOTP (solo red Docker).
 * Respuesta: "0" = válido, cualquier otro número = código de error MultiOTP.
 */
header('Content-Type: text/plain; charset=utf-8');

$user = isset($_GET['user']) ? trim((string) $_GET['user']) : '';
$otp = isset($_GET['otp']) ? trim((string) $_GET['otp']) : '';

if ($user === '' || $otp === '') {
    http_response_code(400);
    echo '98';
    exit;
}

$bin = '/usr/local/bin/multiotp/multiotp.php';
if (!is_file($bin)) {
    http_response_code(500);
    echo '98';
    exit;
}

$cmd = 'php ' . escapeshellarg($bin) . ' ' . escapeshellarg($user) . ' ' . escapeshellarg($otp) . ' 2>&1';
exec($cmd, $output, $exitCode);

http_response_code($exitCode === 0 ? 200 : 401);
echo (string) (int) $exitCode;
