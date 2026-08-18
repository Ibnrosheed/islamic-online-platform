# API Specification (Phase 2 Baseline)

## Standard Response Format

### Success (200 OK)
```json
{
  "success": true,
  "statusCode": 200,
  "message": "Core PHP API Server is active and operational",
  "data": {
    "status": "healthy",
    "app": {
      "name": "Islamic Online Learning Platform",
      "environment": "development",
      "phpVersion": "8.2.12",
      "serverTime": "2026-08-18 07:15:00 UTC"
    },
    "database": {
      "type": "MySQL / PDO",
      "connected": true,
      "serverVersion": "10.4.32-MariaDB",
      "message": "MySQL server reachable via PDO"
    },
    "phase": "Phase 2 — Project Setup & Environment Verification"
  },
  "timestamp": "2026-08-18T07:15:00Z"
}
```

### Error (4xx / 5xx)
```json
{
  "success": false,
  "statusCode": 404,
  "message": "Route GET /api/unknown not found",
  "timestamp": "2026-08-18T07:15:00Z"
}
```

## Available Phase 2 Endpoints
- `GET /api` - Root API descriptor
- `GET /api/health` - System health, PHP environment, and MySQL PDO connectivity check
