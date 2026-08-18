import api from './api';

export const authService = {
  async register(data) {
    return await api.post('/v1/auth/register', data);
  },

  async login(email, password) {
    return await api.post('/v1/auth/login', { email, password });
  },

  async refresh(refreshToken) {
    return await api.post('/v1/auth/refresh', { refreshToken });
  },

  async logout(refreshToken) {
    return await api.post('/v1/auth/logout', { refreshToken });
  },

  async getMe() {
    return await api.get('/v1/auth/me');
  },

  async changePassword(currentPassword, newPassword, newPasswordConfirmation) {
    return await api.post('/v1/auth/change-password', {
      current_password: currentPassword,
      new_password: newPassword,
      new_password_confirmation: newPasswordConfirmation
    });
  },

  async forgotPassword(email) {
    return await api.post('/v1/auth/forgot-password', { email });
  },

  async resetPassword(token, password, passwordConfirmation) {
    return await api.post('/v1/auth/reset-password', {
      token,
      password,
      password_confirmation: passwordConfirmation
    });
  },

  async verifyEmail(token) {
    return await api.post('/v1/auth/verify-email', { token });
  },

  async resendVerification(email) {
    return await api.post('/v1/auth/resend-verification', { email });
  }
};

export default authService;
