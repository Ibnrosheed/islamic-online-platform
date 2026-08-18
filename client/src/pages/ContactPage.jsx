import React from 'react';

export default function ContactPage() {
  return (
    <div className="max-w-3xl mx-auto px-4 py-16">
      <div className="text-center mb-10">
        <h1 className="text-3xl font-extrabold text-slate-900 mb-2">Contact Academy Admissions</h1>
        <p className="text-sm text-slate-600">Have questions about courses, schedules, or enrollment? Get in touch with our team.</p>
      </div>

      <div className="bg-white p-8 rounded-2xl border border-slate-200 shadow-xs">
        <form onSubmit={(e) => e.preventDefault()} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
            <input
              type="text"
              placeholder="Your name"
              disabled
              className="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-500 cursor-not-allowed"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
            <input
              type="email"
              placeholder="your.email@example.com"
              disabled
              className="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-500 cursor-not-allowed"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Message</label>
            <textarea
              rows="4"
              placeholder="Inquiry details..."
              disabled
              className="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-500 cursor-not-allowed"
            ></textarea>
          </div>
          <button
            type="submit"
            disabled
            className="w-full py-2.5 bg-emerald-800/50 text-white font-semibold text-sm rounded-lg cursor-not-allowed"
          >
            Submit Inquiry (Phase 2 Development Placeholder)
          </button>
        </form>
      </div>
    </div>
  );
}
