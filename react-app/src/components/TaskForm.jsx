import { useState, useEffect } from 'react';
import { suggestTask } from '../api/sprints';

const emptyTask = { title: '', description: '', status: 'todo', priority: 'medium', due_date: '', project_id: '' };

export default function TaskForm({ initialTask, onSubmit, onCancel, projects = [] }) {
    const [form, setForm] = useState(emptyTask);
    const [suggestion, setSuggestion] = useState(null);
    const [suggesting, setSuggesting] = useState(false);

    useEffect(() => {
        setForm(initialTask ? { ...emptyTask, ...initialTask } : emptyTask);
        setSuggestion(null);
    }, [initialTask]);

    function handleChange(field, value) {
        setForm((prev) => ({ ...prev, [field]: value }));
    }

    function handleSubmit(e) {
        e.preventDefault();
        onSubmit(form);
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
        <form className="card" onSubmit={handleSubmit}>
            <h3>{initialTask ? 'Edit task' : 'Add task'}</h3>
            <label>Title</label>
            <input value={form.title} onChange={(e) => handleChange('title', e.target.value)} required />
            <label>Description</label>
            <textarea value={form.description || ''} onChange={(e) => handleChange('description', e.target.value)} />

            <button
                type="button"
                className="btn btn-ai"
                onClick={handleSuggest}
                disabled={suggesting || !form.title.trim()}
            >
                {suggesting ? 'Thinking...' : '✨ AI suggest priority'}
            </button>

            {suggestion && (
                <div className={`ai-suggestion ${suggestion.source === 'error' ? 'ai-suggestion-error' : ''}`}>
                    {suggestion.source !== 'error' ? (
                        <>
                            Suggested <strong>{suggestion.priority}</strong> priority
                            {suggestion.suggested_status === 'done' && (
                                <> &mdash; this reads like it might already be <strong>done</strong></>
                            )}
                            . <em>{suggestion.rationale}</em>{' '}
                            <span className="ai-source">({suggestion.source === 'claude' ? 'Claude' : 'heuristic'})</span>
                        </>
                    ) : (
                        suggestion.rationale
                    )}
                </div>
            )}

            <div className="form-row">
                <div>
                    <label>Status</label>
                    <select value={form.status} onChange={(e) => handleChange('status', e.target.value)}>
                        <option value="todo">To do</option>
                        <option value="in-progress">In progress</option>
                        <option value="done">Done</option>
                    </select>
                </div>
                <div>
                    <label>Priority</label>
                    <select value={form.priority} onChange={(e) => handleChange('priority', e.target.value)}>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <div>
                    <label>Due date</label>
                    <input type="date" value={form.due_date || ''} onChange={(e) => handleChange('due_date', e.target.value)} />
                </div>
                <div>
                    <label>Project</label>
                    <select value={form.project_id || ''} onChange={(e) => handleChange('project_id', e.target.value)}>
                        <option value="">(none)</option>
                        {projects.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.name}
                            </option>
                        ))}
                    </select>
                </div>
            </div>
            <button className="btn" type="submit">
                {initialTask ? 'Update' : 'Create'}
            </button>
            {initialTask && (
                <button className="btn btn-secondary" type="button" onClick={onCancel}>
                    Cancel
                </button>
            )}
        </form>
    );
}
