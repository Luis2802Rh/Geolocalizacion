let map;
let directionsService;
let directionsRenderer;

let originPoint = null;
let destinationPoint = null;
let waypoints = []; // { location: latLng, stopover: true }

let routePolylineEncoded = null;
let routeDistance = 0;
let routeDuration = 0;

let type = 'ida'; // Por defecto

function initMap() {
    // Coordenadas por defecto (Tulancingo/Pachuca aprox)
    const center = { lat: 20.085, lng: -98.37 };

    map = new google.maps.Map(document.getElementById("map"), {
        center: center,
        zoom: 14,
        clickableIcons: false,
        disableDefaultUI: false,
        streetViewControl: false,
        fullscreenControl: true
    });

    directionsService = new google.maps.DirectionsService();
    directionsRenderer = new google.maps.DirectionsRenderer({
        map: map,
        draggable: true,
        suppressMarkers: false,
        polylineOptions: {
            strokeColor: type === 'ida' ? '#4f46e5' : '#ef4444',
            strokeOpacity: 0.8,
            strokeWeight: 5
        }
    });

    // Detectar si la ruta cambió al arrastrarla
    directionsRenderer.addListener("directions_changed", () => {
        const directions = directionsRenderer.getDirections();
        if (directions && directions.routes && directions.routes.length > 0) {
            extractRouteData(directions);
        }
    });

    map.addListener("click", (e) => {
        handleMapClick(e.latLng);
    });

    // Detectar tipo desde el body data-type o URL
    type = document.body.getAttribute('data-route-type') || 'ida';
    document.getElementById('routeTitle').textContent = `Trazando ruta de ${type.toUpperCase()}`;
    document.getElementById('microName').textContent = localStorage.getItem('micro_nombre_actual') || 'Micro Seleccionada';

    // Update stroke color based on type
    if (type === 'regreso') {
        directionsRenderer.setOptions({
            polylineOptions: {
                strokeColor: '#ef4444',
                strokeOpacity: 0.8,
                strokeWeight: 5
            }
        });
    }
}

function handleMapClick(latLng) {
    if (!originPoint) {
        originPoint = latLng;
        placeMarker(originPoint, "Origen");
    } else if (!destinationPoint) {
        destinationPoint = latLng;
        calculateRoute();
    } else {
        // En modo 'Agregar parada', los clics siguientes añaden waypoints
        const btn = document.getElementById('addWaypointBtn');
        if (btn && btn.classList.contains('active')) {
            waypoints.push({ location: latLng, stopover: true });
            calculateRoute();
            btn.classList.remove('active');
            btn.style.background = '';
            btn.style.color = '';
        } else {
            alert('Para agregar paradas, haz clic en el botón "Parada" y luego en el mapa. También puedes arrastrar la ruta.');
        }
    }
    updatePointsCount();
}

let originMarker = null;
function placeMarker(latLng, title) {
    if (originMarker) originMarker.setMap(null);
    originMarker = new google.maps.Marker({
        position: latLng,
        map: map,
        title: title
    });
}

function toggleWaypointMode() {
    if (!originPoint || !destinationPoint) {
        alert("Primero establece un Origen y un Destino.");
        return;
    }
    const btn = document.getElementById('addWaypointBtn');
    btn.classList.toggle('active');
    if (btn.classList.contains('active')) {
        btn.style.background = 'var(--primary)';
        btn.style.color = 'white';
    } else {
        btn.style.background = '';
        btn.style.color = '';
    }
}

function calculateRoute() {
    if (!originPoint || !destinationPoint) return;

    // Remover marcador temporal de origen porque directionsRenderer pondrá los suyos
    if (originMarker) {
        originMarker.setMap(null);
        originMarker = null;
    }

    const request = {
        origin: originPoint,
        destination: destinationPoint,
        waypoints: waypoints,
        travelMode: google.maps.TravelMode.DRIVING,
    };

    directionsService.route(request, (result, status) => {
        if (status === google.maps.DirectionsStatus.OK) {
            directionsRenderer.setDirections(result);
            extractRouteData(result);
            document.getElementById('addWaypointBtn').style.display = 'inline-flex';
            document.getElementById('saveBtn').disabled = false;
        } else {
            alert('Error al calcular la ruta: ' + status);
        }
    });
}

function extractRouteData(result) {
    const route = result.routes[0];
    routePolylineEncoded = route.overview_polyline;

    // Sum distance and duration from all legs
    routeDistance = 0;
    routeDuration = 0;
    route.legs.forEach(leg => {
        if (leg.distance) routeDistance += leg.distance.value; // metros
        if (leg.duration) routeDuration += leg.duration.value; // segundos
    });

    // Extracted directly from directions, update our state if they dragged markers
    originPoint = route.legs[0].start_location;
    destinationPoint = route.legs[route.legs.length - 1].end_location;

    // Waypoints extracted from dragged route
    waypoints = [];
    if (route.legs.length > 1) {
        for (let i = 0; i < route.legs.length - 1; i++) {
            waypoints.push({ location: route.legs[i].end_location, stopover: true });
        }
    }

    updatePointsCount();
}

function undoLastPoint() {
    if (waypoints.length > 0) {
        waypoints.pop();
        calculateRoute();
    } else if (destinationPoint) {
        destinationPoint = null;
        directionsRenderer.setDirections({ routes: [] });
        routePolylineEncoded = null;
        document.getElementById('saveBtn').disabled = true;
        document.getElementById('addWaypointBtn').style.display = 'none';
        placeMarker(originPoint, "Origen");
        updatePointsCount();
    } else if (originPoint) {
        originPoint = null;
        if (originMarker) originMarker.setMap(null);
        updatePointsCount();
    }
}

function clearAllPoints() {
    if (confirm('¿Estás seguro de que deseas borrar toda la ruta?')) {
        originPoint = null;
        destinationPoint = null;
        waypoints = [];
        routePolylineEncoded = null;
        directionsRenderer.setDirections({ routes: [] });
        if (originMarker) originMarker.setMap(null);
        document.getElementById('saveBtn').disabled = true;
        document.getElementById('addWaypointBtn').style.display = 'none';
        const wBtn = document.getElementById('addWaypointBtn');
        if (wBtn) {
            wBtn.classList.remove('active');
            wBtn.style.background = '';
            wBtn.style.color = '';
        }
        updatePointsCount();
    }
}

function updatePointsCount() {
    let count = 0;
    if (originPoint) count++;
    if (destinationPoint) count++;
    count += waypoints.length;
    document.getElementById('pointsCount').textContent = count;
}

async function saveRoute() {
    if (!routePolylineEncoded) {
        alert('Debes calcular una ruta válida primero.');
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
        polyline: routePolylineEncoded,
        distancia_metros: routeDistance,
        duracion_segundos: routeDuration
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

    const undoBtn = document.getElementById('undoBtn');
    if (undoBtn) undoBtn.addEventListener('click', undoLastPoint);

    const clearBtn = document.getElementById('clearBtn');
    if (clearBtn) clearBtn.addEventListener('click', clearAllPoints);

    const saveBtn = document.getElementById('saveBtn');
    if (saveBtn) saveBtn.addEventListener('click', saveRoute);

    const addWaypointBtn = document.getElementById('addWaypointBtn');
    if (addWaypointBtn) addWaypointBtn.addEventListener('click', toggleWaypointMode);

    // Sincronizar tema de iconos
    if (typeof ui !== 'undefined' && ui.updateThemeIcons) ui.updateThemeIcons(localStorage.getItem('theme') || 'dark');
});
