# Islamic Online Learning Platform (Academy LMS)

A modern, secure, and scalable Learning Management System engineered for Islamic educational institutions, supporting structured Islamic disciplines (Qur’an, Hadith, Fiqh, Aqeedah, Seerah, Arabic, and Tajweed) through both self-paced modules and teacher-led cohorts.

---

## 📌 Project Overview
- **Platform**: Islamic Online Learning Platform
- **Architecture**: Decoupled Single-Page Application (SPA) + MVC RESTful API
- **Current Phase**: **Phase 2 — Project Setup & Development Environment**

---

## 🛠 Technology Stack

### Frontend
- **Framework**: React 18+ (Vite)
- **Styling**: Tailwind CSS v4
- **Routing**: React Router v6
- **HTTP Client**: Axios (with centralized error & response interceptors)
- **Language**: JavaScript / JSX

### Backend
- **Core Engine**: Core PHP 8.3+ (Object-Oriented, Strict Types)
- **Architecture**: MVC-inspired RESTful API (`Router` $\rightarrow$ `Middleware` $\rightarrow$ `Controllers` $\rightarrow$ `Services` $\rightarrow$ `Models`)
- **Database Driver**: PDO with parameterized prepared statements
- **Dependencies**: Zero external framework bloat (Pure Core PHP)

### Database
- **Engine**: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, `utf8mb4_unicode_ci`)
- **Connectivity**: Centralized PDO Connection Layer

---

## 📂 Project Directory Structure

```text
islamic-lms/
├── client/                               # React + Vite Frontend
│   ├── public/                           # Static assets
│   ├── src/
│   │   ├── assets/                       # Global styles & brand assets
│   │   ├── components/                   # Reusable UI component library
│   │   ├── context/                      # Global state (Auth & UI Context)
│   │   ├── hooks/                        # Custom React hooks
│   │   ├── layouts/                      # Public, Student, Teacher, Admin layouts
│   │   ├── pages/                        # Role-specific and public pages
│   │   ├── routes/                       # React Router tree definition
│   │   ├── services/                     # Centralized Axios API service layer
│   │   ├── utils/                        # Helpers and formatters
│   │   ├── App.jsx                       # Root App component
│   │   ├── index.css                     # Tailwind CSS entrypoint
│   │   └── main.jsx                      # React DOM render entry
│   ├── package.json
│   └── vite.config.js
│
├── server/                               # Core PHP RESTful Backend
│   ├── config/                           # Database & App configurations
│   ├── controllers/                      # Request handling controllers
│   ├── database/                         # Migrations & schema definitions (Phase 3+)
│   ├── helpers/                          # Response & Environment helpers
│   ├── middleware/                       # CORS, Auth & RBAC filters
│   ├── models/                           # Database entities & queries (Phase 3+)
│   ├── public/                           # Web root entrypoint (index.php, .htaccess)
│   ├── routes/                           # API route definitions
│   ├── services/                         # Core domain & business services
│   ├── storage/                          # Secure logs & protected uploads
│   ├── validators/                       # Input payload validation DTOs
│   ├── src/Core/                         # Router & Autoloader engine
│   └── .env.example                      # Backend environment template
│
├── documentation/                        # System architecture & setup documentation
│   ├── architecture/
│   ├── setup/
│   └── api/
│
├── .gitignore                            # Root gitignore (secrets, node_modules, storage)
└── README.md                             # Project documentation
```

---

## 🚀 Quick Start Guide

### Prerequisites
- Node.js LTS (v20+ or v24+)
- PHP 8.2+ or 8.3+ with PDO MySQL extension
- MySQL 8.0+ / MariaDB
- Git

### 1. Backend Server Setup
From the project root directory, launch the PHP development server:
```powershell
& "C:\xampp\php\php.exe" -S localhost:8000 -t server/public
```
The REST API will be available at `http://localhost:8000/api/health`.

### 2. Frontend Client Setup
From the `client/` directory:
```powershell
npm install
npm run dev
```
The React development application will launch at `http://localhost:5173`.

---

## 🧪 Integration Verification
When both servers are running:
1. Open `http://localhost:5173` in your browser.
2. The **System Architecture & Connectivity Status** card automatically queries `http://localhost:8000/api/health` and verifies the end-to-end communication:
   $$\text{React Client} \longrightarrow \text{Core PHP API} \longrightarrow \text{MySQL / PDO}$$

---

## 📋 Current Implementation Status
- [x] **Phase 1**: Analysis & System Architecture (Approved)
- [x] **Phase 2**: Project Setup & Development Environment (Approved)
- [x] **Phase 3**: MySQL Database Architecture & Table Implementation (Approved - 10/10 Tests Passed)
- [x] **Phase 4**: Core PHP Backend Foundation & API Architecture (Approved - 15/15 Tests Passed)
- [x] **Phase 5**: Authentication System, JWT & SPA Auth State (Completed - 20/20 Tests Passed)
- [ ] **Phase 6**: Role-Based Access Control (RBAC) & Authorization (Next)
