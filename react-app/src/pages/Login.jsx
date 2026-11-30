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
        <div className="auth-wrap">
            <form className="card" onSubmit={handleSubmit}>
                <h2>Sign in</h2>
                {error && <div className="alert alert-error">{error}</div>}
                <label>Email</label>
                <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} required />
                <label>Password</label>
                <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} required />
                <button className="btn" type="submit" disabled={loading}>
                    {loading ? 'Signing in...' : 'Sign in'}
                </button>
                <p className="hint">
                    No account? <Link to="/register">Register</Link>
                </p>
                <p className="hint">
                    Demo: <code>admin@demo.com</code> / <code>user@demo.com</code> &mdash; password <code>Password123!</code>
                </p>
            </form>
        </div>
    );
}
