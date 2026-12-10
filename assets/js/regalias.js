/**
 * Lógica del Módulo de Regalías y Promociones Gratis (views/admin/regalias.php)
 */

function cambiarTabRegalias(tab) {
    const pHist = document.getElementById("panel-tab-historial");
    const pProm = document.getElementById("panel-tab-promos");
    const bHist = document.getElementById("tab-btn-historial");
    const bProm = document.getElementById("tab-btn-promos");
    const badgeProm = document.getElementById("badge-promos-regalia");

    if (tab === "promos") {
        pHist?.classList.add("hidden");
        pProm?.classList.remove("hidden");
        if (bProm) bProm.className = "px-4 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 bg-rose-600 text-white shadow-xs";
        if (bHist) bHist.className = "px-4 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 text-rose-800 hover:bg-white";
        if (badgeProm) badgeProm.className = "px-1.5 py-0.2 rounded-full text-[10px] bg-white/25 text-white font-black";
    } else {
        pProm?.classList.add("hidden");
        pHist?.classList.remove("hidden");
        if (bHist) bHist.className = "px-4 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 bg-rose-600 text-white shadow-xs";
        if (bProm) bProm.className = "px-4 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 text-rose-800 hover:bg-white";
        if (badgeProm) badgeProm.className = "px-1.5 py-0.2 rounded-full text-[10px] bg-rose-200/80 text-rose-900 font-black";
    }

    try {
        const url = new URL(window.location.href);
        url.searchParams.set("tab", tab === "promos" ? "promos" : "historial");
        window.history.replaceState({}, "", url.toString());
    } catch (e) {}
}

function filtrarHistorialRegalias(texto) {
    const q = String(texto || "").toLowerCase().trim();
    const tbody = document.getElementById("cuerpo-historial-regalias");
    if (!tbody) return;
    tbody.querySelectorAll("tr").forEach(tr => {
        if (tr.querySelector("td[colspan]")) return;
        tr.style.display = (!q || (tr.textContent || "").toLowerCase().includes(q)) ? "" : "none";
    });
}

function filtrarPorDeudorRegalia(nombre) {
    const inp = document.getElementById("buscador-regalias");
    if (inp) {
        inp.value = nombre || "";
        inp.focus();
    }
    filtrarHistorialRegalias(nombre || "");
}

function actualizarPreviewCostoReposicion() {
    const lbl = document.getElementById("reg-costo-reponer-preview");
    if (!lbl) return;
    const key = (document.getElementById("reg_item_key")?.value || "").trim();
    const cant = Math.max(1, parseInt(document.getElementById("reg_cantidad")?.value || "1", 10) || 1);
    const todos = Array.isArray(window.articulosRegaliaAdmin) ? window.articulosRegaliaAdmin : [];
    const art = todos.find(a => a.key === key);

    if (!art) {
        lbl.textContent = "Selecciona un perfume";
        return;
    }
    const costoUnit = Number(art.costo || 0);
    const costoTot = costoUnit * cant;
    const tasa = (typeof window.TASA_CAMBIO_REG === "number" && window.TASA_CAMBIO_REG > 0) ? window.TASA_CAMBIO_REG : 36.62;
    if (costoTot <= 0) {
        lbl.textContent = "C$ 0.00 (Sin precio de compra registrado)";
    } else {
        lbl.textContent = `C$ ${costoTot.toFixed(2)} (≈ $${(costoTot / tasa).toFixed(2)} USD)`;
    }
}

function toggleBloqueReposicionRegalia() {
    const chk = document.getElementById("reg_tiene_reposicion");
    const bloque = document.getElementById("bloque-reposicion-regalia");
    const selDeudor = document.getElementById("reg_deudor_usuario_id");
    const activo = Boolean(chk && chk.checked);

    if (bloque) bloque.classList.toggle("hidden", !activo);
    if (selDeudor) {
        selDeudor.required = activo;
        if (!activo) selDeudor.value = "";
    }
    toggleCajaReposicionRegalia();
    actualizarPreviewCostoReposicion();
}

function toggleCajaReposicionRegalia() {
    const chk = document.getElementById("reg_tiene_reposicion");
    const radioRep = document.querySelector('input[name="estado_reposicion"][value="REPUESTO"]');
    const bloqueCaja = document.getElementById("bloque-caja-reposicion-regalia");
    const chkCaja = document.getElementById("reg_registrar_en_caja");
    const mostrar = Boolean(chk && chk.checked && radioRep && radioRep.checked);

    if (bloqueCaja) bloqueCaja.classList.toggle("hidden", !mostrar);
    if (!mostrar && chkCaja) chkCaja.checked = false;
}

document.getElementById("reg_cantidad")?.addEventListener("input", actualizarPreviewCostoReposicion);

// ============================================================================
// 1. REGALÍA SIN VENTA (CON BUSCADOR VISUAL, IMÁGENES Y SOLO STOCK > 0)
// ============================================================================
function abrirListaRegaliaSuelta() {
    const lista = document.getElementById("reg-suelta-lista-visual");
    const inp = document.getElementById("reg-suelta-buscar");
    if (!lista) return;
    renderizarListaVisualRegaliaSuelta(inp ? inp.value : "");
    lista.classList.remove("hidden");
}

function limpiarBusquedaRegaliaSuelta() {
    const inp = document.getElementById("reg-suelta-buscar");
    if (inp) {
        inp.value = "";
        inp.focus();
    }
    filtrarListaRegaliaSuelta("");
}

function filtrarListaRegaliaSuelta(texto) {
    const btnLimpiar = document.getElementById("btn-limpiar-buscar-reg-suelta");
    if (btnLimpiar) btnLimpiar.classList.toggle("hidden", !String(texto || "").trim());
    renderizarListaVisualRegaliaSuelta(texto);
    document.getElementById("reg-suelta-lista-visual")?.classList.remove("hidden");
}

function renderizarListaVisualRegaliaSuelta(texto) {
    const lista = document.getElementById("reg-suelta-lista-visual");
    const keySel = document.getElementById("reg_item_key")?.value || "";
    const todos = Array.isArray(window.articulosRegaliaAdmin) ? window.articulosRegaliaAdmin : [];
    if (!lista) return;

    const q = normalizarBusqRegAdmin(texto);
    const disponibles = todos.filter(a => {
        if ((parseInt(a.stock, 10) || 0) <= 0) return false;
        if (!q) return true;
        return normalizarBusqRegAdmin(`${a.nombre || ""} ${a.sku || ""} ${a.categoria || ""}`).includes(q);
    });

    if (disponibles.length === 0) {
        lista.innerHTML = `
            <div class="py-7 px-4 text-center text-rose-400 italic text-xs">
                <i class="ph-duotone ph-package text-2xl block mx-auto mb-1"></i>
                No se encontraron artículos con stock disponible${q ? ` para "${String(texto || "").replace(/</g, "&lt;")}"` : ""}.
            </div>
        `;
        return;
    }

    const muestras = disponibles.filter(a => a.es_muestra);
    const normales = disponibles.filter(a => !a.es_muestra);

    const buildGroup = (titulo, icono, items) => {
        if (items.length === 0) return "";
        let html = `
            <div class="sticky top-0 z-10 px-3 py-1.5 bg-amber-50/95 backdrop-blur-xs border-b border-amber-100 text-[10px] font-black uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                <i class="ph-bold ${icono} text-amber-600"></i>
                <span>${titulo} (${items.length})</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-2.5">
        `;
        items.forEach(art => {
            const sel = keySel === art.key;
            const badge = art.es_muestra
                ? `<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-bold uppercase">Muestra</span>`
                : (art.es_variante
                    ? `<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[9px] font-bold uppercase">Variante</span>`
                    : `<span class="px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-600 text-[9px] font-semibold uppercase">Perfume</span>`);
            const imgHtml = art.imagen
                ? `<img src="${art.imagen}" alt="${art.nombre}" class="w-full h-full object-cover" onerror="this.style.display='none'">`
                : `<i class="ph-duotone ph-spray-bottle text-rose-400 text-lg"></i>`;

            html += `
                <button
                    type="button"
                    onclick="seleccionarArticuloRegaliaSuelta('${art.key}')"
                    class="w-full text-left p-2.5 rounded-xl border flex items-center gap-2.5 transition-all cursor-pointer ${sel ? "bg-emerald-50 border-emerald-300 shadow-2xs" : "bg-white border-rose-100 hover:border-amber-300 hover:bg-amber-50/50"}"
                >
                    <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-200/70 flex items-center justify-center overflow-hidden shrink-0">
                        ${imgHtml}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-noir text-xs truncate">${art.nombre}</span>
                            ${badge}
                        </div>
                        <div class="flex items-center justify-between gap-1 mt-0.5">
                            <span class="text-[10px] text-zinc-500 truncate">SKU: ${art.sku || "S/N"}</span>
                            <span class="shrink-0 px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">
                                Stock: ${art.stock}
                            </span>
                        </div>
                    </div>
                </button>
            `;
        });
        html += `</div>`;
        return html;
    };

    lista.innerHTML =
        buildGroup("Muestras / Categoría Regalías", "ph-gift", muestras) +
        buildGroup("Perfumes y Variantes", "ph-sparkle", normales);
}

function seleccionarArticuloRegaliaSuelta(key) {
    const todos = Array.isArray(window.articulosRegaliaAdmin) ? window.articulosRegaliaAdmin : [];
    const art = todos.find(a => a.key === key);
    const inpHidden = document.getElementById("reg_item_key");
    const boxSel = document.getElementById("reg-suelta-seleccionado");
    const lista = document.getElementById("reg-suelta-lista-visual");
    const inpCant = document.getElementById("reg_cantidad");

    if (!art) {
        if (inpHidden) inpHidden.value = "";
        if (boxSel) {
            boxSel.innerHTML = "";
            boxSel.classList.add("hidden");
        }
        if (inpCant) inpCant.max = "";
        return;
    }

    if (inpHidden) inpHidden.value = art.key;
    const st = Math.max(1, parseInt(art.stock, 10) || 1);
    if (inpCant) {
        inpCant.max = String(st);
        if (parseInt(inpCant.value || "1", 10) > st) inpCant.value = String(st);
    }

    if (boxSel) {
        const imgHtml = art.imagen
            ? `<img src="${art.imagen}" alt="${art.nombre}" class="w-full h-full object-cover" onerror="this.style.display='none'">`
            : `<i class="ph-duotone ph-gift text-emerald-600 text-lg"></i>`;
        boxSel.innerHTML = `
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-rose-50 border border-emerald-200 flex items-center justify-center overflow-hidden shrink-0">
                    ${imgHtml}
                </div>
                <div class="min-w-0">
                    <span class="text-[9px] font-black uppercase tracking-wider text-emerald-700 block">Seleccionado para entregar</span>
                    <span class="font-bold text-noir text-xs block truncate">${art.nombre}</span>
                    <span class="text-[10px] text-emerald-800 font-semibold">SKU: ${art.sku || "S/N"} · Stock disponible: ${art.stock} ud(s)</span>
                </div>
            </div>
            <button type="button" onclick="limpiarSeleccionRegaliaSuelta()" class="shrink-0 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold text-[10px] cursor-pointer">
                Cambiar
            </button>
        `;
        boxSel.classList.remove("hidden");
    }

    if (lista) lista.classList.add("hidden");
    actualizarPreviewCostoReposicion();
}

function limpiarSeleccionRegaliaSuelta() {
    seleccionarArticuloRegaliaSuelta("");
    abrirListaRegaliaSuelta();
    actualizarPreviewCostoReposicion();
    document.getElementById("reg-suelta-buscar")?.focus();
}

function cambiarTipoDestinatarioRegalia(tipo) {
    const esCliente = (tipo === "cliente");
    const wrapExt = document.getElementById("wrap-reg-destinatario");
    const wrapCli = document.getElementById("wrap-reg-cliente");
    const btnExt  = document.getElementById("btn-dest-externo");
    const btnCli  = document.getElementById("btn-dest-cliente");
    const inpDest = document.getElementById("reg_destinatario");
    const selCli  = document.getElementById("reg_cliente_id");

    if (wrapExt) wrapExt.classList.toggle("hidden", esCliente);
    if (wrapCli) wrapCli.classList.toggle("hidden", !esCliente);

    const clsActivo   = "px-3 py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer bg-rose-600 text-white shadow-2xs";
    const clsInactivo = "px-3 py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer text-rose-800 hover:bg-rose-50";
    if (btnExt) btnExt.className = esCliente ? clsInactivo : clsActivo;
    if (btnCli) btnCli.className = esCliente ? clsActivo : clsInactivo;

    if (esCliente) {
        if (inpDest) inpDest.value = "";
    } else {
        if (selCli) selCli.value = "";
    }
}

function abrirModalRegaliaSuelta() {
    document.getElementById("form-regalia-suelta")?.reset();
    const inpBusq = document.getElementById("reg-suelta-buscar");
    if (inpBusq) inpBusq.value = "";
    document.getElementById("btn-limpiar-buscar-reg-suelta")?.classList.add("hidden");
    seleccionarArticuloRegaliaSuelta("");
    cambiarTipoDestinatarioRegalia("externo");
    toggleBloqueReposicionRegalia();
    abrirListaRegaliaSuelta();

    const m = document.getElementById("modal-regalia-suelta");
    if (m) {
        m.classList.remove("hidden");
        m.classList.add("flex");
        setTimeout(() => inpBusq?.focus(), 80);
    }
}

function cerrarModalRegaliaSuelta() {
    const m = document.getElementById("modal-regalia-suelta");
    if (m) {
        m.classList.add("hidden");
        m.classList.remove("flex");
    }
}

document.getElementById("form-regalia-suelta")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    const itemKey = (document.getElementById("reg_item_key")?.value || "").trim();
    if (!itemKey) {
        Swal.fire({
            icon: "warning",
            title: "Selecciona un artículo",
            text: "Elige el perfume, variante o muestra con stock que vas a entregar.",
            confirmButtonColor: "#e11d48"
        });
        abrirListaRegaliaSuelta();
        return;
    }

    const chkRep = document.getElementById("reg_tiene_reposicion");
    const selDeud = document.getElementById("reg_deudor_usuario_id");
    if (chkRep && chkRep.checked && (!selDeud || !selDeud.value)) {
        Swal.fire({
            icon: "warning",
            title: "Selecciona el administrador deudor",
            text: "Indica a qué administrador se le cobrará o quién repondrá el costo de este perfume.",
            confirmButtonColor: "#e11d48"
        });
        selDeud?.focus();
        return;
    }

    const btn = document.getElementById("btn-submit-regalia-suelta");
    if (btn) { btn.disabled = true; btn.textContent = "Guardando..."; }

    try {
        const fd = new FormData(this);
        fd.append("accion", "registrar_regalia_suelta");
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_regalias.php`, { method: "POST", body: fd });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalRegaliaSuelta();
            await Swal.fire({ icon: "success", title: "¡Regalía Registrada!", text: data.message, confirmButtonColor: "#e11d48" });
            window.location.href = "regalias.php?tab=historial";
        } else {
            Swal.fire({ icon: "error", title: "No se pudo registrar", text: data.message, confirmButtonColor: "#e11d48" });
        }
    } catch (err) {
        Swal.fire({ icon: "error", title: "Error de conexión", text: "No se pudo comunicar con el servidor.", confirmButtonColor: "#e11d48" });
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = "Registrar Regalía"; }
    }
});

function confirmarAnularRegalia(id, nombre) {
    Swal.fire({
        title: "¿Anular esta regalía?",
        html: `El artículo <b>${nombre}</b> regresará automáticamente al inventario.`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#dc2626",
        cancelButtonColor: "#181114",
        confirmButtonText: "Sí, anular y devolver stock",
        cancelButtonText: "Cancelar",
        reverseButtons: true
    }).then(async (res) => {
        if (!res.isConfirmed) return;
        const fd = new FormData();
        fd.append("accion", "anular_regalia");
        fd.append("id", id);
        const r = await fetch(`${window.APP_BASE || ''}/controllers/crud_regalias.php`, { method: "POST", body: fd });
        const data = await r.json();
        if (data.status === "success") {
            await Swal.fire({ icon: "success", title: "Anulada", text: data.message, confirmButtonColor: "#e11d48" });
            window.location.reload();
        } else {
            Swal.fire({ icon: "error", title: "Error", text: data.message, confirmButtonColor: "#e11d48" });
        }
    });
}

function marcarRegaliaRepuesta(id) {
    const r = (window.historialRegaliasMap || {})[id];
    if (!r) return;

    const admins = Array.isArray(window.adminsDeudoresReg) ? window.adminsDeudoresReg : [];
    const deudorActualId = parseInt(r.deudor_usuario_id || 0, 10) || 0;
    const costoFmt = Number(r.costo_total || 0).toFixed(2);
    const hayCaja = Boolean(window.HAY_CAJA_ABIERTA_REG);

    const opcionesAdmins = admins.map(a => {
        const sel = (deudorActualId === parseInt(a.id, 10)) ? "selected" : "";
        const nomEsc = String(a.nombre || "").replace(/</g, "&lt;");
        return `<option value="${a.id}" ${sel}>${nomEsc}</option>`;
    }).join("");

    const nomEsc = String(r.nombre_completo || r.prod_nombre || "Perfume").replace(/</g, "&lt;");

    Swal.fire({
        title: "Marcar Costo Repuesto",
        html: `
            <div class="text-left text-xs space-y-3 mt-2">
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="font-extrabold text-emerald-950">${nomEsc} (${r.cantidad} ud${r.cantidad === 1 ? "" : "s"})</div>
                    <div class="text-emerald-800 mt-0.5">Costo a reponer: <b>C$ ${costoFmt}</b></div>
                    <div class="text-[11px] text-emerald-700/90 mt-1">Al confirmar, este costo dejará de restarse en <b>Ganancias Reales</b>.</div>
                </div>
                <div>
                    <label class="block font-bold text-zinc-700 mb-1">Administrador que repone el costo *</label>
                    <select id="swal-rep-deudor" class="w-full px-3 py-2 rounded-xl border border-zinc-300 bg-white text-xs font-semibold text-zinc-900">
                        <option value="">— Selecciona un administrador —</option>
                        ${opcionesAdmins}
                    </select>
                </div>
                ${hayCaja && Number(r.costo_total || 0) > 0 ? `
                    <label class="flex items-start gap-2 p-2.5 rounded-xl bg-zinc-50 border border-zinc-200 cursor-pointer">
                        <input type="checkbox" id="swal-rep-caja" checked class="mt-0.5 w-4 h-4 accent-emerald-600">
                        <span class="text-[11px] text-zinc-700">
                            Registrar <b>C$ ${costoFmt}</b> como <b class="text-emerald-700">Ingreso en la Caja abierta</b>
                        </span>
                    </label>
                ` : `
                    <div class="p-2 rounded-xl bg-zinc-50 border border-zinc-200 text-[11px] text-zinc-500">
                        No hay una caja abierta en este momento (solo se marcará como Costo Repuesto).
                    </div>
                `}
                <div>
                    <label class="block font-bold text-zinc-700 mb-1">Nota opcional</label>
                    <input type="text" id="swal-rep-nota" placeholder="Ej: Pagado en efectivo / transferencia..." class="w-full px-3 py-2 rounded-xl border border-zinc-300 text-xs text-zinc-900">
                </div>
            </div>
        `,
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#059669",
        cancelButtonColor: "#181114",
        confirmButtonText: "Confirmar Reposición",
        cancelButtonText: "Cancelar",
        reverseButtons: true,
        preConfirm: () => {
            const deudorId = (document.getElementById("swal-rep-deudor")?.value || "").trim();
            if (!deudorId) {
                Swal.showValidationMessage("Selecciona qué administrador repuso el costo.");
                return false;
            }
            return {
                deudor_usuario_id: deudorId,
                registrar_en_caja: document.getElementById("swal-rep-caja")?.checked ? "1" : "0",
                nota_reposicion: (document.getElementById("swal-rep-nota")?.value || "").trim()
            };
        }
    }).then(async (res) => {
        if (!res.isConfirmed || !res.value) return;
        try {
            const fd = new FormData();
            fd.append("accion", "marcar_regalia_repuesta");
            fd.append("id", id);
            fd.append("deudor_usuario_id", res.value.deudor_usuario_id);
            fd.append("registrar_en_caja", res.value.registrar_en_caja);
            fd.append("nota_reposicion", res.value.nota_reposicion);

            const resp = await fetch(`${window.APP_BASE || ''}/controllers/crud_regalias.php`, { method: "POST", body: fd });
            const data = await resp.json();
            if (data.status === "success") {
                await Swal.fire({ icon: "success", title: "¡Costo Repuesto!", text: data.message, confirmButtonColor: "#059669" });
                window.location.reload();
            } else {
                Swal.fire({ icon: "error", title: "No se pudo actualizar", text: data.message, confirmButtonColor: "#e11d48" });
            }
        } catch (err) {
            Swal.fire({ icon: "error", title: "Error de conexión", text: "No se pudo comunicar con el servidor.", confirmButtonColor: "#e11d48" });
        }
    });
}

// ============================================================================
// 2. PROMOCIONES DE REGALÍA ("Compra X -> Lleva Y Gratis")
// ============================================================================
function previsualizarImagenPromoReg(input) {
    const img = document.getElementById("pr_preview_img");
    const placeholder = document.getElementById("pr_preview_placeholder");
    const btnQuitar = document.getElementById("btn-quitar-img-promo-reg");
    const inpQuitar = document.getElementById("pr_quitar_imagen");

    if (input && input.files && input.files[0]) {
        const url = URL.createObjectURL(input.files[0]);
        if (img) {
            img.src = url;
            img.classList.remove("hidden");
        }
        if (placeholder) placeholder.classList.add("hidden");
        if (btnQuitar) btnQuitar.classList.remove("hidden");
        if (inpQuitar) inpQuitar.value = "0";
    }
}

function quitarImagenPromoReg() {
    const input = document.getElementById("pr_imagen");
    const img = document.getElementById("pr_preview_img");
    const placeholder = document.getElementById("pr_preview_placeholder");
    const btnQuitar = document.getElementById("btn-quitar-img-promo-reg");
    const inpQuitar = document.getElementById("pr_quitar_imagen");

    if (input) input.value = "";
    if (img) {
        img.src = "";
        img.classList.add("hidden");
    }
    if (placeholder) placeholder.classList.remove("hidden");
    if (btnQuitar) btnQuitar.classList.add("hidden");
    if (inpQuitar) inpQuitar.value = "1";
}

function mostrarImagenExistentePromoReg(rutaRelativa) {
    const input = document.getElementById("pr_imagen");
    const img = document.getElementById("pr_preview_img");
    const placeholder = document.getElementById("pr_preview_placeholder");
    const btnQuitar = document.getElementById("btn-quitar-img-promo-reg");
    const inpQuitar = document.getElementById("pr_quitar_imagen");

    if (input) input.value = "";
    if (inpQuitar) inpQuitar.value = "0";

    if (rutaRelativa && String(rutaRelativa).trim() !== "") {
        const clean = String(rutaRelativa).replace(/^\/+/, "");
        if (img) {
            img.src = `${window.APP_BASE || ''}/${clean}`;
            img.classList.remove("hidden");
        }
        if (placeholder) placeholder.classList.add("hidden");
        if (btnQuitar) btnQuitar.classList.remove("hidden");
    } else {
        if (img) {
            img.src = "";
            img.classList.add("hidden");
        }
        if (placeholder) placeholder.classList.remove("hidden");
        if (btnQuitar) btnQuitar.classList.add("hidden");
    }
}

function normalizarBusqRegAdmin(txt) {
    return String(txt || "")
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .trim();
}

function abrirListaRegaloAdmin() {
    const lista = document.getElementById("pr-reg-lista-visual");
    const inp = document.getElementById("pr-reg-buscar");
    if (!lista) return;
    renderizarListaVisualRegaloAdmin(inp ? inp.value : "");
    lista.classList.remove("hidden");
}

function limpiarBusquedaRegaloAdmin() {
    const inp = document.getElementById("pr-reg-buscar");
    if (inp) {
        inp.value = "";
        inp.focus();
    }
    filtrarListaRegaloAdmin("");
}

function filtrarListaRegaloAdmin(texto) {
    const btnLimpiar = document.getElementById("btn-limpiar-buscar-pr-reg");
    if (btnLimpiar) btnLimpiar.classList.toggle("hidden", !String(texto || "").trim());
    renderizarListaVisualRegaloAdmin(texto);
    document.getElementById("pr-reg-lista-visual")?.classList.remove("hidden");
}

function renderizarListaVisualRegaloAdmin(texto) {
    const lista = document.getElementById("pr-reg-lista-visual");
    const keySel = document.getElementById("pr_regalo_key")?.value || "";
    const todos = Array.isArray(window.articulosRegaliaAdmin) ? window.articulosRegaliaAdmin : [];
    if (!lista) return;

    const q = normalizarBusqRegAdmin(texto);
    // Solo mostrar artículos con stock > 0 para elegir como regalo
    const disponibles = todos.filter(a => {
        if ((parseInt(a.stock, 10) || 0) <= 0) return false;
        if (!q) return true;
        return normalizarBusqRegAdmin(`${a.nombre || ""} ${a.sku || ""} ${a.categoria || ""}`).includes(q);
    });

    if (disponibles.length === 0) {
        lista.innerHTML = `
            <div class="py-7 px-4 text-center text-emerald-700/70 italic text-xs">
                <i class="ph-duotone ph-package text-2xl block mx-auto mb-1"></i>
                No hay perfumes o muestras con stock disponible${q ? ` que coincidan con "${String(texto || "").replace(/</g, "&lt;")}"` : ""}.
            </div>
        `;
        return;
    }

    const muestras = disponibles.filter(a => a.es_muestra);
    const normales = disponibles.filter(a => !a.es_muestra);

    const buildGroup = (titulo, icono, items) => {
        if (items.length === 0) return "";
        let html = `
            <div class="sticky top-0 z-10 px-3 py-1.5 bg-emerald-50/95 backdrop-blur-xs border-b border-emerald-100 text-[10px] font-black uppercase tracking-wider text-emerald-900 flex items-center gap-1.5">
                <i class="ph-bold ${icono} text-emerald-600"></i>
                <span>${titulo} (${items.length})</span>
            </div>
        `;
        items.forEach(art => {
            const sel = keySel === art.key;
            const badge = art.es_muestra
                ? `<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-bold uppercase">Muestra</span>`
                : (art.es_variante
                    ? `<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[9px] font-bold uppercase">Variante</span>`
                    : `<span class="px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-600 text-[9px] font-semibold uppercase">Perfume</span>`);
            const imgHtml = art.imagen
                ? `<img src="${art.imagen}" alt="${art.nombre}" class="w-full h-full object-cover" onerror="this.style.display='none'">`
                : `<i class="ph-duotone ph-gift text-emerald-500 text-lg"></i>`;

            html += `
                <button
                    type="button"
                    onclick="seleccionarRegaloAdmin('${art.key}')"
                    class="w-full text-left px-3 py-2 flex items-center gap-3 transition-all cursor-pointer ${sel ? "bg-emerald-50 hover:bg-emerald-100/70" : "hover:bg-rose-50/50"}"
                >
                    <div class="w-10 h-10 rounded-xl bg-rose-50 border border-emerald-200/70 flex items-center justify-center overflow-hidden shrink-0">
                        ${imgHtml}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-noir text-xs truncate">${art.nombre}</span>
                            ${badge}
                        </div>
                        <span class="text-[10px] text-zinc-500 block">SKU: ${art.sku || "S/N"}</span>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">
                        Stock: ${art.stock}
                    </span>
                </button>
            `;
        });
        return html;
    };

    lista.innerHTML =
        buildGroup("Muestras / Categoría Regalías", "ph-gift", muestras) +
        buildGroup("Perfumes y Variantes", "ph-sparkle", normales);
}

function seleccionarRegaloAdmin(key) {
    const todos = Array.isArray(window.articulosRegaliaAdmin) ? window.articulosRegaliaAdmin : [];
    const art = todos.find(a => a.key === key);
    const inpHidden = document.getElementById("pr_regalo_key");
    const boxSel = document.getElementById("pr-reg-seleccionado");
    const lista = document.getElementById("pr-reg-lista-visual");

    if (!art) {
        if (inpHidden) inpHidden.value = "";
        if (boxSel) {
            boxSel.innerHTML = "";
            boxSel.classList.add("hidden");
        }
        return;
    }

    if (inpHidden) inpHidden.value = art.key;

    if (boxSel) {
        const st = parseInt(art.stock, 10) || 0;
        const imgHtml = art.imagen
            ? `<img src="${art.imagen}" alt="${art.nombre}" class="w-full h-full object-cover" onerror="this.style.display='none'">`
            : `<i class="ph-duotone ph-gift text-emerald-600 text-lg"></i>`;
        boxSel.innerHTML = `
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-white border border-emerald-200 flex items-center justify-center overflow-hidden shrink-0">
                    ${imgHtml}
                </div>
                <div class="min-w-0">
                    <span class="text-[9px] font-black uppercase tracking-wider text-emerald-700 block">Regalo seleccionado (Gratis)</span>
                    <span class="font-bold text-noir text-xs block truncate">${art.nombre}</span>
                    <span class="text-[10px] font-bold ${st > 0 ? "text-emerald-800" : "text-red-600"}">SKU: ${art.sku || "S/N"} · Stock: ${st} ud(s)</span>
                </div>
            </div>
            <button type="button" onclick="limpiarSeleccionRegaloAdmin()" class="shrink-0 px-2.5 py-1 rounded-lg bg-white hover:bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold text-[10px] cursor-pointer">
                Cambiar
            </button>
        `;
        boxSel.classList.remove("hidden");
    }

    if (lista) lista.classList.add("hidden");
}

function limpiarSeleccionRegaloAdmin() {
    const inpHidden = document.getElementById("pr_regalo_key");
    const boxSel = document.getElementById("pr-reg-seleccionado");
    const inpBuscar = document.getElementById("pr-reg-buscar");
    if (inpHidden) inpHidden.value = "";
    if (boxSel) {
        boxSel.innerHTML = "";
        boxSel.classList.add("hidden");
    }
    abrirListaRegaloAdmin();
    inpBuscar?.focus();
}

function abrirModalPromoRegalia() {
    const form = document.getElementById("form-promo-regalia");
    if (form) form.reset();
    document.getElementById("pr_id").value = "0";
    document.getElementById("titulo-modal-promo-reg").textContent = "Nueva Promoción de Regalía";
    document.querySelectorAll(".chk-prod-cond").forEach(c => c.checked = false);
    document.querySelectorAll("#lista-check-prods-promo .item-check-prod").forEach(lbl => {
        const esSinStock = lbl.dataset.sinStock === "1";
        lbl.classList.toggle("hidden", esSinStock);
        lbl.style.display = "";
    });
    const inpBusqCond = document.getElementById("buscar-prod-cond");
    if (inpBusqCond) inpBusqCond.value = "";
    const inpBusqReg = document.getElementById("pr-reg-buscar");
    if (inpBusqReg) inpBusqReg.value = "";
    document.getElementById("btn-limpiar-buscar-pr-reg")?.classList.add("hidden");
    seleccionarRegaloAdmin("");
    document.getElementById("pr-reg-lista-visual")?.classList.add("hidden");
    mostrarImagenExistentePromoReg("");
    seleccionarCondicionPromoReg("PRODUCTOS");

    const m = document.getElementById("modal-promo-regalia");
    if (m) {
        m.classList.remove("hidden");
        m.classList.add("flex");
    }
}

async function editarPromoRegalia(id) {
    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_regalias.php?accion=obtener_promo_regalia&id=${id}`);
        const data = await res.json();
        if (data.status !== "success" || !data.promo) {
            Swal.fire({ icon: "error", title: "Error", text: data.message || "No encontrada", confirmButtonColor: "#e11d48" });
            return;
        }
        const p = data.promo;
        document.getElementById("pr_id").value = p.id;
        document.getElementById("titulo-modal-promo-reg").textContent = "Editar Promoción de Regalía";
        document.getElementById("pr_nombre").value = p.nombre || "";
        document.getElementById("pr_modo_productos").value = p.modo_productos || "TODOS";
        document.getElementById("pr_cantidad_minima").value = Math.max(1, parseInt(p.cantidad_minima || 2, 10) || 2);
        const montoMinVal = parseFloat(p.monto_minimo || 0);
        document.getElementById("pr_monto_minimo").value = montoMinVal > 0 ? montoMinVal.toFixed(2) : "";
        const selGen = document.getElementById("pr_filtro_genero");
        if (selGen) selGen.value = p.filtro_genero || "TODOS";
        document.getElementById("pr_regalo_cantidad").value = p.regalo_cantidad || 1;
        document.getElementById("pr_fecha_inicio").value = p.fecha_inicio || "";
        document.getElementById("pr_fecha_fin").value = p.fecha_fin || "";
        mostrarImagenExistentePromoReg(p.imagen_url || "");
        const inpBusqReg = document.getElementById("pr-reg-buscar");
        if (inpBusqReg) inpBusqReg.value = "";
        document.getElementById("btn-limpiar-buscar-pr-reg")?.classList.add("hidden");
        seleccionarRegaloAdmin(p.regalo_key || "");

        const keysCond = (p.productos_condicion || []).map(String);
        document.querySelectorAll("#lista-check-prods-promo .item-check-prod").forEach(lbl => {
            const chk = lbl.querySelector(".chk-prod-cond");
            const valChk = chk ? String(chk.value) : "";
            const marcado = Boolean(valChk && (keysCond.includes(valChk) || (valChk.startsWith("prod_") && keysCond.includes(valChk.slice(5)))));
            if (chk) chk.checked = marcado;
            const esSinStock = lbl.dataset.sinStock === "1";
            // Mostrar solo los que tienen stock > 0, o los que ya estaban marcados en esta promo
            lbl.classList.toggle("hidden", esSinStock && !marcado);
            lbl.style.display = "";
        });

        seleccionarCondicionPromoReg(p.tipo_condicion || "PRODUCTOS");

        const m = document.getElementById("modal-promo-regalia");
        if (m) {
            m.classList.remove("hidden");
            m.classList.add("flex");
        }
    } catch (err) {
        Swal.fire({ icon: "error", title: "Error", text: "Error al cargar la promoción.", confirmButtonColor: "#e11d48" });
    }
}

function cerrarModalPromoRegalia() {
    const m = document.getElementById("modal-promo-regalia");
    if (m) {
        m.classList.add("hidden");
        m.classList.remove("flex");
    }
}

function seleccionarCondicionPromoReg(tipo) {
    document.getElementById("pr_tipo_condicion").value = tipo;
    document.querySelectorAll(".btn-cond-reg").forEach(btn => {
        const v = btn.getAttribute("data-cond");
        btn.className = (v === tipo)
            ? "btn-cond-reg py-2 px-2 rounded-xl font-bold text-[11px] bg-rose-600 text-white border border-rose-600 shadow-xs cursor-pointer"
            : "btn-cond-reg py-2 px-2 rounded-xl font-bold text-[11px] bg-white text-rose-800 border border-rose-200 hover:bg-rose-50 cursor-pointer";
    });

    const pProds = document.getElementById("subpanel-cond-PRODUCTOS");
    const pCant  = document.getElementById("subpanel-cond-CANTIDAD");
    const pMonto = document.getElementById("subpanel-cond-MONTO");
    const selModo = document.getElementById("pr_modo_productos");
    const lblTit  = document.getElementById("lbl-titulo-prods-cond");

    if (pCant) pCant.classList.toggle("hidden", tipo !== "CANTIDAD");
    if (pMonto) pMonto.classList.toggle("hidden", tipo !== "MONTO");
    // Mostrar selector visual de perfumes tanto para PRODUCTOS como para CANTIDAD (opcional en CANTIDAD)
    if (pProds) pProds.classList.toggle("hidden", tipo === "MONTO");

    if (selModo) selModo.classList.toggle("hidden", tipo !== "PRODUCTOS");
    if (lblTit) {
        lblTit.textContent = (tipo === "CANTIDAD")
            ? "Perfume(s) que cuentan para esa cantidad (Opcional — sin marcar = cualquiera):"
            : "Marca el/los perfume(s) con stock que activan la promo:";
    }
}

function filtrarCheckProductosPromo(q) {
    const txt = normalizarBusqRegAdmin(q);
    document.querySelectorAll("#lista-check-prods-promo .item-check-prod").forEach(lbl => {
        if (lbl.classList.contains("hidden")) return;
        lbl.style.display = (!txt || normalizarBusqRegAdmin(lbl.textContent).includes(txt)) ? "" : "none";
    });
}

document.getElementById("form-promo-regalia")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const regaloKey = (document.getElementById("pr_regalo_key")?.value || "").trim();
    if (!regaloKey) {
        Swal.fire({
            icon: "warning",
            title: "Selecciona el producto gratis",
            text: "Elige el perfume, variante o muestra que se entregará como regalía.",
            confirmButtonColor: "#e11d48"
        });
        abrirListaRegaloAdmin();
        return;
    }

    const btn = document.getElementById("btn-submit-promo-reg");
    if (btn) { btn.disabled = true; btn.textContent = "Guardando..."; }

    try {
        const fd = new FormData(this);
        fd.append("accion", "guardar_promo_regalia");
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_regalias.php`, { method: "POST", body: fd });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalPromoRegalia();
            await Swal.fire({ icon: "success", title: "¡Guardado!", text: data.message, confirmButtonColor: "#e11d48" });
            window.location.href = "regalias.php?tab=promos";
        } else {
            Swal.fire({ icon: "error", title: "Atención", text: data.message, confirmButtonColor: "#e11d48" });
        }
    } catch (err) {
        Swal.fire({ icon: "error", title: "Error", text: "No se pudo conectar con el servidor.", confirmButtonColor: "#e11d48" });
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = "Guardar Promoción"; }
    }
});

async function cambiarEstadoPromoRegalia(id, activo, limpiarFechaFin = false) {
    const fd = new FormData();
    fd.append("accion", "cambiar_estado_promo");
    fd.append("id", id);
    fd.append("activo", activo);
    if (limpiarFechaFin) {
        fd.append("limpiar_fecha_fin", "1");
    }
    const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_regalias.php`, { method: "POST", body: fd });
    return await res.json();
}

function gestionarSwitchPromoRegalia(id, checkbox) {
    if (!window.ES_ADMIN_REG) {
        if (checkbox) checkbox.checked = !checkbox.checked;
        return;
    }
    const promo = (window.promosRegaliasMap || {})[id];
    if (!promo) return;

    const activando = checkbox.checked;
    const esVencida = Boolean(promo.expirada);

    if (activando) {
        checkbox.checked = false; // Mantener apagado hasta que confirme
        if (esVencida) {
            Swal.fire({
                title: "Promoción Vencida",
                text: `La promoción "${promo.nombre}" ya venció. ¿Deseas reactivarla sin fecha límite?`,
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#e11d48",
                cancelButtonColor: "#9e9e9e",
                confirmButtonText: "Sí, reactivar",
                cancelButtonText: "Cancelar"
            }).then(async (res) => {
                if (!res.isConfirmed) return;
                await ejecutarSwitchPromoRegalia(id, true, checkbox, true);
            });
        } else {
            Swal.fire({
                title: "¿Activar Promoción?",
                text: `La promoción "${promo.nombre}" estará disponible en la tienda web y caja POS inmediatamente.`,
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#e11d48",
                cancelButtonColor: "#9e9e9e",
                confirmButtonText: "Sí, activar",
                cancelButtonText: "Cancelar"
            }).then(async (res) => {
                if (!res.isConfirmed) return;
                await ejecutarSwitchPromoRegalia(id, true, checkbox, false);
            });
        }
    } else {
        checkbox.checked = true; // Mantener encendido hasta que confirme
        Swal.fire({
            title: "¿Pausar Promoción?",
            text: `La promoción "${promo.nombre}" dejará de mostrarse en la tienda web y caja POS hasta que la vuelvas a activar.`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
            cancelButtonColor: "#9e9e9e",
            confirmButtonText: "Sí, pausar",
            cancelButtonText: "Cancelar"
        }).then(async (res) => {
            if (!res.isConfirmed) return;
            await ejecutarSwitchPromoRegalia(id, false, checkbox, false);
        });
    }
}

async function ejecutarSwitchPromoRegalia(id, activar, checkbox, limpiarFechaFin = false) {
    try {
        const data = await cambiarEstadoPromoRegalia(id, activar ? 1 : 0, limpiarFechaFin);
        if (data.status === "success") {
            checkbox.checked = activar;
            const badge = document.getElementById("badge-estado-pr-" + id);
            if (badge) {
                if (activar) {
                    badge.className = "inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200";
                    badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Activa';
                } else {
                    badge.className = "inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200";
                    badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pausada';
                }
            }
            if (window.promosRegaliasMap && window.promosRegaliasMap[id]) {
                window.promosRegaliasMap[id].activo = activar;
                window.promosRegaliasMap[id].esta_activa = activar;
                if (limpiarFechaFin) {
                    window.promosRegaliasMap[id].expirada = false;
                    window.promosRegaliasMap[id].fecha_fin_fmt = "Sin límite";
                }
            }
        } else {
            checkbox.checked = !activar;
            Swal.fire({ icon: "error", title: "Error", text: data.message || "No se pudo actualizar.", confirmButtonColor: "#e11d48" });
        }
    } catch (err) {
        checkbox.checked = !activar;
        Swal.fire({ icon: "error", title: "Error", text: "Problema de conexión con el servidor.", confirmButtonColor: "#e11d48" });
    }
}

function verDetallePromoRegalia(id) {
    const p = (window.promosRegaliasMap || {})[id];
    const modal = document.getElementById("modal-ver-promo-regalia");
    if (!p || !modal) return;

    document.getElementById("ver-pr-titulo").textContent = p.nombre || "Promoción con Regalía";
    document.getElementById("ver-pr-id-badge").textContent = "#REG-" + String(p.id).padStart(3, "0");

    const imgBox = document.getElementById("ver-pr-img-box");
    const imgUrl = p.imagen_promo || p.imagen_regalo || "";
    if (imgBox) {
        if (imgUrl) {
            imgBox.innerHTML = `<img src="${imgUrl}" alt="${p.nombre}" class="w-full h-full object-cover" onerror="this.parentElement.innerHTML='<i class=\\'ph-duotone ph-gift text-rose-400 text-2xl\\'></i>'">`;
        } else {
            imgBox.innerHTML = `<i class="ph-duotone ph-gift text-rose-400 text-2xl"></i>`;
        }
    }

    document.getElementById("ver-pr-modalidad").textContent = p.modalidad_lbl || "Promoción";
    document.getElementById("ver-pr-foto-badge").textContent = p.tiene_foto_propia ? "Foto promocional propia" : "Foto del regalo";
    document.getElementById("ver-pr-regalo").textContent = `🎁 ${p.regalo_cantidad}x ${p.regalo_nombre} (GRATIS)`;

    const stockEl = document.getElementById("ver-pr-stock");
    if (stockEl) {
        stockEl.textContent = `Stock disponible del regalo: ${p.regalo_stock} ud(s)`;
        stockEl.className = `text-[11px] font-bold mt-0.5 ${p.regalo_stock > 0 ? "text-emerald-700" : "text-red-600"}`;
    }

    document.getElementById("ver-pr-condicion").textContent = p.condicion_texto || "—";
    document.getElementById("ver-pr-desde").textContent = p.fecha_inicio_fmt || "Inmediato";
    document.getElementById("ver-pr-hasta").textContent = p.fecha_fin_fmt || "Sin límite";

    const estadoBox = document.getElementById("ver-pr-estado-badge");
    if (estadoBox) {
        if (p.esta_activa) {
            estadoBox.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Activa</span>';
        } else if (p.expirada) {
            estadoBox.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200"><span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span> Vencida</span>';
        } else {
            estadoBox.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pausada</span>';
        }
    }

    const btnEdit = document.getElementById("ver-pr-btn-editar");
    if (btnEdit) {
        btnEdit.onclick = () => {
            cerrarModalVerPromoRegalia();
            editarPromoRegalia(p.id);
        };
    }

    const btnDel = document.getElementById("ver-pr-btn-eliminar");
    if (btnDel) {
        btnDel.onclick = () => {
            cerrarModalVerPromoRegalia();
            eliminarPromoRegalia(p.id, p.nombre);
        };
    }

    modal.classList.remove("hidden");
    modal.classList.add("flex");
}

function cerrarModalVerPromoRegalia() {
    const modal = document.getElementById("modal-ver-promo-regalia");
    if (!modal) return;
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

function verDetalleHistorialRegalia(id) {
    const r = (window.historialRegaliasMap || {})[id];
    const modal = document.getElementById("modal-ver-historial-regalia");
    if (!r || !modal) return;

    const tasa = (typeof window.TASA_CAMBIO_REG === "number" && window.TASA_CAMBIO_REG > 0) ? window.TASA_CAMBIO_REG : 36.62;

    document.getElementById("ver-hist-id-badge").textContent = "#RG-" + String(r.id).padStart(3, "0");

    // 1. Qué se regaló
    const imgBox = document.getElementById("ver-hist-img-box");
    if (imgBox) {
        if (r.imagen) {
            imgBox.innerHTML = `<img src="${r.imagen}" alt="${r.nombre_completo}" class="w-full h-full object-cover" onerror="this.parentElement.innerHTML='<i class=\\'ph-duotone ph-gift text-rose-400 text-2xl\\'></i>'">`;
        } else {
            imgBox.innerHTML = `<i class="ph-duotone ph-gift text-rose-400 text-2xl"></i>`;
        }
    }

    document.getElementById("ver-hist-cat").textContent = r.categoria || "General";
    const varBadge = document.getElementById("ver-hist-var-badge");
    if (varBadge) {
        if (r.nombre_variante) {
            varBadge.textContent = "Variante: " + r.nombre_variante;
            varBadge.classList.remove("hidden");
        } else {
            varBadge.classList.add("hidden");
        }
    }
    document.getElementById("ver-hist-nombre").textContent = r.nombre_completo || r.prod_nombre || "Artículo";
    document.getElementById("ver-hist-sku").textContent = r.sku || "S/N";

    document.getElementById("ver-hist-cantidad").textContent = `${r.cantidad} ${r.cantidad === 1 ? "unidad" : "unidades"}`;
    document.getElementById("ver-hist-costo-unit").textContent = `C$ ${Number(r.costo_unitario || 0).toFixed(2)}`;
    document.getElementById("ver-hist-costo-total").textContent = `C$ ${Number(r.costo_total || 0).toFixed(2)}`;
    document.getElementById("ver-hist-costo-usd").textContent = `≈ $${(Number(r.costo_total || 0) / tasa).toFixed(2)} USD`;

    // 2. Cómo se regaló
    const comoBox = document.getElementById("ver-hist-como-box");
    const origenBadge = document.getElementById("ver-hist-origen-badge");
    const statusBadge = document.getElementById("ver-hist-status-badge");
    const comoDesc = document.getElementById("ver-hist-como-desc");

    if (r.origen === "PROMOCION") {
        if (comoBox) comoBox.className = "p-3.5 rounded-2xl border bg-purple-50/70 border-purple-200 space-y-2";
        if (origenBadge) origenBadge.innerHTML = '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">🎁 Por Promoción</span>';
        if (comoDesc) {
            comoDesc.textContent = r.promo_nombre
                ? `Entregada automáticamente al cumplir la promoción "${r.promo_nombre}".`
                : "Entregada automáticamente por una promoción de regalía en venta.";
        }
    } else if (r.origen === "CORTESIA_VENTA") {
        if (comoBox) comoBox.className = "p-3.5 rounded-2xl border bg-rose-50/70 border-rose-200 space-y-2";
        if (origenBadge) origenBadge.innerHTML = '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">💖 Cortesía en Venta POS</span>';
        if (comoDesc) comoDesc.textContent = "Agregada manualmente como cortesía dentro de una venta en caja POS (precio C$ 0.00).";
    } else {
        if (comoBox) comoBox.className = "p-3.5 rounded-2xl border bg-amber-50/70 border-amber-200 space-y-2";
        if (origenBadge) origenBadge.innerHTML = '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">✨ Regalía / Muestra Sin Venta</span>';
        if (comoDesc) comoDesc.textContent = "Entregada directamente fuera de caja como muestra, obsequio o promoción manual (descontada de inventario sin afectar caja).";
    }

    if (statusBadge) {
        if (r.anulada) {
            statusBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700 border border-red-200"><span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Anulada</span>';
        } else {
            statusBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aplicada</span>';
        }
    }

    const ventaBox = document.getElementById("ver-hist-venta-box");
    const facEl = document.getElementById("ver-hist-factura");
    const compRow = document.getElementById("ver-hist-comprados-row");
    const compEl = document.getElementById("ver-hist-comprados");

    if (r.numero_factura && ventaBox) {
        const totalTxt = (r.venta_total !== null && !isNaN(r.venta_total)) ? ` · Total: C$ ${Number(r.venta_total).toFixed(2)}` : "";
        if (facEl) facEl.textContent = `#${r.numero_factura}${totalTxt}`;
        if (r.articulos_comprados && compRow && compEl) {
            compEl.textContent = r.articulos_comprados;
            compRow.classList.remove("hidden");
        } else if (compRow) {
            compRow.classList.add("hidden");
        }
        ventaBox.classList.remove("hidden");
    } else if (ventaBox) {
        ventaBox.classList.add("hidden");
    }

    // Datos adicionales
    document.getElementById("ver-hist-destinatario").textContent = r.destinatario || "General";
    document.getElementById("ver-hist-motivo").textContent = r.motivo || "—";

    const repRow = document.getElementById("ver-hist-reposicion-row");
    const repEl = document.getElementById("ver-hist-reposicion");
    if (repRow && repEl) {
        if (r.costo_repuesto) {
            const deudTxt = r.deudor_nombre ? ` por ${r.deudor_nombre}` : "";
            const fechaTxt = r.fecha_reposicion ? ` (${r.fecha_reposicion})` : "";
            repEl.innerHTML = `<span class="text-emerald-700">✓ Costo Repuesto${deudTxt}${fechaTxt}</span>`;
            repRow.classList.remove("hidden");
        } else if (r.deudor_usuario_id && r.deudor_usuario_id > 0) {
            repEl.innerHTML = `<span class="text-red-700">⚠ Deudor pendiente: ${r.deudor_nombre || "Admin"}</span>`;
            repRow.classList.remove("hidden");
        } else {
            repEl.innerHTML = `<span class="text-zinc-600">Asumido por la tienda</span>`;
            repRow.classList.remove("hidden");
        }
    }

    const notasRow = document.getElementById("ver-hist-notas-row");
    const notasEl = document.getElementById("ver-hist-notas");
    if (r.notas && r.notas.trim() !== "" && notasRow && notasEl) {
        notasEl.textContent = r.notas;
        notasRow.classList.remove("hidden");
    } else if (notasRow) {
        notasRow.classList.add("hidden");
    }

    document.getElementById("ver-hist-usuario").textContent = r.usuario_nombre || "Usuario";
    document.getElementById("ver-hist-fecha").textContent = r.fecha_fmt || "—";

    modal.classList.remove("hidden");
    modal.classList.add("flex");
}

function cerrarModalVerHistorialRegalia() {
    const modal = document.getElementById("modal-ver-historial-regalia");
    if (!modal) return;
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
        cerrarModalVerPromoRegalia();
        cerrarModalVerHistorialRegalia();
    }
});

function eliminarPromoRegalia(id, nombre) {
    Swal.fire({
        title: "¿Eliminar promoción?",
        html: `Se eliminará la promoción <b>${nombre}</b>.`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#dc2626",
        cancelButtonColor: "#181114",
        confirmButtonText: "Sí, eliminar",
        cancelButtonText: "Cancelar",
        reverseButtons: true
    }).then(async (res) => {
        if (!res.isConfirmed) return;
        const fd = new FormData();
        fd.append("accion", "eliminar_promo_regalia");
        fd.append("id", id);
        const r = await fetch(`${window.APP_BASE || ''}/controllers/crud_regalias.php`, { method: "POST", body: fd });
        const data = await r.json();
        if (data.status === "success") {
            window.location.href = "regalias.php?tab=promos";
        } else {
            Swal.fire({ icon: "error", title: "Error", text: data.message, confirmButtonColor: "#e11d48" });
        }
    });
}

function exportarRegaliasExcel(origen) {
    window.location.href = `${window.APP_BASE || ''}/controllers/crud_regalias.php?accion=exportar_regalias&origen=${encodeURIComponent(origen || 'todos')}`;
}
