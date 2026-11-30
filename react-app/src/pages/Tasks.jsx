import { useState, useEffect, useCallback, Fragment } from 'react';
import { useAuth } from '../AuthContext';
import { listTasks, createTask, updateTask, deleteTask, draftTask, getTask } from '../api/tasks';
import { listProjects } from '../api/projects';
import { listTags } from '../api/tags';
import { listCustomFields } from '../api/customFields';
import TaskForm from '../components/TaskForm';
import TaskDetails from '../components/TaskDetails';
import CustomFieldManager from '../components/CustomFieldManager';
import Navbar from '../components/Navbar';

const STATUS_META = {
    todo: { label: 'To do', badge: 'secondary' },
    'in-progress': { label: 'In progress', badge: 'warning' },
    done: { label: 'Done', badge: 'success' },
};

const PRIORITY_BADGE = { low: 'success', medium: 'warning', high: 'danger' };

export default function Tasks() {
    const { isAdmin } = useAuth();
    const [tasks, setTasks] = useState([]);
    const [pagination, setPagination] = useState({ page: 1, total_pages: 1, total: 0 });
    const [statusFilter, setStatusFilter] = useState('');
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [editingTask, setEditingTask] = useState(null);
    const [showForm, setShowForm] = useState(false);
    const [projects, setProjects] = useState([]);
    const [showDraftBox, setShowDraftBox] = useState(false);
    const [draftText, setDraftText] = useState('');
    const [drafting, setDrafting] = useState(false);
    const [draftedTask, setDraftedTask] = useState(null);
    const [draftNote, setDraftNote] = useState(null);
    const [expandedId, setExpandedId] = useState(null);
    const [allTags, setAllTags] = useState([]);
    const [customFieldDefs, setCustomFieldDefs] = useState([]);
    const [showFieldManager, setShowFieldManager] = useState(false);

    useEffect(() => {
        listProjects().then(setProjects).catch(() => {});
        listTags().then(setAllTags).catch(() => {});
        listCustomFields().then(setCustomFieldDefs).catch(() => {});
    }, []);

    const load = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const result = await listTasks({ status: statusFilter || undefined, page, limit: 5 });
            setTasks(result.data);
            setPagination(result.pagination);
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to load tasks'));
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
        if (typeof error === 'string') return error;
        const fieldText = error.fields
            ? ' (' + Object.entries(error.fields).filter(([, m]) => m).map(([f, m]) => `${f} ${m}`).join(', ') + ')'
            : '';
        return (error.message || fallback) + fieldText;
    }

    async function handleCreate(task) {
        try {
            await createTask(task);
            setShowForm(false);
            setDraftedTask(null);
            setDraftNote(null);
            load();
            listTags().then(setAllTags).catch(() => {});
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to create task'));
        }
    }

    async function openEditForm(task) {
        try {
            const full = await getTask(task.id);
            setEditingTask(full);
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to load task'));
        }
    }

    function closeCreateForm() {
        setShowForm(false);
        setDraftedTask(null);
        setDraftNote(null);
    }

    async function handleDraft(e) {
        e.preventDefault();
        if (!draftText.trim()) return;
        setDrafting(true);
        setError(null);
        try {
            const result = await draftTask(draftText.trim());
            setDraftedTask({
                title: result.title,
                description: result.description || '',
                priority: result.priority,
                due_date: result.due_date || '',
                status: result.status || 'todo',
            });
            setDraftNote(
                `Drafted from your description. ${result.rationale} (${result.source === 'claude' ? 'Claude' : 'heuristic'}) — review and edit before creating.`
            );
            setShowDraftBox(false);
            setDraftText('');
            setShowForm(true);
        } catch (err) {
            setError(apiErrorMessage(err, 'Failed to draft task'));
        } finally {
            setDrafting(false);
        }
    }

    async function handleUpdate(task) {
        try {
            await updateTask(editingTask.id, task);
            setEditingTask(null);
            load();
            listTags().then(setAllTags).catch(() => {});
        } catch (err) {
            if (err.response?.status === 409) {
                setError(apiErrorMessage(err, 'This task changed since you opened it.'));
                load();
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
        <>
            <Navbar />
            <div className="container pb-5">
                {error && (
                    <div className="alert alert-danger d-flex align-items-center" role="alert">
                        <i className="bi bi-exclamation-triangle-fill me-2"></i>
                        {error}
                    </div>
                )}

                <div className="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <select
                        className="form-select w-auto"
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
                    <div className="d-flex gap-2">
                        {isAdmin && (
                            <button
                                className="btn btn-outline-secondary"
                                onClick={() => setShowFieldManager((v) => !v)}
                            >
                                <i className="bi bi-ui-checks-grid me-1"></i>
                                Custom fields
                            </button>
                        )}
                        <button
                            className="btn btn-outline-primary"
                            onClick={() => {
                                setShowDraftBox((v) => !v);
                                setShowForm(false);
                            }}
                        >
                            <i className="bi bi-magic me-1"></i>
                            Draft with AI
                        </button>
                        <button
                            className="btn btn-primary"
                            onClick={() => {
                                if (showForm) {
                                    closeCreateForm();
                                } else {
                                    setShowForm(true);
                                }
                                setShowDraftBox(false);
                            }}
                        >
                            <i className={`bi ${showForm ? 'bi-x-lg' : 'bi-plus-lg'} me-1`}></i>
                            {showForm ? 'Close form' : 'Add task'}
                        </button>
                    </div>
                </div>

                {showFieldManager && isAdmin && (
                    <CustomFieldManager
                        fields={customFieldDefs}
                        onChanged={() => listCustomFields().then(setCustomFieldDefs).catch(() => {})}
                    />
                )}

                {showDraftBox && (
                    <form className="card shadow-sm border-0 mb-4" onSubmit={handleDraft}>
                        <div className="card-body">
                            <h5 className="card-title mb-3">
                                <i className="bi bi-magic me-2 text-primary"></i>
                                Describe the task in plain language
                            </h5>
                            <div className="input-group">
                                <input
                                    className="form-control"
                                    placeholder='e.g. "urgent: fix the checkout bug by friday"'
                                    value={draftText}
                                    onChange={(e) => setDraftText(e.target.value)}
                                    maxLength={500}
                                    required
                                />
                                <button className="btn btn-primary" type="submit" disabled={drafting}>
                                    {drafting ? <span className="spinner-border spinner-border-sm" /> : 'Draft'}
                                </button>
                            </div>
                            <div className="form-text">
                                AI turns this into a title, priority, and due date you review before creating.
                            </div>
                        </div>
                    </form>
                )}

                {showForm && (
                    <TaskForm
                        initialTask={draftedTask}
                        isEditing={false}
                        draftNote={draftNote}
                        onSubmit={handleCreate}
                        onCancel={draftedTask ? closeCreateForm : undefined}
                        projects={projects}
                        allTags={allTags}
                        customFieldDefs={customFieldDefs}
                    />
                )}
                {editingTask && (
                    <TaskForm
                        initialTask={editingTask}
                        onSubmit={handleUpdate}
                        onCancel={() => setEditingTask(null)}
                        projects={projects}
                        allTags={allTags}
                        customFieldDefs={customFieldDefs}
                    />
                )}

                {loading ? (
                    <div className="text-center py-5">
                        <div className="spinner-border text-primary" role="status" />
                    </div>
                ) : (
                    <div className="card shadow-sm border-0">
                        <div className="table-responsive">
                            <table className="table table-hover align-middle mb-0">
                                <thead className="table-light">
                                    <tr>
                                        <th style={{ width: 36 }}></th>
                                        <th>Title</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Due</th>
                                        {isAdmin && <th>Owner</th>}
                                        <th className="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {tasks.map((t) => (
                                        <Fragment key={t.id}>
                                            <tr>
                                                <td>
                                                    <button
                                                        className="btn btn-sm btn-link text-muted p-0"
                                                        onClick={() => setExpandedId(expandedId === t.id ? null : t.id)}
                                                        title="Subtasks & dependencies"
                                                    >
                                                        <i
                                                            className={`bi ${expandedId === t.id ? 'bi-chevron-down' : 'bi-chevron-right'}`}
                                                        ></i>
                                                    </button>
                                                </td>
                                                <td>
                                                    <div className="fw-semibold">
                                                        {t.title}{' '}
                                                        {t.subtask_count?.total > 0 && (
                                                            <span className="badge text-bg-light text-muted border ms-1">
                                                                <i className="bi bi-list-task me-1"></i>
                                                                {t.subtask_count.done}/{t.subtask_count.total}
                                                            </span>
                                                        )}
                                                    </div>
                                                    {t.description && <div className="text-muted small">{t.description}</div>}
                                                    {t.tags?.length > 0 && (
                                                        <div className="mt-1">
                                                            {t.tags.map((tag) => (
                                                                <span key={tag.id} className="badge rounded-pill text-bg-light border text-muted me-1">
                                                                    #{tag.name}
                                                                </span>
                                                            ))}
                                                        </div>
                                                    )}
                                                </td>
                                                <td>
                                                    <span className={`badge text-bg-${STATUS_META[t.status].badge}`}>
                                                        {STATUS_META[t.status].label}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span className={`badge text-bg-${PRIORITY_BADGE[t.priority]} text-capitalize`}>
                                                        {t.priority}
                                                    </span>
                                                </td>
                                                <td className="text-muted small">{t.due_date || '—'}</td>
                                                {isAdmin && <td className="text-muted small">{t.owner_name || '—'}</td>}
                                                <td className="text-end">
                                                    <button
                                                        className="btn btn-sm btn-outline-primary me-1"
                                                        onClick={() => openEditForm(t)}
                                                    >
                                                        <i className="bi bi-pencil"></i>
                                                    </button>
                                                    <button
                                                        className="btn btn-sm btn-outline-danger"
                                                        onClick={() => handleDelete(t.id)}
                                                    >
                                                        <i className="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            {expandedId === t.id && (
                                                <TaskDetails taskId={t.id} candidateTasks={tasks} onChanged={load} />
                                            )}
                                        </Fragment>
                                    ))}
                                    {tasks.length === 0 && (
                                        <tr>
                                            <td colSpan={isAdmin ? 7 : 6} className="text-center text-muted py-4">
                                                No tasks found.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        <div className="d-flex align-items-center justify-content-center gap-3 py-3">
                            <button
                                className="btn btn-outline-secondary btn-sm"
                                disabled={page <= 1}
                                onClick={() => setPage((p) => p - 1)}
                            >
                                <i className="bi bi-chevron-left"></i> Prev
                            </button>
                            <span className="text-muted small">
                                Page {pagination.page} of {pagination.total_pages || 1} ({pagination.total} total)
                            </span>
                            <button
                                className="btn btn-outline-secondary btn-sm"
                                disabled={page >= pagination.total_pages}
                                onClick={() => setPage((p) => p + 1)}
                            >
                                Next <i className="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}
