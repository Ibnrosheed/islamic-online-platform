import React, { useState } from 'react';
import { useAuth } from '../context/AuthContext';

export const ProfilePage = () => {
  const { user, logout, changePassword } = useAuth();

  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [newPasswordConfirmation, setNewPasswordConfirmation] = useState('');
  const [msg, setMsg] = useState('');
  const [isError, setIsError] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handlePasswordChange = async (e) => {
    e.preventDefault();
    setMsg('');
    setIsError(false);

    if (newPassword !== newPasswordConfirmation) {
      setIsError(true);
      setMsg('New passwords do not match.');
      return;
    }

    setIsSubmitting(true);
    try {
      const res = await changePassword(currentPassword, newPassword, newPasswordConfirmation);
      setMsg(res.message || 'Password changed successfully. You have been logged out for security.');
    } catch (err) {
      setIsError(true);
      setMsg(err.message || 'Failed to update password.');
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="max-w-3xl mx-auto my-12 p-8 bg-emerald-900/60 backdrop-blur-md rounded-2xl border border-emerald-700/50 shadow-2xl text-white">
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center pb-6 border-b border-emerald-700/60 mb-8 gap-4">
        <div>
          <h2 className="text-3xl font-bold text-emerald-100">User Profile</h2>
          <p className="text-emerald-300 text-sm mt-1">Authenticated Account Overview</p>
        </div>
        <button
          onClick={logout}
          className="py-2 px-5 bg-red-600/80 hover:bg-red-600 text-white rounded-xl text-sm font-semibold transition"
        >
          Sign Out
        </button>
      </div>

      {user && (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10 bg-emerald-950/60 p-6 rounded-xl border border-emerald-800">
          <div>
            <span className="text-xs font-semibold text-emerald-400 uppercase tracking-wider">Full Name</span>
            <p className="text-lg font-bold text-white mt-0.5">{user.first_name} {user.last_name}</p>
          </div>
          <div>
            <span className="text-xs font-semibold text-emerald-400 uppercase tracking-wider">Email Address</span>
            <p className="text-lg font-bold text-white mt-0.5">{user.email}</p>
          </div>
          <div>
            <span className="text-xs font-semibold text-emerald-400 uppercase tracking-wider">Assigned Role</span>
            <p className="text-sm font-semibold text-amber-300 mt-0.5 bg-amber-950/80 border border-amber-500/40 inline-block px-3 py-1 rounded-full">
              {user.role_name || user.role_label || 'STUDENT'}
            </p>
          </div>
          <div>
            <span className="text-xs font-semibold text-emerald-400 uppercase tracking-wider">Account Status</span>
            <p className="text-sm font-semibold text-emerald-300 mt-0.5 bg-emerald-950/80 border border-emerald-500/40 inline-block px-3 py-1 rounded-full">
              {user.status || 'ACTIVE'}
            </p>
          </div>
        </div>
      )}

      {/* Change Password Section */}
      <div className="pt-6 border-t border-emerald-700/60">
        <h3 className="text-xl font-bold text-emerald-100 mb-4">Change Password</h3>

        {msg && (
          <div className={`mb-6 p-4 rounded-xl text-sm ${isError ? 'bg-red-950/80 border border-red-500/50 text-red-200' : 'bg-emerald-950/80 border border-emerald-500/50 text-emerald-200'}`}>
            {msg}
          </div>
        )}

        <form onSubmit={handlePasswordChange} className="space-y-4 max-w-md">
          <div>
            <label className="block text-sm font-medium text-emerald-200 mb-1">Current Password</label>
            <input
              type="password"
              required
              value={currentPassword}
              onChange={(e) => setCurrentPassword(e.target.value)}
              className="w-full px-4 py-2.5 rounded-xl bg-emerald-950/80 border border-emerald-700 text-white placeholder-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-400"
            />
          </div>

          <div>
            <label className="block text-sm font-medium text-emerald-200 mb-1">New Password (Min 8 chars)</label>
            <input
              type="password"
              required
              minLength={8}
              value={newPassword}
              onChange={(e) => setNewPassword(e.target.value)}
              className="w-full px-4 py-2.5 rounded-xl bg-emerald-950/80 border border-emerald-700 text-white placeholder-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-400"
            />
          </div>

          <div>
            <label className="block text-sm font-medium text-emerald-200 mb-1">Confirm New Password</label>
            <input
              type="password"
              required
              value={newPasswordConfirmation}
              onChange={(e) => setNewPasswordConfirmation(e.target.value)}
              className="w-full px-4 py-2.5 rounded-xl bg-emerald-950/80 border border-emerald-700 text-white placeholder-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-400"
            />
          </div>

          <button
            type="submit"
            disabled={isSubmitting}
            className="py-3 px-6 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-emerald-950 font-bold rounded-xl shadow-lg transition"
          >
            {isSubmitting ? 'Updating...' : 'Update Password'}
          </button>
        </form>
      </div>
    </div>
  );
};

export default ProfilePage;
