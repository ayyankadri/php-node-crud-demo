import client from './client';

export async function listProjects() {
    const { data } = await client.get('/projects/index.php');
    return data;
}

export async function createProject(project) {
    const { data } = await client.post('/projects/index.php', project);
    return data;
}
