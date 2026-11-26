const api = {
    // Mengubah alamat seperti '/bookings/5/checkin?x=1'
    // menjadi file PHP 'api/bookings.php?x=1&id=5&action=checkin'.
    url(endpoint) {
        const queryStart = endpoint.indexOf('?');
        const path = queryStart === -1 ? endpoint : endpoint.slice(0, queryStart);
        const params = new URLSearchParams(queryStart === -1 ? '' : endpoint.slice(queryStart + 1));

        const parts = path.split('/').filter(part => part !== '');
        const file = parts.shift().replace(/-/g, '_');
        parts.forEach(part => {
            if (/^\d+$/.test(part)) {
                params.set('id', part);
            } else {
                params.set('action', part);
            }
        });

        const query = params.toString();
        return 'api/' + file + '.php' + (query ? '?' + query : '');
    },

    async request(method, endpoint, data = null) {
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (data) {
            headers['Content-Type'] = 'application/json';
        }

        const options = {
            method,
            headers,
            credentials: 'same-origin',
        };
        if (data) options.body = JSON.stringify(data);

        try {
            const response = await fetch(this.url(endpoint), options);

            if (!response.ok) {
                if (response.status === 401 && endpoint !== '/auth/me' && endpoint !== '/auth/login') {
                    window.location.hash = '#/login';
                }
                let json;
                try { json = await response.json(); } catch { json = {}; }
                throw { ...json, httpStatus: response.status };
            }

            let json;
            try { json = await response.json(); } catch {
                throw { httpStatus: 0, message: 'Server mengembalikan response yang tidak valid.' };
            }
            return json;
        } catch (error) {
            if (error.httpStatus) throw error;
            throw { httpStatus: 0, message: 'Network error. Please check your connection.' };
        }
    },

    get: (endpoint) => api.request('GET', endpoint),
    post: (endpoint, data) => api.request('POST', endpoint, data),
    put: (endpoint, data) => api.request('PUT', endpoint, data),
    delete: (endpoint) => api.request('DELETE', endpoint),
};
