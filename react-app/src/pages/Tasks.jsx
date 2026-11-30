import { useState, useEffect, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../AuthContext';
import { listTasks, createTask, updateTask, deleteTask } from '../api/tasks';
import { listProjects } from '../api/projects';
import TaskForm from '../components/TaskForm';

const STATUS_LABELS = { todo: 'To do', 'in-progress': 'In progress', done: 'Done' };

export default function Tasks() {
    const { user, isAdmin, logout } = useAuth();
    const [tasks, setTasks] = useState([]);
    const [pagination, setPagination] = useState({ page: 1, total_pages: 1, total: 0 });
    const [statusFilter, setStatusFilter] = useState('');
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [editingTask, setEditingTask] = useState(null);
    const [showForm, setShowForm] = useState(false);
    const [projects, setProjects] = useState([]);

    useEffect(() => {
        listProjects().then(setProjects).catch(() => {});
    }, []);

    const load = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const result = await listTasks({ status: statusFilter || undefined, page, limit: 5 });
            setTasks(result.data);
            setPagination(result.pagination);
        } catch (err) {
            const apiError = err.response?.data?.error;
            setError((typeof apiError === 'string' ? apiError : apiError?.message) || 'Failed to load tasks');
        } finally {
            setLoading(false);
        }
    }, [statusFilter, page]);

    useEffect(() => {
        load();
    }, [load]);

    function apiErrorMessage(err, fallback) {
        const error = err.response?.data?.error;
        if (!error) return fallback;
        if (typeof error === 'string') return error; // back-compat with older envelope shape
        const fieldText = error.fields ? ' (' + Object.entries(error.fields).map(([f, m]) => `${f} ${m}`).join(', ') + ')' : '';
        return (error.message || fallback) + fieldText;
    }

    async function handleCreate(task) {
        try {
            await createTask(task);
            setShowForm(false);
            load();
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to create task'));
        }
    }

    async function handleUpdate(task) {
        try {
            await updateTask(editingTask.id, task);
            setEditingTask(null);
            load();
        } catch (err) {
            if (err.response?.status === 409) {
                setError(apiErrorMessage(err, 'This task changed since you opened it.'));
                load(); // refresh so the edit form (if reopened) picks up the latest version
                return;
            }
            setError(apiErrorMessage(err, 'Failed to update task'));
        }
    }

    async function handleDelete(id) {
        if (!confirm('Delete this task?')) return;
        try {
            await deleteTask(id);
            load();
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to delete task'));
        }
    }

    return (
        <div className="container">
            <nav className="navbar">
                <strong>Task Manager</strong>
                <div>
                    <Link to="/board" className="nav-link">
                        Board
                    </Link>
                    <Link to="/sprint" className="nav-link">
                        Sprint &amp; Stats
                    </Link>
                    <span className="badge">{user.role}</span>
                    <span style={{ margin: '0 10px' }}>{user.name}</span>
                    <button className="btn btn-secondary" onClick={logout}>
                        Logout
                    </button>
                </div>
            </nav>

            {error && <div className="alert alert-error">{error}</div>}

            <div className="toolbar">
                <select
                    value={statusFilter}
                    onChange={(e) => {
                        setStatusFilter(e.target.value);
                        setPage(1);
                    }}
                >
                    <option value="">All statuses</option>
                    <option value="todo">To do</option>
                    <option value="in-progress">In progress</option>
                    <option value="done">Done</option>
                </select>
                <button className="btn" onClick={() => setShowForm((v) => !v)}>
                    {showForm ? 'Close form' : '+ Add task'}
                </button>
            </div>

            {showForm && <TaskForm onSubmit={handleCreate} projects={projects} />}
            {editingTask && (
                <TaskForm
                    initialTask={editingTask}
                    onSubmit={handleUpdate}
                    onCancel={() => setEditingTask(null)}
                    projects={projects}
                />
            )}

            {loading ? (
                <p>Loading...</p>
            ) : (
                <div className="card">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Due</th>
                                {isAdmin && <th>Owner</th>}
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {tasks.map((t) => (
                                <tr key={t.id}>
                                    <td>
                                        <strong>{t.title}</strong>
                                        {t.description && <div className="muted">{t.description}</div>}
                                    </td>
                                    <td>
                                        <span className={`pill pill-${t.status}`}>{STATUS_LABELS[t.status]}</span>
                                    </td>
                                    <td>{t.priority}</td>
                                    <td>{t.due_date || '-'}</td>
                                    {isAdmin && <td>{t.owner_name || '-'}</td>}
                                    <td>
                                        <button className="link" onClick={() => setEditingTask(t)}>
                                            Edit
                                        </button>
                                        &nbsp;|&nbsp;
                                        <button className="link link-danger" onClick={() => handleDelete(t.id)}>
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            ))}
                            {tasks.length === 0 && (
                                <tr>
                                    <td colSpan={isAdmin ? 6 : 5}>No tasks found.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>

                    <div className="pagination">
                        <button className="btn btn-secondary" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>
                            Prev
                        </button>
                        <span>
                            Page {pagination.page} of {pagination.total_pages || 1} ({pagination.total} total)
                        </span>
                        <button
                            className="btn btn-secondary"
                            disabled={page >= pagination.total_pages}
                            onClick={() => setPage((p) => p + 1)}
                        >
                            Next
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
