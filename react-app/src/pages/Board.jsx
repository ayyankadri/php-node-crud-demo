import { useState, useEffect, useCallback } from 'react';
import { useAuth } from '../AuthContext';
import { listProjects, createProject } from '../api/projects';
import { listTasks, updateTask } from '../api/tasks';
import Navbar from '../components/Navbar';

const COLUMNS = [
    { key: 'todo', label: 'To do', icon: 'bi-circle', headerClass: 'text-secondary' },
    { key: 'in-progress', label: 'In progress', icon: 'bi-arrow-repeat', headerClass: 'text-warning' },
    { key: 'done', label: 'Done', icon: 'bi-check-circle-fill', headerClass: 'text-success' },
];

const PRIORITY_BADGE = { low: 'success', medium: 'warning', high: 'danger' };

export default function Board() {
    const { isAdmin } = useAuth();
    const [projects, setProjects] = useState([]);
    const [selectedProject, setSelectedProject] = useState('all');
    const [tasks, setTasks] = useState([]);
    const [error, setError] = useState(null);
    const [newProjectName, setNewProjectName] = useState('');
    const [showNewProject, setShowNewProject] = useState(false);
    const [draggingId, setDraggingId] = useState(null);

    const loadProjects = useCallback(async () => {
        try {
            const result = await listProjects();
            setProjects(result);
        } catch (err) {
            setError('Failed to load projects');
        }
    }, []);

    const loadTasks = useCallback(async () => {
        try {
            const result = await listTasks(
                selectedProject === 'all' ? { limit: 100 } : { projectId: selectedProject, limit: 100 }
            );
            setTasks(result.data);
        } catch (err) {
            setError('Failed to load tasks');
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
        <>
            <Navbar />
            <div className="container pb-5">
                {error && <div className="alert alert-danger">{error}</div>}

                <div className="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <select
                        className="form-select w-auto"
                        value={selectedProject}
                        onChange={(e) => setSelectedProject(e.target.value === 'all' ? 'all' : Number(e.target.value))}
                    >
                        <option value="all">All projects ({tasks.length})</option>
                        {projects.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.name} ({p.task_count})
                            </option>
                        ))}
                    </select>
                    {isAdmin && (
                        <button className="btn btn-primary" onClick={() => setShowNewProject((v) => !v)}>
                            <i className={`bi ${showNewProject ? 'bi-x-lg' : 'bi-plus-lg'} me-1`}></i>
                            {showNewProject ? 'Close' : 'New project'}
                        </button>
                    )}
                </div>

                {showNewProject && (
                    <form className="card shadow-sm border-0 mb-4" onSubmit={handleCreateProject}>
                        <div className="card-body">
                            <label className="form-label">Project name</label>
                            <div className="input-group">
                                <input
                                    className="form-control"
                                    value={newProjectName}
                                    onChange={(e) => setNewProjectName(e.target.value)}
                                    required
                                />
                                <button className="btn btn-primary" type="submit">
                                    Create
                                </button>
                            </div>
                        </div>
                    </form>
                )}

                {projects.length === 0 && (
                    <div className="alert alert-info">
                        No projects yet.{isAdmin ? ' Create one above to organize tasks by project.' : ' Ask an admin to create one.'}
                    </div>
                )}

                {tasks.length === 0 && projects.length > 0 ? (
                    <div className="card shadow-sm border-0">
                        <div className="card-body text-center text-muted py-4">No tasks to show here yet.</div>
                    </div>
                ) : (
                    <div className="row g-3">
                        {COLUMNS.map((col) => (
                            <div className="col-md-4" key={col.key}>
                                <div
                                    className="bg-white rounded-3 shadow-sm p-3 h-100"
                                    onDragOver={(e) => e.preventDefault()}
                                    onDrop={(e) => handleDrop(e, col.key)}
                                >
                                    <h6 className={`mb-3 ${col.headerClass}`}>
                                        <i className={`bi ${col.icon} me-2`}></i>
                                        {col.label}{' '}
                                        <span className="text-muted">
                                            ({tasks.filter((t) => t.status === col.key).length})
                                        </span>
                                    </h6>
                                    {tasks
                                        .filter((t) => t.status === col.key)
                                        .map((t) => (
                                            <div
                                                key={t.id}
                                                className="card mb-2 border-0 shadow-sm"
                                                style={{ cursor: 'grab' }}
                                                draggable
                                                onDragStart={() => setDraggingId(t.id)}
                                            >
                                                <div className="card-body p-2">
                                                    <div className="fw-semibold small">{t.title}</div>
                                                    <div className="d-flex align-items-center gap-2 mt-1">
                                                        <span
                                                            className={`badge text-bg-${PRIORITY_BADGE[t.priority]} text-capitalize`}
                                                        >
                                                            {t.priority}
                                                        </span>
                                                        {t.due_date && <span className="text-muted small">{t.due_date}</span>}
                                                    </div>
                                                    {isAdmin && t.owner_name && (
                                                        <div className="text-muted small mt-1">
                                                            <i className="bi bi-person-circle me-1"></i>
                                                            {t.owner_name}
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
