import axios from 'axios';
import { useShopStore } from '@/stores/shop';

const api = axios.create({
    baseURL: '/api',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
    withCredentials: true,
});

function getCsrfTokenFromCookie(): string {
    try {
        const name = 'XSRF-TOKEN';
        const cookies = document.cookie.split(';');
        for (const cookie of cookies) {
            const trimmedCookie = cookie.trim();
            if (trimmedCookie.startsWith(name + '=')) {
                const value = trimmedCookie.substring(name.length + 1);
                return decodeURIComponent(value);
            }
        }
        return '';
    } catch (error) {
        console.error('Error extracting CSRF token from cookie:', error);
        return '';
    }
}

api.interceptors.request.use(
    (config) => {
        const token = sessionStorage.getItem('token');
        if (token) {
            config.headers.Authorization = `Bearer ${token}`;
        }

        const csrfToken = getCsrfTokenFromCookie();
        if (csrfToken) {
            config.headers['X-XSRF-TOKEN'] = csrfToken;
            config.headers['X-CSRF-TOKEN'] = csrfToken;
        }

        /*
        |--------------------------------------------------------------------
        | FIX: X-Shop-Id must come from THIS TAB's reactive shop store,
        | not from localStorage directly.
        |--------------------------------------------------------------------
        | localStorage is shared across every open browser tab on the same
        | origin. Reading it fresh on every request meant that switching
        | shops in ANY other open tab (which writes the new shop id to
        | localStorage and reloads only that tab) would silently change
        | the X-Shop-Id sent by THIS tab's still-open requests too — even
        | though this tab's UI still shows the old shop and the user never
        | touched anything here. That produced the random "invalid shop id"
        | toast whenever a background request fired after another tab had
        | switched shops.
        |
        | shopStore.currentShopId lives in THIS tab's in-memory Pinia state.
        | It's hydrated from localStorage once on load and only changes via
        | an in-tab action (switchShop(), which itself forces a full page
        | reload) — so it can never be corrupted by another tab's activity.
        |--------------------------------------------------------------------
        */
        const shopStore = useShopStore();
        const currentShopId = shopStore.currentShopId;
        if (currentShopId) {
            config.headers['X-Shop-Id'] = String(currentShopId);
        } else {
        }

        return config;
    },
    (error) => Promise.reject(error)
);

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 419) {
            console.error('CSRF token mismatch. Please refresh the page.');
        }

        if (error.response?.status === 401) {
            console.error('Unauthorized. Please login again.');
            sessionStorage.removeItem('token');
            sessionStorage.removeItem('user');
            sessionStorage.removeItem('isSuperAdmin');
            sessionStorage .removeItem('isExecutive');
            window.location.href = '/';
        }

        return Promise.reject(error);
    }
);

export const refreshCsrfToken = async () => {
    try {
        const csrfUrl = '/sanctum/csrf-cookie';

        const response = await axios.get(csrfUrl, {
            withCredentials: true,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            }
        });

        return true;
    } catch (error: any) {
        console.error('❌ Failed to refresh CSRF token:', error.message);
        return false;
    }
};

export const getCsrfToken = getCsrfTokenFromCookie;

export default api;