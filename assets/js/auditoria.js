const modal = document.getElementById("modal-ver-auditoria");

document.querySelectorAll("#tabla-auditoria tr").forEach(fila => {

    fila.addEventListener("click", () => {

        document.getElementById("ver-tabla").textContent =
            fila.dataset.tabla;

        document.getElementById("ver-elemento").textContent =
            fila.dataset.elemento;

        document.getElementById("ver-campo").textContent =
            fila.dataset.campo;

        document.getElementById("ver-anterior").textContent =
            fila.dataset.anterior || "-";

        document.getElementById("ver-nuevo").textContent =
            fila.dataset.nuevo || "-";

        document.getElementById("ver-usuario").textContent =
            fila.dataset.usuario || "Sistema";

        document.getElementById("ver-fecha").textContent =
            fila.dataset.fecha;

        modal.classList.remove("hidden");
        modal.classList.add("flex");

    });

});

document.querySelectorAll(
"#cerrar-modal-ver-auditoria, .cerrar-modal-auditoria, #cerrar-modal-auditoria-fondo"
).forEach(btn => {

    btn.addEventListener("click", () => {

        modal.classList.add("hidden");
        modal.classList.remove("flex");

    });

});