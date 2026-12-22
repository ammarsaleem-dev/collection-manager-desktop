# Project Context

## Purpose
Build an independent Windows desktop application for managing customer debt collection follow-ups, promises, reminders, escalation, and reporting.

## Confirmed decisions
- Target platform: Windows 11; release target: Windows x64.
- Development editor: VS Code.
- Framework: Laravel 13.
- UI: React, Inertia.js, and Tailwind CSS.
- Desktop runtime candidate: NativePHP Desktop v2, subject to compatibility validation.
- Local database: SQLite.
- Employee WhatsApp notifications only in phase one; customer messaging is deferred.
- Reminder cadence: daily until a follow-up result is recorded.
- Reminder recipients: assigned representative, supervisor, and manager according to role and escalation rules.
- Collection promise history must be retained.
- A promise is paid only after matching an approved receipt; partial payments must preserve the remaining balance.
- Database files must be stored outside the installation directory and survive upgrades/reinstalls.
- This repository is separate from `ai-commerce-manager`.

## Core workflow
1. Create a collection case for a customer and outstanding balance.
2. Record calls/visits and their outcomes.
3. Create dated payment promises and, where needed, installments.
4. Schedule reminders and evaluate escalation rules.
5. Match received payments to approved receipts.
6. Keep the full history and update collection reports.

## Important domain distinctions
- Follow-up outcome and promise status are separate concepts.
- "No answer" is a contact attempt outcome, not a failed promise.
- A promise is not fulfilled merely because an employee marks it as paid.
- Partial payment records the received amount and outstanding remainder.
- Old promises and follow-ups are never silently overwritten or deleted.
- Escalation does not automatically change a customer's debt or suspend sales.

## Candidate escalation thresholds
These are initial configurable proposals, not hard-coded policy:
- 15 days overdue or two missed promises: supervisor.
- More than 60 days overdue or three missed promises: manager.
- More than 90 days overdue: critical case.

## Candidate modules
- Authentication, roles, departments, and employee assignments.
- Customers and debt/invoice data import.
- Collection cases, follow-ups, promises, and installments.
- Reminders, escalation, and WhatsApp notification logs.
- Dashboards and collection reports.
- Audit trail and application settings.

## Data integration decision still required
Do not assume an existing accounting/invoice system. Before implementing invoice and receipt integration, confirm whether source data will be entered manually, imported from Excel, or synchronized with another accounting system.

## Engineering sequence
1. Establish repository standards and CI.
2. Verify Laravel 13 + NativePHP Desktop v2 dependency/runtime compatibility.
3. Scaffold Laravel and frontend dependencies.
4. Implement foundational authentication and access control.
5. Implement collection workflows and reporting.
6. Validate Windows packaging, upgrades, and SQLite persistence.

## Quality and security
- Use Iraq timezone (`Asia/Baghdad`) for business scheduling.
- Log important creates, updates, assignments, and collection outcomes.
- Make notification delivery idempotent; retain success/failure logs and retry transient failures safely.
- Do not commit secrets or real customer data.
- Add automated tests for business rules and permissions.
