<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            // ── Account ────────────────────────────────────────
            [
                'question' => 'How do I log in to USM Agapay?',
                'answer' => 'Visit the USM Agapay login page and click "Sign in with Google" using the Google account registered with Agapay. System administrators use the same Google sign-in page; their assigned role opens the System dashboard. Contact your deployment administrator if the first administrator account has not been created.',
                'category' => 'Account',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'question' => 'How do I reset my password?',
                'answer' => 'Since USM Agapay uses Google OAuth for authentication, password management is handled through your Google account. Visit myaccount.google.com to reset your Google password. For local administrator accounts, use the "Forgot Password" link on the admin login page.',
                'category' => 'Account',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'question' => 'Can I update my profile information?',
                'answer' => 'Yes. Click on your profile picture or name in the navigation bar, then select "Profile." From there you can update your name, contact number, college or program, and profile photo.',
                'category' => 'Account',
                'sort_order' => 3,
                'active' => true,
            ],
            [
                'question' => 'What happens if my account is suspended or disabled?',
                'answer' => 'If your account has been suspended or disabled by an administrator, you will see an error page when you try to log in explaining the reason. Please contact the USM IT Support team or your office administrator to resolve the issue.',
                'category' => 'Account',
                'sort_order' => 4,
                'active' => true,
            ],
            [
                'question' => 'How do I change the language or theme?',
                'answer' => 'Go to the "Settings" page from the navigation menu. Under "Theme," you can switch between Light, Dark, or System (follows your device settings). Under "Language & Region," select your preferred language from the dropdown.',
                'category' => 'Account',
                'sort_order' => 5,
                'active' => true,
            ],

            // ── Tickets ─────────────────────────────────────────
            [
                'question' => 'What is a service ticket?',
                'answer' => 'A service ticket is a formal request for assistance or service from a university office. You can submit tickets for various services such as document requests, equipment assistance, or administrative processes. Each ticket is assigned a unique tracking number for easy reference.',
                'category' => 'Tickets',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'question' => 'How do I submit a service request?',
                'answer' => 'Log in to your account and click "Create Ticket" from the navigation menu. Select the office and service you need, fill in the required details including a title and description, and submit. You can also attach supporting documents such as PDFs, images, or other files.',
                'category' => 'Tickets',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'question' => 'How long does it take to process my ticket?',
                'answer' => 'Processing times vary depending on the service type and office workload. Each service has an ARTA classification that indicates the expected processing timeline: Simple transactions are processed within 3 working days, Complex within 7 working days, and Highly Technical within 20 working days.',
                'category' => 'Tickets',
                'sort_order' => 3,
                'active' => true,
            ],
            [
                'question' => 'How can I track my ticket status?',
                'answer' => 'Go to "My Tickets" from the navigation menu to see all your submitted tickets. Each ticket displays its current status. Click on a ticket to view its full timeline showing every status change, staff assignment, and comment history.',
                'category' => 'Tickets',
                'sort_order' => 4,
                'active' => true,
            ],
            [
                'question' => 'What do the different ticket statuses mean?',
                'answer' => 'Submitted — Your ticket has been submitted and is awaiting assignment. Open — A staff member has accepted and is working on your request. In Progress — Work is actively being done on your ticket. Resolved — Your request has been completed. Closed — The ticket has been finalized after resolution. Cancelled — The ticket was cancelled before completion.',
                'category' => 'Tickets',
                'sort_order' => 5,
                'active' => true,
            ],
            [
                'question' => 'Can I cancel a submitted ticket?',
                'answer' => 'Yes, you can cancel your own ticket as long as it has not yet been resolved or closed. Open the ticket details page and click the "Cancel" button. Once cancelled, the ticket will be marked as "Cancelled" and no further action will be taken.',
                'category' => 'Tickets',
                'sort_order' => 6,
                'active' => true,
            ],
            [
                'question' => 'How do I communicate with the staff handling my ticket?',
                'answer' => 'Each ticket has a "Discussion" tab where you can post comments and exchange messages with the assigned staff member. You can also attach files to your comments. You will receive a notification whenever the staff replies.',
                'category' => 'Tickets',
                'sort_order' => 7,
                'active' => true,
            ],
            [
                'question' => 'How do I attach files to my ticket?',
                'answer' => 'When creating a ticket, look for the attachment section below the form. You can upload multiple files such as PDFs, images, or documents. Accepted file formats and size limits are displayed in the upload area. You can also attach files later through the ticket discussion.',
                'category' => 'Tickets',
                'sort_order' => 8,
                'active' => true,
            ],
            [
                'question' => 'What is a ticket transfer?',
                'answer' => 'If your request needs to be handled by a different office or service, staff can transfer your ticket. You will be notified when a transfer occurs, and the ticket timeline will show the transfer details including the reason and the new office or service.',
                'category' => 'Tickets',
                'sort_order' => 9,
                'active' => true,
            ],
            [
                'question' => 'What is a tracking number?',
                'answer' => 'Every ticket is assigned a unique tracking number (e.g., 01M0QF8X...) when it is created. You can use this number to quickly search for and identify your ticket. The tracking number is displayed at the top of the ticket detail page.',
                'category' => 'Tickets',
                'sort_order' => 10,
                'active' => true,
            ],

            // ── Offices & Services ─────────────────────────────
            [
                'question' => 'What types of services can I request?',
                'answer' => 'USM Agapay covers a wide range of university services including document requests (transcripts, certificates), office assistance, IT support, and other administrative services. Browse the available services from the "Create Ticket" page to see what each office offers.',
                'category' => 'Offices & Services',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'question' => 'How do I know which office to contact?',
                'answer' => 'When creating a ticket, you can browse services organized by office. Each service shows its parent office, description, and ARTA classification. If you are unsure which office handles your request, try searching by keywords related to your concern.',
                'category' => 'Offices & Services',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'question' => 'What are the office hours?',
                'answer' => 'Office hours vary by office. Each office has a configurable schedule that includes working hours and available days. Most offices follow the university\'s regular working hours, typically 8:00 AM to 5:00 PM, Monday through Friday. Tickets can be submitted at any time, but processing only occurs during office hours.',
                'category' => 'Offices & Services',
                'sort_order' => 3,
                'active' => true,
            ],
            [
                'question' => 'Can I request services from multiple offices?',
                'answer' => 'Each ticket is assigned to a single office for processing. If you need assistance from multiple offices, you will need to create separate tickets for each office or service. This ensures proper tracking and accountability for each request.',
                'category' => 'Offices & Services',
                'sort_order' => 4,
                'active' => true,
            ],

            // ── Evaluations ─────────────────────────────────────
            [
                'question' => 'How do I evaluate a resolved ticket?',
                'answer' => 'Once your ticket is marked as Resolved, you will receive a notification prompting you to complete a satisfaction evaluation. You can also go to the "Evaluations" page or your resolved tickets and click "Evaluate" to rate your experience and provide feedback.',
                'category' => 'Evaluations',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'question' => 'Why should I complete the evaluation?',
                'answer' => 'Your feedback helps the university improve service quality and staff performance. Evaluation results are used to generate performance reports for offices and individual staff members, which helps identify areas for improvement and recognize excellent service.',
                'category' => 'Evaluations',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'question' => 'Is my evaluation anonymous?',
                'answer' => 'Evaluation responses are recorded and linked to your ticket for record-keeping purposes. However, individual evaluation details are only visible to administrators with the appropriate permissions. Staff members see aggregated performance scores, not individual responses.',
                'category' => 'Evaluations',
                'sort_order' => 3,
                'active' => true,
            ],
            [
                'question' => 'Can I change my evaluation after submitting?',
                'answer' => 'No. Once submitted, evaluations cannot be modified. Please review your responses carefully before submitting. If you believe there was an error, contact the administrator for assistance.',
                'category' => 'Evaluations',
                'sort_order' => 4,
                'active' => true,
            ],

            // ── ARTA ────────────────────────────────────────────
            [
                'question' => 'What is ARTA compliance?',
                'answer' => 'ARTA (Anti-Red Tape Authority) compliance refers to adherence to the Ease of Doing Business and Efficient Government Service Delivery Act (Republic Act No. 11032). It ensures that service requests are processed within mandated timeframes based on their classification: Simple (3 working days), Complex (7 working days), or Highly Technical (20 working days).',
                'category' => 'ARTA',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'question' => 'How does ARTA affect my ticket processing time?',
                'answer' => 'Each service in USM Agapay is classified under ARTA guidelines (Simple, Complex, or Highly Technical). The classification determines the maximum processing time allowed. The system automatically tracks compliance deadlines and flags any breaches so offices can take corrective action.',
                'category' => 'ARTA',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'question' => 'What happens if a service exceeds the ARTA deadline?',
                'answer' => 'If a ticket exceeds the ARTA-mandated processing time, it is flagged as non-compliant in the system. The office and relevant administrators are notified. The dashboard displays ARTA compliance statistics so offices can monitor and address delays proactively.',
                'category' => 'ARTA',
                'sort_order' => 3,
                'active' => true,
            ],

            // ── Notifications ───────────────────────────────────
            [
                'question' => 'What types of notifications will I receive?',
                'answer' => 'You will receive notifications for ticket-related events including: when your ticket status changes, when a staff member is assigned, when comments are posted in the discussion, when your ticket is transferred, and when your ticket is resolved and ready for evaluation.',
                'category' => 'Notifications',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'question' => 'How do I manage my notifications?',
                'answer' => 'Visit the "Notifications" page from the navigation menu to view all your notifications. You can mark individual notifications as read by clicking on them, or use the "Mark All Read" button to clear all unread notifications at once.',
                'category' => 'Notifications',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'question' => 'Why am I not receiving notifications?',
                'answer' => 'If you are not seeing notifications, make sure you are checking the Notifications page in the system. Notifications are delivered within the application. Check that your account is active and that you have the necessary permissions. If the issue persists, contact IT Support.',
                'category' => 'Notifications',
                'sort_order' => 3,
                'active' => true,
            ],

            // ── Privacy & Security ──────────────────────────────
            [
                'question' => 'How is my personal data protected?',
                'answer' => 'USM Agapay follows the Data Privacy Act of 2012 (Republic Act No. 10173). Your personal information is stored securely and only accessible to authorized personnel. The system uses encryption, secure authentication via Google OAuth, and role-based access controls to protect your data.',
                'category' => 'Privacy & Security',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'question' => 'What is the consent form during first login?',
                'answer' => 'On your first login, you will be asked to review and accept the Terms & Conditions, Privacy Policy, and Cookie Policy. This consent is required to use the system and ensures you understand how your data is collected, used, and protected.',
                'category' => 'Privacy & Security',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'question' => 'Where can I read the Terms & Conditions and Privacy Policy?',
                'answer' => 'You can access the Terms & Conditions, Privacy Policy, and Cookie Policy at any time through the links in the application footer or by visiting /terms, /privacy, or /cookies directly. These documents are publicly accessible and do not require login.',
                'category' => 'Privacy & Security',
                'sort_order' => 3,
                'active' => true,
            ],

            // ── Technical ───────────────────────────────────────
            [
                'question' => 'What browsers are supported?',
                'answer' => 'USM Agapay supports the latest versions of Google Chrome, Mozilla Firefox, Microsoft Edge, and Safari. For the best experience, please keep your browser up to date. The system also works on mobile browsers.',
                'category' => 'Technical',
                'sort_order' => 1,
                'active' => true,
            ],
            [
                'question' => 'Can I use USM Agapay on my mobile phone?',
                'answer' => 'Yes. USM Agapay is fully responsive and works on smartphones and tablets. Simply open the system URL in your mobile browser. All features including ticket creation, tracking, discussion, and evaluations are available on mobile devices.',
                'category' => 'Technical',
                'sort_order' => 2,
                'active' => true,
            ],
            [
                'question' => 'The page is not loading or displaying correctly. What should I do?',
                'answer' => 'Try the following steps: (1) Refresh the page using Ctrl+R or the refresh button. (2) Clear your browser cache and cookies. (3) Try using a different browser. (4) Check your internet connection. If the problem persists, contact IT Support with a description of the issue and the browser you are using.',
                'category' => 'Technical',
                'sort_order' => 3,
                'active' => true,
            ],
            [
                'question' => 'Who can I contact for technical support?',
                'answer' => 'For technical issues or questions not covered in this FAQ, please contact the USM IT Support team. You can also reach out to your office administrator for account-related concerns. Visit the About page in the navigation menu for contact information.',
                'category' => 'Technical',
                'sort_order' => 4,
                'active' => true,
            ],
        ];

        foreach ($faqs as $faq) {
            DB::table('faqs')->updateOrInsert(
                ['question' => $faq['question']],
                $faq + ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }
}
