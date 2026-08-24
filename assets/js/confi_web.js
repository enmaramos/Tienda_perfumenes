let seccionActual = 'nuevo'; // Guarda si es 'nuevo' o 'bestseller'

// Variables independientes para la paginación de cada sección
let paginaActualNuevos = 0;
let paginaActualBest = 0;

/**
 * Abre el modal de selección de productos
 * @param {string} seccion - 'nuevo' o 'bestseller'
 */
function abrirModalAgregar(seccion) {
    seccionActual = seccion;

    const tituloModal = document.getElementById('modal_titulo_seccion');
    if (tituloModal) {
        tituloModal.innerText = seccion === 'nuevo'
            ? 'Agregar a Nuevos Ingresos'
            : 'Agregar a Best Sellers';
    }

    const contenedorLista = document.getElementById('lista_productos_modal');
    const items = Array.from(document.querySelectorAll('.item-producto-modal'));

    // 1. EVALUAR ESTADOS Y APLICAR ESTILOS
    items.forEach(item => {
        const chk = item.querySelector('.chk-producto');
        const badgeSpan = item.querySelector('.badge-estado-modal');
        const esActivo = item.getAttribute('data-activo') === '1';
        const yaAgregado = (seccion === 'nuevo')
            ? item.getAttribute('data-nuevo') === '1'
            : item.getAttribute('data-bestseller') === '1';

        // Atributo temporal para ordenar fácilmente con JS
        let grupoOrden = 1; // Grupo 1: Disponibles

        // Reset de clases
        chk.checked = false;
        chk.disabled = false;
        item.classList.remove('opacity-50', 'cursor-not-allowed', 'bg-stone-100/50', 'hover:bg-surface-container-high', 'cursor-pointer');

        if (!esActivo) {
            // Caso 3: Inactivo en inventario (Abajo del todo)
            grupoOrden = 3;
            chk.disabled = true;
            item.classList.add('opacity-50', 'cursor-not-allowed', 'bg-stone-100/50');
            if (badgeSpan) badgeSpan.innerHTML = '<span class="text-red-500">(Inactivo)</span>';
        } else if (yaAgregado) {
            // Caso 2: Ya agregado previamente (Medio)
            grupoOrden = 2;
            chk.checked = true;
            chk.disabled = true;
            item.classList.add('opacity-50', 'cursor-not-allowed', 'bg-stone-100/50');
            if (badgeSpan) badgeSpan.innerHTML = '<span class="text-stone-500 font-medium">(Ya agregado)</span>';
        } else {
            // Caso 1: Disponible para marcar (Arriba del todo)
            grupoOrden = 1;
            item.classList.add('hover:bg-surface-container-high', 'cursor-pointer');
            if (badgeSpan) badgeSpan.innerHTML = '';
        }

        item.setAttribute('data-grupo-orden', grupoOrden);
    });

    // 2. ORDENAR FÍSICAMENTE EN EL DOM (Grupo 1 -> Grupo 2 -> Grupo 3)
    items.sort((a, b) => {
        let ordenA = parseInt(a.getAttribute('data-grupo-orden'));
        let ordenB = parseInt(b.getAttribute('data-grupo-orden'));

        if (ordenA !== ordenB) {
            return ordenA - ordenB; // Ordena por grupo (1, 2, 3)
        }

        // Si son del mismo grupo, ordena alfabéticamente A-Z
        let nombreA = a.querySelector('.text-prod-nombre').innerText.toLowerCase();
        let nombreB = b.querySelector('.text-prod-nombre').innerText.toLowerCase();
        return nombreA.localeCompare(nombreB);
    });

    // Reinsertar elementos ordenados
    items.forEach(item => contenedorLista.appendChild(item));

    // Limpiar buscador al abrir
    const buscador = document.getElementById('buscar_producto_modal');
    if (buscador) {
        buscador.value = '';
        filtrarProductosModal();
    }

    const modal = document.getElementById('modalAgregarProducto');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
}

/**
 * Cierra el modal de selección
 */
function cerrarModalAgregar() {
    const modal = document.getElementById('modalAgregarProducto');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

/**
 * Filtra los elementos del modal en tiempo real por Nombre o SKU
 */
function filtrarProductosModal() {
    const input = document.getElementById('buscar_producto_modal').value.toLowerCase();
    const items = document.querySelectorAll('.item-producto-modal');

    items.forEach(item => {
        const nombre = item.querySelector('.text-prod-nombre').innerText.toLowerCase();
        item.style.display = nombre.includes(input) ? 'flex' : 'none';
    });
}

/**
 * Guarda todos los productos seleccionados en el modal (Sincronización masiva)
 */
function guardarProductosSeleccionados() {
    let seleccionados = [];
    let desmarcados = [];

    // Capturamos únicamente los elementos que NO están deshabilitados
    document.querySelectorAll('.chk-producto:not([disabled])').forEach(chk => {
        if (chk.checked) {
            seleccionados.push(chk.value);
        } else {
            desmarcados.push(chk.value);
        }
    });

    if (seleccionados.length === 0) {
        alert('Por favor selecciona al menos un producto.');
        return;
    }

    fetch('../../controllers/actualizar_home.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `accion=sincronizar_masivo&seccion=${seccionActual}&ids_marcados=${JSON.stringify(seleccionados)}&ids_desmarcados=${JSON.stringify(desmarcados)}`
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Ocurrió un error al actualizar los productos.');
            }
        })
        .catch(err => console.error('Error:', err));
}

/**
 * Enciende/Apaga el interruptor de visibilidad en el Home
 */
function cambiarEstadoHome(idProducto, tipoSeccion, estado) {
    fetch('../../controllers/actualizar_home.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `accion=toggle&id=${idProducto}&seccion=${tipoSeccion}&estado=${estado ? 1 : 0}`
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Si apaga un producto en automático, recarga para actualizar el ranking
                const esAutomatico = document.querySelector('input[name="modo_bestseller"][value="automatico"]')?.checked;
                if (tipoSeccion === 'bestseller' && esAutomatico && !estado) {
                    location.reload();
                }
            } else {
                alert('Ocurrió un error al actualizar el estado.');
            }
        })
        .catch(err => console.error('Error:', err));
}

/**
 * Elimina (desmarca) el producto de la sección en el Home
 */
function quitarDelHome(idProducto, tipoSeccion) {
    if (confirm('¿Deseas quitar este producto de esta sección?')) {
        fetch('../../controllers/actualizar_home.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `accion=quitar&id=${idProducto}&seccion=${tipoSeccion}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error al intentar quitar el producto.');
                }
            })
            .catch(err => console.error('Error:', err));
    }
}

/**
 * Controla la paginación dinámica para Nuevos Ingresos y Best Sellers (4 columnas x 2 filas)
 */
function cambiarPagina(seccion, direccion) {
    const esNuevo = (seccion === 'nuevos' || seccion === 'nuevo');
    const clasePagina = esNuevo ? '.pagina-nuevos' : '.pagina-bestsellers';
    const labelId = esNuevo ? 'label-pagina-nuevos' : 'label-pagina-bestseller';

    const paginas = document.querySelectorAll(clasePagina);
    const totalPaginas = paginas.length;

    if (totalPaginas <= 1) return;

    let paginaActual = esNuevo ? paginaActualNuevos : paginaActualBest;

    paginas[paginaActual].classList.add('hidden');
    paginaActual += direccion;

    if (paginaActual < 0) paginaActual = 0;
    if (paginaActual >= totalPaginas) paginaActual = totalPaginas - 1;

    if (esNuevo) {
        paginaActualNuevos = paginaActual;
    } else {
        paginaActualBest = paginaActual;
    }

    paginas[paginaActual].classList.remove('hidden');

    const label = document.getElementById(labelId);
    if (label) {
        label.innerText = `Página ${paginaActual + 1} de ${totalPaginas}`;
    }
}

/**
 * Cambia entre modo Manual y Automático para Best Sellers
 */
function cambiarModoBestSeller(nuevoModo) {
    fetch('../../controllers/actualizar_home.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `accion=cambiar_modo_bestseller&modo=${nuevoModo}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error al cambiar el modo');
        }
    })
    .catch(err => console.error('Error:', err));
}