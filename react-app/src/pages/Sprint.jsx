import { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../AuthContext';
import { getSprintStats } from '../api/sprints';

function Bar({ pct }) {
    return (
        <div className="bar-track">
            <div className="bar-fill" style={{ width: `${pct}%` }} />
        </div>
    );
}

export default function Sprint() {
    const { user, isAdmin, logout } = useAuth();
    const [stats, setStats] = useState(null);
    const [error, setError] = useState(null);

    useEffect(() => {
        getSprintStats()
            .then(setStats)
            .catch((err) => setError(err.response?.data?.error || 'Failed to load sprint stats'));
    }, []);

    return (
        <div className="container">
            <nav className="navbar">
                <strong>Task Manager</strong>
                <div>
                    <Link to="/" className="nav-link">
                        Tasks
                    </Link>
                    <span className="badge">{user.role}</span>
                    <span style={{ margin: '0 10px' }}>{user.name}</span>
                    <button className="btn btn-secondary" onClick={logout}>
                        Logout
                    </button>
                </div>
            </nav>

            {error && <div className="alert alert-error">{error}</div>}

            {!stats ? (
                <p>Loading...</p>
            ) : (
                <>
                    <div className="card">
                        <h2>{stats.sprint.name}</h2>
                        <p className="muted">
                            {stats.sprint.start_date} &rarr; {stats.sprint.end_date}
                        </p>

                        {stats.scope === 'user' ? (
                            <>
                                <h3>My progress</h3>
                                <Bar pct={stats.mine.completion_pct} />
                                <p>
                                    {stats.mine.done} / {stats.mine.total} tasks done ({stats.mine.completion_pct}%)
                                </p>
                                <p className="muted">
                                    To do: {stats.mine.todo} &middot; In progress: {stats.mine.in_progress} &middot; Done:{' '}
                                    {stats.mine.done}
                                </p>
                            </>
                        ) : (
                            <>
                                <h3>Overall progress</h3>
                                <Bar pct={stats.overall.completion_pct} />
                                <p>
                                    {stats.overall.done} / {stats.overall.total} tasks done ({stats.overall.completion_pct}%)
                                </p>
                            </>
                        )}
                    </div>

                    {isAdmin && (
                        <div className="card">
                            <h3>By team member</h3>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Total</th>
                                        <th>To do</th>
                                        <th>In progress</th>
                                        <th>Done</th>
                                        <th>Completion</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {stats.by_user.map((u) => (
                                        <tr key={u.id}>
                                            <td>{u.name}</td>
                                            <td>{u.total}</td>
                                            <td>{u.todo}</td>
                                            <td>{u.in_progress}</td>
                                            <td>{u.done}</td>
                                            <td style={{ minWidth: 140 }}>
                                                <Bar pct={u.completion_pct} />
                                                <span className="muted">{u.completion_pct}%</span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </>
            )}
        </div>
    );
}
