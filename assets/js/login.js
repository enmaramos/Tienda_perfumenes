document.addEventListener("DOMContentLoaded", function () {

    // =========================
    // ERROR NORMAL
    // =========================

    const error = document.body.dataset.error;

    if (error) {

        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error,
            confirmButtonColor: '#7b5455'
        });

    }

    // =========================
    // BLOQUEO DE 3 INTENTOS
    // =========================

    const bloqueado = document.body.dataset.bloqueado;

    if (bloqueado === "true") {

        Swal.fire({
            icon: 'warning',
            title: 'Has superado los 3 intentos',
            text: 'Serás redirigido para recuperar tu contraseña',
            confirmButtonColor: '#7b5455'

        }).then(() => {

            window.location.href =
                "../admin/recuperar_contraseña.php";

        });

    }

});