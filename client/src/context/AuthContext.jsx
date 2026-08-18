import React, { createContext, useContext, useState, useEffect } from 'react';
import authService from '../services/authService';
import { setAuthToken, getAuthToken } from '../services/api';

const AuthContext = createContext(null);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState(null);

  // Initialize session on mount
  useEffect(() => {
    const initializeAuth = async () => {
      const token = getAuthToken();
      if (!token) {
        setIsLoading(false);
        return;
      }

      try {
        const response = await authService.getMe();
        if (response.success && response.data?.user) {
          setUser(response.data.user);
        }
      } catch (err) {
        // Token expired or invalid
        setAuthToken(null);
        setUser(null);
      } finally {
        setIsLoading(false);
      }
    };

    initializeAuth();
  }, []);

  const login = async (email, password) => {
    setError(null);
    try {
      const response = await authService.login(email, password);
      if (response.success && response.data) {
        const { user: userData, tokens } = response.data;
        setAuthToken(tokens.accessToken);
        if (tokens.refreshToken) {
          localStorage.setItem('refresh_token', tokens.refreshToken);
        }
        setUser(userData);
        return { success: true, user: userData };
      }
      return { success: false, message: response.message };
    } catch (err) {
      setError(err.message);
      throw err;
    }
  };

  const register = async (formData) => {
    setError(null);
    try {
      const response = await authService.register(formData);
      if (response.success && response.data) {
        const { user: userData, tokens } = response.data;
        setAuthToken(tokens.accessToken);
        if (tokens.refreshToken) {
          localStorage.setItem('refresh_token', tokens.refreshToken);
        }
        setUser(userData);
        return { success: true, user: userData, data: response.data };
      }
      return { success: false, message: response.message };
    } catch (err) {
      setError(err.message);
      throw err;
    }
  };

  const logout = async () => {
    try {
      const refreshToken = localStorage.getItem('refresh_token');
      if (refreshToken) {
        await authService.logout(refreshToken);
      }
    } catch (err) {
      // Ignore network errors during logout
    } finally {
      setAuthToken(null);
      localStorage.removeItem('refresh_token');
      setUser(null);
    }
  };

  const changePassword = async (currentPassword, newPassword, newPasswordConfirmation) => {
    const response = await authService.changePassword(currentPassword, newPassword, newPasswordConfirmation);
    // Logout locally after password change as other sessions were invalidated
    await logout();
    return response;
  };

  const forgotPassword = async (email) => {
    return await authService.forgotPassword(email);
  };

  const resetPassword = async (token, password, passwordConfirmation) => {
    return await authService.resetPassword(token, password, passwordConfirmation);
  };

  const verifyEmail = async (token) => {
    const response = await authService.verifyEmail(token);
    if (response.success && user) {
      setUser({ ...user, email_verified: 1, status: 'ACTIVE' });
    }
    return response;
  };

  const value = {
    user,
    isAuthenticated: !!user,
    isLoading,
    error,
    login,
    register,
    logout,
    changePassword,
    forgotPassword,
    resetPassword,
    verifyEmail,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};

export default AuthContext;
