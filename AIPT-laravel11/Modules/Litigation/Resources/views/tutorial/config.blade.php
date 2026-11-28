<?php
/**
 * Comprehensive Tutorial Configuration for Litigation Module
 * This file contains detailed tutorial steps for all blade files
 */

return [
    // Cases Management Tutorials
    'cases.index' => [
        'title' => 'Cases Dashboard Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Cases Dashboard',
                'description' => 'Welcome to the Cases Management Dashboard. This is your central hub for managing all litigation cases. From here you can view, create, edit, and track all your legal cases.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Cases Data Table',
                'description' => 'This table displays all your litigation cases with key information including case number, title, client, status, and filing date. You can sort by any column, search for specific cases, and filter by various criteria.'
            ],
            [
                'selector' => '.dataTables_filter input',
                'title' => 'Search Cases',
                'description' => 'Use this search box to quickly find specific cases by case number, title, client name, or any other visible field. The search is real-time and works across all columns.'
            ],
            [
                'selector' => '.dataTables_length select',
                'title' => 'Records Per Page',
                'description' => 'Choose how many cases to display per page (10, 25, 50, or 100). This helps you manage large lists of cases more efficiently.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Add New Case',
                'description' => 'Click this button to create a new litigation case. You\'ll be taken to a comprehensive form where you can enter all case details including client information, case type, and initial procedures.'
            ],
            [
                'selector' => '.table tbody tr:first-child',
                'title' => 'Case Rows',
                'description' => 'Each row represents a case. Click on any row to view case details, or use the action buttons to edit, delete, or perform other case-specific operations.'
            ],
            [
                'selector' => '.dataTables_paginate',
                'title' => 'Pagination Controls',
                'description' => 'Navigate through multiple pages of cases using these pagination controls. The system will show you the current page and total number of pages.'
            ],
            [
                'selector' => '.dataTables_info',
                'title' => 'Table Information',
                'description' => 'This shows you the current range of records being displayed and the total number of cases in the system.'
            ]
        ]
    ],
    
    'cases.create' => [
        'title' => 'Create New Case Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Create New Case',
                'description' => 'This form allows you to create a new litigation case. Fill in all required fields marked with asterisks (*) to ensure proper case documentation.'
            ],
            [
                'selector' => 'form',
                'title' => 'Case Creation Form',
                'description' => 'Complete this comprehensive form with all necessary case information. The form is divided into logical sections for better organization and user experience.'
            ],
            [
                'selector' => 'input[name="title"]',
                'title' => 'Case Title',
                'description' => 'Enter a descriptive title for your case. This should clearly identify the case and be easily searchable in the future.'
            ],
            [
                'selector' => 'input[name="case_number"]',
                'title' => 'Case Number',
                'description' => 'Enter the official case number assigned by the court or your internal numbering system. This must be unique.'
            ],
            [
                'selector' => 'select[name="client_id"]',
                'title' => 'Client Selection',
                'description' => 'Select the client associated with this case from the dropdown. If the client doesn\'t exist, you can add them first from the Clients section.'
            ],
            [
                'selector' => 'select[name="attorney_id"]',
                'title' => 'Assigned Attorney',
                'description' => 'Choose the attorney responsible for this case. This helps with case assignment and workload management.'
            ],
            [
                'selector' => 'select[name="case_type"]',
                'title' => 'Case Type',
                'description' => 'Select the type of litigation case (e.g., Civil, Criminal, Commercial, etc.). This helps categorize and filter cases.'
            ],
            [
                'selector' => 'input[name="filing_date"]',
                'title' => 'Filing Date',
                'description' => 'Enter the date when the case was filed with the court. This is important for deadline tracking and case aging.'
            ],
            [
                'selector' => 'textarea[name="description"]',
                'title' => 'Case Description',
                'description' => 'Provide a detailed description of the case, including key facts, legal issues, and any other relevant information.'
            ],
            [
                'selector' => '.btn_submit',
                'title' => 'Save Case',
                'description' => 'Click this button to save your new case. The system will validate all required fields before saving.'
            ]
        ]
    ],
    
    'cases.edit' => [
        'title' => 'Edit Case Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Edit Case',
                'description' => 'This page allows you to edit an existing litigation case. You can modify any case information, add notes, upload documents, and manage case procedures.'
            ],
            [
                'selector' => '.case-section:first-of-type',
                'title' => 'Basic Case Information',
                'description' => 'This section contains the fundamental case details including title, case number, client information, and case type. Update any information as needed.'
            ],
            [
                'selector' => '.procedure-section',
                'title' => 'Next Procedure Management',
                'description' => 'Set and manage the next procedure for this case. This is crucial for deadline tracking and ensuring no important dates are missed.'
            ],
            [
                'selector' => 'select[name="procedure_id"]',
                'title' => 'Procedure Type',
                'description' => 'Select the type of next procedure (e.g., Hearing, Filing, Response, etc.) from the dropdown menu.'
            ],
            [
                'selector' => 'input[name="next_procedure_date"]',
                'title' => 'Procedure Due Date',
                'description' => 'Set the due date for the next procedure. This will be tracked in the system and can trigger reminders.'
            ],
            [
                'selector' => '.file-upload-section',
                'title' => 'Document Management',
                'description' => 'Upload and manage case-related documents. You can attach court filings, evidence, correspondence, and other relevant files.'
            ],
            [
                'selector' => '.case-actions',
                'title' => 'Case Actions',
                'description' => 'Perform various actions on the case including status updates, deadline management, case closure, and other administrative tasks.'
            ],
            [
                'selector' => '.timeline',
                'title' => 'Activity Timeline',
                'description' => 'View a comprehensive timeline of all changes, updates, and activities related to this case. This provides a complete audit trail.'
            ],
            [
                'selector' => '.btn_submit',
                'title' => 'Save Changes',
                'description' => 'Click this button to save all your changes to the case. The system will validate the data before saving.'
            ]
        ]
    ],
    
    // Associates Management Tutorials
    'associates.index' => [
        'title' => 'Associates Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Associates Management',
                'description' => 'This page manages all legal associates in your firm. You can view, add, edit, and manage associate information including contact details, specializations, and case assignments.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Associates Table',
                'description' => 'This table displays all your legal associates with their contact information, specializations, and current case load. You can sort, search, and filter the data.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Add New Associate',
                'description' => 'Click this button to add a new legal associate to your firm. You\'ll be able to enter their personal information, qualifications, and specializations.'
            ],
            [
                'selector' => '.table tbody tr:first-child',
                'title' => 'Associate Records',
                'description' => 'Each row represents an associate. Click on a row to view details or use action buttons to edit, delete, or manage the associate\'s information.'
            ]
        ]
    ],
    
    'associates.create' => [
        'title' => 'Add New Associate Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Add New Associate',
                'description' => 'This form allows you to add a new legal associate to your firm. Complete all required fields to create a comprehensive associate profile.'
            ],
            [
                'selector' => 'input[name="name"]',
                'title' => 'Associate Name',
                'description' => 'Enter the full name of the legal associate. This will be used throughout the system for case assignments and reporting.'
            ],
            [
                'selector' => 'input[name="email"]',
                'title' => 'Email Address',
                'description' => 'Enter the associate\'s professional email address. This will be used for notifications and communication.'
            ],
            [
                'selector' => 'input[name="phone"]',
                'title' => 'Phone Number',
                'description' => 'Enter the associate\'s contact phone number. Include country code if applicable.'
            ],
            [
                'selector' => 'select[name="specialization"]',
                'title' => 'Legal Specialization',
                'description' => 'Select the associate\'s area of legal specialization (e.g., Corporate Law, Criminal Law, Family Law, etc.).'
            ],
            [
                'selector' => 'textarea[name="qualifications"]',
                'title' => 'Qualifications',
                'description' => 'Enter the associate\'s educational background, certifications, and professional qualifications.'
            ]
        ]
    ],
    
    // Clients Management Tutorials
    'clients.index' => [
        'title' => 'Clients Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Clients Management',
                'description' => 'This page manages all your clients. You can view client information, case history, contact details, and manage client relationships.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Clients Table',
                'description' => 'This table displays all your clients with their contact information, case count, and current status. Use search and filters to find specific clients.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Add New Client',
                'description' => 'Click this button to add a new client to your system. You\'ll be able to enter their personal information, contact details, and case preferences.'
            ]
        ]
    ],
    
    'clients.create' => [
        'title' => 'Add New Client Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Add New Client',
                'description' => 'This form allows you to add a new client to your system. Complete all required fields to create a comprehensive client profile.'
            ],
            [
                'selector' => 'input[name="client_name"]',
                'title' => 'Client Name',
                'description' => 'Enter the full name or company name of the client. This will be used for case assignments and reporting.'
            ],
            [
                'selector' => 'input[name="email"]',
                'title' => 'Email Address',
                'description' => 'Enter the client\'s email address for communication and notifications.'
            ],
            [
                'selector' => 'input[name="phone"]',
                'title' => 'Phone Number',
                'description' => 'Enter the client\'s primary contact phone number.'
            ],
            [
                'selector' => 'textarea[name="address"]',
                'title' => 'Address',
                'description' => 'Enter the client\'s complete address including street, city, state, and postal code.'
            ]
        ]
    ],
    
    // Documents Management Tutorials
    'documents.index' => [
        'title' => 'Documents Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Documents Management',
                'description' => 'This page manages all case-related documents. You can upload, download, organize, and track documents for each case.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Documents Table',
                'description' => 'This table displays all uploaded documents with their names, types, upload dates, and associated cases. You can search and filter by various criteria.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Upload Document',
                'description' => 'Click this button to upload a new document. You can attach court filings, evidence, correspondence, and other case-related files.'
            ]
        ]
    ],
    
    'documents.create' => [
        'title' => 'Upload Document Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Upload Document',
                'description' => 'This form allows you to upload a new document to a specific case. Select the case and provide document details.'
            ],
            [
                'selector' => 'select[name="case_id"]',
                'title' => 'Select Case',
                'description' => 'Choose the case this document belongs to from the dropdown menu. Only active cases will be shown.'
            ],
            [
                'selector' => 'input[name="document_title"]',
                'title' => 'Document Title',
                'description' => 'Enter a descriptive title for the document. This will help you identify it later.'
            ],
            [
                'selector' => 'select[name="document_type"]',
                'title' => 'Document Type',
                'description' => 'Select the type of document (e.g., Court Filing, Evidence, Correspondence, Contract, etc.).'
            ],
            [
                'selector' => 'input[name="document_file"]',
                'title' => 'Choose File',
                'description' => 'Click to browse and select the file you want to upload. Supported formats include PDF, DOC, DOCX, and images.'
            ]
        ]
    ],
    
    // Notes Management Tutorials
    'notes.index' => [
        'title' => 'Notes Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Notes Management',
                'description' => 'This page manages all case notes and comments. You can add, edit, and organize notes for better case documentation.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Notes Table',
                'description' => 'This table displays all case notes with their content, authors, creation dates, and associated cases.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Add Note',
                'description' => 'Click this button to add a new note to a case. Notes help track important information and case progress.'
            ]
        ]
    ],
    
    'notes.create' => [
        'title' => 'Add Case Note Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Add Case Note',
                'description' => 'This form allows you to add a new note to a specific case. Notes help document important information and case progress.'
            ],
            [
                'selector' => 'select[name="case_id"]',
                'title' => 'Select Case',
                'description' => 'Choose the case this note belongs to from the dropdown menu.'
            ],
            [
                'selector' => 'input[name="note_title"]',
                'title' => 'Note Title',
                'description' => 'Enter a brief title for the note. This helps organize and identify notes quickly.'
            ],
            [
                'selector' => 'textarea[name="note_content"]',
                'title' => 'Note Content',
                'description' => 'Enter the detailed content of your note. Include any relevant information about the case, client meetings, or important updates.'
            ]
        ]
    ],
    
    // Hearings Management Tutorials
    'hearing.index' => [
        'title' => 'Hearings Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Hearings Management',
                'description' => 'This page manages all court hearings and scheduled events. You can view, add, and manage hearing schedules for your cases.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Hearings Table',
                'description' => 'This table displays all scheduled hearings with dates, times, case information, and court details.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Schedule Hearing',
                'description' => 'Click this button to schedule a new hearing for a case. You can set the date, time, and court information.'
            ]
        ]
    ],
    
    'hearing.create' => [
        'title' => 'Schedule Hearing Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Schedule Hearing',
                'description' => 'This form allows you to schedule a new hearing for a case. Complete all required fields to create the hearing record.'
            ],
            [
                'selector' => 'select[name="case_id"]',
                'title' => 'Select Case',
                'description' => 'Choose the case for which you want to schedule a hearing.'
            ],
            [
                'selector' => 'input[name="hearing_date"]',
                'title' => 'Hearing Date',
                'description' => 'Select the date when the hearing will take place.'
            ],
            [
                'selector' => 'input[name="hearing_time"]',
                'title' => 'Hearing Time',
                'description' => 'Enter the time when the hearing is scheduled to begin.'
            ],
            [
                'selector' => 'input[name="court_name"]',
                'title' => 'Court Name',
                'description' => 'Enter the name of the court where the hearing will take place.'
            ]
        ]
    ],
    
    // Reports Tutorials
    'reports.li_deadline_index' => [
        'title' => 'Deadline Reports Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Deadline Reports',
                'description' => 'This page provides comprehensive reports on case deadlines and upcoming procedures. Use these reports to stay on top of important dates.'
            ],
            [
                'selector' => '.card-body',
                'title' => 'Report Filters',
                'description' => 'Use these filters to customize your deadline report. You can filter by date range, case type, attorney, or client.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Generate Report',
                'description' => 'Click this button to generate the deadline report based on your selected filters.'
            ]
        ]
    ],
    
    'reports.li_view' => [
        'title' => 'Litigation Reports Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Litigation Reports',
                'description' => 'This page provides various reports on litigation cases including case status, attorney workload, and case progress.'
            ],
            [
                'selector' => '.card-body',
                'title' => 'Report Options',
                'description' => 'Select the type of report you want to generate. Available options include case status reports, attorney workload, and case progress summaries.'
            ]
        ]
    ],
    
    // Procedures Management Tutorials
    'procedures.index' => [
        'title' => 'Procedures Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Procedures Management',
                'description' => 'This page manages all legal procedures and process types. You can add, edit, and organize different types of legal procedures.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Procedures Table',
                'description' => 'This table displays all available legal procedures with their names, descriptions, and typical durations.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Add Procedure',
                'description' => 'Click this button to add a new legal procedure type to the system.'
            ]
        ]
    ],
    
    'procedures.create' => [
        'title' => 'Add New Procedure Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Add New Procedure',
                'description' => 'This form allows you to add a new legal procedure type to the system.'
            ],
            [
                'selector' => 'input[name="procedure_name"]',
                'title' => 'Procedure Name',
                'description' => 'Enter the name of the legal procedure (e.g., Filing, Hearing, Response, etc.).'
            ],
            [
                'selector' => 'textarea[name="description"]',
                'title' => 'Description',
                'description' => 'Provide a detailed description of what this procedure involves and when it\'s typically used.'
            ]
        ]
    ],
    
    // Methods Management Tutorials
    'methodes.index' => [
        'title' => 'Methods Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Methods Management',
                'description' => 'This page manages different legal methods and approaches used in litigation cases.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Methods Table',
                'description' => 'This table displays all available legal methods with their names, descriptions, and color coding.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Add Method',
                'description' => 'Click this button to add a new legal method to the system.'
            ]
        ]
    ],
    
    'methodes.create' => [
        'title' => 'Add New Method Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Add New Method',
                'description' => 'This form allows you to add a new legal method to the system.'
            ],
            [
                'selector' => 'input[name="method_name"]',
                'title' => 'Method Name',
                'description' => 'Enter the name of the legal method (e.g., Mediation, Arbitration, Litigation, etc.).'
            ],
            [
                'selector' => 'input[name="color"]',
                'title' => 'Color Code',
                'description' => 'Select a color to represent this method in charts and visualizations.'
            ]
        ]
    ],
    
    // Requirements Management Tutorials
    'requirments.index' => [
        'title' => 'Requirements Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Requirements Management',
                'description' => 'This page manages legal requirements and compliance items for different types of cases.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Requirements Table',
                'description' => 'This table displays all legal requirements with their descriptions, categories, and compliance status.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Add Requirement',
                'description' => 'Click this button to add a new legal requirement to the system.'
            ]
        ]
    ],
    
    'requirments.create' => [
        'title' => 'Add New Requirement Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Add New Requirement',
                'description' => 'This form allows you to add a new legal requirement to the system.'
            ],
            [
                'selector' => 'input[name="requirement_name"]',
                'title' => 'Requirement Name',
                'description' => 'Enter the name of the legal requirement (e.g., Filing Fee, Court Appearance, etc.).'
            ],
            [
                'selector' => 'textarea[name="description"]',
                'title' => 'Description',
                'description' => 'Provide a detailed description of the requirement and its legal basis.'
            ]
        ]
    ],
    
    // Requests Management Tutorials
    'requests.index' => [
        'title' => 'Requests Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Requests Management',
                'description' => 'This page manages client requests and service inquiries for litigation cases.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Requests Table',
                'description' => 'This table displays all client requests with their status, priority, and assigned attorney.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Add Request',
                'description' => 'Click this button to add a new client request to the system.'
            ]
        ]
    ],
    
    'requests.create' => [
        'title' => 'Add New Request Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Add New Request',
                'description' => 'This form allows you to add a new client request to the system.'
            ],
            [
                'selector' => 'select[name="client_id"]',
                'title' => 'Select Client',
                'description' => 'Choose the client making the request from the dropdown menu.'
            ],
            [
                'selector' => 'input[name="request_title"]',
                'title' => 'Request Title',
                'description' => 'Enter a brief title describing the client\'s request.'
            ],
            [
                'selector' => 'textarea[name="request_description"]',
                'title' => 'Request Description',
                'description' => 'Provide detailed information about what the client is requesting.'
            ]
        ]
    ],
    
    // Tickets Management Tutorials
    'tickets.index' => [
        'title' => 'Tickets Management Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Tickets Management',
                'description' => 'This page manages support tickets and service requests related to litigation cases.'
            ],
            [
                'selector' => '.dataTables_wrapper',
                'title' => 'Tickets Table',
                'description' => 'This table displays all support tickets with their status, priority, and resolution information.'
            ],
            [
                'selector' => '.btn-primary',
                'title' => 'Create Ticket',
                'description' => 'Click this button to create a new support ticket for a case or client issue.'
            ]
        ]
    ],
    
    'tickets.create' => [
        'title' => 'Create Support Ticket Tutorial',
        'steps' => [
            [
                'selector' => '.content-header h1',
                'title' => 'Create Support Ticket',
                'description' => 'This form allows you to create a new support ticket for case-related issues or client requests.'
            ],
            [
                'selector' => 'select[name="case_id"]',
                'title' => 'Select Case',
                'description' => 'Choose the case this ticket is related to, or leave blank for general support requests.'
            ],
            [
                'selector' => 'input[name="ticket_title"]',
                'title' => 'Ticket Title',
                'description' => 'Enter a brief title describing the issue or request.'
            ],
            [
                'selector' => 'textarea[name="ticket_description"]',
                'title' => 'Ticket Description',
                'description' => 'Provide detailed information about the issue, including steps to reproduce if applicable.'
            ]
        ]
    ]
];
