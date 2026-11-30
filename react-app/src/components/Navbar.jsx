import { NavLink } from 'react-router-dom';
import { useAuth } from '../AuthContext';

export default function Navbar() {
    const { user, logout } = useAuth();

    const linkClass = ({ isActive }) => `nav-link ${isActive ? 'active fw-semibold' : 'text-white-50'}`;

    return (
        <nav className="navbar navbar-expand-lg navbar-dark bg-primary bg-gradient shadow-sm mb-4">
            <div className="container">
                <span className="navbar-brand fw-bold">
                    <i className="bi bi-kanban-fill me-2"></i>
                    Task Manager
                </span>
                <div className="d-flex align-items-center flex-wrap gap-2">
                    <ul className="navbar-nav flex-row gap-3 me-3">
                        <li className="nav-item">
                            <NavLink to="/" end className={linkClass}>
                                Tasks
                            </NavLink>
                        </li>
                        <li className="nav-item">
                            <NavLink to="/board" className={linkClass}>
                                Board
                            </NavLink>
                        </li>
                        <li className="nav-item">
                            <NavLink to="/sprint" className={linkClass}>
                                Sprint &amp; Stats
                            </NavLink>
                        </li>
                    </ul>
                    <span className={`badge rounded-pill text-bg-${user.role === 'admin' ? 'warning' : 'light'} text-capitalize`}>
                        {user.role}
                    </span>
                    <span className="text-white">{user.name}</span>
                    <button className="btn btn-outline-light btn-sm" onClick={logout}>
                        <i className="bi bi-box-arrow-right me-1"></i>
                        Logout
                    </button>
                </div>
            </div>
        </nav>
    );
}
