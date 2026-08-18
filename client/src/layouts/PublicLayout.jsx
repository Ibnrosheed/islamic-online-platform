import React, { useState } from 'react';
import { Link, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export default function PublicLayout() {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const location = useLocation();
  const { user, isAuthenticated, logout } = useAuth();

  const navLinks = [
    { name: 'Home', path: '/' },
    { name: 'About', path: '/about' },
    { name: 'Courses', path: '/courses' },
    { name: 'Contact', path: '/contact' },
  ];

  const isActive = (path) => location.pathname === path;

  return (
    <div className="min-h-screen flex flex-col bg-slate-900 text-slate-100">
      {/* Top Banner */}
      <header className="bg-emerald-950 text-emerald-300 text-xs py-1.5 px-4 text-center tracking-wide border-b border-emerald-900">
        بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ &nbsp;—&nbsp; Islamic Online Learning Platform
      </header>

      {/* Main Navbar */}
      <nav className="bg-emerald-900/90 backdrop-blur-md border-b border-emerald-800 sticky top-0 z-40 shadow-md">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex justify-between h-16 items-center">
            {/* Brand Logo */}
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-600 to-teal-700 flex items-center justify-center text-amber-300 font-bold text-xl shadow-md">
                ☪
              </div>
              <div>
                <Link to="/" className="font-bold text-lg text-emerald-100 hover:text-white tracking-tight">
                  Islamic Academy LMS
                </Link>
                <div className="text-[10px] text-emerald-400 font-medium">Authentic Knowledge & Character</div>
              </div>
            </div>

            {/* Desktop Navigation Links */}
            <div className="hidden md:flex items-center space-x-6">
              {navLinks.map((link) => (
                <Link
                  key={link.path}
                  to={link.path}
                  className={`text-sm font-medium transition-colors ${
                    isActive(link.path)
                      ? 'text-emerald-300 border-b-2 border-emerald-400 pb-1'
                      : 'text-emerald-200 hover:text-white'
                  }`}
                >
                  {link.name}
                </Link>
              ))}
            </div>

            {/* Auth Buttons / User Pill */}
            <div className="hidden md:flex items-center gap-3">
              {isAuthenticated && user ? (
                <div className="flex items-center gap-3">
                  <Link
                    to="/profile"
                    className="flex items-center gap-2 px-3.5 py-1.5 bg-emerald-950/80 border border-emerald-700 hover:border-emerald-500 rounded-xl text-xs font-semibold text-emerald-200 hover:text-white transition"
                  >
                    <span className="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>{user.first_name} {user.last_name}</span>
                    <span className="text-[10px] text-amber-300 bg-amber-950/60 px-1.5 py-0.5 rounded border border-amber-500/30">
                      {user.role_name || 'STUDENT'}
                    </span>
                  </Link>
                  <button
                    onClick={logout}
                    className="px-3 py-1.5 text-xs font-semibold text-red-300 hover:text-white hover:bg-red-950/60 border border-red-900/60 hover:border-red-600 rounded-xl transition"
                  >
                    Sign Out
                  </button>
                </div>
              ) : (
                <>
                  <Link
                    to="/login"
                    className="px-4 py-2 text-sm font-semibold text-emerald-200 hover:text-white hover:bg-emerald-800/60 rounded-xl transition"
                  >
                    Log In
                  </Link>
                  <Link
                    to="/register"
                    className="px-4 py-2 text-sm font-semibold text-emerald-950 bg-gradient-to-r from-emerald-400 to-teal-400 hover:from-emerald-300 hover:to-teal-300 rounded-xl shadow-md transition"
                  >
                    Enroll Now
                  </Link>
                </>
              )}
            </div>

            {/* Mobile Menu Button */}
            <div className="md:hidden flex items-center">
              <button
                onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                className="p-2 rounded-lg text-emerald-200 hover:text-white hover:bg-emerald-800"
                aria-label="Toggle Navigation"
              >
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  {mobileMenuOpen ? (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                  ) : (
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 6h16M4 12h16M4 18h16" />
                  )}
                </svg>
              </button>
            </div>
          </div>
        </div>

        {/* Mobile Dropdown */}
        {mobileMenuOpen && (
          <div className="md:hidden border-t border-emerald-800 bg-emerald-950 px-4 pt-3 pb-4 space-y-2">
            {navLinks.map((link) => (
              <Link
                key={link.path}
                to={link.path}
                onClick={() => setMobileMenuOpen(false)}
                className={`block px-3 py-2 rounded-lg text-base font-medium ${
                  isActive(link.path)
                    ? 'bg-emerald-800 text-white font-semibold'
                    : 'text-emerald-200 hover:bg-emerald-900'
                }`}
              >
                {link.name}
              </Link>
            ))}
            <div className="pt-3 border-t border-emerald-800 flex flex-col gap-2">
              {isAuthenticated && user ? (
                <>
                  <Link
                    to="/profile"
                    onClick={() => setMobileMenuOpen(false)}
                    className="w-full text-center px-4 py-2 text-sm font-semibold text-emerald-200 bg-emerald-900 rounded-lg"
                  >
                    Profile ({user.first_name})
                  </Link>
                  <button
                    onClick={() => {
                      logout();
                      setMobileMenuOpen(false);
                    }}
                    className="w-full text-center px-4 py-2 text-sm font-semibold text-red-300 bg-red-950/60 rounded-lg"
                  >
                    Sign Out
                  </button>
                </>
              ) : (
                <>
                  <Link
                    to="/login"
                    onClick={() => setMobileMenuOpen(false)}
                    className="w-full text-center px-4 py-2 text-sm font-semibold text-emerald-200 bg-emerald-900 rounded-lg"
                  >
                    Log In
                  </Link>
                  <Link
                    to="/register"
                    onClick={() => setMobileMenuOpen(false)}
                    className="w-full text-center px-4 py-2 text-sm font-semibold text-emerald-950 bg-emerald-400 rounded-lg"
                  >
                    Enroll Now
                  </Link>
                </>
              )}
            </div>
          </div>
        )}
      </nav>

      {/* Main Outlet */}
      <main className="flex-1">
        <Outlet />
      </main>

      {/* Footer */}
      <footer className="bg-emerald-950 text-emerald-400 text-sm border-t border-emerald-900 mt-auto">
        <div className="max-w-7xl mx-auto px-4 py-8 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-4">
          <div className="flex items-center gap-2">
            <span className="text-amber-400 font-bold">☪</span>
            <span className="text-white font-semibold">Islamic Online Learning Platform</span>
          </div>
          <div className="text-xs text-emerald-500">
            Authentication Phase 5 Verified • Pure Core PHP + MySQL + React + Tailwind
          </div>
          <div className="text-xs text-emerald-400">
            &copy; {new Date().getFullYear()} All Rights Reserved.
          </div>
        </div>
      </footer>
    </div>
  );
}
