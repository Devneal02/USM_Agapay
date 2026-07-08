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
                'question' => 'How do I create an account?',
                'answer' => 'Visit the USM Agapay login page and click "Sign Up" or use the "Sign in with Google" option to authenticate using your USM Google account. You will be prompted to complete your profile after your first login.',
                'category' => 'Account',
                'sort_order' => 1,
            ],
            [
                'question' => 'How do I reset my password?',
                'answer' => 'Since USM Agapay uses Google OAuth for authentication, password management is handled through your Google account. For local accounts, use the "Forgot Password" link on the login page to receive a password reset link via email.',
                'category' => 'Account',
                'sort_order' => 2,
            ],
            [
                'question' => 'Can I update my profile information?',
                'answer' => 'Yes. Click on your profile picture or name in the navigation bar, then select "Profile." From there you can update your name, contact number, college or program, and profile photo.',
                'category' => 'Account',
                'sort_order' => 3,
            ],

            // ── Tickets ─────────────────────────────────────────
            [
                'question' => 'What is a service ticket?',
                'answer' => 'A service ticket is a formal request for assistance or service from a university office. You can submit tickets for various services such as document requests, equipment assistance, or administrative processes.',
                'category' => 'Tickets',
                'sort_order' => 1,
            ],
            [
                'question' => 'How do I submit a service request?',
                'answer' => 'Log in to your account and click "Create Ticket" from the navigation menu. Select the office and service you need, fill in the required details, and submit. You can also attach supporting documents if needed.',
                'category' => 'Tickets',
                'sort_order' => 2,
            ],
            [
                'question' => 'How long does it take to process my ticket?',
                'answer' => 'Processing times vary depending on the service type and office workload. Simple requests are typically processed within 1-3 business days. Complex or highly technical requests may take longer. Each service has an ARTA classification that indicates the expected processing timeline.',
                'category' => 'Tickets',
                'sort_order' => 3,
            ],
            [
                'question' => 'How can I track my ticket status?',
                'answer' => 'Go to "My Tickets" from the navigation menu to see a list of all your submitted tickets. Each ticket displays its current status (Open, In Progress, Resolved, etc.). Click on a ticket to view its full history and any comments from the assigned staff.',
                'category' => 'Tickets',
                'sort_order' => 4,
            ],
            [
                'question' => 'Can I cancel a submitted ticket?',
                'answer' => 'Yes, you can cancel your own ticket as long as it has not yet been resolved. Open the ticket details page and click the "Cancel" button. Once cancelled, the ticket will be marked as "Cancelled" and no further action will be taken.',
                'category' => 'Tickets',
                'sort_order' => 5,
            ],
            [
                'question' => 'What do the different ticket statuses mean?',
                'answer' => 'Open — Your ticket has been submitted and is awaiting processing. In Progress — A staff member is actively working on your request. Awaiting Info — Additional information is needed from you. Resolved — Your request has been completed. Closed — The ticket has been finalized. Cancelled — The ticket was cancelled before completion.',
                'category' => 'Tickets',
                'sort_order' => 6,
            ],
            [
                'question' => 'How do I attach files to my ticket?',
                'answer' => 'When creating or updating a ticket, look for the attachment section. You can upload multiple files such as PDFs, images, or documents. Accepted file formats and size limits are displayed in the upload area.',
                'category' => 'Tickets',
                'sort_order' => 7,
            ],

            // ── Offices & Services ─────────────────────────────
            [
                'question' => 'What types of services can I request?',
                'answer' => 'USM Agapay covers a wide range of university services including document requests (transcripts, certificates), office assistance, IT support, and other administrative services. Browse the available services from the "Create Ticket" page to see what each office offers.',
                'category' => 'Offices & Services',
                'sort_order' => 1,
            ],
            [
                'question' => 'How do I know which office to contact?',
                'answer' => 'Each service is associated with a specific office. When creating a ticket, you can browse services by office. If you are unsure which office handles your request, try searching for keywords related to your concern.',
                'category' => 'Offices & Services',
                'sort_order' => 2,
            ],
            [
                'question' => 'What are the office hours?',
                'answer' => 'Office hours vary by office. You can view the operating schedule of each office on its profile page. Most offices follow the university\'s regular working hours, typically 8:00 AM to 5:00 PM, Monday through Friday.',
                'category' => 'Offices & Services',
                'sort_order' => 3,
            ],
            [
                'question' => 'Can I request services from multiple offices?',
                'answer' => 'Each ticket is assigned to a single office for processing. If you need assistance from multiple offices, you will need to create separate tickets for each office or service.',
                'category' => 'Offices & Services',
                'sort_order' => 4,
            ],

            // ── Evaluations ─────────────────────────────────────
            [
                'question' => 'How do I evaluate a resolved ticket?',
                'answer' => 'Once your ticket is marked as Resolved, you will receive a notification prompting you to complete a satisfaction evaluation. You can also go to your resolved tickets and click "Evaluate" to rate your experience and provide feedback.',
                'category' => 'Evaluations',
                'sort_order' => 1,
            ],
            [
                'question' => 'Why should I complete the evaluation?',
                'answer' => 'Your feedback helps the university improve service quality and staff performance. Evaluation results are used to generate performance reports for offices and staff members.',
                'category' => 'Evaluations',
                'sort_order' => 2,
            ],

            // ── ARTA ────────────────────────────────────────────
            [
                'question' => 'What is ARTA compliance?',
                'answer' => 'ARTA (Anti-Red Tape Authority) compliance refers to adherence to the Ease of Doing Business and Efficient Government Service Delivery Act. It ensures that service requests are processed within mandated timeframes based on their classification: Simple (3 days), Complex (7 days), or Highly Technical (20 days).',
                'category' => 'ARTA',
                'sort_order' => 1,
            ],
            [
                'question' => 'How does ARTA affect my ticket processing time?',
                'answer' => 'Each service is classified under ARTA guidelines. The classification determines the maximum processing time allowed. USM Agapay automatically tracks compliance and identifies any breaches so offices can take corrective action.',
                'category' => 'ARTA',
                'sort_order' => 2,
            ],

            // ── Technical ───────────────────────────────────────
            [
                'question' => 'Why am I not receiving notifications?',
                'answer' => 'Check your notification settings in your profile page. Ensure that your email address is correct and that browser notifications are enabled. You can also check the Notifications page in the system to view all your recent notifications.',
                'category' => 'Technical',
                'sort_order' => 1,
            ],
            [
                'question' => 'What browsers are supported?',
                'answer' => 'USM Agapay supports the latest versions of Google Chrome, Mozilla Firefox, Microsoft Edge, and Safari. For the best experience, please keep your browser up to date.',
                'category' => 'Technical',
                'sort_order' => 2,
            ],
            [
                'question' => 'Who can I contact for technical support?',
                'answer' => 'For technical issues or questions not covered in the FAQ, please contact the USM IT Support team through the Help & Support page. You can also email the support team directly using the contact information provided on the support page.',
                'category' => 'Technical',
                'sort_order' => 3,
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
