import React from 'react';
import { Link } from 'react-router-dom';

export default function RegisterPage() {
  return (
    <div className="max-w-md mx-auto my-16 px-4">
      <div className="bg-white p-8 rounded-3xl border border-slate-200 shadow-md">
        <div className="text-center mb-8">
          <div className="w-12 h-12 rounded-xl bg-emerald-800 text-amber-400 font-bold text-2xl flex items-center justify-center mx-auto mb-3">
            ☪
          </div>
          <h1 className="text-2xl font-bold text-slate-900">Student Registration</h1>
          <p className="text-xs text-slate-500 mt-1">
            Begin your journey in sacred Islamic knowledge
          </p>
        </div>

        <div className="p-3 mb-6 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-xs">
          <strong>Phase 2 Notice:</strong> Student account registration and profile provisioning will be activated in Phase 5.
        </div>

        <form onSubmit={(e) => e.preventDefault()} className="space-y-4">
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">First Name</label>
              <input
                type="text"
                placeholder="Zayd"
                disabled
                className="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-500 cursor-not-allowed"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Last Name</label>
              <input
                type="text"
                placeholder="Harith"
                disabled
                className="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-500 cursor-not-allowed"
              />
            </div>
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
            <input
              type="email"
              placeholder="student@example.com"
              disabled
              className="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-500 cursor-not-allowed"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Password</label>
            <input
              type="password"
              placeholder="••••••••"
              disabled
              className="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-500 cursor-not-allowed"
            />
          </div>
          <button
            type="submit"
            disabled
            className="w-full py-3 bg-emerald-800/60 text-white font-bold rounded-xl text-sm cursor-not-allowed shadow-xs"
          >
            Create Student Account (Phase 5 Required)
          </button>
        </form>

        <div className="mt-6 text-center text-xs text-slate-500">
          Already registered?{' '}
          <Link to="/login" className="text-emerald-800 font-semibold hover:underline">
            Sign in here
          </Link>
        </div>
      </div>
    </div>
  );
}
