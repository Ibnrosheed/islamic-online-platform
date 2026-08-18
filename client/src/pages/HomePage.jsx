import React, { useState, useEffect } from 'react';
import { healthCheck } from '../services/api';
import { Link } from 'react-router-dom';

export default function HomePage() {
  const [apiStatus, setApiStatus] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  const fetchHealth = async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await healthCheck();
      setApiStatus(res);
    } catch (err) {
      setError(err.message || 'Unable to connect to PHP API Server');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchHealth();
  }, []);

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      {/* Hero Banner */}
      <div className="bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 rounded-3xl p-8 sm:p-12 text-white shadow-xl mb-12 relative overflow-hidden">
        <div className="absolute right-0 bottom-0 opacity-10 text-[180px] leading-none pointer-events-none select-none font-serif">
          قرآن
        </div>
        <div className="max-w-2xl relative z-10">
          <span className="inline-block px-3 py-1 bg-amber-400/20 text-amber-300 text-xs font-semibold rounded-full uppercase tracking-wider mb-4 border border-amber-400/30">
            Phase 2: Project Setup & Environment
          </span>
          <h1 className="text-3xl sm:text-5xl font-extrabold tracking-tight mb-4 text-white leading-tight">
            Authentic Islamic Education, Structured for the Modern Learner.
          </h1>
          <p className="text-emerald-100 text-base sm:text-lg mb-8 leading-relaxed">
            Welcome to the Islamic Online Learning Platform. Our architecture unites Qur’an, Hadith, Fiqh, Aqeedah, Seerah, and Arabic with structured academic cohorts and self-paced exploration.
          </p>
          <div className="flex flex-wrap gap-4">
            <Link
              to="/courses"
              className="px-6 py-3 bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold rounded-xl shadow-md transition-all text-sm"
            >
              Browse Subject Catalogue
            </Link>
            <Link
              to="/about"
              className="px-6 py-3 bg-white/10 hover:bg-white/20 text-white font-semibold rounded-xl border border-white/20 transition-all text-sm"
            >
              Learn About Academy
            </Link>
          </div>
        </div>
      </div>

      {/* Integration Verification Panel */}
      <div className="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm mb-12">
        <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-4 border-b border-slate-100">
          <div>
            <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
              <span>⚡</span> System Architecture & Connectivity Status
            </h2>
            <p className="text-xs text-slate-500 mt-0.5">
              Live communication test: React Client &rarr; Core PHP 8.3 REST API &rarr; MySQL PDO Engine
            </p>
          </div>
          <button
            onClick={fetchHealth}
            disabled={loading}
            className="px-4 py-2 bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-semibold rounded-lg disabled:opacity-50 transition-colors shadow-xs"
          >
            {loading ? 'Checking Connectivity...' : 'Refresh API Status'}
          </button>
        </div>

        {loading && (
          <div className="py-8 text-center text-slate-500 text-sm animate-pulse">
            Connecting to Core PHP backend at <code className="bg-slate-100 px-2 py-1 rounded text-xs">{import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'}</code>...
          </div>
        )}

        {error && !loading && (
          <div className="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-sm">
            <div className="font-bold mb-1">Backend Connection Notice</div>
            <div>{error}</div>
            <div className="text-xs text-rose-600 mt-2">
              Tip: Ensure the PHP development server is running via <code className="bg-rose-100 px-1.5 py-0.5 rounded font-mono">php -S localhost:8000 -t server/public</code>.
            </div>
          </div>
        )}

        {apiStatus && !loading && (
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div className="p-4 bg-emerald-50/70 border border-emerald-200 rounded-xl">
              <div className="text-xs font-bold text-emerald-800 uppercase tracking-wider mb-1">Frontend Layer</div>
              <div className="text-lg font-bold text-emerald-950">React 18 + Vite</div>
              <div className="text-xs text-emerald-700 mt-1">Tailwind CSS Active</div>
            </div>

            <div className="p-4 bg-sky-50/70 border border-sky-200 rounded-xl">
              <div className="text-xs font-bold text-sky-800 uppercase tracking-wider mb-1">Backend REST API</div>
              <div className="text-lg font-bold text-sky-950">Core PHP {apiStatus.data?.app?.phpVersion || '8.3+'}</div>
              <div className="text-xs text-sky-700 mt-1">MVC Router • {apiStatus.data?.app?.environment || 'development'}</div>
            </div>

            <div className="p-4 bg-amber-50/70 border border-amber-200 rounded-xl">
              <div className="text-xs font-bold text-amber-800 uppercase tracking-wider mb-1">Database Layer</div>
              <div className="text-lg font-bold text-amber-950">
                {apiStatus.data?.database?.connected ? 'MySQL Connected' : 'MySQL Driver Ready'}
              </div>
              <div className="text-xs text-amber-800 mt-1 truncate" title={apiStatus.data?.database?.serverVersion || apiStatus.data?.database?.message}>
                {apiStatus.data?.database?.serverVersion || apiStatus.data?.database?.message || 'PDO MySQL Driver'}
              </div>
            </div>
          </div>
        )}
      </div>

      {/* Conceptual Academic Subjects Preview */}
      <div>
        <h2 className="text-2xl font-bold text-slate-900 mb-2">Academic Curriculum Domains</h2>
        <p className="text-sm text-slate-600 mb-6">Foundational Islamic knowledge disciplines planned for Phase 3+ implementation.</p>
        
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {[
            { title: 'Ulum al-Qur’an & Tajweed', desc: 'Rules of recitation, articulation points, and Tafseer methodology.', icon: '📖' },
            { title: 'Hadith Sciences', desc: 'Study of Prophetic traditions, chains of narration, and Sahih collections.', icon: '📜' },
            { title: 'Fiqh (Jurisprudence)', desc: 'Systematic understanding of worship, transactions, and modern ethics.', icon: '⚖️' },
            { title: 'Arabic Language', desc: 'Classical Nahw, Sarf, vocabulary, and Quranic comprehension.', icon: '✍️' },
          ].map((item, idx) => (
            <div key={idx} className="p-6 bg-white border border-slate-200 rounded-2xl hover:border-emerald-300 hover:shadow-md transition-all">
              <div className="text-3xl mb-3">{item.icon}</div>
              <h3 className="font-bold text-slate-900 mb-1">{item.title}</h3>
              <p className="text-xs text-slate-600 leading-relaxed">{item.desc}</p>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
