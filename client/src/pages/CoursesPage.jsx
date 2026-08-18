import React from 'react';

export default function CoursesPage() {
  const sampleCourses = [
    { title: 'Foundations of Tajweed & Recitation', code: 'TAJ-101', level: 'Beginner', duration: '12 Weeks' },
    { title: 'Classical Arabic Grammar (Nahw & Sarf)', code: 'ARB-101', level: 'Intermediate', duration: '16 Weeks' },
    { title: 'Fiqh of Worship (Taharah & Salah)', code: 'FQH-101', level: 'Beginner', duration: '10 Weeks' },
    { title: 'Forty Hadith of Imam An-Nawawi', code: 'HDT-201', level: 'All Levels', duration: '8 Weeks' },
  ];

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
      <div className="text-center max-w-3xl mx-auto mb-12">
        <h1 className="text-3xl sm:text-4xl font-extrabold text-slate-900 mb-4">Course Catalogue</h1>
        <p className="text-slate-600 text-sm sm:text-base">
          Explore structured courses in Islamic studies, Qur’anic sciences, and classical Arabic. Full course management and enrollment will be enabled in Phase 3+.
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        {sampleCourses.map((c, i) => (
          <div key={i} className="bg-white border border-slate-200 rounded-2xl p-6 flex flex-col justify-between hover:shadow-md transition-all">
            <div>
              <div className="flex justify-between items-center text-xs font-semibold mb-3">
                <span className="text-emerald-800 bg-emerald-50 px-2.5 py-1 rounded-md">{c.code}</span>
                <span className="text-slate-500">{c.level}</span>
              </div>
              <h3 className="font-bold text-slate-900 text-base mb-2">{c.title}</h3>
              <p className="text-xs text-slate-500 mb-4">Duration: {c.duration}</p>
            </div>
            <button
              disabled
              className="w-full py-2 text-xs font-semibold text-slate-400 bg-slate-100 rounded-lg cursor-not-allowed"
            >
              Enrollment Opens in Phase 3+
            </button>
          </div>
        ))}
      </div>
    </div>
  );
}
