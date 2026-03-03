const API_BASE = '/geo_rutas/api';

const api = {
    async request(endpoint, options = {}) {
        const url = `${API_BASE}${endpoint}`;
        const headers = {
            'Content-Type': 'application/json',
            ...options.headers
        };

        const token = localStorage.getItem('token');
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        try {
            const response = await fetch(url, {
                ...options,
                headers
            });

            const data = await response.json();

            if (!response.ok) {
                // Return structured error
                return {
                    success: false,
                    message: data.message || 'Error occurred',
                    status: response.status
                };
            }

            // Normalizing different API response formats
            // Some use {success: true, data: ...}, others {status: 'success', combi_id: ...}
            if (data.status === 'error' || (data.success === false)) {
                return {
                    success: false,
                    message: data.message || 'API error',
                    data: data
                };
            }

            return {
                success: true,
                data: data.data || data,
                message: data.message || ''
            };
        } catch (error) {
            console.error('API Request Failure:', error);
            return {
                success: false,
                message: 'No se pudo conectar con el servidor.'
            };
        }
    },

    get(endpoint) {
        return this.request(endpoint, { method: 'GET' });
    },

    post(endpoint, body) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(body)
        });
    },

    put(endpoint, body) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(body)
        });
    },

    delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }
};

const auth = {
    saveSession(userData) {
        localStorage.setItem('token', userData.token);
        localStorage.setItem('rol', userData.rol);
        localStorage.setItem('nombre', userData.nombre);
    },

    clearSession() {
        localStorage.clear();
    },

    isLoggedIn() {
        return !!localStorage.getItem('token');
    },

    getRole() {
        return localStorage.getItem('rol');
    },

    getName() {
        return localStorage.getItem('nombre');
    },

    checkAuth(requiredRole) {
        if (!this.isLoggedIn()) {
            window.location.href = 'index.html';
            return false;
        }
        if (requiredRole && this.getRole() !== requiredRole) {
            window.location.href = this.getRole() === 'admin' ? 'admin.html' : 'trazador.html';
            return false;
        }
        return true;
    },

    logout() {
        this.clearSession();
        window.location.href = 'index.html';
    }
};

