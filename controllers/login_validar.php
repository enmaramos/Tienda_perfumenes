<?php
session_start();

include("../config/conexion.php");


// ======================================
// CREAR VARIABLE DE INTENTOS
// ======================================

if (!isset($_SESSION['intentos'])) {
    $_SESSION['intentos'] = 0;
}


// ======================================
// VALIDAR FORMULARIO
// ======================================

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // LIMPIAR BLOQUEO VIEJO
    unset($_SESSION['bloqueado']);

    $email = $_POST['email'];
    $password = $_POST['password'];


    // ======================================
    // BUSCAR USUARIO
    // ======================================

    $sql = "SELECT * FROM usuarios WHERE email = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("s", $email);

    $stmt->execute();

    $resultado = $stmt->get_result();


    // ======================================
    // SI EL USUARIO EXISTE
    // ======================================

    if ($resultado->num_rows > 0) {

        $usuario = $resultado->fetch_assoc();


        // ======================================
        // CONTRASEÑA CORRECTA
        // ======================================

        if (password_verify($password, $usuario['password_hash']) || $password === $usuario['password_hash']) {

            // REINICIAR INTENTOS
            $_SESSION['intentos'] = 0;

            // CREAR SESIONES
            $_SESSION['id_usuario'] = $usuario['id'];
            $_SESSION['nombre_usuario'] = $usuario['nombre'];
            $_SESSION['email'] = $usuario['email'];
            $_SESSION['rol_id'] = $usuario['rol_id'];

            $_SESSION['success'] = "Inicio de sesión exitoso";

            header("Location: ../views/admin/dashboard.php");
            exit();

        } else {

            // ======================================
            // CONTRASEÑA INCORRECTA
            // ======================================

            $_SESSION['intentos']++;

            // CALCULAR RESTANTES
            $restantes = 3 - $_SESSION['intentos'];


            // ======================================
            // SI YA SUPERÓ LOS 3 INTENTOS
            // ======================================

            if ($_SESSION['intentos'] >= 3) {

                $_SESSION['bloqueado'] = true;
                $_SESSION['intentos'] = 0; // REINICIAR CONTADOR PARA EL PRÓXIMO CICLO

                header("Location: ../views/admin/login.php");
                exit();
            }


            // ======================================
            // MENSAJE NORMAL
            // ======================================

            $_SESSION['error'] =
                "Contraseña incorrecta. Intentos restantes: $restantes";

            header("Location: ../views/admin/login.php");
            exit();
        }

    } else {

        // ======================================
        // USUARIO NO EXISTE
        // ======================================

        $_SESSION['intentos']++;

        $restantes = 3 - $_SESSION['intentos'];


        // ======================================
        // SI YA SUPERÓ LOS 3 INTENTOS
        // ======================================

        if ($_SESSION['intentos'] >= 3) {

            $_SESSION['bloqueado'] = true;
            $_SESSION['intentos'] = 0; // REINICIAR CONTADOR PARA EL PRÓXIMO CICLO

            header("Location: ../views/admin/login.php");
            exit();
        }


        // ======================================
        // MENSAJE NORMAL
        // ======================================

        $_SESSION['error'] =
            "Usuario no encontrado. Intentos restantes: $restantes";

        header("Location: ../views/admin/login.php");
        exit();
    }
}
?>