const API_BASE_URL = '/api';

export async function request<T>(path: string) {

    const response = await fetch(`${API_BASE_URL}${path}`, {
        headers: {Accept: 'application/json'},
    })

    if (!response.ok) {
        throw new Error(`Erreur ${response.status}`)
    }

    return (await response.json()) as T
    
}