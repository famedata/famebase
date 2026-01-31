# Contributing to FameBase

Thank you for your interest in contributing to FameBase.  
This document defines **how to contribute**, **what is acceptable**, and **the architectural boundaries** contributors must respect.

FameBase is a production-grade module. Clarity, discipline, and contracts matter more than shortcuts.

---

## Guiding Principles

- **Correctness over convenience**
- **Explicit contracts over assumptions**
- **Admin-driven authoring over public editing**
- **Service-layer validation over UI logic**

If a change violates these principles, it will not be accepted.

---

## What You Can Contribute

We welcome contributions in the following areas:

### ✅ Core Improvements
- Bug fixes in services or validators
- Performance optimizations
- Clearer separation of concerns
- Safer defaults

### ✅ Validation & Integrity
- New property constraints
- Better datatype validation
- Qualifier and reference rule improvements

### ✅ Admin UI Enhancements
- Better usability of admin views
- Non-breaking UI improvements
- Accessibility fixes

### ✅ Documentation
- Architecture explanations
- API usage examples
- Clarifying module boundaries

---

## What We Do NOT Accept

Please do **not** submit pull requests that:

- ❌ Add authentication logic to FameBase
- ❌ Introduce public, unmoderated statement editing
- ❌ Bypass service-layer validation from UI code
- ❌ Assume a specific admin router implementation
- ❌ Hardcode paths outside the FameBase module
- ❌ Convert FameBase into a full framework or CMS

These are **intentional design boundaries**, not missing features.

---

## Architectural Contracts (Must Follow)

### 1. Authentication & Authorization

- FameBase **never** handles login, JWT verification, or identity providers
- Authentication is the responsibility of the host application
- FameBase relies only on session state (e.g. `$_SESSION['user_id']`, `$_SESSION['user_role']`)

Any PR that introduces auth logic will be rejected.

---

### 2. Admin Integration

- Admin views are loaded via a **central admin router**
- FameBase admin files:
  - Must output content only
  - Must not render headers or footers
  - Must not assume routing paths
- Menu registration must happen via filters (e.g. `fd_admin_menu`)

---

### 3. Data Flow Rules

- UI → Controller → Service → Validator → Database
- Validation **must never** live only in UI code
- APIs and admin views must share the same service layer

If data can bypass validation, it is a bug.

---

### 4. Public vs Admin Responsibility

- Public entity pages are **read-only**
- Statement creation and editing happens via admin interfaces
- Public contribution flows (if any) must be moderated

Do not implement Wikidata-style inline public editing.

---

## Coding Standards

- PHP 8+
- Explicit error handling
- No silent failures in services
- Clear method names over clever abstractions
- Prefer readability over micro-optimizations

---

## Database Changes

If your change requires schema updates:

- Add SQL to:
  - `sql/install.sql` (for fresh installs)
  - `sql/updates.sql` (for existing systems)
- Schema changes must be backward-aware
- Destructive migrations require strong justification

---

## Pull Request Process

1. Fork the repository
2. Create a feature or fix branch
3. Keep commits focused and minimal
4. Clearly explain:
   - What problem is being solved
   - Why this change fits FameBase philosophy
5. Submit a pull request

Large refactors should be discussed before submission.

---

## Issue Reporting

When opening an issue, please include:

- Clear description of the problem
- Expected vs actual behavior
- Relevant logs or error messages
- Whether the issue is admin, API, or service-layer related

Vague issues may be closed without action.

---

## Final Note

FameBase is not trying to be everything.

It is a **disciplined, governed knowledge-graph module**.  
Contributions that respect this vision are welcome.  
Those that fight it will not be merged.

Thank you for helping improve FameBase.