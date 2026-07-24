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
**Last Updated:** July 24, 2026

Welcome to USM Agapay ("Platform"). These Terms and Conditions ("Terms") govern your access to and use of the USM Agapay platform operated by the University of San Miguel (USM). By accessing or using the Platform, you agree to be bound by these Terms.

---

## 1. Acceptance of Terms

By creating an account, accessing, or using USM Agapay, you acknowledge that you have read, understood, and agree to comply with these Terms and our Privacy Policy. If you do not agree, you must not use the Platform.

## 2. Description of Service

USM Agapay is a university service management platform that enables students, alumni, employees, and other stakeholders to:

- Submit and track service requests (tickets) to university offices
- Access administrative services digitally
- Receive real-time notifications on ticket status
- Provide feedback and evaluations on completed services

## 3. Eligibility

The Platform is available to:

- Currently enrolled students of USM
- Alumni of USM
- University employees and staff
- Other authorized individuals as determined by USM administration

## 4. Account Registration

### 4.1 Account Creation
You may register using your USM Google account via OAuth or through local account registration. You are responsible for maintaining the confidentiality of your credentials.

### 4.2 Account Responsibilities
You agree to:
- Provide accurate and complete information during registration
- Maintain and update your profile information
- Notify USM immediately of any unauthorized use of your account
- Not share your account credentials with others

### 4.3 Account Status
USM reserves the right to suspend or disable accounts that violate these Terms or are used inappropriately. Suspended or disabled accounts will lose access to all Platform features.

## 5. Ticket Submission and Processing

### 5.1 Submission
When submitting a service ticket, you must provide accurate and complete information relevant to your request. False or misleading submissions may result in ticket cancellation and account restrictions.

### 5.2 Processing
Service tickets are processed by the appropriate university office. Processing times vary based on service type and office workload. Each service has an ARTA classification that indicates expected processing timelines:

- **Simple Transactions:** 3 working days
- **Complex Transactions:** 7 working days
- **Highly Technical Transactions:** 20 working days

### 5.3 Communication
All communications related to your tickets will be conducted through the Platform. You are expected to respond promptly to requests for additional information.

### 5.4 Cancellation
You may cancel your own tickets as long as they have not been resolved. Once a ticket is resolved or closed, cancellation is no longer available through the self-service portal.

## 6. User Conduct

You agree not to:

- Submit fraudulent, misleading, or malicious service requests
- Use the Platform for any unlawful purpose
- Attempt to access other users' accounts or data
- Interfere with or disrupt the Platform's operation
- Upload malicious files or content
- Harass or abuse university staff through the Platform
- Create multiple accounts for the same individual

## 7. Intellectual Property

All content on USM Agapay, including text, graphics, logos, and software, is the property of USM or its licensors and is protected by applicable intellectual property laws. You may not reproduce, distribute, or create derivative works without prior written consent.

## 8. Limitation of Liability

USM shall not be liable for:

- Indirect, incidental, or consequential damages arising from Platform use
- Service delays caused by incomplete or inaccurate information provided by users
- Temporary unavailability of the Platform due to maintenance or technical issues
- Actions taken by university offices in processing service requests

## 9. Data Protection

Your personal data is collected and processed in accordance with our Privacy Policy and the Data Privacy Act of 2012 (Republic Act No. 10173). By using the Platform, you consent to the collection and processing of your data as described in the Privacy Policy.

## 10. Amendments

USM reserves the right to amend these Terms at any time. Material changes will be communicated through the Platform. Continued use after amendments constitutes acceptance of the updated Terms.

## 11. Termination

USM may terminate or suspend your access to the Platform at any time, with or without cause, and with or without notice. Upon termination, your right to use the Platform ceases immediately.

## 12. Governing Law

These Terms are governed by the laws of the Republic of the Philippines. Any disputes shall be resolved in the appropriate courts of the Philippines.

## 13. Contact Information

For questions regarding these Terms, please contact the USM IT Support team through the Platform's Help & Support page or email the system administrator.
MARKDOWN;
    }

    private function privacyContent(): string
    {
        return <<<'MARKDOWN'
# Privacy Policy

**Effective Date:** July 24, 2026
**Last Updated:** July 24, 2026

This Privacy Policy describes how USM Agapay ("Platform") collects, uses, stores, and protects your personal information when you use the Platform operated by the University of San Miguel (USM).

---

## 1. Information We Collect

### 1.1 Personal Information
When you register and use the Platform, we collect:

- **Identity Information:** Full name, email address, profile photo
- **Academic Information:** College, program, student or employee ID number
- **Contact Information:** Phone number, mailing address (if provided)
- **Authentication Data:** Google OAuth identifiers, account credentials

### 1.2 Usage Information
We automatically collect:

- IP address and device information
- Browser type and version
- Pages visited and actions taken on the Platform
- Timestamps of login sessions and activities
- Ticket submission and interaction history

### 1.3 Ticket-Related Information
When you submit or interact with service tickets:

- Ticket descriptions and supporting details
- Uploaded attachments and documents
- Communications with university staff
- Evaluation and feedback responses

### 1.4 Consent Records
We maintain records of your consent to legal documents, including:

- Type of document accepted
- Version number of the document
- Date and time of acceptance
- IP address at the time of acceptance

## 2. How We Use Your Information

We use your information to:

- **Provide Services:** Process and manage your service requests
- **Communicate:** Send notifications about ticket status and Platform updates
- **Improve Services:** Analyze usage patterns to enhance Platform functionality
- **Ensure Security:** Detect and prevent unauthorized access or abuse
- **Comply with Legal Obligations:** Meet regulatory and institutional requirements
- **Generate Reports:** Create anonymized and aggregated analytics for university administration

## 3. Data Sharing

### 3.1 University Offices
Your ticket information is shared with the specific university office(s) responsible for processing your service request. Staff in these offices can view ticket details, attachments, and communications relevant to your request.

### 3.2 Authorized Personnel
System administrators and authorized university staff may access your data for Platform administration, support, and compliance purposes.

### 3.3 Third Parties
We do not sell, trade, or otherwise transfer your personal information to third parties, except:

- As required by law or legal process
- With your explicit consent
- To protect the rights, property, or safety of USM, its students, or the public
- To service providers who assist in Platform operations (e.g., cloud hosting), bound by data processing agreements

## 4. Data Retention

We retain your personal information for as long as your account is active or as needed to provide services. Specific retention periods:

- **Account Information:** Duration of account lifetime plus 5 years after deactivation
- **Ticket Data:** Permanently retained for institutional records and compliance
- **Consent Records:** Permanently retained for legal compliance
- **Audit Logs:** Retained for 7 years per institutional retention policy
- **Session and Login Data:** 90 days from the date of collection

## 5. Data Security

We implement appropriate technical and organizational measures to protect your personal information, including:

- Encryption of data in transit (TLS/HTTPS)
- Encrypted storage of sensitive credentials
- Role-based access control for all Platform data
- Regular security audits and vulnerability assessments
- Secure session management and authentication protocols

However, no method of transmission or storage is 100% absolute. While we strive to protect your data, we cannot guarantee absolute security.

## 6. Your Rights

Under the Data Privacy Act of 2012 (RA 10173), you have the right to:

- **Access:** Request access to your personal data held by the Platform
- **Correction:** Request correction of inaccurate or incomplete data
- **Erasure:** Request deletion of your personal data, subject to legal retention requirements
- **Objection:** Object to the processing of your personal data for certain purposes
- **Data Portability:** Request transfer of your data in a structured, machine-readable format
- **File a Complaint:** Lodge a complaint with the National Privacy Commission if you believe your privacy rights have been violated

## 7. Cookies and Tracking

USM Agapay uses only essential cookies necessary for Platform operation:

- **Session Cookies:** Maintain your authenticated session
- **CSRF Tokens:** Protect against cross-site request forgery attacks
- **Security Cookies:** Support security-related functionality
- **Preference Cookies:** Remember your UI preferences (language, theme)

We do not use advertising or third-party tracking cookies.

## 8. Children's Privacy

The Platform is intended for use by university students, employees, and authorized personnel. We do not knowingly collect personal information from children under 13 years of age.

## 9. Changes to This Policy

We may update this Privacy Policy from time to time. Material changes will be communicated through the Platform and will be effective upon the date indicated in the updated policy. Your continued use of the Platform after changes constitutes acceptance of the updated Privacy Policy.

## 10. Contact Information

For questions or concerns about this Privacy Policy or to exercise your data privacy rights, please contact the USM Data Protection Officer through the Platform's Help & Support page or email the system administrator.
MARKDOWN;
    }

    private function cookieContent(): string
    {
        return <<<'MARKDOWN'
# Cookie Policy

**Effective Date:** July 24, 2026
**Last Updated:** July 24, 2026

This Cookie Policy explains how USM Agapay ("Platform") uses cookies and similar technologies when you access and use the Platform operated by the University of San Miguel (USM).

---

## 1. What Are Cookies?

Cookies are small text files that are stored on your device (computer, tablet, or mobile phone) when you visit a website. They help the website recognize your device and remember certain information about your visit.

## 2. How We Use Cookies

USM Agapay uses **only essential cookies** that are strictly necessary for the Platform to function properly. We do not use advertising, analytics, or third-party tracking cookies.

## 3. Essential Cookies We Use

### 3.1 Session Cookies
- **Purpose:** Maintain your authenticated session while you are logged in to the Platform
- **Duration:** Removed when you close your browser
- **Required:** Yes — without these, you would need to re-authenticate on every page load

### 3.2 CSRF (Cross-Site Request Forgery) Tokens
- **Purpose:** Protect your account and data from unauthorized actions initiated by malicious websites
- **Duration:** Session-based, removed when you close your browser
- **Required:** Yes — critical for security; disabling these exposes your account to attack

### 3.3 Security Cookies
- **Purpose:** Support Platform security features, including rate limiting and request validation
- **Duration:** Session-based or short-lived
- **Required:** Yes — essential for preventing unauthorized access and abuse

### 3.4 UI Preference Cookies
- **Purpose:** Remember your interface preferences such as language selection and theme choice
- **Duration:** Persistent (typically 30 days)
- **Required:** No — you can change these preferences at any time, but the cookie avoids re-prompting you on every visit

## 4. What We Do NOT Use

We want to be transparent about what we do **not** do with cookies:

- **No Advertising Cookies:** We do not serve advertisements and do not track you for marketing purposes
- **No Third-Party Analytics Cookies:** We do not use Google Analytics, Facebook Pixel, or similar tracking tools
- **No Social Media Cookies:** We do not embed social media widgets that track your browsing behavior
- **No Cross-Site Tracking:** We do not use cookies to track your activity across other websites

## 5. Managing Cookies

You can control cookies through your browser settings. However, disabling essential cookies (session, CSRF, security) will prevent the Platform from functioning correctly. Specifically:

- **Disabling session cookies** will log you out and prevent you from staying authenticated
- **Disabling CSRF tokens** will prevent you from submitting forms or performing actions
- **Disabling security cookies** may result in your requests being blocked

### Browser Settings
Most browsers allow you to:
- View and delete existing cookies
- Block all or specific cookies
- Set preferences for specific websites

Refer to your browser's help documentation for instructions on managing cookie settings.

## 6. Local Storage and Session Storage

In addition to cookies, the Platform may use browser-based local storage and session storage to:

- Cache user interface preferences
- Store temporary data to improve page performance
- Maintain in-progress form data

This data remains on your device and is not transmitted to our servers unless explicitly submitted as part of a form or request.

## 7. Changes to This Cookie Policy

We may update this Cookie Policy from time to time. Material changes will be communicated through the Platform and will take effect upon the date indicated in the updated policy.

## 8. Contact Information

For questions about our use of cookies, please contact the USM IT Support team through the Platform's Help & Support page or email the system administrator.
MARKDOWN;
    }
}
