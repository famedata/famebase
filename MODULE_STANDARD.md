
---

# FameBase Module Standard (v1.0)

This document defines the **official module standard** followed by FameBase and expected from all FameData-compatible modules.

The goal is **consistency, safety, and long-term maintainability**, not maximum flexibility.

---

## 1. Definition of a Module

A FameData module is a **self-contained feature unit** that:

- Provides domain-specific functionality
- Exposes metadata to the host system
- Does not control routing, authentication, or layout
- Operates within a clearly defined contract

FameBase is the **reference implementation** of this standard.

---

## 2. Core Principles

All modules must follow these principles:

- **Host-driven control**  
  The host application controls routing, security, and layout.

- **Explicit contracts**  
  Integration happens via hooks, filters, and documented interfaces.

- **Separation of concerns**  
  UI, services, validation, and persistence must not be mixed.

- **Fail-safe behavior**  
  Modules must degrade gracefully if optional features are unavailable.

---

## 3. Required Module Structure

A standard module should follow this structure:

module-name/ ├── init.php ├── admin/ ├── api/ ├── services/ ├── validators/ ├── views/ └── assets/

Not all folders are mandatory, but `init.php` is required.

---

## 4. init.php Responsibilities

`init.php` is the **entry point** for the module.

It may:

- Register services and validators
- Register admin menus via filters
- Hook into lifecycle events (e.g. `admin_init`)
- Load configuration or schema logic

It must **not**:

- Start sessions
- Perform authentication
- Render UI layouts
- Assume routing paths

---

## 5. Admin Integration Contract

### 5.1 Central Admin Router

All admin interfaces must be loaded through a **central admin router** provided by the host system.

Modules must not expose standalone admin entry points.

---

### 5.2 Menu Registration

Modules may register admin menus using a filter-based approach.

Example (conceptual):

```php
add_filter('fd_admin_menu', function ($menus) {
    $menus['example'] = [
        'title' => 'Example Module',
        'icon'  => 'fa-cube',
        'auth'  => 'admin',
        'submenu' => [
            [
                'title' => 'Overview',
                'slug'  => 'overview',
                'absolute_path' => __DIR__ . '/admin/overview.php',
                'default' => true
            ]
        ]
    ];
    return $menus;
});

Menu entries must provide absolute file paths.


---

6. Admin View Rules

Admin view files:

Output content only

Assume authentication is already enforced

Must not include headers, footers, or sidebars

May output JSON for AJAX operations


Layout and navigation are handled by the host application.


---

7. Public Views

Public-facing views:

Are read-only by default

Must not perform write operations

May be overridden or ignored by the host system


Modules must not assume public views will always be used.


---

8. API Layer Rules

Modules may expose API endpoints for structured access.

API endpoints:

Must use service-layer logic

Must enforce validation

Must not trust client-side input

Must not implement authentication logic


The host system decides how APIs are exposed or protected.


---

9. Service Layer (Mandatory for Writes)

All data mutation must pass through the service layer.

Service layer responsibilities:

Business rules

Permission checks

Validation orchestration

Revision or audit handling


UI and API code must never write directly to the database.


---

10. Validation Layer

Validation must be:

Explicit

Reusable

Independent of UI


Validators must enforce:

Datatypes

Constraints

Structural correctness


If validation can be bypassed, the module is considered broken.


---

11. Authentication & Authorization

Modules must not:

Implement login systems

Verify JWTs or OAuth tokens

Manage sessions


Modules may:

Read session state provided by the host system

Make authorization decisions based on roles


Example:

$_SESSION['user_id'];
$_SESSION['user_role'];


---

12. Database & Schema Management

If a module manages its own schema:

Provide install.sql for fresh installs

Provide updates.sql for migrations

Avoid destructive changes without justification


Schema execution must be controlled by the host system.


---

13. Error Handling

Modules should:

Fail loudly in services

Fail gracefully in UI

Log errors where appropriate

Avoid silent failures



---

14. Versioning & Compatibility

Modules should follow semantic versioning:

v0.x — experimental

v1.x — stable contract

v2.x — breaking changes


Breaking changes must be documented.


---

15. FameBase as Reference

FameBase follows this standard completely.

Other modules are expected to:

Treat FameBase as the architectural reference

Reuse patterns instead of inventing new ones

Maintain compatibility where possible



---

16. Final Note

This standard exists to reduce chaos, not creativity.

Clear boundaries enable:

Safer systems

Better collaboration

Long-term evolution


Modules that respect this standard will remain compatible.

---