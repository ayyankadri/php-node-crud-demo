import client from './client';

export async function listTags() {
    const { data } = await client.get('/tags/index.php');
    return data;
}

export async function createTag(name) {
    const { data } = await client.post('/tags/index.php', { name });
    return data;
}
