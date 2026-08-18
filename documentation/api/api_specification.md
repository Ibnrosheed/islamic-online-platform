# Islamic Online Learning Platform — REST API Specification

## 1. Overview & Architecture

* **Architecture**: RESTful Core PHP (MVC-inspired, Service-Repository Pattern)
* **Base URL**: `http://localhost:8000/api/v1`
* **Root Info Endpoint**: `http://localhost:8000/api`
* **Default Content-Type**: `application/json; charset=utf-8`
* **Authentication Strategy**: Dual-Token Strategy (Short-lived RFC 7519 HS256 JWT Access Token + Rotating Hashed Refresh Token)

---

## 2. Authentication Architecture

### 2.1 Token Strategy
* **Access Token**:
  * Format: RFC 7519 JSON Web Token (`typ: JWT`, `alg: HS256`)
  * Lifetime: 15 minutes (900 seconds)
  * Claims: `sub` (User ID), `email`, `role_id`, `role`, `iss`, `iat`, `exp`, `jti`
  * Header: `Authorization: Bearer <accessToken>`
* **Refresh Token**:
  * Format: 256-bit cryptographically secure random string (`bin2hex(random_bytes(32))`)
  * Lifetime: 7 days (604,800 seconds)
  * Storage: SHA-256 hash stored in `refresh_tokens` table; raw token returned to client and never stored plain in database.
  * Rotation: Revoked immediately upon use in `/auth/refresh` and replaced with a newly minted pair.
  * Revocation: Revoked on explicit logout, password change, and account suspension.
* **Password Hashing**:
  * Algorithm: Bcrypt via PHP's native `password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])`
  * Rehash Check: Automatic cost/algorithm upgrade on successful login via `password_needs_rehash()`.

---

## 3. Standard JSON Response Formats

All API responses strictly adhere to a consistent JSON envelope.

### A. Success Response (`200 OK`, `201 Created`)
```json
{
  "success": true,
  "statusCode": 200,
  "message": "Request was successful",
  "timestamp": "2026-08-18T08:00:00Z",
  "data": { ... }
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
    "password": ["The password must be at least 8 characters."]
  }
}
```

### C. Client & Auth Error Response (`400`, `401`, `403`, `404`, `405`, `409`, `429`)
```json
{
  "success": false,
  "statusCode": 401,
  "message": "Invalid email or password.",
  "timestamp": "2026-08-18T08:00:00Z"
}
```

---

## 4. Implemented Authentication Endpoints

### 4.1 Register Public Student
* **Method**: `POST`
* **Route**: `/api/v1/auth/register`
* **Access**: Public
* **Payload**:
```json
{
  "first_name": "Tariq",
  "last_name": "Ziyad",
  "email": "tariq@example.com",
  "phone": "+1234567890",
  "password": "SecurePassword123!",
  "password_confirmation": "SecurePassword123!"
}
```
* **Response (`201 Created`)**:
```json
{
  "success": true,
  "statusCode": 201,
  "message": "Registration successful. Welcome to the Islamic Online Learning Platform!",
  "data": {
    "user": {
      "id": 1,
      "role_id": 4,
      "first_name": "Tariq",
      "last_name": "Ziyad",
      "email": "tariq@example.com",
      "role_name": "STUDENT"
    },
    "tokens": {
      "accessToken": "eyJhbGciOi...",
      "refreshToken": "7f8b9a...",
      "tokenType": "Bearer",
      "expiresIn": 900
    }
  }
}
```

### 4.2 Login
* **Method**: `POST`
* **Route**: `/api/v1/auth/login`
* **Access**: Public
* **Payload**:
```json
{
  "email": "tariq@example.com",
  "password": "SecurePassword123!"
}
```
* **Security**: Generic `Invalid email or password.` returned for both unknown emails and wrong passwords to eliminate user enumeration.

### 4.3 Refresh Access Token
* **Method**: `POST`
* **Route**: `/api/v1/auth/refresh`
* **Access**: Public (requires valid active refresh token)
* **Payload**:
```json
{
  "refreshToken": "7f8b9a..."
}
```
* **Behavior**: Rotates refresh token (revokes submitted token and issues new refresh + access token).

### 4.4 Logout
* **Method**: `POST`
* **Route**: `/api/v1/auth/logout`
* **Access**: Public / Authenticated
* **Payload**:
```json
{
  "refreshToken": "7f8b9a..."
}
```
* **Behavior**: Revokes submitted refresh token.

### 4.5 Get Current User Profile (`/auth/me`)
* **Method**: `GET`
* **Route**: `/api/v1/auth/me`
* **Access**: Protected (`AuthenticationMiddleware`)
* **Header**: `Authorization: Bearer <accessToken>`
* **Response (`200 OK`)**:
```json
{
  "success": true,
  "statusCode": 200,
  "message": "Current user profile retrieved.",
  "data": {
    "user": {
      "id": 1,
      "first_name": "Tariq",
      "last_name": "Ziyad",
      "email": "tariq@example.com",
      "role_name": "STUDENT",
      "role_label": "Student",
      "status": "ACTIVE"
    }
  }
}
```

### 4.6 Change Password
* **Method**: `POST`
* **Route**: `/api/v1/auth/change-password`
* **Access**: Protected (`AuthenticationMiddleware`)
* **Payload**:
```json
{
  "current_password": "SecurePassword123!",
  "new_password": "NewSecurePassword456!",
  "new_password_confirmation": "NewSecurePassword456!"
}
```
* **Behavior**: Verifies current password, updates hash with Bcrypt, revokes all active refresh tokens for the user.

### 4.7 Request Password Reset
* **Method**: `POST`
* **Route**: `/api/v1/auth/forgot-password`
* **Access**: Public
* **Payload**: `{"email": "tariq@example.com"}`
* **Security**: Response never reveals if email exists.

### 4.8 Complete Password Reset
* **Method**: `POST`
* **Route**: `/api/v1/auth/reset-password`
* **Access**: Public
* **Payload**:
```json
{
  "token": "64_character_hex_token",
  "password": "FinalPassword789!",
  "password_confirmation": "FinalPassword789!"
}
```

### 4.9 Verify Email
* **Method**: `POST`
* **Route**: `/api/v1/auth/verify-email`
* **Access**: Public
* **Payload**: `{"token": "64_character_hex_token"}`

### 4.10 Resend Verification Link
* **Method**: `POST`
* **Route**: `/api/v1/auth/resend-verification`
* **Access**: Public
* **Payload**: `{"email": "tariq@example.com"}`

---

## 5. System & Health Endpoints

| Method | Route | Description |
|---|---|---|
| `GET` | `/api` | API catalogue & version info |
| `GET` | `/api/v1/health` | Live service & database health check |
| `GET` | `/api/v1/test` | Development echo endpoint |
| `POST` | `/api/v1/test` | Development validation test endpoint |
