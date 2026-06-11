const getStoredToken = () => localStorage.getItem('auth_token');
const setStoredToken = (token) => localStorage.setItem('auth_token', token);
const clearStoredToken = () => localStorage.removeItem('auth_token');

function apiRequest(action, data = {}, method = 'POST') {
    const url = '/elitewash/api.php?action=' + encodeURIComponent(action);
    const headers = { 'Accept': 'application/json' };
    if (getStoredToken()) headers['Authorization'] = 'Bearer ' + getStoredToken();

    const options = {
        method: method,
        headers: headers
    };

    if (method === 'GET') {
        const qs = new URLSearchParams();
        for (const [k, v] of Object.entries(data)) qs.append(k, String(v));
        const sep = url.includes('?') ? '&' : '?';
        const finalUrl = url + sep + qs.toString();
        return fetch(finalUrl, options)
            .then(async r => {
                const text = await r.text();
                console.log('GET ' + finalUrl + ' -> ' + r.status, text.substring(0, 200));
                try {
                    const parsed = JSON.parse(text);
                    if (Array.isArray(parsed) || (parsed && typeof parsed === 'object' && !parsed.hasOwnProperty('success'))) {
                        return parsed;
                    }
                    if (!parsed.success && !['check_auth', 'get_settings', 'get_services', 'get_bookings', 'get_booking'].includes(action)) {
                        if (r.status === 401) clearStoredToken();
                        throw new Error(parsed.error || 'Request failed');
                    }
                    if (getStoredToken() && !parsed.authenticated) {
                        clearStoredToken();
                    }
                    return parsed;
                } catch(e) {
                    throw new Error('Invalid response from server (HTTP ' + r.status + '): ' + text.substring(0, 100));
                }
            });
    }

    if (!(data instanceof FormData)) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
    } else {
        delete options.headers['Content-Type'];
        options.body = data;
    }

    return fetch(url, options)
        .then(async r => {
            const text = await r.text();
            console.log('POST ' + url + ' -> ' + r.status, text.substring(0, 200));
            try {
                const parsed = JSON.parse(text);
                if (parsed.token) {
                    setStoredToken(parsed.token);
                }
                if (!parsed.success && !['check_auth', 'get_settings', 'get_services', 'get_bookings', 'get_booking'].includes(action)) {
                    if (r.status === 401) clearStoredToken();
                    throw new Error(parsed.error || 'Request failed');
                }
                return parsed;
            } catch(e) {
                throw new Error('Invalid response from server (HTTP ' + r.status + '): ' + text.substring(0, 100));
            }
        });
}

const api = {
    login: (username, password) => apiRequest('login', { username, password }).then(result => {
        if (result.success && result.username && result.role) {
            localStorage.setItem('elitewash_auth', JSON.stringify({ 
                authenticated: true, 
                username: result.username, 
                role: result.role 
            }));
        }
        return result;
    }),
    logout: () => {
        localStorage.removeItem('elitewash_auth');
        const result = apiRequest('logout', {}, 'GET');
        clearStoredToken();
        return result;
    },
    checkAuth: () => apiRequest('check_auth', {}, 'GET').then(data => {
        if (data.authenticated) return data;
        const stored = localStorage.getItem('elitewash_auth');
        if (stored) return JSON.parse(stored);
        return { authenticated: false };
    }),

    getSettings: () => apiRequest('get_settings', {}, 'GET'),
    saveSettings: (formData) => apiRequest('save_settings', formData),

    getServices: () => apiRequest('get_services', {}, 'GET').catch(() => {
        const stored = localStorage.getItem('elitewash_services');
        return stored ? JSON.parse(stored) : [];
    }),
    createService: (name, price) => apiRequest('create_service', { name, price }),
    updateService: (id, name, price) => apiRequest('update_service', { id, name, price }),
    deleteService: (id) => fetch('/elitewash/api.php?action=delete_service&id=' + encodeURIComponent(id), {
            headers: { 'Authorization': 'Bearer ' + getStoredToken() }
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) throw new Error(data.error);
            return data;
        }),
    getBookings: () => apiRequest('get_bookings', {}, 'GET'),
    createBooking: (data) => apiRequest('create_booking', data),
    getBooking: (id) => apiRequest('get_booking', { id }, 'GET'),
    updateBooking: (id, data) => apiRequest('update_booking', { 
        id, 
        owner_name: data.ownerName, 
        car_brand: data.carBrand, 
        car_model: data.carModel, 
        plate_number: data.plateNumber, 
        service_id: data.serviceId 
    }),
    deleteBooking: (id) => fetch('/elitewash/api.php?action=delete_booking&id=' + encodeURIComponent(id), {
            headers: { 'Authorization': 'Bearer ' + getStoredToken() }
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) throw new Error(data.error);
            return data;
        })
};