import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { useAuth } from '../AuthContext';

export default function Login() {
    const { login } = useAuth();
    const navigate = useNavigate();
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [error, setError] = useState(null);
    const [loading, setLoading] = useState(false);

    async function handleSubmit(e) {
        e.preventDefault();
        setError(null);
        setLoading(true);
        try {
            await login(email, password);
            navigate('/');
        } catch (err) {
            const apiError = err.response?.data?.error;
            setError((typeof apiError === 'string' ? apiError : apiError?.message) || 'Login failed');
        } finally {
            setLoading(false);
        }
    }

    return (
        <div className="min-vh-100 d-flex align-items-center justify-content-center bg-light">
            <div className="card shadow-sm border-0" style={{ maxWidth: 400, width: '100%' }}>
                <div className="card-body p-4">
                    <div className="text-center mb-3">
                        <i className="bi bi-kanban-fill text-primary" style={{ fontSize: '2rem' }}></i>
                        <h3 className="mt-2 mb-0">Sign in</h3>
                        <p className="text-muted small">Task Manager</p>
                    </div>
                    {error && <div className="alert alert-danger py-2">{error}</div>}
                    <form onSubmit={handleSubmit}>
                        <div className="mb-3">
                            <label className="form-label">Email</label>
                            <input
                                type="email"
                                className="form-control"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                required
                            />
                        </div>
                        <div className="mb-3">
                            <label className="form-label">Password</label>
                            <input
                                type="password"
                                className="form-control"
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                required
                            />
                        </div>
                        <button className="btn btn-primary w-100" type="submit" disabled={loading}>
                            {loading ? (
                                <span className="spinner-border spinner-border-sm me-2" />
                            ) : (
                                <i className="bi bi-box-arrow-in-right me-2"></i>
                            )}
                            {loading ? 'Signing in...' : 'Sign in'}
                        </button>
                    </form>
                    <p className="text-center small mt-3 mb-0">
                        No account? <Link to="/register">Register</Link>
                    </p>
                    <p className="text-center small text-muted mt-2 mb-0">
                        Demo: <code>admin@demo.com</code> / <code>user@demo.com</code> &mdash; password{' '}
                        <code>Password123!</code>
                    </p>
                </div>
            </div>
        </div>
    );
}
