
---

# Security Policy

This document outlines the security model, responsibilities, and reporting process for FameBase.

FameBase is a **module**, not a full application. Security is a **shared responsibility** between FameBase and the host system.

---

## Security Design Philosophy

FameBase prioritizes:

- Data integrity over convenience
- Centralized security over distributed checks
- Explicit contracts over implicit assumptions

As a result, FameBase intentionally avoids handling authentication or session management.

---

## Responsibility Boundaries

### FameBase IS Responsible For

- Enforcing validation rules at the service layer
- Preventing invalid or inconsistent statements
- Ensuring permission checks are respected where applicable
- Avoiding unsafe assumptions about request origin
- Supporting auditability (revisions, authorship where applicable)

---

### FameBase Is NOT Responsible For

- User authentication (login, OAuth, JWT verification)
- Session creation or lifecycle management
- CSRF protection
- Transport security (HTTPS)
- Rate limiting
- Global authorization policy

These responsibilities belong to the **host application**.

---

## Authentication & Authorization Model

- FameBase assumes the host system has already authenticated the user
- Authorization decisions are based on session state, such as:

```php
$_SESSION['user_id'];
$_SESSION['user_role'];

FameBase modules must never:

Verify JWTs

Exchange OAuth tokens

Implement login flows

Trust client-side identity claims




---

Admin Interface Security

Admin interfaces provided by FameBase:

Assume authentication is already enforced

Must be loaded via a central admin router

Do not render headers or footers

Do not implement their own access control UI


The host system must ensure:

Only authorized roles can access admin routes

CSRF protection is applied to write operations

Input is passed through FameBase services (not written directly)



---

API Security

FameBase API endpoints:

Rely on host-level authentication and authorization

Enforce validation via the service and validator layers

May return JSON responses that bypass UI rendering


Host applications should additionally implement:

Rate limiting

Request logging

Abuse detection

API authentication (if exposed publicly)



---

Database & Data Integrity

All write operations should pass through FameBase services

Direct database writes from UI code are discouraged

Schema changes must be explicit and versioned


SQL installation and update files are considered trusted inputs and should only be executed in controlled environments.


---

Known Non-Goals

The following are intentionally out of scope:

Anonymous public editing

Client-side trust models

Fully stateless admin authentication

Zero-trust public write access


These are design decisions, not missing features.


---

Reporting a Security Vulnerability

If you discover a security issue:

1. Do not open a public GitHub issue


2. Send a detailed report to the maintainers


3. Include:

Description of the vulnerability

Steps to reproduce

Potential impact

Affected components




Reports will be reviewed and addressed responsibly.


---

Supported Versions

Security fixes are applied to:

The latest development branch

The most recent tagged release


Older versions may not receive fixes.


---

Final Note

FameBase is designed to be secure by contract, not by duplication.

Security works best when:

Responsibilities are clear

Boundaries are respected

Validation is enforced centrally


Host applications are expected to honor this model.

---