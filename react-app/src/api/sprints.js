import client from './client';

export async function getSprintStats(sprintId) {
    const params = sprintId ? { sprint_id: sprintId } : {};
    const { data } = await client.get('/sprints/stats.php', { params });
    return data;
}

export async function listSprints() {
    const { data } = await client.get('/sprints/index.php');
    return data;
}

export async function suggestTask(title, description) {
    const { data } = await client.post('/tasks/suggest.php', { title, description });
    return data;
}

export async function getAiBriefing() {
    const { data } = await client.get('/ai/briefing.php');
    return data;
}
