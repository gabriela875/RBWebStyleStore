<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Para recuperar contrasena guardo el token SOLO como hash; lo dejo valido 30 minutos y de un solo uso.

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../libs/PHPMailer/cargar.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

define('MINUTOS_EXPIRA_TOKEN', 30);

// Por seguridad, si el correo no existe no lo revelo: respondo igual que si existiera
// pero internamente marco 'noexiste' para no crear ningun token.
function generarRecuperacion($pdo, $correo) {
    $stmt = $pdo->prepare("SELECT id_Empleado, Nombre FROM empleados WHERE Correo = :correo");
    $stmt->execute([':correo' => $correo]);
    $empleado = $stmt->fetch();

    if (!$empleado) {
        return ['estado' => 'noexiste', 'enlace' => null];
    }

    // Mando el token en claro por correo pero solo guardo su hash en la base
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expira = date('Y-m-d H:i:s', time() + MINUTOS_EXPIRA_TOKEN * 60);

    $pdo->prepare("INSERT INTO password_reset (id_Empleado, Token_hash, Expira, Usado)
                   VALUES (:id, :hash, :expira, 0)")
        ->execute([':id' => $empleado['id_Empleado'], ':hash' => $tokenHash, ':expira' => $expira]);

    $base = defined('URL_BASE') ? URL_BASE : '';
    $enlace = $base . '/restablecer.php?token=' . $token;

    $enviado = enviarCorreoRecuperacion($correo, $empleado['Nombre'], $enlace);

    if ($enviado) {
        return ['estado' => 'enviado', 'enlace' => null];
    }

    // Si no pude enviar el correo y estoy en modo desarrollo, devuelvo el enlace para mostrarlo en pantalla
    if (defined('MODO_DESARROLLO') && MODO_DESARROLLO) {
        return ['estado' => 'mostrar', 'enlace' => $enlace];
    }

    // En produccion sin correo configurado no puedo seguir
    return ['estado' => 'error', 'enlace' => null];
}

function enviarCorreoRecuperacion($para, $nombre, $enlace) {
    // Si no hay correo configurado no intento enviar, asi cae al modo desarrollo
    if (!defined('CORREO_USUARIO') || CORREO_USUARIO === '' || CORREO_USUARIO === 'tucorreo@gmail.com') {
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = CORREO_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = CORREO_USUARIO;
        $mail->Password   = CORREO_CONTRASENA;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = CORREO_PUERTO;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(CORREO_REMITENTE, CORREO_NOMBRE);
        $mail->addAddress($para, $nombre);
        $mail->isHTML(true);
        $mail->Subject = 'Recuperación de contraseña - StyleStore';
        $mail->Body = '<p>Hola ' . htmlspecialchars($nombre) . ',</p>'
            . '<p>Solicitaste restablecer tu contraseña. Haz clic en el siguiente enlace '
            . '(válido por 30 minutos y de un solo uso):</p>'
            . '<p><a href="' . $enlace . '">' . $enlace . '</a></p>'
            . '<p>Si no fuiste tú, ignora este mensaje.</p>';
        $mail->AltBody = 'Para restablecer tu contraseña abre este enlace (válido 30 min): ' . $enlace;

        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        return false; // asi el modo desarrollo muestra el enlace en pantalla
    }
}

// Reviso que el token siga siendo valido: sin usar y sin expirar.
function validarToken($pdo, $token) {
    if (!$token) {
        return null;
    }
    $tokenHash = hash('sha256', $token);
    $stmt = $pdo->prepare("SELECT id_Reset, id_Empleado FROM password_reset
                           WHERE Token_hash = :hash AND Usado = 0 AND Expira > NOW()");
    $stmt->execute([':hash' => $tokenHash]);
    $fila = $stmt->fetch();
    return $fila ?: null;
}

// Cambio la contrasena con un token valido y lo marco como usado para que no sirva otra vez.
function restablecerConToken($pdo, $token, $nuevaContrasena) {
    $reset = validarToken($pdo, $token);
    if (!$reset) {
        throw new Exception('El enlace no es válido o ya expiró. Solicita uno nuevo.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE empleados SET Contrasena = :hash WHERE id_Empleado = :id")
            ->execute([
                ':hash' => password_hash($nuevaContrasena, PASSWORD_DEFAULT),
                ':id'   => $reset['id_Empleado'],
            ]);
        $pdo->prepare("UPDATE password_reset SET Usado = 1 WHERE id_Reset = :id")
            ->execute([':id' => $reset['id_Reset']]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}
