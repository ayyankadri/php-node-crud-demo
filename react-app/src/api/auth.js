import client from './client';

export async function login(email, password) {
    const { data } = await client.post('/auth/login.php', { email, password });
    localStorage.setItem('token', data.token);
    localStorage.setItem('user', JSON.stringify(data.user));
    return data.user;
}

export async function register(name, email, password) {
    const { data } = await client.post('/auth/register.php', { name, email, password });
    return data;
}

export function logout() {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
}

export function getStoredUser() {
    const raw = localStorage.getItem('user');
    return raw ? JSON.parse(raw) : null;
}
