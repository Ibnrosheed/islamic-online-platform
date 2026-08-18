import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export const ForgotPasswordPage = () => {
  const [email, setEmail] = useState('');
  const [statusMsg, setStatusMsg] = useState('');
  const [devToken, setDevToken] = useState(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const { forgotPassword } = useAuth();

  const handleSubmit = async (e) => {
    e.preventDefault();
    setStatusMsg('');
    setDevToken(null);
    setIsSubmitting(true);

    try {
      const response = await forgotPassword(email);
      setStatusMsg(response.message || 'If an account exists, a reset link has been dispatched.');
      if (response.data?.resetToken) {
        setDevToken(response.data.resetToken);
      }
    } catch (err) {
      setStatusMsg(err.message || 'An error occurred. Please try again.');
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="max-w-md mx-auto my-12 p-8 bg-emerald-900/60 backdrop-blur-md rounded-2xl border border-emerald-700/50 shadow-2xl text-white">
      <div className="text-center mb-8">
        <h2 className="text-3xl font-bold text-emerald-100">Reset Password</h2>
        <p className="text-emerald-300 text-sm mt-2">Enter your registered email address to receive recovery instructions</p>
      </div>

      {statusMsg && (
        <div className="mb-6 p-4 rounded-xl bg-emerald-950/80 border border-emerald-500/50 text-emerald-200 text-sm">
          {statusMsg}
          {devToken && (
            <div className="mt-3 p-3 bg-emerald-900 rounded-lg text-xs font-mono text-emerald-300">
              <span className="font-bold text-amber-300">Dev Reset Token:</span> {devToken}
              <div className="mt-2">
                <Link to={`/reset-password?token=${devToken}`} className="underline text-emerald-200 font-bold hover:text-white">
                  Proceed to Reset Page &rarr;
                </Link>
              </div>
            </div>
          )}
        </div>
      )}

      <form onSubmit={handleSubmit} className="space-y-5">
        <div>
          <label className="block text-sm font-medium text-emerald-200 mb-1.5">Email Address</label>
          <input
            type="email"
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            className="w-full px-4 py-3 rounded-xl bg-emerald-950/80 border border-emerald-700 text-white placeholder-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-400"
            placeholder="you@example.com"
          />
        </div>

        <button
          type="submit"
          disabled={isSubmitting}
          className="w-full py-3.5 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-emerald-950 font-bold rounded-xl shadow-lg transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
        >
          {isSubmitting ? 'Submitting...' : 'Send Reset Link'}
        </button>
      </form>

      <div className="mt-8 text-center text-sm text-emerald-300">
        Remembered your password?{' '}
        <Link to="/login" className="font-semibold text-emerald-400 hover:text-emerald-300 underline underline-offset-4">
          Back to Login
        </Link>
      </div>
    </div>
  );
};

export default ForgotPasswordPage;
