<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LegalSeeder extends Seeder
{
    public function run(): void
    {
        $documents = [
            [
                'type' => 'terms',
                'title' => 'Terms and Conditions',
                'version' => 1,
                'status' => 'published',
                'content' => $this->termsContent(),
                'published_at' => now(),
            ],
            [
                'type' => 'privacy',
                'title' => 'Privacy Policy',
                'version' => 1,
                'status' => 'published',
                'content' => $this->privacyContent(),
                'published_at' => now(),
            ],
            [
                'type' => 'cookie',
                'title' => 'Cookie Policy',
                'version' => 1,
                'status' => 'published',
                'content' => $this->cookieContent(),
                'published_at' => now(),
            ],
        ];

        foreach ($documents as $doc) {
            // Never rewrite published history or resurrect an archived policy.
            if (! DB::table('legal_documents')->where('type', $doc['type'])->exists()) {
                DB::table('legal_documents')->insert($doc + ['created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    private function termsContent(): string
    {
        return <<<'MARKDOWN'
# Terms and Conditions

Welcome to USM Agapay ("Platform"), operated by the University of Southern Mindanao (USM). By using the Platform, you agree to these Terms.

## 1. Service

USM Agapay lets you submit and track service requests (tickets) to university offices, receive status updates, and provide feedback on completed services.

## 2. Eligibility

Available to USM students, alumni, employees, and other authorized individuals.

## 3. Your Account

- Sign in or register with a Google account authorized to use this service
- Keep your credentials confidential and notify us of any unauthorized use
- One account per person; no credential sharing

## 4. Tickets

- Provide accurate information when submitting tickets
- Communications happen through the Platform
- You may cancel tickets that are not yet resolved
- ARTA processing timelines apply: Simple (3 days), Complex (7 days), Highly Technical (20 days)

## 5. Acceptable Use

Do not submit fraudulent requests, access others' accounts, disrupt Platform operations, upload malicious files, harass staff, or create multiple accounts.

## 6. Intellectual Property

All Platform content is owned by USM and protected by IP laws. Do not reproduce or distribute without written consent.

## 7. Limitation of Liability

USM is not liable for indirect damages, delays from incomplete user information, temporary unavailability, or office processing decisions.

## 8. Changes and Termination

USM may amend these Terms at any time (material changes communicated via the Platform) or terminate your access with or without notice.

## 9. Governing Law

These Terms are governed by the laws of the Republic of the Philippines.

## 10. Contact

Questions? Reach us through the Help & Support page or email the system administrator.
MARKDOWN;
    }

    private function privacyContent(): string
    {
        return <<<'MARKDOWN'
# Privacy Policy

This Privacy Policy explains how USM Agapay ("Platform") handles your personal information.

## 1. Information We Collect

- **Identity:** Name, email, profile photo
- **Academic:** College, program, student/employee ID
- **Security and activity:** IP address, browser information, authentication and administrative activity recorded by the service
- **Ticket Data:** Descriptions, attachments, communications, evaluations
- **Consent Records:** Documents accepted, version, timestamp, IP

## 2. How We Use Your Information

- Process and manage your service requests
- Send notifications about ticket status
- Analyze usage to improve the Platform
- Detect and prevent unauthorized access
- Comply with institutional and legal requirements

## 3. Data Sharing

- Ticket info is shared with the university office handling your request
- Authorized staff may access data for administration and support
- We do **not** sell your data to third parties
- Data may be shared when required by law or to protect rights and safety

## 4. Data Retention

Account, ticket, attachment, and audit records are held on the university's servers. Clearing browser storage or signing out does not delete those records. Retention and disposal are governed by the university's approved records schedule and applicable legal obligations. Contact the university for the schedule and to submit a request concerning your records.

## 5. Security

Access is restricted by server-side permissions and account status. Sessions have expiry and inactivity limits. Production deployments must use HTTPS. Passwords, where provisioned for recovery, are stored as hashes. Sign out after using a shared device and report suspected unauthorized access through Help & Support.

## 6. Your Rights (RA 10173)

You may request access to, correction of, or deletion of your personal data, object to processing, request data portability, or file a complaint with the National Privacy Commission.

## 7. Cookies

The app uses a short-lived sign-in cookie, local storage for authentication and your selected language/theme, and session storage for unsubmitted ticket drafts. It does not include advertising or third-party analytics trackers. See the [Cookie Policy](/cookies) for purposes, lifetimes, and browser controls.

## 8. Contact

Questions? Reach us through the Help & Support page or email the system administrator.
MARKDOWN;
    }

    private function cookieContent(): string
    {
        return <<<'MARKDOWN'
# Cookies and Browser Storage

## Sign-in and Security

A short-lived cookie named `agapay_oauth` binds a Google sign-in request to the browser that started it. Its lifetime is 10 minutes. It is HttpOnly, uses SameSite=Lax, and is Secure in production. Blocking this cookie can prevent sign-in.

Agapay stores its access token in local storage (`agapay_token`). Closing a tab does not end the session. The server separately enforces token expiry, inactivity limits, and account status. Sign out to revoke the current session and remove its local credentials. Authorized administrator impersonation also uses temporary local entries to restore the operator's session.

Framework session and CSRF cookies may be used by server routes that require them. Their lifetime follows the deployment's session configuration. They are not advertising cookies.

## Preferences and Drafts

- `agapay_locale` and `theme` store the language and appearance you select. They remain until changed or cleared; they do not have a 30-day automatic expiry.
- `agapay_ticket_draft_<user id>` uses session storage to preserve an unsubmitted ticket within the browser tab. Submission removes it. Browser session restoration may restore tab data.
- An older release saved `agapay_cookie_consent`. That entry no longer controls any behavior and may be removed by clearing site data.

## Optional Tracking

This application does not include advertising cookies or third-party analytics trackers. No optional tracking preference is currently requested. Essential sign-in storage is not controlled by an Accept/Reject banner.

If optional tracking is introduced in a future release, it must remain disabled until the required permission is obtained, with equally accessible accept/reject choices and a way to change or withdraw that choice. Reading a policy or signing in does not record optional tracking consent.

## Google Sign-in

When you choose Google sign-in, Google handles authentication on its own service and may use its own cookies. See [Google's privacy policy](https://policies.google.com/privacy). Google OAuth permission is separate from Agapay's legal documents and browser storage.

## Your Controls

Sign out before leaving a shared device. To remove this site's local data, use your browser's site-data settings after signing out. This resets saved preferences and drafts and may require another sign-in. Clearing browser data does not delete submitted tickets or your account and is not a substitute for revoking a session by signing out.

For questions or requests about your account or records, use Help & Support or contact the university administration.
MARKDOWN;
    }
}
