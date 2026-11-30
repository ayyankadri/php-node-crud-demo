import { useState } from 'react';
import { createCustomField } from '../api/customFields';

export default function CustomFieldManager({ fields, onChanged }) {
    const [name, setName] = useState('');
    const [type, setType] = useState('text');
    const [optionsText, setOptionsText] = useState('');
    const [error, setError] = useState(null);

    async function handleSubmit(e) {
        e.preventDefault();
        setError(null);
        try {
            await createCustomField({
                name: name.trim(),
                type,
                options: type === 'select' ? optionsText.split(',').map((o) => o.trim()).filter(Boolean) : undefined,
            });
            setName('');
            setOptionsText('');
            onChanged?.();
        } catch (err) {
            const apiError = err.response?.data?.error;
            setError((typeof apiError === 'string' ? apiError : apiError?.message) || 'Failed to create field');
        }
    }

    return (
        <div className="card shadow-sm border-0 mb-4">
            <div className="card-body">
                <h5 className="card-title mb-3">
                    <i className="bi bi-ui-checks-grid me-2 text-primary"></i>
                    Custom fields
                </h5>
                {error && <div className="alert alert-danger py-2 small">{error}</div>}

                {fields.length > 0 && (
                    <ul className="list-group list-group-flush mb-3">
                        {fields.map((f) => (
                            <li key={f.id} className="list-group-item bg-transparent px-0 d-flex justify-content-between">
                                <span>{f.name}</span>
                                <span className="badge text-bg-secondary text-capitalize">
                                    {f.type}
                                    {f.options ? `: ${f.options.join(', ')}` : ''}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}

                <form className="row g-2 align-items-end" onSubmit={handleSubmit}>
                    <div className="col-md-4">
                        <label className="form-label">Field name</label>
                        <input className="form-control" value={name} onChange={(e) => setName(e.target.value)} required />
                    </div>
                    <div className="col-md-3">
                        <label className="form-label">Type</label>
                        <select className="form-select" value={type} onChange={(e) => setType(e.target.value)}>
                            <option value="text">Text</option>
                            <option value="number">Number</option>
                            <option value="date">Date</option>
                            <option value="select">Select</option>
                        </select>
                    </div>
                    {type === 'select' && (
                        <div className="col-md-3">
                            <label className="form-label">Options (comma-separated)</label>
                            <input
                                className="form-control"
                                value={optionsText}
                                onChange={(e) => setOptionsText(e.target.value)}
                                placeholder="e.g. 1, 2, 3, 5, 8"
                                required
                            />
                        </div>
                    )}
                    <div className="col-md-2">
                        <button className="btn btn-primary w-100" type="submit">
                            Add field
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
