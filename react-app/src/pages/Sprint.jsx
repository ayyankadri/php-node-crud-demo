import { useState, useEffect } from 'react';
import { useAuth } from '../AuthContext';
import { getSprintStats } from '../api/sprints';
import Navbar from '../components/Navbar';

function ProgressBar({ pct }) {
    const variant = pct >= 75 ? 'success' : pct >= 40 ? 'warning' : 'danger';
    return (
        <div className="progress" style={{ height: 10 }}>
            <div
                className={`progress-bar bg-${variant}`}
                role="progressbar"
                style={{ width: `${pct}%` }}
                aria-valuenow={pct}
                aria-valuemin="0"
                aria-valuemax="100"
            />
        </div>
    );
}

export default function Sprint() {
    const { isAdmin } = useAuth();
    const [stats, setStats] = useState(null);
    const [error, setError] = useState(null);

    useEffect(() => {
        getSprintStats()
            .then(setStats)
            .catch((err) => {
                const apiError = err.response?.data?.error;
                setError((typeof apiError === 'string' ? apiError : apiError?.message) || 'Failed to load sprint stats');
            });
    }, []);

    return (
        <>
            <Navbar />
            <div className="container pb-5">
                {error && <div className="alert alert-danger">{error}</div>}

                {!stats ? (
                    <div className="text-center py-5">
                        <div className="spinner-border text-primary" role="status" />
                    </div>
                ) : (
                    <>
                        <div className="card shadow-sm border-0 mb-4">
                            <div className="card-body">
                                <h4 className="card-title">
                                    <i className="bi bi-flag-fill text-primary me-2"></i>
                                    {stats.sprint.name}
                                </h4>
                                <p className="text-muted small">
                                    {stats.sprint.start_date} &rarr; {stats.sprint.end_date}
                                </p>

                                {stats.scope === 'user' ? (
                                    <>
                                        <h6 className="mt-3">My progress</h6>
                                        <ProgressBar pct={stats.mine.completion_pct} />
                                        <p className="mt-2 mb-1">
                                            {stats.mine.done} / {stats.mine.total} tasks done ({stats.mine.completion_pct}%)
                                        </p>
                                        <p className="text-muted small mb-0">
                                            To do: {stats.mine.todo} &middot; In progress: {stats.mine.in_progress} &middot; Done:{' '}
                                            {stats.mine.done}
                                        </p>
                                    </>
                                ) : (
                                    <>
                                        <h6 className="mt-3">Overall progress</h6>
                                        <ProgressBar pct={stats.overall.completion_pct} />
                                        <p className="mt-2 mb-0">
                                            {stats.overall.done} / {stats.overall.total} tasks done (
                                            {stats.overall.completion_pct}%)
                                        </p>
                                    </>
                                )}
                            </div>
                        </div>

                        {isAdmin && (
                            <div className="card shadow-sm border-0">
                                <div className="card-body">
                                    <h5 className="card-title mb-3">
                                        <i className="bi bi-people-fill text-primary me-2"></i>
                                        By team member
                                    </h5>
                                    <div className="table-responsive">
                                        <table className="table table-hover align-middle mb-0">
                                            <thead className="table-light">
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Total</th>
                                                    <th>To do</th>
                                                    <th>In progress</th>
                                                    <th>Done</th>
                                                    <th style={{ minWidth: 160 }}>Completion</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {stats.by_user.map((u) => (
                                                    <tr key={u.id}>
                                                        <td className="fw-semibold">{u.name}</td>
                                                        <td>{u.total}</td>
                                                        <td>{u.todo}</td>
                                                        <td>{u.in_progress}</td>
                                                        <td>{u.done}</td>
                                                        <td>
                                                            <ProgressBar pct={u.completion_pct} />
                                                            <span className="text-muted small">{u.completion_pct}%</span>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        )}
                    </>
                )}
            </div>
        </>
    );
}
