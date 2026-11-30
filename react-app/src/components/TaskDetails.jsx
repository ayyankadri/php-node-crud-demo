import { useState, useEffect, useCallback } from 'react';
import { getTask, createTask, updateTask, addDependency, removeDependency } from '../api/tasks';

const STATUS_BADGE = { todo: 'secondary', 'in-progress': 'warning', done: 'success' };

export default function TaskDetails({ taskId, candidateTasks, onChanged }) {
    const [task, setTask] = useState(null);
    const [error, setError] = useState(null);
    const [newSubtask, setNewSubtask] = useState('');
    const [depToAdd, setDepToAdd] = useState('');

    const load = useCallback(async () => {
        try {
            const result = await getTask(taskId);
            setTask(result);
        } catch (err) {
            setError('Failed to load task details');
        }
    }, [taskId]);

    useEffect(() => {
        load();
    }, [load]);

    function apiErrorMessage(err, fallback) {
        const e = err.response?.data?.error;
        if (!e) return fallback;
        return typeof e === 'string' ? e : e.message || fallback;
    }

    async function handleAddSubtask(e) {
        e.preventDefault();
        if (!newSubtask.trim()) return;
        try {
            await createTask({ title: newSubtask.trim(), parent_task_id: taskId });
            setNewSubtask('');
            await load();
            onChanged?.();
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to add subtask'));
        }
    }

    async function toggleSubtaskDone(subtask) {
        try {
            const full = await getTask(subtask.id);
            await updateTask(subtask.id, { ...full, status: subtask.status === 'done' ? 'todo' : 'done' });
            await load();
            onChanged?.();
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to update subtask'));
        }
    }

    async function handleAddDependency(e) {
        e.preventDefault();
        if (!depToAdd) return;
        try {
            await addDependency(taskId, Number(depToAdd));
            setDepToAdd('');
            await load();
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to add dependency'));
        }
    }

    async function handleRemoveDependency(depId) {
        try {
            await removeDependency(taskId, depId);
            await load();
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to remove dependency'));
        }
    }

    if (!task) {
        return (
            <tr>
                <td colSpan={10} className="bg-light text-center py-3">
                    <div className="spinner-border spinner-border-sm" />
                </td>
            </tr>
        );
    }

    const dependencyIds = new Set(task.dependencies.map((d) => d.id));
    const candidates = candidateTasks.filter((t) => t.id !== taskId && !dependencyIds.has(t.id));

    return (
        <tr>
            <td colSpan={10} className="bg-light">
                <div className="p-3">
                    {error && <div className="alert alert-danger py-2 small">{error}</div>}

                    {task.blocked && (
                        <div className="alert alert-warning py-2 small">
                            <i className="bi bi-lock-fill me-1"></i>
                            Blocked: can&apos;t be marked done until its dependencies are done.
                        </div>
                    )}

                    <div className="row g-4">
                        <div className="col-md-6">
                            <h6>
                                <i className="bi bi-list-task me-1"></i>
                                Subtasks
                            </h6>
                            {task.subtasks.length === 0 && <p className="text-muted small">No subtasks yet.</p>}
                            <ul className="list-group list-group-flush mb-2">
                                {task.subtasks.map((s) => (
                                    <li
                                        key={s.id}
                                        className="list-group-item bg-transparent px-0 d-flex align-items-center justify-content-between"
                                    >
                                        <div className="form-check">
                                            <input
                                                className="form-check-input"
                                                type="checkbox"
                                                checked={s.status === 'done'}
                                                onChange={() => toggleSubtaskDone(s)}
                                                id={`subtask-${s.id}`}
                                            />
                                            <label
                                                className={`form-check-label ${s.status === 'done' ? 'text-decoration-line-through text-muted' : ''}`}
                                                htmlFor={`subtask-${s.id}`}
                                            >
                                                {s.title}
                                            </label>
                                        </div>
                                        <span className={`badge text-bg-${STATUS_BADGE[s.status]}`}>{s.status}</span>
                                    </li>
                                ))}
                            </ul>
                            <form className="input-group input-group-sm" onSubmit={handleAddSubtask}>
                                <input
                                    className="form-control"
                                    placeholder="Add a subtask..."
                                    value={newSubtask}
                                    onChange={(e) => setNewSubtask(e.target.value)}
                                />
                                <button className="btn btn-outline-primary" type="submit">
                                    <i className="bi bi-plus-lg"></i>
                                </button>
                            </form>
                        </div>

                        <div className="col-md-6">
                            <h6>
                                <i className="bi bi-diagram-2 me-1"></i>
                                Depends on
                            </h6>
                            {task.dependencies.length === 0 && (
                                <p className="text-muted small">No dependencies — this task can be done anytime.</p>
                            )}
                            <ul className="list-group list-group-flush mb-2">
                                {task.dependencies.map((d) => (
                                    <li
                                        key={d.id}
                                        className="list-group-item bg-transparent px-0 d-flex align-items-center justify-content-between"
                                    >
                                        <span>
                                            {d.title} <span className={`badge text-bg-${STATUS_BADGE[d.status]} ms-1`}>{d.status}</span>
                                        </span>
                                        <button
                                            className="btn btn-sm btn-outline-danger border-0"
                                            onClick={() => handleRemoveDependency(d.id)}
                                        >
                                            <i className="bi bi-x-lg"></i>
                                        </button>
                                    </li>
                                ))}
                            </ul>
                            {candidates.length > 0 && (
                                <form className="input-group input-group-sm" onSubmit={handleAddDependency}>
                                    <select className="form-select" value={depToAdd} onChange={(e) => setDepToAdd(e.target.value)}>
                                        <option value="">Add a dependency...</option>
                                        {candidates.map((t) => (
                                            <option key={t.id} value={t.id}>
                                                {t.title}
                                            </option>
                                        ))}
                                    </select>
                                    <button className="btn btn-outline-primary" type="submit" disabled={!depToAdd}>
                                        <i className="bi bi-plus-lg"></i>
                                    </button>
                                </form>
                            )}
                        </div>
                    </div>
                </div>
            </td>
        </tr>
    );
}
