import { createContext, useEffect, useState } from 'react';
import { api } from '../api/api';

export const AuthContext = createContext(null);

function makeActions(setUser) {
  return {
    login: async (email, password) => setUser((await api.login(email, password)).user),
    register: async (form) => setUser((await api.register(form)).user),
    logout: async () => {
      await api.logout();
      setUser(null);
    },
    updateProfile: async (form) => setUser((await api.updateProfile(form)).user),
  };
}

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [checking, setChecking] = useState(true);

  useEffect(() => {
    api.me()
      .then((data) => setUser(data.user))
      .catch(() => setUser(null))
      .finally(() => setChecking(false));
  }, []);

  const value = { user, checking, ...makeActions(setUser) };
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
