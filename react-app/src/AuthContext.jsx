import { createContext, useContext, useState, useCallback } from 'react';
import * as authApi from './api/auth';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [user, setUser] = useState(() => authApi.getStoredUser());

    const login = useCallback(async (email, password) => {
        const loggedInUser = await authApi.login(email, password);
        setUser(loggedInUser);
        return loggedInUser;
    }, []);

    const logout = useCallback(() => {
        authApi.logout();
        setUser(null);
    }, []);

    return (
        <AuthContext.Provider value={{ user, login, logout, isAdmin: user?.role === 'admin' }}>
            {children}
        </AuthContext.Provider>
    );
}

export function useAuth() {
    const ctx = useContext(AuthContext);
    if (!ctx) throw new Error('useAuth must be used inside AuthProvider');
    return ctx;
}
