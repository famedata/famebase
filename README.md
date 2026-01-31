---

# FameBase

FameBase is a modular knowledge-graph engine for PHP applications, designed to manage entities, properties, and structured statements with strong validation, auditability, and admin-driven control.

It is the core data layer used by the FameData platform, but is intentionally designed as a plug-in style module that can be integrated into FameData-compatible systems.

---

## What FameBase Is

- A **knowledge graph module** (not just a library)
- Provides **entity, property, and statement management**
- Includes:
  - Core services & validators
  - Admin interfaces for data authoring
  - Public entity rendering views
  - API endpoints for structured access
- Designed for **controlled, high-quality data creation**

---

## What FameBase Is NOT

- ❌ Not a CMS
- ❌ Not a full framework
- ❌ Not a public wiki editor like Wikidata
- ❌ Not responsible for authentication or routing

FameBase intentionally focuses on **data correctness and governance**, not open anonymous editing.

---

## Architecture Overview

FameBase follows a **module-based architecture** inspired by mature plugin systems (e.g. WordPress-style hooks), while remaining framework-agnostic.

### Key Principles

- Centralized routing and security
- Modules expose metadata, not layouts
- Admin and public concerns are strictly separated
- Validation and permissions are enforced server-side

---

## Folder Structure

famebase/ ├── admin/          # Admin UI views (entity, property, statement management) ├── api/            # API endpoints │   ├── entity/     # Statement, qualifier, reference CRUD │   └── meta/       # Property rules, schema, suggestions ├── assets/         # Static assets ├── config/         # Module configuration ├── controllers/    # Request controllers ├── includes/       # Shared UI includes ├── services/       # Core data & business logic ├── validators/     # Data validation layer ├── views/          # Public entity rendering views ├── init.php        # Module bootstrap └── router.php      # Module-level routing

---

## Admin Integration Model (Important)

FameBase **does not handle admin routing or authentication**.

Instead, it integrates into a **central admin router** provided by the host application.

### Expected Admin Flow

Host Admin Router ├── Authentication & Authorization ├── Layout (header, sidebar, footer) ├── Menu Resolution └── Loads FameBase admin views

### How FameBase Integrates

- FameBase registers admin menus via a filter:
  - `fd_admin_menu`
- Menu items provide **absolute file paths** to admin views
- FameBase admin files output **content only**
- Layout and security are handled by the host system

This design ensures:
- Consistent admin UX
- Centralized security
- Portable, framework-style modules

---

## Statement Management Philosophy

### Admin-Only Authoring (By Design)

All statement creation and editing is performed via **admin interfaces**, not directly on public entity pages.

This is an intentional design choice to ensure:

- Data quality
- Legal safety (especially for people/entities)
- Role-based accountability
- Clean, SEO-friendly public pages

Public pages are **read-only** by default.

> FameBase prioritizes correctness and governance over anonymous mass editing.

A “suggest edit” or moderated contribution flow may be added in the future.

---

## Authentication Model

FameBase itself does **not** implement authentication.

The host application is responsible for identity and access control.

### Reference Model (Used by FameData)

- External identity providers may use JWT or OAuth (Google, LinkedIn, ORCID)
- All identities are resolved into a **server-side session**
- Authorization is based on session roles

Modules rely only on session state, for example:

```php
$_SESSION['user_id']
$_SESSION['user_role']

Modules must never verify tokens or manage login flows.


---

Validation & Data Integrity

FameBase enforces strong validation at multiple levels:

Property-level rules

Datatype validation

Qualifier constraints

Statement sanity checks


Validation is enforced in the service layer, not the UI.


---

API Layer

FameBase exposes structured APIs for:

Entity retrieval

Statement CRUD

Qualifier and reference management

Property schema and rules

Search and suggestions


Admin and API endpoints can safely coexist due to response-type detection.


---

Requirements

PHP 8.0+

PDO (MySQL recommended)

Session support

A host application providing:

Central admin router

Authentication & authorization

Hook system (optional but recommended)




---

Security Notes

Admin views assume authentication is already enforced

FameBase does not render headers or footers

Host applications must handle CSRF protection

All write operations should be role-restricted



---

Versioning

FameBase follows semantic versioning:

v0.x → Public but evolving APIs

v1.0 → Stable contract


Breaking changes may occur before v1.0.


---

License

Apache License 2.0

FameBase™ and FameData™ are trademarks of their respective owners.


---

Status

This repository represents a real production module released as-is.

It favors clarity, explicit contracts, and practical architecture over theoretical purity.

---