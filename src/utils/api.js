// File: src/utils/api.js
import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    timeout: 20000,
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    }
});

export const getAuthToken = () =>
    localStorage.getItem('token') || sessionStorage.getItem('token');

export const clearAuthStorage = () => {
    localStorage.removeItem('token');
    localStorage.removeItem('user_profile');
    sessionStorage.removeItem('token');
    sessionStorage.removeItem('user_profile');
};

export const revokeAuthToken = async () => {
    try {
        if (getAuthToken()) {
            await api.post('/user/logout.php');
        }
    } catch (error) {
        console.error('Gagal mencabut token sesi di server:', error);
    } finally {
        clearAuthStorage();
    }
};

// Interceptor Request: DIJALANKAN SETIAP KALI REACT MENEMBAK API
api.interceptors.request.use(
    (config) => {
        // AMBIL TOKEN SECARA DINAMIS DI SINI
        const token = getAuthToken();

        if (token) {
            // Pasang header Authorization & X-Authorization (anti-blokir Apache CGI/cPanel)
            config.headers.Authorization = `Bearer ${token}`;
            config.headers['X-Authorization'] = `Bearer ${token}`;
        }

        return config;
    },
    (error) => {
        return Promise.reject(error);
    }
);

export const setAuthTokenHeader = (token) => {
    if (token) {
        api.defaults.headers.common['Authorization'] = `Bearer ${token}`;
        api.defaults.headers.common['X-Authorization'] = `Bearer ${token}`;
    } else {
        delete api.defaults.headers.common['Authorization'];
        delete api.defaults.headers.common['X-Authorization'];
    }
};

// Interceptor Response 
api.interceptors.response.use(
    (response) => {
        return response;
    },
    (error) => {
        if (error.response && error.response.status === 401) {
            clearAuthStorage();

            if (window.location.pathname !== '/login') {
                window.location.href = '/login';
            }
        }
        return Promise.reject(error);
    }
);

export default api;