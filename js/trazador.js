document.addEventListener('DOMContentLoaded', () => {
    // Verificar autenticación
    if (!auth.checkAuth('trazador')) return;

    // Mostrar nombre del trazador
    document.getElementById('tracerName').textContent = `Hola, ${auth.getName()}`;

    // Cargar dashboard
    loadMicros();

    // Eventos
    document.getElementById('addPriceBtn').addEventListener('click', addPriceRow);
    document.getElementById('saveAllBtn').addEventListener('click', saveEverything);
});

let priceTable = [];
const alertBox = document.getElementById('alert');
const priceList = document.getElementById('priceList');
const microsList = document.getElementById('microsList');
const dashboardView = document.getElementById('dashboardView');
const wizardView = document.getElementById('wizardView');

function showAlert(msg, type = 'error') {
    alertBox.textContent = msg;
    alertBox.className = `alert alert-${type}`;
    alertBox.style.display = 'block';

    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (type !== 'success') {
        setTimeout(() => {
            alertBox.style.display = 'none';
        }, 5000);
    }
}

function showCreateForm() {
    dashboardView.style.display = 'none';
    wizardView.style.display = 'block';
    priceTable = [];
    renderPriceTable();
    document.getElementById('numero_unidad').value = '';
    document.getElementById('descripcion').value = '';
    if (window.lucide) lucide.createIcons();
}

function showDashboard() {
    wizardView.style.display = 'none';
    dashboardView.style.display = 'block';
    loadMicros();
}

async function loadMicros() {
    microsList.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: var(--text-muted); padding: 3rem;">Cargando tus micros...</div>';

    const result = await api.get('/combis/list_combis.php');

    if (result.success) {
        renderMicros(result.data);
    } else {
        showAlert(result.message);
        microsList.innerHTML = `<div style="grid-column: 1/-1; text-align: center; color: var(--error); padding: 2rem;">${result.message}</div>`;
    }
}

function renderMicros(micros) {
    if (!micros || micros.length === 0) {
        microsList.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; color: var(--text-muted); padding: 4rem; background: var(--card-bg); border-radius: 20px; border: 1px dashed var(--border);">
                <i data-lucide="info" style="width: 48px; height: 48px; margin-bottom: 1rem; opacity: 0.5;"></i>
                <p>No tienes micros registradas todavía.</p>
                <button onclick="showCreateForm()" class="btn-sm" style="margin-top: 1rem;">Comenzar ahora</button>
            </div>
        `;
        if (window.lucide) lucide.createIcons();
        return;
    }

    microsList.innerHTML = '';
    micros.forEach(micro => {
        const hasRoute = micro.estado_ruta === 'ruta lista';
        const card = document.createElement('div');
        card.className = 'glass-card';
        card.style.padding = '1.5rem';
        card.style.maxWidth = 'none';

        card.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                <div style="background: rgba(99, 102, 241, 0.1); padding: 10px; border-radius: 12px;">
                    <i data-lucide="bus" style="color: var(--primary);"></i>
                </div>
                <span class="badge ${hasRoute ? 'badge-success' : 'badge-pending'}" style="${hasRoute ? 'background: rgba(16, 185, 129, 0.1); color: var(--success);' : ''}">
                    ${micro.estado_ruta}
                </span>
            </div>
            <h4 style="margin-bottom: 0.5rem;">${micro.numero_unidad}</h4>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem; min-height: 2.5rem;">
                ${micro.descripcion || 'Sin descripción'}
            </p>
            <div style="display: flex; gap: 10px;">
                <button onclick="trazarMicro(${micro.id}, '${micro.numero_unidad}', ${micro.ruta_id || 'null'})" class="btn-sm" style="flex: 1;">
                    <i data-lucide="map-pin" style="width: 14px; height: 14px; vertical-align: middle; margin-right: 4px;"></i>
                    ${hasRoute ? 'Editar Lógica' : 'Trazar Ruta'}
                </button>
                ${hasRoute ? `
                <button onclick="verRuta(${micro.id}, '${micro.numero_unidad}')" class="btn-sm secondary" style="flex: 1;" title="Visualizar la ruta">
                    <i data-lucide="eye" style="width: 14px; height: 14px; vertical-align: middle; margin-right: 4px;"></i>
                    Ver Ruta
                </button>
                ` : ''}
            </div>
        `;
        microsList.appendChild(card);
    });

    if (window.lucide) lucide.createIcons();
}

async function trazarMicro(combiId, nombre, rutaId) {
    localStorage.setItem('combi_id_actual', combiId);
    localStorage.setItem('micro_nombre_actual', nombre);

    let finalRutaId = rutaId;

    if (!finalRutaId) {
        // Crear ruta si no existe
        const res = await api.post('/rutas/create_ruta.php', {
            combi_id: combiId,
            nombre: `Ruta de ${nombre}`
        });
        if (res.success) {
            finalRutaId = res.data.ruta_id;
        } else {
            return showAlert('Error al inicializar la ruta: ' + res.message);
        }
    }

    localStorage.setItem('ruta_id_actual', finalRutaId);
    window.location.href = 'mapa_ida.html';
}

function verRuta(combiId, nombre) {
    localStorage.setItem('combi_id_actual', combiId);
    localStorage.setItem('micro_nombre_actual', nombre);
    window.location.href = 'ver_ruta.html';
}

function addPriceRow() {
    const origen = document.getElementById('origen').value.trim();
    const destino = document.getElementById('destino').value.trim();
    const precio = document.getElementById('precio').value;

    if (!origen || !destino || !precio) {
        alert('Por favor, completa los campos de origen, destino y precio.');
        return;
    }

    priceTable.push({
        origen,
        destino,
        precio: parseFloat(precio)
    });

    // Limpiar campos
    document.getElementById('origen').value = '';
    document.getElementById('destino').value = '';
    document.getElementById('precio').value = '';

    renderPriceTable();
}

function deletePriceRow(index) {
    priceTable.splice(index, 1);
    renderPriceTable();
}

function renderPriceTable() {
    if (priceTable.length === 0) {
        priceList.innerHTML = '<tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">Agrega al menos una fila de precio.</td></tr>';
        return;
    }

    priceList.innerHTML = '';
    priceTable.forEach((row, index) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${index + 1}</td>
            <td>${row.origen}</td>
            <td>${row.destino}</td>
            <td><span style="color: var(--success); font-weight: 600;">$${row.precio.toFixed(2)}</span></td>
            <td style="text-align: right;">
                <button onclick="deletePriceRow(${index})" class="btn-sm" style="background: var(--error);">Eliminar</button>
            </td>
        `;
        priceList.appendChild(tr);
    });

    // Re-initialize icons if needed (though none in table yet)
    if (window.lucide) lucide.createIcons();
}

async function saveEverything() {
    const numero_unidad = document.getElementById('numero_unidad').value.trim();
    const descripcion = document.getElementById('descripcion').value.trim();

    if (!numero_unidad) {
        return showAlert('El nombre de la línea/micro es obligatorio.');
    }

    if (priceTable.length === 0) {
        return showAlert('Debes agregar al menos un precio a la tabla.');
    }

    const saveBtn = document.getElementById('saveAllBtn');
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i data-lucide="loader-2" class="spin" style="width: 18px; height: 18px;"></i> Guardando...';
    if (window.lucide) lucide.createIcons();

    // 1. Crear Combi
    const combiResult = await api.post('/combis/create_combi.php', {
        numero_unidad,
        descripcion
    });

    if (!combiResult.success) {
        showAlert(combiResult.message);
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<i data-lucide="save" style="width: 18px; height: 18px;"></i> Guardar y continuar (Ir al Mapa)';
        if (window.lucide) lucide.createIcons();
        return;
    }

    const combiId = combiResult.data.combi_id;
    localStorage.setItem('combi_id_actual', combiId);
    localStorage.setItem('micro_nombre_actual', numero_unidad);

    // 2. Crear Ruta
    const rutaRes = await api.post('/rutas/create_ruta.php', {
        combi_id: combiId,
        nombre: `Ruta de ${numero_unidad}`
    });

    if (!rutaRes.success) {
        showAlert('Combi creada pero falló al crear la ruta: ' + rutaRes.message);
        saveBtn.disabled = false;
        return;
    }

    const rutaId = rutaRes.data.ruta_id;
    localStorage.setItem('ruta_id_actual', rutaId);

    // 3. Guardar Precios
    for (const p of priceTable) {
        await api.post('/precios/crear_precio.php', {
            combi_id: combiId,
            origen: p.origen,
            destino: p.destino,
            precio: p.precio
        });
    }

    showAlert('✅ Micro y precios registrados con éxito. Redirigiendo al mapa...', 'success');

    setTimeout(() => {
        window.location.href = 'mapa_ida.html';
    }, 2000);
}
