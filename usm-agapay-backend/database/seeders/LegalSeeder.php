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
            DB::table('legal_documents')->updateOrInsert(
                ['type' => $doc['type'], 'version' => $doc['version']],
                $doc + ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    private function termsContent(): string
    {
        return <<<'MARKDOWN'
# Terms and Conditions

**Effective Date:** July 24, 2026

Welcome to USM Agapay ("Platform"), operated by the University of San Miguel (USM). By using the Platform, you agree to these Terms.

## 1. Service

USM Agapay lets you submit and track service requests (tickets) to university offices, receive status updates, and provide feedback on completed services.

## 2. Eligibility

Available to USM students, alumni, employees, and other authorized individuals.

## 3. Your Account

- Register via USM Google OAuth or local registration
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

**Effective Date:** July 24, 2026

This Privacy Policy explains how USM Agapay ("Platform") handles your personal information.

## 1. Information We Collect

- **Identity:** Name, email, profile photo
- **Academic:** College, program, student/employee ID
- **Usage:** IP address, browser info, pages visited, login timestamps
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

- **Account info:** Lifetime of account + 5 years after deactivation
- **Tickets:** Retained permanently for institutional records
- **Consent records:** Retained permanently for legal compliance
- **Audit logs:** 7 years per institutional policy
- **Session data:** 90 days

## 5. Security

We use TLS/HTTPS encryption, encrypted credential storage, role-based access control, and regular security audits. No method is 100% secure, but we strive to protect your data.

## 6. Your Rights (RA 10173)

You may request access to, correction of, or deletion of your personal data, object to processing, request data portability, or file a complaint with the National Privacy Commission.

## 7. Cookies

We use only essential cookies (session, CSRF, security, preferences). No advertising or tracking cookies.

## 8. Contact

Questions? Reach us through the Help & Support page or email the system administrator.
MARKDOWN;
    }

    private function cookieContent(): string
    {
        return <<<'MARKDOWN'
# Cookie Policy

**Effective Date:** July 24, 2026

## What We Use

USM Agapay uses **essential cookies only** — no advertising, analytics, or tracking cookies.

- **Session Cookies:** Keep you logged in (removed when browser closes)
- **CSRF Tokens:** Protect against unauthorized form submissions (session-based)
- **Security Cookies:** Rate limiting and request validation (session-based)
- **Preference Cookies:** Remember your language and theme (30 days)

## What We Do NOT Do

- No advertising or marketing cookies
- No third-party analytics (no Google Analytics, Facebook Pixel, etc.)
- No cross-site tracking

## Managing Cookies

You can control cookies in your browser settings. Disabling essential cookies will prevent the Platform from functioning (you'll be logged out, forms won't submit, requests may be blocked).

## Contact

Questions? Reach us through the Help & Support page or email the system administrator.
MARKDOWN;
    }
}
