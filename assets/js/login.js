document.addEventListener("DOMContentLoaded", function () {

    // ==========================================
    // 1. BLOQUEO TRAS SUPERAR LOS 3 INTENTOS
    // ==========================================
    const bloqueado = document.body.dataset.bloqueado;

    if (bloqueado === "true") {

        Swal.fire({
            title: '¡Límite de Intentos Alcanzado!',
            text: 'Has superado los 3 intentos fallidos de inicio de sesión. ¿Qué deseas hacer?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48', // Color Rose
            cancelButtonColor: '#181114',  // Color Noir
            confirmButtonText: '<i class="ph-bold ph-key font-bold mr-1"></i> Recuperar Contraseña',
            cancelButtonText: '<i class="ph-bold ph-arrows-counter-clock-wise font-bold mr-1"></i> Volver a Intentar',
            
            // ESTRICTO: NO PERMITE CERRAR HASTA PRESIONAR UN BOTÓN
            allowOutsideClick: false,
            allowEscapeKey: false,
            allowEnterKey: false,

            customClass: {
                popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
                title: 'font-serif text-xl font-bold text-noir',
                confirmButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3',
                cancelButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3'
            }
        }).then((result) => {

            if (result.isConfirmed) {
                // REDIRIGE A LA PÁGINA DE RECUPERACIÓN
                window.location.href = "recuperar_contraseña.php";
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                // NOTIFICACIÓN FLOTANTE DE INTENTOS RESTABLECIDOS
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'Se han restablecido tus 3 intentos.',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }

        });

        return;
    }

    // ==========================================
    // 2. MOSTRAR ERROR CONVENCIONAL DE LOGIN
    // ==========================================
    const error = document.body.dataset.error;

    if (error) {
        Swal.fire({
            icon: 'error',
            title: 'Error de Autenticación',
            text: error,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Entendido',
            customClass: {
                popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
                title: 'font-serif text-xl font-bold text-noir'
            }
        });
    }

    // ==========================================
    // 3. MOSTRAR MENSAJE DE ÉXITO (SI EXISTE)
    // ==========================================
    const success = document.body.dataset.success;

    if (success) {
        Swal.fire({
            icon: 'success',
            title: '¡Operación Exitosa!',
            text: success,
            timer: 2500,
            showConfirmButton: false,
            confirmButtonColor: '#e11d48'
        });
    }

});