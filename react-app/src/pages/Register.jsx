import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { register } from '../api/auth';

export default function Register() {
    const navigate = useNavigate();
    const [form, setForm] = useState({ name: '', email: '', password: '' });
    const [error, setError] = useState(null);
    const [loading, setLoading] = useState(false);

    async function handleSubmit(e) {
        e.preventDefault();
        setError(null);
        setLoading(true);
        try {
            await register(form.name, form.email, form.password);
            navigate('/login');
        } catch (err) {
            const apiError = err.response?.data?.error;
            setError((typeof apiError === 'string' ? apiError : apiError?.message) || 'Registration failed');
        } finally {
            setLoading(false);
        }
    }

    return (
        <div className="min-vh-100 d-flex align-items-center justify-content-center bg-light">
            <div className="card shadow-sm border-0" style={{ maxWidth: 400, width: '100%' }}>
                <div className="card-body p-4">
                    <div className="text-center mb-3">
                        <i className="bi bi-person-plus-fill text-primary" style={{ fontSize: '2rem' }}></i>
                        <h3 className="mt-2 mb-0">Create account</h3>
                    </div>
                    {error && <div className="alert alert-danger py-2">{error}</div>}
                    <form onSubmit={handleSubmit}>
                        <div className="mb-3">
                            <label className="form-label">Name</label>
                            <input
                                className="form-control"
                                value={form.name}
                                onChange={(e) => setForm({ ...form, name: e.target.value })}
                                required
                            />
                        </div>
                        <div className="mb-3">
                            <label className="form-label">Email</label>
                            <input
                                type="email"
                                className="form-control"
                                value={form.email}
                                onChange={(e) => setForm({ ...form, email: e.target.value })}
                                required
                            />
                        </div>
                        <div className="mb-3">
                            <label className="form-label">Password (min 8 characters)</label>
                            <input
                                type="password"
                                className="form-control"
                                minLength={8}
                                value={form.password}
                                onChange={(e) => setForm({ ...form, password: e.target.value })}
                                required
                            />
                        </div>
                        <button className="btn btn-primary w-100" type="submit" disabled={loading}>
                            {loading && <span className="spinner-border spinner-border-sm me-2" />}
                            {loading ? 'Creating...' : 'Register'}
                        </button>
                    </form>
                    <p className="text-center small mt-3 mb-0">
                        Already have an account? <Link to="/login">Sign in</Link>
                    </p>
                </div>
            </div>
        </div>
    );
}
