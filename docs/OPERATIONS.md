# Operations and setup guide

## Current application scope

The application is a local-first Windows desktop collection manager built with Laravel 13, React, Inertia, Tailwind CSS, SQLite, and NativePHP Desktop v2.

Implemented application areas:
- Username/password sign-in and manager-created employee accounts.
- Employee roles: manager, supervisor, representative.
- Departments and employee supervisor assignments.
- Customer records and search.
- Collection cases with opening date, due date, assigned employee, original amount, paid amount, and remaining balance.
- Follow-up history and next follow-up appointments.
- Payment promises and their history.
- Receipt submission, manager/supervisor approval or rejection, and balance updates only after approval.
- Audit history for key customer, case, follow-up, promise, receipt, and employee records.
- Collection summary reports and employee collection totals.
- WhatsApp Cloud API integration for employee reminders and escalation messages, with delivery logs and duplicate prevention.

## First setup

1. Install the packaged Windows application.
2. Start the application and complete the initial database migration step if prompted by the release build.
3. Create the first manager from the application console using the command php artisan app:create-admin during provisioning. The command asks for a name, username, and password; it does not ship with a default password.
4. Sign in with that manager account.
5. Add departments, supervisors, and representatives from the Employees page.
6. Add customers and open collection cases.

## Persistent database and backup

On Windows, the default SQLite database is stored under the current user's AppData roaming directory in CollectionManager/database.sqlite, outside the installation directory. Reinstalling or updating the application should not remove it.

Back up the database by closing the application and copying that SQLite file to secure storage. Keep multiple dated backups. Do not place real customer data in GitHub.

## WhatsApp employee notifications

The integration uses Meta WhatsApp Cloud API. Configure these environment variables in the private runtime environment; never commit real credentials:
- WHATSAPP_CLOUD_API_TOKEN
- WHATSAPP_PHONE_NUMBER_ID
- WHATSAPP_API_VERSION (defaults to v23.0)
- WHATSAPP_TEMPLATE_NAME (recommended: an approved Meta template with one body text placeholder)
- WHATSAPP_TEMPLATE_LANGUAGE (defaults to ar)

Each employee who should receive alerts needs a WhatsApp-capable phone number saved with the country code in their employee profile. Automated business-initiated messages should use an approved WhatsApp template; configure its exact template name and language. Plain text mode is included for eligible active customer-service windows and may be rejected outside them.

The scheduler must be running for automatic reminders. Promise reminders run daily at 09:00 Asia/Baghdad; escalation checks run at 09:05 Asia/Baghdad. The commands can be run manually:
- php artisan collection:send-reminders
- php artisan collection:check-escalations

The first phase sends messages to employees only. It does not send WhatsApp messages to customers.

## Collection and receipt rules

- A follow-up outcome is separate from a promise status.
- "No answer" does not count as a failed promise; it pauses the old promise reminder until a later contact resumes it or a new promise is entered.
- A receipt remains pending until a supervisor or manager approves it.
- Only an approved receipt changes the collection case paid balance.
- Approved receipt amounts are applied to pending/partial promises in date order.
- Partial payment leaves the unpaid balance visible.
- Historical follow-ups and promises are retained.

## Build and compatibility

The Linux CI workflow validates Composer dependencies, builds frontend assets, and runs PHPUnit. The Windows packaging workflow is manually triggered from GitHub Actions and attempts a Windows x64 NativePHP build.

NativePHP's package metadata currently resolves with Laravel 13, but official NativePHP v2 support policy has not guaranteed Laravel 13. Runtime startup, Windows installer creation, and upgrade/data-persistence behavior must be verified on the actual Windows packaging workflow before declaring the desktop release production-ready.

## Security and deployment checklist

- Use a unique, strong manager password.
- Keep WhatsApp tokens outside the repository and restrict access to them.
- Add a backup schedule for the SQLite file.
- Verify the Windows installer on a clean Windows 11 machine.
- Verify that updates preserve the AppData SQLite file.
- Test employee role permissions and receipt approval before using real financial data.
- Confirm WhatsApp message delivery with the organization's approved Meta Cloud API account.
