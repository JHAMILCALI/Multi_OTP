<?php
/**
 * Clase para registro de auditoría
 * Registra todos los eventos del sistema para trazabilidad
 */

class AuditoriaLogger {
    private $conn;
    private $usuario;
    private $id_sesion;
    private $direccion_ip;
    private $user_agent;

    public function __construct($conexion) {
        $this->conn = $conexion;
        $this->usuario = $_SESSION['usuario'] ?? null;
        $this->id_sesion = session_id();
        $this->direccion_ip = $this->obtenerIP();
        $this->user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * Obtener IP real del cliente
     */
    private function obtenerIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'DESCONOCIDA';
        }
    }

    /**
     * Registrar un evento de auditoría
     */
    public function registrar($modulo, $accion, $resultado, $descripcion, $datos_relevantes = [], $id_registro = null, $tipo_evento = 'normal') {
        $stmt = $this->conn->prepare("
            INSERT INTO auditoria (
                usuario, id_sesion, direccion_ip, user_agent, 
                modulo, accion, resultado, descripcion, 
                datos_relevantes, id_registro_afectado, tipo_evento, intento_fallido
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $datos_json = json_encode($datos_relevantes);
        $intento_fallido = ($resultado === 'fallido') ? 1 : 0;

        $stmt->bind_param(
            "ssssssssssii",
            $this->usuario,
            $this->id_sesion,
            $this->direccion_ip,
            $this->user_agent,
            $modulo,
            $accion,
            $resultado,
            $descripcion,
            $datos_json,
            $id_registro,
            $tipo_evento,
            $intento_fallido
        );

        return $stmt->execute();
    }

    // Métodos de conveniencia para eventos comunes

    public function loginExitoso($usuario) {
        return $this->registrar(
            'login',
            'iniciar_sesion',
            'exitoso',
            "Inicio de sesión exitoso del usuario: $usuario",
            ['usuario' => $usuario],
            null,
            'login_exitoso'
        );
    }

    public function loginFallido($usuario, $razon = 'Credenciales incorrectas') {
        return $this->registrar(
            'login',
            'iniciar_sesion',
            'fallido',
            "Intento de login fallido: $razon",
            ['usuario' => $usuario, 'razon' => $razon],
            null,
            'login_fallido'
        );
    }

    public function otpExitoso($usuario) {
        return $this->registrar(
            'login',
            'validar_otp',
            'exitoso',
            "OTP validado correctamente",
            ['usuario' => $usuario],
            null,
            'otp_exitoso'
        );
    }

    public function otpFallido($usuario, $intento = 1) {
        return $this->registrar(
            'login',
            'validar_otp',
            'fallido',
            "OTP inválido - Intento: $intento",
            ['usuario' => $usuario, 'intento' => $intento],
            null,
            'otp_fallido'
        );
    }

    public function cuentaCreada($usuario_id, $numero_cuenta, $tipo) {
        return $this->registrar(
            'usuarios',
            'crear_cuenta',
            'exitoso',
            "Nueva cuenta bancaria creada",
            [
                'usuario_id' => $usuario_id,
                'numero_cuenta' => $numero_cuenta,
                'tipo_cuenta' => $tipo
            ],
            $usuario_id,
            'cuenta_creada'
        );
    }

    public function cuentaModificada($usuario_id, $cambios) {
        return $this->registrar(
            'usuarios',
            'modificar_cuenta',
            'exitoso',
            "Datos de cuenta modificados",
            ['usuario_id' => $usuario_id, 'cambios' => $cambios],
            $usuario_id,
            'cuenta_modificada'
        );
    }

    public function cuentaEliminada($usuario_id, $numero_cuenta) {
        return $this->registrar(
            'usuarios',
            'eliminar_cuenta',
            'exitoso',
            "Cuenta bancaria eliminada",
            [
                'usuario_id' => $usuario_id,
                'numero_cuenta' => $numero_cuenta
            ],
            $usuario_id,
            'cuenta_eliminada'
        );
    }

    public function transferenciaRealizada($origen_id, $destino_id, $monto) {
        return $this->registrar(
            'transferencias',
            'ejecutar_transferencia',
            'exitoso',
            "Transferencia bancaria realizada",
            [
                'origen_id' => $origen_id,
                'destino_id' => $destino_id,
                'monto' => $monto
            ],
            $origen_id,
            'transferencia_exitosa'
        );
    }

    public function transferenciaRechazada($origen_id, $destino_id, $monto, $razon) {
        return $this->registrar(
            'transferencias',
            'ejecutar_transferencia',
            'fallido',
            "Transferencia rechazada: $razon",
            [
                'origen_id' => $origen_id,
                'destino_id' => $destino_id,
                'monto' => $monto,
                'razon' => $razon
            ],
            $origen_id,
            'transferencia_rechazada'
        );
    }

    public function accesoNoAutorizado($modulo, $accion) {
        return $this->registrar(
            $modulo,
            $accion,
            'fallido',
            "Intento de acceso no autorizado",
            ['modulo' => $modulo, 'accion' => $accion],
            null,
            'acceso_no_autorizado'
        );
    }

    public function errorSistema($modulo, $error) {
        return $this->registrar(
            $modulo,
            'error',
            'fallido',
            "Error del sistema: $error",
            ['error' => $error],
            null,
            'error_sistema'
        );
    }
}
?>
