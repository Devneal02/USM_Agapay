# Legal documents and browser storage

## App behavior

- `/terms`, `/privacy`, and `/cookies` are public and linked from login and every dashboard footer. They display the latest published document, its version, and publication date. Drafts and archived documents are not public.
- Administrators use Legal Documents to create a draft, preview it, then publish. Use **Create revision** on an existing document to start from its content. Publishing archives the previous published version of that type. Published content cannot be edited in place; history remains available to users with the relevant permissions. Publication and archival are audited.
- A missing document is shown explicitly; request failures offer retry. Cookie/storage information remains available even when no institutional cookie document has been published.
- Legal pages are informational. Reading one, signing in, or reading the cookie notice does not create an explicit consent record. Existing consent APIs and historical records remain, but do not gate access. Google OAuth authorization is separate.

## Cookie behavior

There are no advertising or third-party analytics scripts in the current app. The old banner's Accept/Reject buttons only wrote a local flag and never controlled cookies. That banner has been removed everywhere, including login. The obsolete flag is no longer read.

The operational disclosure on `/cookies` describes the sign-in cookie, access-token storage, chosen language/theme, tab-local ticket drafts, Google sign-in, and clearing local data. Local storage is not a session cookie: closing a tab does not log a user out, and preferences have no automatic 30-day expiry.

Essential sign-in/security storage must continue working without an optional-tracking choice. If tracking is added later, implement actual gating before loading the scripts; offer equally accessible accept/reject choices, granular purposes where applicable, and persistent access to withdrawal/settings. Rejection must not disable essential sign-in. Inventory any extra scripts injected by the hosting platform too.

Reference design guidance: [GOV.UK cookies page](https://design-system.service.gov.uk/patterns/cookies-page/) and [ICO consent management](https://ico.org.uk/for-organisations/direct-marketing-and-privacy-and-electronic-communications/guidance-on-the-use-of-storage-and-access-technologies/how-do-we-manage-consent-in-practice/). These are design references, not a determination of Philippine legal compliance.

## Deployment and policy ownership

`LegalSeeder` supplies corrected defaults only for document types that have never existed. It does not overwrite institutional edits, reset publication dates, or resurrect archived policies. Do not run the full development seeder to initialize policies.

On an existing installation, use **Legal Documents > Create revision** to update the published defaults. The current source text is in `usm-agapay-backend/database/seeders/LegalSeeder.php`; the cookie document now describes actual browser storage. Review the terms and privacy notice with the institution's policy owner, including contact details, lawful purposes, sharing, and the approved retention schedule, before publishing. The previous defaults invented fixed retention periods; the corrected defaults do not assert an unverified schedule.

For a fresh installation, review those default texts before running:

```sh
php artisan db:seed --class=LegalSeeder --force
```

This explicit command publishes the missing default types without demo users or offices. No production policies have been published automatically by this code change.

Removing a browser-storage popup does not convert bearer tokens in local storage into HttpOnly sessions. Migrating authentication storage is a separate security change; the current disclosure describes the existing token-based implementation accurately.
