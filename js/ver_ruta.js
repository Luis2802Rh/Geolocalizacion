let map;

async function initMap() {
    // Coordenadas por defecto (Tulancingo/Pachuca)
    const center = { lat: 20.085, lng: -98.37 };

    map = new google.maps.Map(document.getElementById("map"), {
        center: center,
        zoom: 13,
        clickableIcons: false,
        disableDefaultUI: false,
        streetViewControl: false,
        fullscreenControl: true
    });

    // Leer la combi seleccionada
    const combiId = localStorage.getItem('combi_id_actual');
    const microNombre = localStorage.getItem('micro_nombre_actual');

    if (microNombre) {
        document.getElementById('microName').textContent = microNombre;
        document.getElementById('routeTitle').textContent = `Ruta oficial: ${microNombre}`;
    }

    if (!combiId) {
        alert("Error: No se encontró ID de combi.");
        return;
    }

    // Traer la info de esta combi desde el endpoint público
    const result = await api.get('/combis/get_public_detail.php?id=' + combiId);

    if (!result.success) {
        alert("No se pudo cargar la ruta: " + result.message);
        return;
    }

    // La respuesta tiene: { id, numero_unidad, descripcion, ruta: { polyline_ida, polyline_regreso, ... }, precios: [] }
    const rutaData = result.data.ruta;
    const bounds = new google.maps.LatLngBounds();
    let hasRoutes = false;

    // Dibujar IDA (Azul)
    if (rutaData && rutaData.polyline_ida) {
        const pathIda = google.maps.geometry.encoding.decodePath(rutaData.polyline_ida);
        if (pathIda.length > 0) {
            new google.maps.Polyline({
                path: pathIda,
                geodesic: true,
                strokeColor: '#4f46e5',
                strokeOpacity: 0.85,
                strokeWeight: 5,
                map: map
            });
            pathIda.forEach(latLng => bounds.extend(latLng));
            hasRoutes = true;
        }
    }

    // Dibujar REGRESO (Rojo)
    if (rutaData && rutaData.polyline_regreso) {
        const pathRegreso = google.maps.geometry.encoding.decodePath(rutaData.polyline_regreso);
        if (pathRegreso.length > 0) {
            new google.maps.Polyline({
                path: pathRegreso,
                geodesic: true,
                strokeColor: '#ef4444',
                strokeOpacity: 0.85,
                strokeWeight: 5,
                map: map
            });
            pathRegreso.forEach(latLng => bounds.extend(latLng));
            hasRoutes = true;
        }
    }

    // Ajustar el mapa para que quepan ambas rutas
    if (hasRoutes && !bounds.isEmpty()) {
        map.fitBounds(bounds);
    } else {
        const mapDiv = document.getElementById('map');
        mapDiv.insertAdjacentHTML('afterbegin', `
            <div style="position:absolute;top:20px;left:50%;transform:translateX(-50%);
                background:rgba(0,0,0,0.6);color:white;padding:10px 20px;border-radius:8px;z-index:10;font-size:0.85rem;">
                ⚠️ Esta micro aún no tiene ruta trazada.
            </div>
        `);
    }
}

// Función para manejar errores de carga de Google Maps
window.gm_authFailure = function () {
    const mapDiv = document.getElementById('map');
    mapDiv.innerHTML = `
        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; padding: 2rem; text-align: center; background: rgba(0,0,0,0.05); border-radius: 20px;">
            <i data-lucide="map-pin-off" style="width: 48px; height: 48px; color: var(--error); margin-bottom: 1rem;"></i>
            <h4 style="color: var(--text);">Error de Google Maps</h4>
            <p style="color: var(--text-muted); max-width: 400px; margin-top: 0.5rem;">
                Parece que falta la <strong>API KEY</strong> de Google Maps o es inválida.
                Por favor asegura que la consola Google Cloud esté bien configurada.
            </p>
        </div>
    `;
    if (window.lucide) lucide.createIcons();
};

document.addEventListener('DOMContentLoaded', () => {
    if (typeof ui !== 'undefined' && ui.updateThemeIcons) ui.updateThemeIcons(localStorage.getItem('theme') || 'dark');
});
