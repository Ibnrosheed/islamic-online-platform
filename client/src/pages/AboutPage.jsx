import React from 'react';

export default function AboutPage() {
  return (
    <div className="max-w-4xl mx-auto px-4 py-16">
      <div className="text-center mb-12">
        <span className="text-emerald-800 font-semibold text-xs uppercase tracking-widest bg-emerald-100 px-3 py-1 rounded-full">
          About The Academy
        </span>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-4 mb-4">
          Preserving Islamic Heritage with Modern Excellence
        </h1>
        <p className="text-slate-600 text-base leading-relaxed">
          The Islamic Online Learning Platform is an educational institution dedicated to delivering authentic Islamic scholarship to students globally through structured online classes and qualified instructors.
        </p>
      </div>

      <div className="space-y-8">
        <div className="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
          <h2 className="text-xl font-bold text-slate-900 mb-2">Our Vision</h2>
          <p className="text-sm text-slate-600 leading-relaxed">
            To provide an accessible, rigorous, and spiritually uplifting environment for seekers of Islamic knowledge worldwide, anchored in traditional scholarship with modern pedagogical tools.
          </p>
        </div>

        <div className="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
          <h2 className="text-xl font-bold text-slate-900 mb-2">Pedagogical Framework</h2>
          <p className="text-sm text-slate-600 leading-relaxed">
            Our multi-tiered platform combines self-paced study with cohort-based live interactions, scheduled assessments, recitation evaluation, and certified verification upon course completion.
          </p>
        </div>
      </div>
    </div>
  );
}
