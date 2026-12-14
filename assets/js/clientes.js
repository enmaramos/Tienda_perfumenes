/**
 * Lógica del Módulo de Clientes (views/admin/clientes.php)
 */

function abrirModalNuevoCliente() {
    const modal = document.getElementById("modal-cliente");
    const form = document.getElementById("form-cliente");
    if (form) form.reset();

    document.getElementById("cli_id").value = "";
    document.getElementById("cli_accion").value = "guardar";
    document.getElementById("titulo-modal-cliente").textContent = "Nuevo Cliente";

    const chk = document.getElementById("cli_permite_credito");
    if (chk) chk.checked = false;
    toggleOpcionesCreditoCliente();
    seleccionarTipoDiaPago("FLEXIBLE");

    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        setTimeout(() => document.getElementById("cli_nombre")?.focus(), 80);
    }
}

async function abrirModalEditarCliente(id) {
    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_clientes.php?accion=obtener&id=${id}`);
        const data = await res.json();

        if (data.status !== "success" || !data.cliente) {
            Swal.fire({ icon: "error", title: "Error", text: data.message || "No se encontró el cliente.", confirmButtonColor: "#e11d48" });
            return;
        }

        const c = data.cliente;
        document.getElementById("cli_id").value = c.id;
        document.getElementById("cli_accion").value = "editar";
        document.getElementById("titulo-modal-cliente").textContent = "Editar Cliente";

        document.getElementById("cli_nombre").value = c.nombre || "";
        document.getElementById("cli_telefono").value = c.telefono || "";
        document.getElementById("cli_cedula").value = c.cedula_ruc || "";
        document.getElementById("cli_email").value = c.email || "";
        document.getElementById("cli_direccion").value = c.direccion || "";
        document.getElementById("cli_notas").value = c.notas || "";

        const chk = document.getElementById("cli_permite_credito");
        if (chk) {
            chk.checked = parseInt(c.permite_credito) === 1;
            const inpLim = document.getElementById("cli_limite_credito");
            if (inpLim) inpLim.value = (c.limite_credito !== null && c.limite_credito !== "") ? parseFloat(c.limite_credito).toFixed(2) : "";
            const inpDia = document.getElementById("cli_dia_pago");
            if (inpDia) inpDia.value = c.dia_pago || "";

            toggleOpcionesCreditoCliente();
            seleccionarTipoDiaPago(c.tipo_dia_pago || "FLEXIBLE");
        }

        const modal = document.getElementById("modal-cliente");
        if (modal) {
            modal.classList.remove("hidden");
            modal.classList.add("flex");
        }
    } catch (err) {
        Swal.fire({ icon: "error", title: "Error", text: "Error al cargar los datos del cliente.", confirmButtonColor: "#e11d48" });
    }
}

function cerrarModalCliente() {
    const modal = document.getElementById("modal-cliente");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function toggleOpcionesCreditoCliente() {
    const chk = document.getElementById("cli_permite_credito");
    const bloque = document.getElementById("bloque-opciones-credito");
    if (!chk || !bloque) return;

    if (chk.checked) {
        bloque.classList.remove("hidden");
    } else {
        bloque.classList.add("hidden");
    }
}

function seleccionarTipoDiaPago(tipo) {
    const hidden = document.getElementById("cli_tipo_dia_pago");
    const wrap = document.getElementById("wrap-dia-personalizado");
    if (hidden) hidden.value = tipo;

    document.querySelectorAll(".btn-tipo-dia").forEach(btn => {
        const val = btn.getAttribute("data-tipo-dia");
        if (val === tipo) {
            btn.className = "btn-tipo-dia py-2 px-2 rounded-xl text-[11px] font-bold bg-rose-600 text-white border border-rose-600 shadow-xs transition-all cursor-pointer";
        } else {
            btn.className = "btn-tipo-dia py-2 px-2 rounded-xl text-[11px] font-bold bg-white text-rose-800 border border-rose-200 hover:bg-rose-50 transition-all cursor-pointer";
        }
    });

    if (wrap) {
        if (tipo === "PERSONALIZADO") {
            wrap.classList.remove("hidden");
            setTimeout(() => document.getElementById("cli_dia_pago")?.focus(), 50);
        } else {
            wrap.classList.add("hidden");
        }
    }
}

document.getElementById("form-cliente")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const btn = document.getElementById("btn-guardar-cliente");
    if (btn) {
        btn.disabled = true;
        btn.textContent = "Guardando...";
    }

    try {
        const formData = new FormData(this);
        const chk = document.getElementById("cli_permite_credito");
        if (chk && !chk.checked) {
            formData.set("permite_credito", "0");
        }

        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_clientes.php`, {
            method: "POST",
            body: formData
        });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalCliente();
            await Swal.fire({
                icon: "success",
                title: "¡Listo!",
                text: data.message,
                confirmButtonColor: "#e11d48"
            });
            window.location.reload();
        } else {
            Swal.fire({ icon: "error", title: "No se pudo guardar", text: data.message, confirmButtonColor: "#e11d48" });
        }
    } catch (err) {
        Swal.fire({ icon: "error", title: "Error de conexión", text: "No se pudo comunicar con el servidor.", confirmButtonColor: "#e11d48" });
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = "Guardar Cliente";
        }
    }
});

function cambiarEstadoCliente(id, nuevoEstado, nombre) {
    const accionTxt = nuevoEstado === 1 ? "reactivar" : "inactivar";
    Swal.fire({
        title: `¿${nuevoEstado === 1 ? 'Reactivar' : 'Inactivar'} cliente?`,
        html: `¿Deseas ${accionTxt} a <b>${nombre}</b>?`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: nuevoEstado === 1 ? "#059669" : "#dc2626",
        cancelButtonColor: "#181114",
        confirmButtonText: `Sí, ${accionTxt}`,
        cancelButtonText: "Cancelar",
        reverseButtons: true
    }).then(async (result) => {
        if (!result.isConfirmed) return;

        const fd = new FormData();
        fd.append("accion", "cambiar_estado");
        fd.append("id", id);
        fd.append("activo", nuevoEstado);

        try {
            const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_clientes.php`, { method: "POST", body: fd });
            const data = await res.json();
            if (data.status === "success") {
                await Swal.fire({ icon: "success", title: "Actualizado", text: data.message, confirmButtonColor: "#e11d48" });
                window.location.reload();
            } else {
                Swal.fire({ icon: "error", title: "Atención", text: data.message, confirmButtonColor: "#e11d48" });
            }
        } catch (err) {
            Swal.fire({ icon: "error", title: "Error", text: "No se pudo actualizar el estado.", confirmButtonColor: "#e11d48" });
        }
    });
}

async function verEstadoCuentaCliente(id) {
    const modal = document.getElementById("modal-estado-cuenta");
    const cargando = document.getElementById("ec-cargando");
    const contenido = document.getElementById("ec-contenido");
    const btnCred = document.getElementById("ec-btn-ir-creditos");

    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
    if (cargando) cargando.classList.remove("hidden");
    if (contenido) contenido.classList.add("hidden");
    if (btnCred) btnCred.classList.add("hidden");

    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_clientes.php?accion=estado_cuenta&id=${id}`);
        const data = await res.json();

        if (data.status !== "success") {
            cerrarModalEstadoCuenta();
            Swal.fire({ icon: "error", title: "Error", text: data.message || "No se pudo cargar.", confirmButtonColor: "#e11d48" });
            return;
        }

        const c = data.cliente;
        document.getElementById("ec-nombre").textContent = c.nombre;
        document.getElementById("ec-subtitulo").textContent = `${c.telefono || 'Sin teléfono'} ${c.cedula_ruc ? '· Cédula: ' + c.cedula_ruc : ''}`;
        document.getElementById("ec-deuda").textContent = `C$ ${c.deuda_total.toFixed(2)}`;
        document.getElementById("ec-comprado").textContent = `C$ ${c.total_comprado.toFixed(2)}`;
        document.getElementById("ec-limite").textContent = c.permite_credito
            ? (c.limite_credito !== null ? `C$ ${c.limite_credito.toFixed(2)}` : "Sin límite")
            : "Solo Contado";
        document.getElementById("ec-dia-pago").textContent = c.permite_credito ? c.dia_pago_texto : "—";

        if (btnCred && c.deuda_total > 0) {
            btnCred.href = `creditos.php?cliente_id=${c.id}`;
            btnCred.classList.remove("hidden");
            btnCred.classList.add("inline-flex");
        }

        const tbodyV = document.getElementById("ec-tabla-ventas");
        if (tbodyV) {
            if (!data.ventas || data.ventas.length === 0) {
                tbodyV.innerHTML = `<tr><td colspan="6" class="py-4 text-center text-zinc-400 italic">Sin compras registradas.</td></tr>`;
            } else {
                tbodyV.innerHTML = data.ventas.map(v => {
                    const esCred = v.tipo_venta === "CREDITO";
                    const anulada = v.status === "ANULADO" || v.status === "CANCELADO";
                    const badgeTipo = esCred
                        ? `<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">CRÉDITO</span>`
                        : `<span class="px-2 py-0.5 rounded bg-zinc-100 text-zinc-700 font-bold text-[10px]">CONTADO</span>`;
                    const badgeEst = anulada
                        ? `<span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-bold text-[10px]">ANULADA</span>`
                        : (v.estado_pago === "PAGADO"
                            ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">PAGADA</span>`
                            : `<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">${v.estado_pago}</span>`);
                    return `
                        <tr class="${anulada ? 'opacity-50' : ''}">
                            <td class="py-2 px-3 font-mono font-bold text-rose-700">#${v.numero_factura}</td>
                            <td class="py-2 px-3 text-zinc-600">${v.fecha}</td>
                            <td class="py-2 px-3">${badgeTipo}</td>
                            <td class="py-2 px-3 text-right font-bold">C$ ${v.total.toFixed(2)}</td>
                            <td class="py-2 px-3 text-right font-extrabold ${v.saldo_pendiente > 0 ? 'text-rose-700' : 'text-emerald-700'}">C$ ${v.saldo_pendiente.toFixed(2)}</td>
                            <td class="py-2 px-3 text-center">${badgeEst}</td>
                        </tr>
                    `;
                }).join("");
            }
        }

        const tbodyA = document.getElementById("ec-tabla-abonos");
        if (tbodyA) {
            if (!data.abonos || data.abonos.length === 0) {
                tbodyA.innerHTML = `<tr><td colspan="5" class="py-4 text-center text-zinc-400 italic">Sin abonos registrados.</td></tr>`;
            } else {
                tbodyA.innerHTML = data.abonos.map(a => {
                    const anulado = a.status === "ANULADO";
                    return `
                        <tr class="${anulado ? 'opacity-50 line-through' : ''}">
                            <td class="py-2 px-3 text-zinc-600">${a.fecha}</td>
                            <td class="py-2 px-3 font-mono font-bold text-rose-700">#${a.numero_factura}</td>
                            <td class="py-2 px-3">${a.es_prima ? '<span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 font-bold text-[10px]">Prima</span>' : '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">Abono</span>'}</td>
                            <td class="py-2 px-3 text-right font-bold text-emerald-700">+C$ ${a.monto.toFixed(2)}</td>
                            <td class="py-2 px-3 text-right font-bold text-noir">C$ ${a.saldo_nuevo.toFixed(2)}</td>
                        </tr>
                    `;
                }).join("");
            }
        }

        if (cargando) cargando.classList.add("hidden");
        if (contenido) contenido.classList.remove("hidden");
    } catch (err) {
        cerrarModalEstadoCuenta();
        Swal.fire({ icon: "error", title: "Error", text: "No se pudo consultar el estado de cuenta.", confirmButtonColor: "#e11d48" });
    }
}

function cerrarModalEstadoCuenta() {
    const modal = document.getElementById("modal-estado-cuenta");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function enviarRecordatorioWhatsApp(nombre, telefono, saldo) {
    let digits = String(telefono || "").replace(/\D/g, "");
    if (!digits) {
        Swal.fire({ icon: "warning", title: "Sin teléfono", text: "Este cliente no tiene un número de teléfono válido.", confirmButtonColor: "#e11d48" });
        return;
    }
    if (digits.length === 8) digits = "505" + digits;

    const mensaje = `Hola ${nombre}, le saludamos cordialmente de Perfumería Garagon. Le recordamos que actualmente cuenta con un saldo pendiente de C$ ${parseFloat(saldo).toFixed(2)}. ¡Muchas gracias por su preferencia!`;
    const url = `https://wa.me/${digits}?text=${encodeURIComponent(mensaje)}`;
    window.open(url, "_blank");
}

function exportarClientesExcel() {
    Swal.fire({
        title: "Exportar Clientes a Excel",
        input: "radio",
        inputOptions: {
            todos: "Todos los clientes registrados",
            con_deuda: "Solo clientes con saldo pendiente",
            con_credito: "Solo clientes con crédito habilitado"
        },
        inputValue: "todos",
        showCancelButton: true,
        confirmButtonText: "Descargar Excel",
        cancelButtonText: "Cancelar",
        confirmButtonColor: "#e11d48",
        cancelButtonColor: "#181114"
    }).then((res) => {
        if (res.isConfirmed) {
            window.location.href = `${window.APP_BASE || ''}/controllers/crud_clientes.php?accion=exportar_clientes&filtro=${encodeURIComponent(res.value || 'todos')}`;
        }
    });
}
