# Collection Manager Desktop

Independent local-first Windows desktop application for customer debt follow-up and collections.

## Technology

- Laravel 13
- React 19 + Inertia.js 3 + Tailwind CSS 4
- NativePHP Desktop v2 (runtime compatibility validation required)
- SQLite local-first database
- Windows 11 development target; Windows x64 packaging workflow

## Implemented modules

- Login and manager-created employee accounts.
- Manager, supervisor, and representative roles.
- Departments and supervisor assignment.
- Customer creation, search, edit, and delete (deletion is blocked when collection cases exist).
- Collection cases, assigned representatives, debt balances, and case history.
- Follow-up records and next appointment dates.
- Payment promises and partial/fulfilled status tracking.
- Receipt entry, approval/rejection by manager or supervisor, and balance updates only after approval.
- Audit logs for core business record changes.
- Collection dashboard and reports by representative.
- Employee WhatsApp Cloud API reminders, escalation notifications, and delivery logs.
- Daily scheduler configured for Asia/Baghdad.

## Important business rules

- A contact outcome and a payment-promise status are separate.
- "No answer" is not a failed promise.
- A payment is not reflected in the debt balance until its receipt is approved.
- Partial payments preserve the outstanding balance.
- Historical follow-ups and promises are retained.
- Customer WhatsApp messaging is not included in phase one.
- SQLite data is stored outside the Windows application installation directory.

## NativePHP compatibility

NativePHP Desktop v2 documentation describes PHP 8.3+ and Laravel 11+, while its support policy lists Laravel 11 and 12. NativePHP 2.6.0 package metadata resolves with Illuminate 13 dependencies, but dependency resolution alone does not prove runtime compatibility. The Windows packaging workflow is provided for an actual build test. Do not consider the app production-ready until NativePHP startup, Windows packaging, and upgrade/data-persistence tests pass on Windows 11.

## CI and build workflows

- Project checks: Composer dependency installation, frontend build, PHPUnit, and whitespace checks.
- Windows desktop package: manually triggered workflow in GitHub Actions; attempts to create a Windows x64 NativePHP package and upload its build output.

## Setup and operations

See [docs/OPERATIONS.md](docs/OPERATIONS.md) for initial administrator creation, WhatsApp Cloud API configuration, scheduled jobs, and SQLite backup guidance.

## Not yet finalized

- Live NativePHP runtime validation and an actual Windows installer artifact.
- Excel debt/customer import and export.
- Organization-specific WhatsApp Cloud API credentials and delivery validation.
- Production acceptance testing for permissions, workflows, and backup/restore on a clean Windows 11 device.

Never commit real customer data, WhatsApp tokens, or passwords.
