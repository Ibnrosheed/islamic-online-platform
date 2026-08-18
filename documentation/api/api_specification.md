# Islamic Online Learning Platform — REST API Specification

## 1. Overview & Architecture

* **Architecture**: RESTful Core PHP (MVC-inspired, Service-Repository Pattern)
* **Base URL**: `http://localhost:8000/api/v1`
* **Root Info Endpoint**: `http://localhost:8000/api`
* **Default Content-Type**: `application/json; charset=utf-8`
* **Authentication**: Bearer JWT (To be activated in Phase 5)

---

## 2. Standard JSON Response Formats

All API responses strictly adhere to a consistent JSON envelope.

### A. Success Response (`200 OK`, `201 Created`)
```json
{
  "success": true,
  "statusCode": 200,
  "message": "Request was successful",
  "timestamp": "2026-08-18T08:00:00Z",
  "data": { ... },
  "meta": {
    "currentPage": 1,
    "perPage": 20,
    "total": 100,
    "totalPages": 5
  }
}
```

### B. Validation Error Response (`422 Unprocessable Entity`)
```json
{
  "success": false,
  "statusCode": 422,
  "message": "Validation failed",
  "timestamp": "2026-08-18T08:00:00Z",
  "errors": {
    "email": ["The email must be a valid email address."],
    "role": ["The role field is required."]
  }
}
```

### C. Client Error Response (`400`, `401`, `403`, `404`, `405`, `409`, `429`)
```json
{
  "success": false,
  "statusCode": 404,
  "message": "Route GET /api/v1/unknown not found",
  "timestamp": "2026-08-18T08:00:00Z"
}
```

### D. Server Error Response (`500 Internal Server Error`)
* **Production**: Generic message, no stack trace or SQL leakage.
* **Development**: Includes exception class, file, line, and stack trace when `APP_DEBUG=true` or `APP_ENV=development`.

---

## 3. Standard HTTP Status Codes

| Code | Status | Usage |
|---|---|---|
| `200` | OK | Successful GET, PUT, PATCH request |
| `201` | Created | Successful POST creation request |
| `204` | No Content | Successful DELETE or preflight OPTIONS |
| `400` | Bad Request | Malformed JSON syntax or invalid request format |
| `401` | Unauthorized | Missing or expired authentication token |
| `403` | Forbidden | Insufficient role/permissions for resource |
| `404` | Not Found | Route or entity does not exist |
| `405` | Method Not Allowed | Route exists but requested HTTP verb is unsupported (returns `Allow:` header) |
| `409` | Conflict | Duplicate unique constraint violation (e.g. duplicate email/slug) |
| `422` | Unprocessable Entity | Form or payload validation failure |
| `429` | Too Many Requests | Rate limit exceeded (returns `Retry-After:` header) |
| `500` | Internal Server Error | Uncaught server/database exception |
| `503` | Service Unavailable | Maintenance mode or database connection down |

---

## 4. Implemented Phase 4 Endpoints

### 4.1 Root API Info
* **Method**: `GET`
* **Route**: `/api`
* **Description**: Returns basic platform API info, active version, and endpoint catalogue.

### 4.2 System Health Check
* **Method**: `GET`
* **Route**: `/api/v1/health` (also aliased at `/api/health`)
* **Description**: Verifies API availability, server timestamp, PHP version, and live MySQL PDO connectivity.
* **Example Response**:
```json
{
  "success": true,
  "statusCode": 200,
  "message": "Core PHP API Server is active and operational",
  "timestamp": "2026-08-18T08:00:00Z",
  "data": {
    "status": "healthy",
    "api": {
      "name": "Islamic Online Learning Platform API",
      "version": "v1",
      "environment": "development",
      "serverTime": "2026-08-18T08:00:00Z",
      "phpVersion": "8.2.12"
    },
    "database": {
      "type": "MySQL / PDO (InnoDB)",
      "connected": true,
      "serverVersion": "10.4.32-MariaDB",
      "message": "MySQL reachable via TCP/IP"
    },
    "phase": "Phase 4 — Core PHP Backend Foundation & API Architecture"
  }
}
```

### 4.3 Development Test (GET)
* **Method**: `GET`
* **Route**: `/api/v1/test`
* **Guard**: Disabled in production (`APP_ENV !== 'development'`)
* **Description**: Echoes client IP, query parameters, and timestamp.

### 4.4 Development Test (POST Validation)
* **Method**: `POST`
* **Route**: `/api/v1/test`
* **Guard**: Disabled in production (`APP_ENV !== 'development'`)
* **Headers**: `Content-Type: application/json`
* **Body**:
```json
{
  "name": "Ahmad Bilal",
  "email": "ahmad@example.com",
  "role": "TEACHER"
}
```
* **Response (`201 Created`)**:
```json
{
  "success": true,
  "statusCode": 201,
  "message": "Payload validated successfully",
  "timestamp": "2026-08-18T08:00:00Z",
  "data": {
    "received": {
      "name": "Ahmad Bilal",
      "email": "ahmad@example.com",
      "role": "TEACHER"
    },
    "clientIp": "127.0.0.1"
  }
}
```

---

## 5. Security & Middleware Pipeline

1. **CORS Middleware (`CorsMiddleware`)**:
   * Validates `Origin` against `ALLOWED_ORIGINS` in `.env`.
   * Handles preflight `OPTIONS` requests immediately with HTTP 204.
2. **Security Headers Middleware (`SecurityHeadersMiddleware`)**:
   * `X-Content-Type-Options: nosniff`
   * `X-Frame-Options: SAMEORIGIN`
   * `X-XSS-Protection: 1; mode=block`
   * `Referrer-Policy: strict-origin-when-cross-origin`
   * `Permissions-Policy: camera=(), microphone=(), geolocation=()`
3. **Logging Middleware (`LoggingMiddleware`)**:
   * Automatically records incoming HTTP method, path, IP, and user-agent in `storage/logs/app.log`.
4. **Rate Limiting Foundation (`RateLimitMiddleware`)**:
   * Sends `X-RateLimit-Limit` and `X-RateLimit-Remaining` headers.
