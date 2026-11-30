import { useState, useEffect, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../AuthContext';
import { listProjects, createProject } from '../api/projects';
import { listTasks, updateTask } from '../api/tasks';

const COLUMNS = [
    { key: 'todo', label: 'To do' },
    { key: 'in-progress', label: 'In progress' },
    { key: 'done', label: 'Done' },
];

export default function Board() {
    const { user, isAdmin, logout } = useAuth();
    const [projects, setProjects] = useState([]);
    const [selectedProject, setSelectedProject] = useState(null);
    const [tasks, setTasks] = useState([]);
    const [error, setError] = useState(null);
    const [newProjectName, setNewProjectName] = useState('');
    const [showNewProject, setShowNewProject] = useState(false);
    const [draggingId, setDraggingId] = useState(null);

    const loadProjects = useCallback(async () => {
        try {
            const result = await listProjects();
            setProjects(result);
            if (result.length > 0 && selectedProject === null) {
                setSelectedProject(result[0].id);
            }
        } catch (err) {
            setError('Failed to load projects');
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const loadTasks = useCallback(async () => {
        if (!selectedProject) return;
        try {
            const result = await listTasks({ projectId: selectedProject, limit: 100 });
            setTasks(result.data);
        } catch (err) {
            setError('Failed to load tasks for this project');
        }
    }, [selectedProject]);

    useEffect(() => {
        loadProjects();
    }, [loadProjects]);

    useEffect(() => {
        loadTasks();
    }, [loadTasks]);

    async function handleCreateProject(e) {
        e.preventDefault();
        if (!newProjectName.trim()) return;
        try {
            const created = await createProject({ name: newProjectName.trim() });
            setNewProjectName('');
            setShowNewProject(false);
            await loadProjects();
            setSelectedProject(created.id);
        } catch (err) {
            const apiError = err.response?.data?.error;
            setError((typeof apiError === 'string' ? apiError : apiError?.message) || 'Failed to create project');
        }
    }

    async function moveTask(task, newStatus) {
        if (task.status === newStatus) return;
        try {
            await updateTask(task.id, { ...task, status: newStatus });
            loadTasks();
        } catch (err) {
            if (err.response?.status === 409) {
                setError('That task changed elsewhere — refreshing the board.');
                loadTasks();
                return;
            }
            setError('Failed to move task');
        }
    }

    function handleDrop(e, columnKey) {
        e.preventDefault();
        const task = tasks.find((t) => t.id === draggingId);
        if (task) moveTask(task, columnKey);
        setDraggingId(null);
    }

    return (
        <div className="container">
            <nav className="navbar">
                <strong>Task Manager</strong>
                <div>
                    <Link to="/" className="nav-link">
                        Tasks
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
                <select value={selectedProject || ''} onChange={(e) => setSelectedProject(Number(e.target.value))}>
                    {projects.map((p) => (
                        <option key={p.id} value={p.id}>
                            {p.name} ({p.task_count})
                        </option>
                    ))}
                </select>
                {isAdmin && (
                    <button className="btn" onClick={() => setShowNewProject((v) => !v)}>
                        {showNewProject ? 'Close' : '+ New project'}
                    </button>
                )}
            </div>

            {showNewProject && (
                <form className="card" onSubmit={handleCreateProject}>
                    <label>Project name</label>
                    <input value={newProjectName} onChange={(e) => setNewProjectName(e.target.value)} required />
                    <button className="btn" type="submit">
                        Create project
                    </button>
                </form>
            )}

            {projects.length === 0 ? (
                <div className="card">
                    <p>No projects yet.{isAdmin ? ' Create one above.' : ' Ask an admin to create one.'}</p>
                </div>
            ) : (
                <div className="kanban">
                    {COLUMNS.map((col) => (
                        <div
                            key={col.key}
                            className="kanban-column"
                            onDragOver={(e) => e.preventDefault()}
                            onDrop={(e) => handleDrop(e, col.key)}
                        >
                            <h3>
                                {col.label}{' '}
                                <span className="muted">({tasks.filter((t) => t.status === col.key).length})</span>
                            </h3>
                            {tasks
                                .filter((t) => t.status === col.key)
                                .map((t) => (
                                    <div
                                        key={t.id}
                                        className="kanban-card"
                                        draggable
                                        onDragStart={() => setDraggingId(t.id)}
                                    >
                                        <div className="kanban-card-title">{t.title}</div>
                                        <div className="kanban-card-meta">
                                            <span className={`pill pill-priority-${t.priority}`}>{t.priority}</span>
                                            {t.due_date && <span className="muted">{t.due_date}</span>}
                                        </div>
                                        {isAdmin && t.owner_name && <div className="muted">{t.owner_name}</div>}
                                    </div>
                                ))}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
