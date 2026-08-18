import React, { useState, useEffect } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export const VerifyEmailPage = () => {
  const [searchParams] = useSearchParams();
  const [token, setToken] = useState('');
  const [status, setStatus] = useState('idle'); // idle, loading, success, error
  const [message, setMessage] = useState('');

  const { verifyEmail } = useAuth();

  useEffect(() => {
    const queryToken = searchParams.get('token');
    if (queryToken) {
      setToken(queryToken);
      handleVerification(queryToken);
    }
  }, [searchParams]);

  const handleVerification = async (verifyToken) => {
    setStatus('loading');
    try {
      const res = await verifyEmail(verifyToken);
      setStatus('success');
      setMessage(res.message || 'Email verified successfully! Your account is active.');
    } catch (err) {
      setStatus('error');
      setMessage(err.message || 'Verification failed. Link may have expired.');
    }
  };

  return (
    <div className="max-w-md mx-auto my-12 p-8 bg-emerald-900/60 backdrop-blur-md rounded-2xl border border-emerald-700/50 shadow-2xl text-white text-center">
      <h2 className="text-3xl font-bold text-emerald-100 mb-4">Email Verification</h2>

      {status === 'loading' && (
        <div className="py-8 flex flex-col items-center gap-3">
          <div className="w-10 h-10 border-4 border-emerald-400 border-t-transparent rounded-full animate-spin"></div>
          <p className="text-emerald-300 text-sm">Verifying your token...</p>
        </div>
      )}

      {status === 'success' && (
        <div className="py-6">
          <div className="w-14 h-14 mx-auto mb-4 bg-emerald-500/20 border border-emerald-400 rounded-full flex items-center justify-center text-emerald-300 text-2xl font-bold">
            ✓
          </div>
          <p className="text-emerald-200 text-sm mb-6">{message}</p>
          <Link
            to="/login"
            className="inline-block py-3 px-6 bg-gradient-to-r from-emerald-500 to-teal-500 text-emerald-950 font-bold rounded-xl shadow-lg hover:from-emerald-400 hover:to-teal-400"
          >
            Sign In Now
          </Link>
        </div>
      )}

      {status === 'error' && (
        <div className="py-6">
          <div className="w-14 h-14 mx-auto mb-4 bg-red-500/20 border border-red-400 rounded-full flex items-center justify-center text-red-300 text-2xl font-bold">
            ✕
          </div>
          <p className="text-red-200 text-sm mb-6">{message}</p>
          <Link
            to="/login"
            className="inline-block py-2.5 px-5 bg-emerald-800 text-white rounded-xl hover:bg-emerald-700 text-sm"
          >
            Back to Login
          </Link>
        </div>
      )}

      {status === 'idle' && (
        <div className="py-6">
          <p className="text-emerald-300 text-sm mb-4">Enter your verification token to activate your account:</p>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              handleVerification(token);
            }}
            className="space-y-4"
          >
            <input
              type="text"
              required
              value={token}
              onChange={(e) => setToken(e.target.value)}
              className="w-full px-4 py-2.5 rounded-xl bg-emerald-950/80 border border-emerald-700 text-white font-mono text-sm placeholder-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-400"
              placeholder="Paste verification token"
            />
            <button
              type="submit"
              className="w-full py-3 bg-emerald-500 hover:bg-emerald-400 text-emerald-950 font-bold rounded-xl"
            >
              Verify Token
            </button>
          </form>
        </div>
      )}
    </div>
  );
};

export default VerifyEmailPage;
