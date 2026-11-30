import { useState, useEffect } from 'react';
import { suggestTask } from '../api/sprints';

const emptyTask = { title: '', description: '', status: 'todo', priority: 'medium', due_date: '', project_id: '' };

export default function TaskForm({
    initialTask,
    onSubmit,
    onCancel,
    projects = [],
    isEditing,
    draftNote,
    allTags = [],
    customFieldDefs = [],
}) {
    const editing = isEditing ?? Boolean(initialTask);
    const [form, setForm] = useState(emptyTask);
    const [tagsText, setTagsText] = useState('');
    const [customValues, setCustomValues] = useState({});
    const [suggestion, setSuggestion] = useState(null);
    const [suggesting, setSuggesting] = useState(false);

    useEffect(() => {
        setForm(initialTask ? { ...emptyTask, ...initialTask } : emptyTask);
        setTagsText((initialTask?.tags || []).map((t) => t.name).join(', '));
        const values = {};
        for (const f of initialTask?.custom_fields || []) {
            if (f.value !== null && f.value !== undefined) {
                values[f.field_id] = f.value;
            }
        }
        setCustomValues(values);
        setSuggestion(null);
    }, [initialTask]);

    function handleChange(field, value) {
        setForm((prev) => ({ ...prev, [field]: value }));
    }

    function handleSubmit(e) {
        e.preventDefault();
        const tags = tagsText
            .split(',')
            .map((t) => t.trim())
            .filter(Boolean);
        onSubmit({ ...form, tags, custom_fields: customValues });
    }

    async function handleSuggest() {
        if (!form.title.trim()) return;
        setSuggesting(true);
        setSuggestion(null);
        try {
            const result = await suggestTask(form.title, form.description || '');
            setSuggestion(result);
            setForm((prev) => ({ ...prev, priority: result.priority }));
        } catch (err) {
            setSuggestion({ rationale: 'Could not get a suggestion right now.', source: 'error' });
        } finally {
            setSuggesting(false);
        }
    }

    return (
        <form className="card shadow-sm border-0 mb-4" onSubmit={handleSubmit}>
            <div className="card-body">
                <h5 className="card-title mb-3">
                    <i className={`bi ${editing ? 'bi-pencil-square' : 'bi-plus-circle'} me-2 text-primary`}></i>
                    {editing ? 'Edit task' : 'Add task'}
                </h5>

                {draftNote && (
                    <div className="alert alert-info py-2 small">
                        <i className="bi bi-stars me-1"></i>
                        {draftNote}
                    </div>
                )}

                <div className="mb-3">
                    <label className="form-label">Title</label>
                    <input
                        className="form-control"
                        value={form.title}
                        onChange={(e) => handleChange('title', e.target.value)}
                        required
                    />
                </div>
                <div className="mb-3">
                    <label className="form-label">Description</label>
                    <textarea
                        className="form-control"
                        rows={2}
                        value={form.description || ''}
                        onChange={(e) => handleChange('description', e.target.value)}
                    />
                </div>

                <button
                    type="button"
                    className="btn btn-outline-primary mb-3"
                    onClick={handleSuggest}
                    disabled={suggesting || !form.title.trim()}
                >
                    {suggesting ? (
                        <span className="spinner-border spinner-border-sm me-2" />
                    ) : (
                        <i className="bi bi-stars me-2"></i>
                    )}
                    {suggesting ? 'Thinking...' : 'AI suggest priority'}
                </button>

                {suggestion && (
                    <div
                        className={`alert ${suggestion.source === 'error' ? 'alert-danger' : 'alert-info'} py-2 small`}
                    >
                        {suggestion.source !== 'error' ? (
                            <>
                                Suggested <strong className="text-capitalize">{suggestion.priority}</strong> priority
                                {suggestion.suggested_status === 'done' && (
                                    <>
                                        {' '}
                                        &mdash; this reads like it might already be <strong>done</strong>
                                    </>
                                )}
                                . <em>{suggestion.rationale}</em>{' '}
                                <span className="badge text-bg-secondary">
                                    {suggestion.source === 'claude' ? 'Claude' : 'heuristic'}
                                </span>
                            </>
                        ) : (
                            suggestion.rationale
                        )}
                    </div>
                )}

                <div className="row g-3">
                    <div className="col-md-3">
                        <label className="form-label">Status</label>
                        <select className="form-select" value={form.status} onChange={(e) => handleChange('status', e.target.value)}>
                            <option value="todo">To do</option>
                            <option value="in-progress">In progress</option>
                            <option value="done">Done</option>
                        </select>
                    </div>
                    <div className="col-md-3">
                        <label className="form-label">Priority</label>
                        <select className="form-select" value={form.priority} onChange={(e) => handleChange('priority', e.target.value)}>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div className="col-md-3">
                        <label className="form-label">Due date</label>
                        <input
                            type="date"
                            className="form-control"
                            value={form.due_date || ''}
                            onChange={(e) => handleChange('due_date', e.target.value)}
                        />
                    </div>
                    <div className="col-md-3">
                        <label className="form-label">Project</label>
                        <select
                            className="form-select"
                            value={form.project_id || ''}
                            onChange={(e) => handleChange('project_id', e.target.value)}
                        >
                            <option value="">(none)</option>
                            {projects.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                <div className="row g-3 mt-1">
                    <div className="col-md-6">
                        <label className="form-label">
                            Tags <span className="text-muted small">(comma-separated)</span>
                        </label>
                        <input
                            className="form-control"
                            list="existing-tags"
                            placeholder="e.g. backend, bug"
                            value={tagsText}
                            onChange={(e) => setTagsText(e.target.value)}
                        />
                        <datalist id="existing-tags">
                            {allTags.map((t) => (
                                <option key={t.id} value={t.name} />
                            ))}
                        </datalist>
                    </div>
                </div>

                {customFieldDefs.length > 0 && (
                    <div className="row g-3 mt-1">
                        {customFieldDefs.map((f) => (
                            <div className="col-md-4" key={f.id}>
                                <label className="form-label">{f.name}</label>
                                {f.type === 'select' ? (
                                    <select
                                        className="form-select"
                                        value={customValues[f.id] ?? ''}
                                        onChange={(e) => setCustomValues((prev) => ({ ...prev, [f.id]: e.target.value }))}
                                    >
                                        <option value="">(none)</option>
                                        {(f.options || []).map((opt) => (
                                            <option key={opt} value={opt}>
                                                {opt}
                                            </option>
                                        ))}
                                    </select>
                                ) : (
                                    <input
                                        className="form-control"
                                        type={f.type === 'number' ? 'number' : f.type === 'date' ? 'date' : 'text'}
                                        value={customValues[f.id] ?? ''}
                                        onChange={(e) => setCustomValues((prev) => ({ ...prev, [f.id]: e.target.value }))}
                                    />
                                )}
                            </div>
                        ))}
                    </div>
                )}

                <div className="mt-4 d-flex gap-2">
                    <button className="btn btn-primary" type="submit">
                        <i className="bi bi-check2 me-1"></i>
                        {editing ? 'Update' : 'Create'}
                    </button>
                    {onCancel && (
                        <button className="btn btn-outline-secondary" type="button" onClick={onCancel}>
                            Cancel
                        </button>
                    )}
                </div>
            </div>
        </form>
    );
}
