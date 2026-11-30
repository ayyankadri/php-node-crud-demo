import client from './client';

export async function listTasks({ status, projectId, page = 1, limit = 10 } = {}) {
    const params = { page, limit };
    if (status) params.status = status;
    if (projectId) params.project_id = projectId;
    const { data } = await client.get('/tasks/index.php', { params });
    return data;
}

export async function createTask(task) {
    const { data } = await client.post('/tasks/index.php', task);
    return data;
}

export async function updateTask(id, task) {
    const { data } = await client.put(`/tasks/index.php?id=${id}`, task);
    return data;
}

export async function deleteTask(id) {
    const { data } = await client.delete(`/tasks/index.php?id=${id}`);
    return data;
}

export async function getTaskStats() {
    const { data } = await client.get('/tasks/stats.php');
    return data;
}

export async function draftTask(text) {
    const { data } = await client.post('/tasks/draft.php', { text });
    return data;
}

export async function getTask(id) {
    const { data } = await client.get('/tasks/index.php', { params: { id } });
    return data;
}

export async function listDependencies(taskId) {
    const { data } = await client.get('/tasks/dependencies.php', { params: { task_id: taskId } });
    return data;
}

export async function addDependency(taskId, dependsOnTaskId) {
    const { data } = await client.post('/tasks/dependencies.php', {
        task_id: taskId,
        depends_on_task_id: dependsOnTaskId,
    });
    return data;
}

export async function removeDependency(taskId, dependsOnTaskId) {
    const { data } = await client.delete('/tasks/dependencies.php', {
        params: { task_id: taskId, depends_on_task_id: dependsOnTaskId },
    });
    return data;
}
