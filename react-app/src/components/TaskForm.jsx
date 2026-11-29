import { useState, useEffect } from 'react';

const emptyTask = { title: '', description: '', status: 'todo', priority: 'medium', due_date: '' };

export default function TaskForm({ initialTask, onSubmit, onCancel }) {
    const [form, setForm] = useState(emptyTask);

    useEffect(() => {
        setForm(initialTask ? { ...emptyTask, ...initialTask } : emptyTask);
    }, [initialTask]);

    function handleChange(field, value) {
        setForm((prev) => ({ ...prev, [field]: value }));
    }

    function handleSubmit(e) {
        e.preventDefault();
        onSubmit(form);
    }

    return (
        <form className="card" onSubmit={handleSubmit}>
            <h3>{initialTask ? 'Edit task' : 'Add task'}</h3>
            <label>Title</label>
            <input value={form.title} onChange={(e) => handleChange('title', e.target.value)} required />
            <label>Description</label>
            <textarea value={form.description || ''} onChange={(e) => handleChange('description', e.target.value)} />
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
