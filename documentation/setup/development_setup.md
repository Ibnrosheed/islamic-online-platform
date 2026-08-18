# Development Environment Setup Guide

## Prerequisites
- **Node.js**: v20+ / v24 LTS
- **PHP**: 8.2+ / 8.3+ with `pdo_mysql`, `fileinfo`, `json`, `mbstring` extensions
- **MySQL**: 8.0+ / MariaDB 10.4+
- **Git**

## Starting the Development Environment

### 1. Backend Server (Core PHP)
From the project root:
```bash
# Using PHP CLI built-in web server
php -S localhost:8000 -t server/public
```
Or when using XAMPP:
```powershell
& "C:\xampp\php\php.exe" -S localhost:8000 -t server/public
```

### 2. Frontend Client (React + Vite)
From `client/`:
```bash
npm install
npm run dev
```
Client runs at `http://localhost:5173`.

### 3. Health & Status Check
- Public API Health endpoint: `http://localhost:8000/api/health`
- Frontend Portal: `http://localhost:5173`
