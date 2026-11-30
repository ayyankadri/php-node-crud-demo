import client from './client';

export async function listCustomFields() {
    const { data } = await client.get('/custom-fields/index.php');
    return data;
}

export async function createCustomField(field) {
    const { data } = await client.post('/custom-fields/index.php', field);
    return data;
}
