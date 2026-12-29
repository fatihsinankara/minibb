/** A JSON request that carries the CSRF token. Failed responses throw an error with the server's message, if it has one. */
export default async function request(url, method, data, options = {}) {
    const response = await fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: data ? JSON.stringify(data) : undefined,
        ...options,
    });

    if (!response.ok) {
        const error = new Error(`${method} ${url} failed with ${response.status}`);
        error.status = response.status;
        // Only these carry text written for the reader.
        error.text = [403, 422].includes(response.status) ? ((await response.json().catch(() => null))?.message ?? '') : '';
        throw error;
    }

    return response.json();
}
