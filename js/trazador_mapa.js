let map;
let polyline;
let points = [];
let type = 'ida'; // Por defecto
const API_BASE = '/geo_rutas/api';

function initMap() {
    // Coordenadas por defecto (Tulancingo/Pachuca aprox)
    const center = { lat: 20.085, lng: -98.37 };

    map = new google.maps.Map(document.getElementById("map"), {
        center: center,
        zoom: 14,
        mapId: 'DEMO_MAP_ID', // Requerido para algunas funciones modernas
        clickableIcons: false,
        disableDefaultUI: false,
        streetViewControl: false,
        fullscreenControl: true
    });

    polyline = new google.maps.Polyline({
        path: points,
        geodesic: true,
        strokeColor: type === 'ida' ? '#4f46e5' : '#ef4444',
        strokeOpacity: 0.8,
        strokeWeight: 4,
        map: map
    });

    map.addListener("click", (e) => {
        addPoint(e.latLng);
    });

    // Detectar tipo desde el body data-type o URL
    type = document.body.getAttribute('data-route-type') || 'ida';
    document.getElementById('routeTitle').textContent = `Trazando ruta de ${type.toUpperCase()}`;
    document.getElementById('microName').textContent = localStorage.getItem('micro_nombre_actual') || 'Micro Seleccionada';

    // Si es regreso, podríamos querer mostrar la de ida como referencia (opcional)
    if (type === 'regreso') {
        polyline.setOptions({ strokeColor: '#ef4444' });
    }
}

function addPoint(latLng) {
    points.push({
        lat: latLng.lat(),
        lng: latLng.lng()
    });
    updatePolyline();
}

function undoLastPoint() {
    if (points.length > 0) {
        points.pop();
        updatePolyline();
    }
}

function clearAllPoints() {
    if (confirm('¿Estás seguro de que deseas borrar todos los puntos trazados?')) {
        points = [];
        updatePolyline();
    }
}

function updatePolyline() {
    polyline.setPath(points);
    document.getElementById('pointsCount').textContent = points.length;
}

async function saveRoute() {
    if (points.length < 2) {
        alert('Debes trazar al menos 2 puntos para formar una ruta.');
        return;
    }

    const ruta_id = localStorage.getItem('ruta_id_actual');
    if (!ruta_id) {
        alert('Error: No se encontró el ID de la ruta. Regresa al panel.');
        window.location.href = 'trazador.html';
        return;
    }

    const saveBtn = document.getElementById('saveBtn');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Guardando...';

    const result = await api.post('/rutas/guardar_puntos.php', {
        ruta_id: parseInt(ruta_id),
        tipo: type,
        puntos: points
    });

    if (result.success) {
        if (type === 'ida') {
            window.location.href = 'mapa_regreso.html';
        } else {
            alert('✅ Ruta de ida y regreso guardadas correctamente.');
            window.location.href = 'trazador.html';
        }
    } else {
        alert('Error al guardar: ' + result.message);
        saveBtn.disabled = false;
        saveBtn.textContent = type === 'ida' ? 'Guardar Ida y Continuar' : 'Finalizar y Guardar';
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
                Por favor, abre el archivo HTML y reemplaza <code>YOUR_API_KEY</code> por tu llave real.
            </p>
            <button onclick="window.location.reload()" class="btn-sm" style="margin-top: 1.5rem;">Reintentar</button>
        </div>
    `;
    if (window.lucide) lucide.createIcons();
};

// Escuchar eventos de botones cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    // Si después de 3 segundos no cargó el mapa y no hay objeto google, mostrar aviso
    setTimeout(() => {
        if (typeof google === 'undefined') {
            const mapDiv = document.getElementById('map');
            if (mapDiv.innerHTML.trim() === "") {
                gm_authFailure();
            }
        }
    }, 5000);

    document.getElementById('undoBtn').addEventListener('click', undoLastPoint);
    document.getElementById('clearBtn').addEventListener('click', clearAllPoints);
    document.getElementById('saveBtn').addEventListener('click', saveRoute);

    // Sincronizar tema de iconos
    if (ui) ui.updateThemeIcons(localStorage.getItem('theme') || 'dark');
});
