<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Login, intentos fallidos, bloqueo y desbloqueo. Las contrasenas las verifico con password_verify.

require_once __DIR__ . '/../config/conexion.php';

define('MAX_INTENTOS', 5);

// Traigo tambien el nombre del cargo y los estados del empleado en una sola consulta.
function buscarEmpleadoPorUsuario($pdo, $usuario) {
    $sql = "SELECT e.*, c.Tipo AS Cargo,
                   ee.Nombre AS EstadoEmpleado, eb.Nombre AS EstadoBloqueo
            FROM empleados e
            JOIN cargo c            ON c.id_Cargo = e.id_Cargo
            JOIN estado_empleado ee ON ee.id_Estado_Emp = e.id_Estado_Emp
            JOIN estado_bloqueo eb  ON eb.id_Estado_Bloq = e.id_Estado_Bloq
            WHERE e.Usuario = :usuario";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':usuario' => $usuario]);
    $fila = $stmt->fetch();
    return $fila ?: null;
}

function intentarLogin($pdo, $usuario, $contrasena) {
    $empleado = buscarEmpleadoPorUsuario($pdo, $usuario);

    if ($empleado === null) {
        throw new Exception('El usuario no existe en el sistema');
    }

    if ($empleado['EstadoBloqueo'] === 'Bloqueado') {
        throw new Exception('La cuenta está bloqueada. Contacte al Administrador para desbloquearla');
    }

    if ($empleado['EstadoEmpleado'] !== 'Activo') {
        throw new Exception('El empleado está inactivo y no puede iniciar sesión');
    }

    if (!password_verify($contrasena, $empleado['Contrasena'])) {
        registrarIntentoFallido($pdo, $empleado);
        // Vuelvo a leer para saber si este intento ya dejo la cuenta bloqueada
        $actual = buscarEmpleadoPorUsuario($pdo, $usuario);
        if ($actual && $actual['EstadoBloqueo'] === 'Bloqueado') {
            throw new Exception('La cuenta ha sido bloqueada por demasiados intentos fallidos');
        }
        throw new Exception('Contraseña incorrecta');
    }

    // Si entra bien reinicio el contador de intentos fallidos
    $pdo->prepare("UPDATE empleados SET Intentos_fallidos = 0 WHERE id_Empleado = :id")
        ->execute([':id' => $empleado['id_Empleado']]);

    return $empleado;
}

// Sumo un intento fallido y bloqueo la cuenta si llega al maximo.
function registrarIntentoFallido($pdo, $empleado) {
    $intentos = (int)$empleado['Intentos_fallidos'] + 1;
    if ($intentos >= MAX_INTENTOS) {
        // Estado 'Bloqueado' = id 2 en estado_bloqueo
        $pdo->prepare("UPDATE empleados SET Intentos_fallidos = :n,
                         id_Estado_Bloq = (SELECT id_Estado_Bloq FROM estado_bloqueo WHERE Nombre = 'Bloqueado')
                       WHERE id_Empleado = :id")
            ->execute([':n' => $intentos, ':id' => $empleado['id_Empleado']]);
    } else {
        $pdo->prepare("UPDATE empleados SET Intentos_fallidos = :n WHERE id_Empleado = :id")
            ->execute([':n' => $intentos, ':id' => $empleado['id_Empleado']]);
    }
}

// Desbloqueo la cuenta reiniciando intentos; solo el Administrador puede hacerlo.
function desbloquearCuenta($pdo, $idEmpleado) {
    $pdo->prepare("UPDATE empleados SET Intentos_fallidos = 0,
                     id_Estado_Bloq = (SELECT id_Estado_Bloq FROM estado_bloqueo WHERE Nombre = 'Desbloqueado')
                   WHERE id_Empleado = :id")
        ->execute([':id' => $idEmpleado]);
}


// Al auto-registrarse creo al usuario como Vendedor e Inactivo;
// el Administrador tiene que activarlo antes de que pueda entrar.
function registrarUsuarioPublico($pdo, $datos) {
    // Reviso que el documento, usuario y correo no esten ya usados porque son unicos
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Num_Documento = :doc");
    $stmt->execute([':doc' => $datos['documento']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe un empleado con ese documento');
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Usuario = :usuario");
    $stmt->execute([':usuario' => $datos['usuario']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('El usuario ya está en uso');
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Correo = :correo");
    $stmt->execute([':correo' => $datos['correo']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe un empleado con ese correo');
    }

    // Cargo Vendedor (2), estado Inactivo (2), bloqueo Desbloqueado (1)
    $sql = "INSERT INTO empleados
                (Num_Documento, Nombre, Apellido, Correo, Usuario, Contrasena,
                 Intentos_fallidos, id_Cargo, id_Estado_Emp, id_Estado_Bloq)
            VALUES
                (:doc, :nombre, :apellido, :correo, :usuario, :hash, 0,
                 (SELECT id_Cargo FROM cargo WHERE Tipo = 'Vendedor'),
                 (SELECT id_Estado_Emp FROM estado_empleado WHERE Nombre = 'Inactivo'),
                 (SELECT id_Estado_Bloq FROM estado_bloqueo WHERE Nombre = 'Desbloqueado'))";
    $pdo->prepare($sql)->execute([
        ':doc'      => $datos['documento'],
        ':nombre'   => $datos['nombre'],
        ':apellido' => $datos['apellido'],
        ':correo'   => $datos['correo'],
        ':usuario'  => $datos['usuario'],
        ':hash'     => password_hash($datos['contrasena'], PASSWORD_DEFAULT),
    ]);
}
