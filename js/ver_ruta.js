let map;

async function initMap() {
    // Coordenadas por defecto
    const center = { lat: 20.085, lng: -98.37 };

    map = new google.maps.Map(document.getElementById("map"), {
        center: center,
        zoom: 13,
        clickableIcons: false,
        disableDefaultUI: false, // Permitir zoom y controles naturales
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

    // Traer la info de esta combi desde el endpoint
    const result = await api.get('/combis/get_public_detail.php?id=' + combiId);

    if (!result.success) {
        alert("No se pudo cargar la ruta: " + result.message);
        return;
    }

    const data = result.data.ruta;
    const bounds = new google.maps.LatLngBounds();

    // Dibujar IDA (Azul)
    if (data.ida && data.ida.polyline) {
        const pathIda = google.maps.geometry.encoding.decodePath(data.ida.polyline);
        const polyIda = new google.maps.Polyline({
            path: pathIda,
            geodesic: true,
            strokeColor: '#4f46e5',
            strokeOpacity: 0.8,
            strokeWeight: 5,
            map: map
        });

        // Extender límites para ajustar la pantalla a toda la ida
        pathIda.forEach(latLng => bounds.extend(latLng));
    }

    // Dibujar REGRESO (Rojo)
    if (data.regreso && data.regreso.polyline) {
        const pathRegreso = google.maps.geometry.encoding.decodePath(data.regreso.polyline);
        const polyRegreso = new google.maps.Polyline({
            path: pathRegreso,
            geodesic: true,
            strokeColor: '#ef4444', // Rojo para el regreso
            strokeOpacity: 0.8,
            strokeWeight: 5,
            map: map
        });

        // Extender límites también con el regreso
        pathRegreso.forEach(latLng => bounds.extend(latLng));
    }

    // Ajustar el zoom y posición para que quepan completas ambas rutas orgánicamente
    if (!bounds.isEmpty()) {
        map.fitBounds(bounds);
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
    // Sincronizar tema de iconos
    if (typeof ui !== 'undefined' && ui.updateThemeIcons) ui.updateThemeIcons(localStorage.getItem('theme') || 'dark');
});
