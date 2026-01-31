# Changelog

All notable changes to this project will be documented in this file.

This project follows semantic versioning.

---

## v0.1.0 — Initial Public Release

### Added
- Core entity, property, and statement engine
- Service-layer architecture with strict validation
- Property rules and schema enforcement
- Statement lifecycle management
- Qualifier and reference support
- Admin interfaces for:
  - Entity creation and management
  - Property schema management
  - Statement authoring and editing
- Public read-only entity rendering views
- Structured API endpoints for entity, statement, and schema access
- Modular integration via central admin router
- Revision and audit-ready service design

### Design Decisions
- Admin-only statement authoring
- Public pages are read-only
- Centralized authentication handled by host system
- Session-based authorization model
- Validation enforced at service layer

### Notes
- APIs and internal contracts may change before v1.0
- This release represents a real production module, released as-is