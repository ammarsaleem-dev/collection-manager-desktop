# Collection Manager Desktop

Independent Windows desktop application for customer debt follow-up and collections.

## Technology

- Laravel 13
- React + Inertia.js + Tailwind CSS
- NativePHP Desktop v2 (compatibility validation required)
- SQLite (local-first)
- Windows 11 development target; Windows x64 packaging target

## Compatibility note

NativePHP Desktop v2 documentation describes PHP 8.3+ and Laravel 11+, while its support policy currently lists Laravel 11 and 12. The NativePHP 2.6.0 package metadata accepts Illuminate 13 dependencies, but that alone does not guarantee runtime or packaging compatibility. Laravel 13 integration and Windows packaging must be verified in CI before being treated as supported.

## Product boundaries

- This is an independent project and is not part of `ai-commerce-manager`.
- Phase one sends WhatsApp notifications to employees only; customer WhatsApp messages are deferred.
- Historical collection promises and follow-up records must be retained.
- A promise is not considered paid until matched with an approved receipt.
- SQLite data must live outside the application installation directory so updates and reinstalls do not erase business data.
- Never commit credentials or real customer personal data.

## Delivery plan

1. Validate Laravel 13, NativePHP Desktop v2, PHP, and Node compatibility.
2. Scaffold the application and establish automated CI checks.
3. Implement authentication, roles, departments, and employee access.
4. Implement customers, debt import, collection cases, follow-ups, and promises.
5. Add reminders, escalation, employee WhatsApp notification logs, and reports.
6. Verify Windows x64 packaging, installation, upgrades, and data persistence.
