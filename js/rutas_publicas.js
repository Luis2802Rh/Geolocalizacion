document.addEventListener('DOMContentLoaded', () => {
    loadPublicRoutes();
});

async function loadPublicRoutes() {
    const grid = document.getElementById('publicRutasGrid');
    const loading = document.getElementById('loading');

    // Llamar al endpoint puro sin necesidad de Auth
    const result = await api.get('/combis/list_public.php');

    loading.style.display = 'none';
    grid.style.display = 'grid';

    if (!result.success) {
        grid.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; color: var(--error); padding: 3rem; background: var(--card-bg); border-radius: 20px;">
                <i data-lucide="alert-circle" style="width: 48px; height: 48px; margin-bottom: 1rem;"></i>
                <p>${result.message}</p>
            </div>
        `;
        if (window.lucide) lucide.createIcons();
        return;
    }

    renderRoutes(result.data);
}

function renderRoutes(combis) {
    const grid = document.getElementById('publicRutasGrid');

    if (!combis || combis.length === 0) {
        grid.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; color: var(--text-muted); padding: 4rem; background: var(--card-bg); border-radius: 20px; border: 1px dashed var(--border);">
                <i data-lucide="map" style="width: 48px; height: 48px; margin-bottom: 1rem; opacity: 0.5;"></i>
                <p>No hay rutas trazadas disponibles públicamente en este momento.</p>
            </div>
        `;
        if (window.lucide) lucide.createIcons();
        return;
    }

    grid.innerHTML = '';
    combis.forEach(combi => {
        const card = document.createElement('div');
        card.className = 'glass-card';
        card.style.padding = '1.5rem';
        card.style.display = 'flex';
        card.style.flexDirection = 'column';
        card.style.gap = '1rem';

        card.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div style="background: rgba(99, 102, 241, 0.1); padding: 12px; border-radius: 14px;">
                    <i data-lucide="bus-front" style="color: var(--primary); width: 24px; height: 24px;"></i>
                </div>
            </div>
            
            <div>
                <h3 style="margin: 0.5rem 0 0.25rem 0;">${combi.numero_unidad}</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0; min-height: 2.5rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                    ${combi.descripcion || 'Sin descripción disponible.'}
                </p>
            </div>

            <button onclick="verRecorrido(${combi.id}, '${combi.numero_unidad}')" class="btn-sm" style="width: 100%; margin-top: auto;">
                <i data-lucide="map-pin" style="width: 16px; height: 16px; margin-right: 6px;"></i>
                Ver Recorrido en Mapa
            </button>
        `;
        grid.appendChild(card);
    });

    if (window.lucide) lucide.createIcons();
}

function verRecorrido(combiId, nombre) {
    // Reutilizamos la vista ver_ruta.html
    localStorage.setItem('combi_id_actual', combiId);
    localStorage.setItem('micro_nombre_actual', nombre);
    window.location.href = 'ver_ruta.html';
}
