
---

# FameBase API Contracts

This document defines the **official API contracts** exposed by FameBase.

These APIs are designed for **structured data access and controlled mutation** and are intended to be consumed by admin interfaces, public views, and external clients.

---

## 1. API Design Principles

All FameBase APIs follow these principles:

- JSON-first responses
- Service-layer enforcement
- Validation before persistence
- Host-controlled authentication
- Predictable, stable structures

APIs are **not** responsible for authentication or session management.

---

## 2. API Categories

FameBase APIs are grouped into three categories:

api/ ├── entity/   # Entity data & statement lifecycle ├── meta/     # Property schema & rules └── core      # Search and system helpers

---

## 3. Authentication & Authorization

- APIs assume the host system has already authenticated the user
- Authorization is evaluated using session state:
  
```php
$_SESSION['user_id'];
$_SESSION['user_role'];

APIs must never:

Verify JWTs

Exchange OAuth tokens

Trust client-side identity claims



Unauthorized access must fail explicitly.


---

4. Entity APIs

4.1 Get Entity

Endpoint

GET /api/entity/get_entity.php

Purpose

Fetch a single entity with its properties and statements

Used by public pages and admin views


Parameters

id (required): Entity ID


Response (Simplified)

{
  "id": 123,
  "label": "Example Entity",
  "statements": {
    "occupation": ["Researcher", "Author"]
  }
}


---

5. Statement APIs

5.1 Create / Update / Delete Statement

Endpoint

POST /api/entity/statement_crud.php

Purpose

Manage the full lifecycle of statements


Responsibilities

Validate property rules

Enforce permissions

Track revisions


Invalid data must never be persisted.


---

6. Qualifier APIs

6.1 Qualifier CRUD

Endpoint

POST /api/entity/qualifier_crud.php

Purpose

Attach contextual qualifiers to statements

Enforce qualifier compatibility rules



---

7. Reference APIs

7.1 Reference CRUD

Endpoint

POST /api/entity/reference_crud.php

Purpose

Attach sources or citations to statements

Support auditability and verification



---

8. Property & Schema APIs

8.1 Get Property Rules

Endpoint

GET /api/meta/get_property_rules.php

Purpose

Fetch validation rules for a property

Used by admin UI and clients



---

8.2 Get Property Schema

Endpoint

GET /api/meta/get_property_schema.php

Purpose

Retrieve the complete property schema

Used for editors and tooling



---

8.3 Suggested Properties

Endpoint

GET /api/meta/get_suggested_props.php

Purpose

Suggest relevant properties based on entity type or context



---

9. Search APIs

9.1 Search Entities

Endpoint

GET /api/search_items.php

Purpose

Search entities by label or identifier



---

9.2 Search Properties

Endpoint

GET /api/search_properties.php

Purpose

Search property definitions



---

10. Error Handling Contract

All APIs must:

Return JSON on error

Use clear error messages

Avoid leaking sensitive system details


Example:

{
  "success": false,
  "error": "Invalid property value"
}


---

11. Admin & API Coexistence

FameBase APIs may be invoked from:

Admin views (AJAX)

Public pages

External clients


The host admin router is responsible for detecting JSON responses and preventing UI rendering conflicts.


---

12. Stability & Versioning

API endpoints are considered unstable before v1.0

Breaking changes may occur during v0.x

Stable contracts will be frozen at v1.0



---

13. Non-Goals

The API layer does not aim to:

Be REST-perfect

Support anonymous writes

Replace the service layer

Expose internal implementation details



---

14. Summary

FameBase APIs are:

Structured

Validated

Governed

Host-controlled


They exist to serve the data model, not bypass it.

---
