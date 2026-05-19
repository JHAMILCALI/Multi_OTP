<?php
/**
 * Web Service para validación de OTP con MultiOTP
 * Compatible con Docker (Linux)
 */

function validarOTPviaHTTP($user, $otp) {
    $base = rtrim(getenv('MULTIOTP_URL') ?: 'https://multiotp', '/');
    $url = $base . '/check-otp.php?user=' . urlencode($user) . '&otp=' . urlencode($otp);

    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'ignore_errors' => true
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        return [
            'ok' => false,
            'code' => 503,
            'message' => 'No se pudo conectar con MultiOTP',
            'raw' => 'Connection error'
        ];
    }

    $code = trim($response);
    return [
        'ok' => ($code === '0'),
        'code' => (int) $code,
        'message' => ($code === '0') ? 'OTP válido' : 'OTP inválido o usuario no existe',
        'raw' => $code
    ];
}

// Solo ejecutar como endpoint HTTP directo
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    header('Content-Type: application/json; charset=utf-8');

    $user = isset($_REQUEST['user']) ? trim((string) $_REQUEST['user']) : '';
    $otp = isset($_REQUEST['otp']) ? trim((string) $_REQUEST['otp']) : '';

    if ($user === '' || $otp === '') {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'code' => 400,
            'message' => 'Parametros incompletos: user y otp son requeridos.'
        ]);
        exit;
    }

    $resultado = validarOTPviaHTTP($user, $otp);
    http_response_code($resultado['ok'] ? 200 : 401);
    echo json_encode($resultado);
}
