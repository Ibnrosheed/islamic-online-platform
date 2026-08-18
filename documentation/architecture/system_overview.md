# System Architecture Overview (Phase 2 Baseline)

## High-Level Architecture
- **Client**: React 18+ (Vite) + Tailwind CSS + React Router
- **Backend API**: Core PHP 8.3+ (OOP, MVC Pattern, RESTful JSON)
- **Database**: MySQL 8.0+ / MariaDB via PDO with UTF8MB4
- **Security**: Strict CORS, Prepared Statements, Sanitized I/O, Environment-based Configuration

## Decoupled Communication
```text
React Client (Port 5173) ──[JSON / HTTPS]──► Core PHP Engine (Port 8000) ──[PDO]──► MySQL (Port 3306)
```
