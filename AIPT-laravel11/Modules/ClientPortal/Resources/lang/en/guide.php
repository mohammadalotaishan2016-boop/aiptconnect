<?php

return [
    'title' => 'How to use the portal',
    'lead' => 'A short tour of every page. Start at the top and open a page when you are ready.',
    'contents' => 'Contents',
    'open_page' => 'Open this page',
    'sign_in_to_open' => 'Sign in to open',
    'not_open' => 'This page appears in your menu only when the firm has opened it for your account.',
    'read_guide' => 'Read the guide',
    'menu' => 'Guide',
    'sections' => [
        'signin' => [
            'title' => 'Sign in',
            'summary' => 'Use the account the firm created for you.',
            'points' => [
                'Enter the email or username, then the password.',
                'Remember me keeps you signed in on this computer.',
                'Forgot password sends a reset link to your email. Open the link and choose a new password of at least 8 characters.',
            ],
        ],
        'language' => [
            'title' => 'Language',
            'summary' => 'The language list is in the top bar, and again on your profile.',
            'points' => [
                'Chinese, Arabic, and English change the menus, labels, and messages.',
                'Arabic is laid out from right to left.',
                'Every other language can be saved on your profile. Those pages stay in English until a translation is added.',
            ],
        ],
        'profile' => [
            'title' => 'Your profile, once',
            'summary' => 'The first sign-in stops here until four Power of Attorney details are saved.',
            'points' => [
                'Enter the applicant name, the applicant address, the legal representative name, and the title.',
                'These details are saved once and used on every Power of Attorney. You will not type them again.',
                'The username and email stay as the firm set them.',
                'You can upload a company logo and change your password on the same page.',
                'The first save takes you to the dashboard. Later changes stay on this page.',
            ],
        ],
        'dashboard' => [
            'title' => 'Dashboard',
            'summary' => 'This is the home page after you sign in.',
            'points' => [
                'The numbers are your trademarks, patents, cases, and unread notifications.',
                'A department the firm has not opened does not appear in the menu.',
                'Recent items are listed under the numbers. Open one, or use the menu.',
            ],
        ],
        'trademarks' => [
            'title' => 'Trademarks',
            'summary' => 'Only the marks linked to your account are listed.',
            'points' => [
                'Search by name, AIPT reference, or filing number, and filter by status.',
                'Each card shows the logo, filing details, class, and renewal date when we have them.',
                'Open a mark for the register number, your client reference, and the status dates.',
                'Add a note on that page. The file name under the note opens the attachment.',
            ],
        ],
        'patents' => [
            'title' => 'Patents',
            'summary' => 'The list is your patent applications.',
            'points' => [
                'Search by title or reference, and filter by status.',
                'Open a patent for the PCT number and date, and the next annual fee when one is due.',
                'Sub-applications show the country filings linked to that application.',
                'Notes and their files are on the same page.',
            ],
        ],
        'cases' => [
            'title' => 'Cases',
            'summary' => 'These are your litigation matters.',
            'points' => [
                'Each card shows the case number, the filing date, and the next procedure date when one is set.',
                'Open a case for the closing date, the description, and the court hearings.',
                'Add a note, or open an attached file, from the same page.',
            ],
        ],
        'statements' => [
            'title' => 'Statements',
            'summary' => 'Invoices and account statements for your matters.',
            'points' => [
                'Search by statement number.',
                'Open a statement to see the period, the opening balance, and each line.',
                'Download PDF saves a copy of that statement.',
            ],
        ],
        'poa' => [
            'title' => 'Power of Attorney',
            'summary' => 'Create a document from the details already saved on your profile.',
            'points' => [
                'You do not enter the applicant again. The name, address, representative, and title come from your profile.',
                'Choose the type and the template. For a signed or draft document, choose the countries and then the agents.',
                'Atty. Mohammad Saleh Al-Otaishan is included and cannot be removed. You can add other agents.',
                'For a legalized document, choose the country template. The agents come from that template.',
                'Choose the subject matters, the actions, and the legal powers, then set the duration. The preview on the right updates as you go.',
                'Generate the document. On the next page, download the PDF in English, Arabic, or both.',
                'To sign, draw on the page and save. A saved signature can be included in the PDF. A draft can be downloaded, and it cannot be signed.',
            ],
        ],
        'notes' => [
            'title' => 'Notes',
            'summary' => 'Every note, in one list.',
            'points' => [
                'Filter by type, status, and priority.',
                'Add a general note from this page. On a trademark, patent, or case, the note is tied to that item.',
                'Attach PDF, Word, or image files, up to 10 MB each.',
                'The file name under the note opens that file.',
            ],
        ],
        'updates' => [
            'title' => 'Updates',
            'summary' => 'Announcements the firm sends to your account.',
            'points' => [
                'An update can be for you alone, for a group of clients, or for every client.',
                'When confirmation is required, a window stays open until you tick that you understand it and confirm.',
                'You can reopen past updates from Updates in the menu.',
            ],
        ],
        'help' => [
            'title' => 'Notifications and help',
            'summary' => 'How to leave, and how to reach the firm.',
            'points' => [
                'The bell shows unread notifications.',
                'Your name menu opens your profile and signs you out.',
                'If the firm enabled WhatsApp for your account, the green button opens a chat.',
                'The footer has the firm email and the telephone numbers in Riyadh.',
            ],
        ],
    ],
];
