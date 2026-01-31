
---

# FameBase Architecture

This document explains the architectural design of FameBase, its internal layers, and how it integrates with a host application.

FameBase is designed as a **governed knowledge-graph module**, not a standalone application.

---

## 1. Architectural Goals

FameBase is built to achieve:

- High data correctness
- Clear separation of concerns
- Strong governance and auditability
- Safe extensibility through modules
- Compatibility with real-world production systems

The architecture favors **explicit contracts over implicit magic**.

---

## 2. High-Level System View

┌──────────────────────────┐ │      Host Application    │ │  (Routing, Auth, Layout) │ └─────────────┬────────────┘ │ ▼ ┌──────────────────────────┐ │        FameBase          │ │  Knowledge Graph Module  │ └─────────────┬────────────┘ │ ▼ ┌──────────────────────────┐ │        Database          │ │ (Entities, Statements)   │ └──────────────────────────┘

The host application always remains the **authority**.

---

## 3. Layered Design

FameBase follows a strict layered architecture.

### 3.1 UI Layer

Includes:
- Admin views (`admin/`)
- Public rendering views (`views/`)

Responsibilities:
- Display data
- Collect user input
- Never write directly to the database

UI layers must remain thin.

---

### 3.2 Controller / API Layer

Includes:
- API endpoints (`api/`)
- Controllers (`controllers/`)

Responsibilities:
- Request handling
- Input normalization
- Delegating logic to services

Controllers must not contain business rules.

---

### 3.3 Service Layer (Core)

Includes:
- `EntityDataService`
- `StatementService`
- `PropertyRuleService`
- `QualifierService`
- `ReferenceService`
- `RevisionService`
- `PermissionService`

Responsibilities:
- Business logic
- Permission enforcement
- Validation orchestration
- Transaction management

All write operations must pass through this layer.

---

### 3.4 Validation Layer

Includes:
- Property validators
- Statement validators
- Qualifier validators

Responsibilities:
- Enforcing schema rules
- Preventing invalid or unsafe data
- Acting as the final gatekeeper before persistence

Validation is **non-optional**.

---

### 3.5 Persistence Layer

Includes:
- Database schema
- SQL installation and update scripts

Responsibilities:
- Durable storage
- Referential integrity
- Query efficiency

FameBase assumes a relational database with strict constraints.

---

## 4. Admin Architecture

### 4.1 Central Admin Router

FameBase does not own admin routing.

Instead:
- A single admin router exists in the host system
- Authentication and authorization are enforced there
- FameBase registers menus and provides view paths

This ensures:
- Consistent UX
- Centralized security
- Predictable behavior

---

### 4.2 Admin View Lifecycle

Admin Router ↓ Auth Check ↓ Menu Resolution ↓ Layout Rendering ↓ FameBase Admin View ↓ Service Layer

Admin views never bypass the service layer.

---

## 5. Public Rendering Architecture

Public entity pages:

- Are read-only
- Use FameBase services for data access
- Avoid any write operations
- Are optimized for stability and SEO

Public rendering is intentionally decoupled from authoring.

---

## 6. Statement Lifecycle

A statement follows this lifecycle:

Draft → Validated → Persisted → Revised → (Optional) Deprecated

Each step:
- Passes through validation
- Is traceable
- Can be audited

Multiple statements for the same property may coexist.

---

## 7. Property & Schema Model

Properties define:

- Datatype
- Cardinality
- Constraints
- Allowed qualifiers

Schema rules are enforced **at runtime**, not just in the database.

---

## 8. Authentication & Authorization Boundary

FameBase assumes:

- Identity is resolved by the host application
- Authorization is role-based
- Session state is authoritative

FameBase never:
- Verifies JWTs
- Handles OAuth
- Creates sessions

This boundary is strictly enforced.

---

## 9. Error Handling Philosophy

- Services fail loudly and explicitly
- UI layers fail gracefully
- Errors are logged, not hidden
- Silent data corruption is unacceptable

---

## 10. Extensibility Model

FameBase supports extensibility through:

- Hooks and filters
- Additional services
- New validators
- Schema extensions

Extensibility must never weaken validation or security.

---

## 11. Non-Goals (Intentional)

FameBase does not aim to be:

- A real-time collaborative editor
- A fully public wiki
- A client-side graph engine
- A stateless API-only service

These are conscious design decisions.

---

## 12. Architectural Stability

Architecture changes are rare and deliberate.

Breaking changes:
- Are documented
- Are versioned
- Occur only when necessary

Stability is considered a feature.

---

## 13. Summary

FameBase architecture is:

- Layered
- Governed
- Host-controlled
- Validation-first

This makes it suitable for:
- Production systems
- Knowledge platforms
- Identity-linked data environments


---
