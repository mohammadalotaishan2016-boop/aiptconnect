<!-- Tutorial Overlay System - Production Ready -->
<div class="tutorial-overlay" id="tutorial-overlay" style="display: none;" role="dialog" aria-labelledby="tutorial-title" aria-describedby="tutorial-description">
    <div class="highlight-box" id="highlight-box" aria-hidden="true"></div>
    <div class="highlight-tooltip" id="highlight-tooltip" role="tooltip">
        <div class="tooltip-content">
            <h6 id="tutorial-title"></h6>
            <p id="tutorial-description"></p>
            <div class="tooltip-actions">
                <button class="btn btn-sm btn-secondary" onclick="tutorialPrevious()" id="tutorial-prev" aria-label="Previous step">Previous</button>
                <button class="btn btn-sm btn-primary" onclick="tutorialNext()" id="tutorial-next" aria-label="Next step">Next</button>
                <button class="btn btn-sm btn-outline-danger" onclick="tutorialClose()" id="tutorial-close" aria-label="Close tutorial">Close</button>
            </div>
        </div>
        <div class="tooltip-arrow" aria-hidden="true"></div>
    </div>
</div>

<style>
:root {
    --tutorial-z-index: 9999;
    --tutorial-highlight-color: #2196f3;
    --tutorial-bg-overlay: rgba(0, 0, 0, 0.7);
    --tutorial-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
}

.tutorial-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: var(--tutorial-bg-overlay);
    z-index: var(--tutorial-z-index);
    pointer-events: auto;
}

.highlight-box {
    position: absolute;
    border: 3px solid var(--tutorial-highlight-color);
    border-radius: 8px;
    background: rgba(33, 150, 243, 0.1);
    box-shadow: 0 0 20px rgba(33, 150, 243, 0.5);
    transition: all 0.3s ease;
    pointer-events: none;
}

.highlight-tooltip {
    position: absolute;
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: var(--tutorial-shadow);
    max-width: 400px;
    z-index: calc(var(--tutorial-z-index) + 1);
    pointer-events: auto;
}

.tooltip-arrow {
    position: absolute;
    width: 0;
    height: 0;
    border-left: 12px solid transparent;
    border-right: 12px solid transparent;
    border-top: 12px solid white;
    bottom: -12px;
    left: 50%;
    transform: translateX(-50%);
}

.tooltip-title {
    font-weight: 600;
    color: #495057;
    margin-bottom: 0.75rem;
    font-size: 1.1rem;
}

.tooltip-description {
    color: #6c757d;
    margin-bottom: 1rem;
    font-size: 0.95rem;
    line-height: 1.5;
}

.tooltip-actions {
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
}

.tooltip-actions .btn {
    font-size: 0.8rem;
    padding: 0.375rem 0.75rem;
}

.tutorial-step-indicator {
    position: fixed;
    top: 20px;
    right: 20px;
    background: var(--tutorial-highlight-color);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    z-index: calc(var(--tutorial-z-index) + 2);
    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.3);
}

@keyframes tutorial-pulse {
    0% { box-shadow: 0 0 0 0 rgba(33, 150, 243, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(33, 150, 243, 0); }
    100% { box-shadow: 0 0 0 0 rgba(33, 150, 243, 0); }
}

.highlight-box.pulse {
    animation: tutorial-pulse 2s infinite;
}

/* Focus styles for accessibility */
.tutorial-overlay:focus-within .highlight-tooltip {
    outline: 2px solid var(--tutorial-highlight-color);
    outline-offset: 2px;
}

/* Responsive design */
@media (max-width: 768px) {
    .highlight-tooltip {
        max-width: 90%;
        margin: 0 5%;
    }
    
    .tooltip-actions {
        flex-direction: column;
    }
    
    .tooltip-actions .btn {
        width: 100%;
        margin-bottom: 0.25rem;
    }
}
</style>

<script>
(function() {
    'use strict';
    
    // Tutorial state management
    const TutorialState = {
        steps: [],
        currentStep: 0,
        isActive: false,
        cachedElements: {},
        eventListeners: []
    };
    
    // Error handling utility
    function handleError(error, context) {
        console.error('Tutorial Error [' + context + ']:', error);
        return false;
    }
    
    // DOM element caching
    function getCachedElement(id) {
        if (!TutorialState.cachedElements[id]) {
            try {
                TutorialState.cachedElements[id] = document.getElementById(id);
            } catch (error) {
                handleError(error, 'getCachedElement');
                return null;
            }
        }
        return TutorialState.cachedElements[id];
    }

// Initialize tutorial overlay
function initTutorialOverlay() {
        try {
            if (!getCachedElement('tutorial-overlay')) {
        const overlay = document.createElement('div');
                overlay.innerHTML = document.getElementById('tutorial-overlay-template')?.innerHTML || '';
        document.body.appendChild(overlay.firstElementChild);
                TutorialState.cachedElements = {};
            }
        } catch (error) {
            handleError(error, 'initTutorialOverlay');
    }
}

// Start tutorial with steps
function startTutorial(steps) {
        try {
            if (!Array.isArray(steps) || steps.length === 0) {
                console.warn('Tutorial: No valid steps provided');
                return;
            }
            
            TutorialState.steps = steps;
            TutorialState.currentStep = 0;
            TutorialState.isActive = true;
    
    initTutorialOverlay();
    showTutorialStep(0);
            addStepIndicator();
            
            // Focus management for accessibility
            const overlay = getCachedElement('tutorial-overlay');
            if (overlay) {
                overlay.focus();
            }
        } catch (error) {
            handleError(error, 'startTutorial');
        }
}

// Show specific tutorial step
function showTutorialStep(stepIndex) {
        try {
            if (stepIndex < 0 || stepIndex >= TutorialState.steps.length) {
        closeTutorial();
        return;
    }
    
            const step = TutorialState.steps[stepIndex];
            const overlay = getCachedElement('tutorial-overlay');
            const highlightBox = getCachedElement('highlight-box');
            const tooltip = getCachedElement('highlight-tooltip');
            const tooltipTitle = getCachedElement('tutorial-title');
            const tooltipDescription = getCachedElement('tutorial-description');
            
            if (!overlay || !highlightBox || !tooltip || !tooltipTitle || !tooltipDescription) {
                console.warn('Tutorial: Required elements not found');
                return;
            }
    
    // Show overlay
    overlay.style.display = 'block';
    
    // Find target element
    const targetElement = document.querySelector(step.selector);
    
    if (targetElement) {
        // Calculate position and size
        const rect = targetElement.getBoundingClientRect();
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const scrollLeft = window.pageXOffset || document.documentElement.scrollLeft;
        
        // Position highlight box
        highlightBox.style.left = (rect.left + scrollLeft - 5) + 'px';
        highlightBox.style.top = (rect.top + scrollTop - 5) + 'px';
        highlightBox.style.width = (rect.width + 10) + 'px';
        highlightBox.style.height = (rect.height + 10) + 'px';
                highlightBox.style.display = 'block';
        
        // Add pulse animation
        highlightBox.classList.add('pulse');
        
        // Position tooltip
        const tooltipRect = tooltip.getBoundingClientRect();
        let tooltipLeft = rect.left + (rect.width / 2) - (tooltipRect.width / 2);
        let tooltipTop = rect.top - tooltipRect.height - 20;
        
        // Adjust if tooltip goes off screen
        if (tooltipLeft < 10) tooltipLeft = 10;
        if (tooltipLeft + tooltipRect.width > window.innerWidth - 10) {
            tooltipLeft = window.innerWidth - tooltipRect.width - 10;
        }
        if (tooltipTop < 10) {
            tooltipTop = rect.bottom + 20;
                    const arrow = tooltip.querySelector('.tooltip-arrow');
                    if (arrow) {
                        arrow.style.transform = 'translateX(-50%) rotate(180deg)';
                        arrow.style.top = '-12px';
                        arrow.style.bottom = 'auto';
                    }
        } else {
                    const arrow = tooltip.querySelector('.tooltip-arrow');
                    if (arrow) {
                        arrow.style.transform = 'translateX(-50%)';
                        arrow.style.top = 'auto';
                        arrow.style.bottom = '-12px';
                    }
        }
        
        tooltip.style.left = tooltipLeft + 'px';
        tooltip.style.top = tooltipTop + 'px';
        
        // Update tooltip content
        tooltipTitle.textContent = step.title;
        tooltipDescription.textContent = step.description;
        
        // Update step indicator
                updateStepIndicator(stepIndex + 1, TutorialState.steps.length);
        
        // Scroll to element if needed
        targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
        // Element not found, show general tooltip
        tooltip.style.left = '50%';
        tooltip.style.top = '50%';
        tooltip.style.transform = 'translate(-50%, -50%)';
        tooltipTitle.textContent = step.title;
        tooltipDescription.textContent = step.description;
        highlightBox.style.display = 'none';
            }
        } catch (error) {
            handleError(error, 'showTutorialStep');
    }
}

// Next tutorial step
function tutorialNext() {
        try {
            TutorialState.currentStep++;
            showTutorialStep(TutorialState.currentStep);
        } catch (error) {
            handleError(error, 'tutorialNext');
        }
}

// Previous tutorial step
function tutorialPrevious() {
        try {
            TutorialState.currentStep--;
            showTutorialStep(TutorialState.currentStep);
        } catch (error) {
            handleError(error, 'tutorialPrevious');
        }
}

// Close tutorial
function tutorialClose() {
        try {
            const overlay = getCachedElement('tutorial-overlay');
    if (overlay) {
        overlay.style.display = 'none';
    }
            TutorialState.isActive = false;
    removeStepIndicator();
            
            // Clean up event listeners
            TutorialState.eventListeners.forEach(cleanup => cleanup());
            TutorialState.eventListeners = [];
            
            // Clear cache
            TutorialState.cachedElements = {};
        } catch (error) {
            handleError(error, 'tutorialClose');
        }
}

// Add step indicator
function addStepIndicator() {
        try {
    const indicator = document.createElement('div');
    indicator.id = 'tutorial-step-indicator';
    indicator.className = 'tutorial-step-indicator';
            indicator.setAttribute('aria-live', 'polite');
    document.body.appendChild(indicator);
        } catch (error) {
            handleError(error, 'addStepIndicator');
        }
}

// Update step indicator
function updateStepIndicator(current, total) {
        try {
            const indicator = getCachedElement('tutorial-step-indicator');
    if (indicator) {
        indicator.textContent = `Step ${current} of ${total}`;
            }
        } catch (error) {
            handleError(error, 'updateStepIndicator');
    }
}

// Remove step indicator
function removeStepIndicator() {
        try {
            const indicator = getCachedElement('tutorial-step-indicator');
    if (indicator) {
        indicator.remove();
            }
        } catch (error) {
            handleError(error, 'removeStepIndicator');
    }
}

// Keyboard navigation
    function setupKeyboardNavigation() {
        const keyboardHandler = function(e) {
            if (!TutorialState.isActive) return;
    
            try {
    switch(e.key) {
        case 'ArrowRight':
        case ' ':
            e.preventDefault();
            tutorialNext();
            break;
        case 'ArrowLeft':
            e.preventDefault();
            tutorialPrevious();
            break;
        case 'Escape':
            e.preventDefault();
            tutorialClose();
            break;
    }
            } catch (error) {
                handleError(error, 'keyboardHandler');
            }
        };
        
        document.addEventListener('keydown', keyboardHandler);
        TutorialState.eventListeners.push(() => {
            document.removeEventListener('keydown', keyboardHandler);
        });
    }
    
    // Comprehensive tutorial configuration
    const TUTORIAL_CONFIG = {
        'cases.index': [
            {
                selector: '.content-header h1',
                title: 'Cases Dashboard',
                description: 'Welcome to the Cases Management Dashboard. This is your central hub for managing all litigation cases. From here you can view, create, edit, and track all your legal cases.'
            },
            {
                selector: '.dataTables_wrapper',
                title: 'Cases Data Table',
                description: 'This table displays all your litigation cases with key information including case number, title, client, status, and filing date. You can sort by any column, search for specific cases, and filter by various criteria.'
            },
            {
                selector: '.dataTables_filter input',
                title: 'Search Cases',
                description: 'Use this search box to quickly find specific cases by case number, title, client name, or any other visible field. The search is real-time and works across all columns.'
            },
            {
                selector: '.dataTables_length select',
                title: 'Records Per Page',
                description: 'Choose how many cases to display per page (10, 25, 50, or 100). This helps you manage large lists of cases more efficiently.'
            },
            {
                selector: '.btn-primary',
                title: 'Add New Case',
                description: 'Click this button to create a new litigation case. You\'ll be taken to a comprehensive form where you can enter all case details including client information, case type, and initial procedures.'
            },
            {
                selector: '.table tbody tr:first-child',
                title: 'Case Rows',
                description: 'Each row represents a case. Click on any row to view case details, or use the action buttons to edit, delete, or perform other case-specific operations.'
            },
            {
                selector: '.dataTables_paginate',
                title: 'Pagination Controls',
                description: 'Navigate through multiple pages of cases using these pagination controls. The system will show you the current page and total number of pages.'
            },
            {
                selector: '.dataTables_info',
                title: 'Table Information',
                description: 'This shows you the current range of records being displayed and the total number of cases in the system.'
            }
        ],
        'cases.create': [
            {
                selector: '.content-header h1',
                title: 'Create New Case',
                description: 'This form allows you to create a new litigation case. Fill in all required fields marked with asterisks (*) to ensure proper case documentation.'
            },
            {
                selector: 'form',
                title: 'Case Creation Form',
                description: 'Complete this comprehensive form with all necessary case information. The form is divided into logical sections for better organization and user experience.'
            },
            {
                selector: 'input[name="title"]',
                title: 'Case Title',
                description: 'Enter a descriptive title for your case. This should clearly identify the case and be easily searchable in the future.'
            },
            {
                selector: 'input[name="case_number"]',
                title: 'Case Number',
                description: 'Enter the official case number assigned by the court or your internal numbering system. This must be unique.'
            },
            {
                selector: 'select[name="client_id"]',
                title: 'Client Selection',
                description: 'Select the client associated with this case from the dropdown. If the client doesn\'t exist, you can add them first from the Clients section.'
            },
            {
                selector: 'select[name="attorney_id"]',
                title: 'Assigned Attorney',
                description: 'Choose the attorney responsible for this case. This helps with case assignment and workload management.'
            },
            {
                selector: 'select[name="case_type"]',
                title: 'Case Type',
                description: 'Select the type of litigation case (e.g., Civil, Criminal, Commercial, etc.). This helps categorize and filter cases.'
            },
            {
                selector: 'input[name="filing_date"]',
                title: 'Filing Date',
                description: 'Enter the date when the case was filed with the court. This is important for deadline tracking and case aging.'
            },
            {
                selector: 'textarea[name="description"]',
                title: 'Case Description',
                description: 'Provide a detailed description of the case, including key facts, legal issues, and any other relevant information.'
            },
            {
                selector: '.btn_submit',
                title: 'Save Case',
                description: 'Click this button to save your new case. The system will validate all required fields before saving.'
            }
        ],
        'cases.edit': [
            {
                selector: '.content-header h1',
                title: 'Edit Case',
                description: 'This page allows you to edit an existing litigation case. You can modify any case information, add notes, upload documents, and manage case procedures.'
            },
            {
                selector: '.case-section:first-of-type',
                title: 'Basic Case Information',
                description: 'This section contains the fundamental case details including title, case number, client information, and case type. Update any information as needed.'
            },
            {
                selector: '.procedure-section',
                title: 'Next Procedure Management',
                description: 'Set and manage the next procedure for this case. This is crucial for deadline tracking and ensuring no important dates are missed.'
            },
            {
                selector: 'select[name="procedure_id"]',
                title: 'Procedure Type',
                description: 'Select the type of next procedure (e.g., Hearing, Filing, Response, etc.) from the dropdown menu.'
            },
            {
                selector: 'input[name="next_procedure_date"]',
                title: 'Procedure Due Date',
                description: 'Set the due date for the next procedure. This will be tracked in the system and can trigger reminders.'
            },
            {
                selector: '.file-upload-section',
                title: 'Document Management',
                description: 'Upload and manage case-related documents. You can attach court filings, evidence, correspondence, and other relevant files.'
            },
            {
                selector: '.case-actions',
                title: 'Case Actions',
                description: 'Perform various actions on the case including status updates, deadline management, case closure, and other administrative tasks.'
            },
            {
                selector: '.timeline',
                title: 'Activity Timeline',
                description: 'View a comprehensive timeline of all changes, updates, and activities related to this case. This provides a complete audit trail.'
            },
            {
                selector: '.btn_submit',
                title: 'Save Changes',
                description: 'Click this button to save all your changes to the case. The system will validate the data before saving.'
            }
        ],
        'associates.index': [
            {
                selector: '.content-header h1',
                title: 'Associates Management',
                description: 'This page manages all legal associates in your firm. You can view, add, edit, and manage associate information including contact details, specializations, and case assignments.'
            },
            {
                selector: '.dataTables_wrapper',
                title: 'Associates Table',
                description: 'This table displays all your legal associates with their contact information, specializations, and current case load. You can sort, search, and filter the data.'
            },
            {
                selector: '.btn-primary',
                title: 'Add New Associate',
                description: 'Click this button to add a new legal associate to your firm. You\'ll be able to enter their personal information, qualifications, and specializations.'
            },
            {
                selector: '.table tbody tr:first-child',
                title: 'Associate Records',
                description: 'Each row represents an associate. Click on a row to view details or use action buttons to edit, delete, or manage the associate\'s information.'
            }
        ],
        'associates.create': [
            {
                selector: '.content-header h1',
                title: 'Add New Associate',
                description: 'This form allows you to add a new legal associate to your firm. Complete all required fields to create a comprehensive associate profile.'
            },
            {
                selector: 'input[name="name"]',
                title: 'Associate Name',
                description: 'Enter the full name of the legal associate. This will be used throughout the system for case assignments and reporting.'
            },
            {
                selector: 'input[name="email"]',
                title: 'Email Address',
                description: 'Enter the associate\'s professional email address. This will be used for notifications and communication.'
            },
            {
                selector: 'input[name="phone"]',
                title: 'Phone Number',
                description: 'Enter the associate\'s contact phone number. Include country code if applicable.'
            },
            {
                selector: 'select[name="specialization"]',
                title: 'Legal Specialization',
                description: 'Select the associate\'s area of legal specialization (e.g., Corporate Law, Criminal Law, Family Law, etc.).'
            },
            {
                selector: 'textarea[name="qualifications"]',
                title: 'Qualifications',
                description: 'Enter the associate\'s educational background, certifications, and professional qualifications.'
            }
        ],
        'clients.index': [
            {
                selector: '.content-header h1',
                title: 'Clients Management',
                description: 'This page manages all your clients. You can view client information, case history, contact details, and manage client relationships.'
            },
            {
                selector: '.dataTables_wrapper',
                title: 'Clients Table',
                description: 'This table displays all your clients with their contact information, case count, and current status. Use search and filters to find specific clients.'
            },
            {
                selector: '.btn-primary',
                title: 'Add New Client',
                description: 'Click this button to add a new client to your system. You\'ll be able to enter their personal information, contact details, and case preferences.'
            }
        ],
        'clients.create': [
            {
                selector: '.content-header h1',
                title: 'Add New Client',
                description: 'This form allows you to add a new client to your system. Complete all required fields to create a comprehensive client profile.'
            },
            {
                selector: 'input[name="client_name"]',
                title: 'Client Name',
                description: 'Enter the full name or company name of the client. This will be used for case assignments and reporting.'
            },
            {
                selector: 'input[name="email"]',
                title: 'Email Address',
                description: 'Enter the client\'s email address for communication and notifications.'
            },
            {
                selector: 'input[name="phone"]',
                title: 'Phone Number',
                description: 'Enter the client\'s primary contact phone number.'
            },
            {
                selector: 'textarea[name="address"]',
                title: 'Address',
                description: 'Enter the client\'s complete address including street, city, state, and postal code.'
            }
        ],
        'documents.index': [
            {
                selector: '.content-header h1',
                title: 'Documents Management',
                description: 'This page manages all case-related documents. You can upload, download, organize, and track documents for each case.'
            },
            {
                selector: '.dataTables_wrapper',
                title: 'Documents Table',
                description: 'This table displays all uploaded documents with their names, types, upload dates, and associated cases. You can search and filter by various criteria.'
            },
            {
                selector: '.btn-primary',
                title: 'Upload Document',
                description: 'Click this button to upload a new document. You can attach court filings, evidence, correspondence, and other case-related files.'
            }
        ],
        'documents.create': [
            {
                selector: '.content-header h1',
                title: 'Upload Document',
                description: 'This form allows you to upload a new document to a specific case. Select the case and provide document details.'
            },
            {
                selector: 'select[name="case_id"]',
                title: 'Select Case',
                description: 'Choose the case this document belongs to from the dropdown menu. Only active cases will be shown.'
            },
            {
                selector: 'input[name="document_title"]',
                title: 'Document Title',
                description: 'Enter a descriptive title for the document. This will help you identify it later.'
            },
            {
                selector: 'select[name="document_type"]',
                title: 'Document Type',
                description: 'Select the type of document (e.g., Court Filing, Evidence, Correspondence, Contract, etc.).'
            },
            {
                selector: 'input[name="document_file"]',
                title: 'Choose File',
                description: 'Click to browse and select the file you want to upload. Supported formats include PDF, DOC, DOCX, and images.'
            }
        ],
        'notes.index': [
            {
                selector: '.content-header h1',
                title: 'Notes Management',
                description: 'This page manages all case notes and comments. You can add, edit, and organize notes for better case documentation.'
            },
            {
                selector: '.dataTables_wrapper',
                title: 'Notes Table',
                description: 'This table displays all case notes with their content, authors, creation dates, and associated cases.'
            },
            {
                selector: '.btn-primary',
                title: 'Add Note',
                description: 'Click this button to add a new note to a case. Notes help track important information and case progress.'
            }
        ],
        'notes.create': [
            {
                selector: '.content-header h1',
                title: 'Add Case Note',
                description: 'This form allows you to add a new note to a specific case. Notes help document important information and case progress.'
            },
            {
                selector: 'select[name="case_id"]',
                title: 'Select Case',
                description: 'Choose the case this note belongs to from the dropdown menu.'
            },
            {
                selector: 'input[name="note_title"]',
                title: 'Note Title',
                description: 'Enter a brief title for the note. This helps organize and identify notes quickly.'
            },
            {
                selector: 'textarea[name="note_content"]',
                title: 'Note Content',
                description: 'Enter the detailed content of your note. Include any relevant information about the case, client meetings, or important updates.'
            }
        ],
        'hearing.index': [
            {
                selector: '.content-header h1',
                title: 'Hearings Management',
                description: 'This page manages all court hearings and scheduled events. You can view, add, and manage hearing schedules for your cases.'
            },
            {
                selector: '.dataTables_wrapper',
                title: 'Hearings Table',
                description: 'This table displays all scheduled hearings with dates, times, case information, and court details.'
            },
            {
                selector: '.btn-primary',
                title: 'Schedule Hearing',
                description: 'Click this button to schedule a new hearing for a case. You can set the date, time, and court information.'
            }
        ],
        'hearing.create': [
            {
                selector: '.content-header h1',
                title: 'Schedule Hearing',
                description: 'This form allows you to schedule a new hearing for a case. Complete all required fields to create the hearing record.'
            },
            {
                selector: 'select[name="case_id"]',
                title: 'Select Case',
                description: 'Choose the case for which you want to schedule a hearing.'
            },
            {
                selector: 'input[name="hearing_date"]',
                title: 'Hearing Date',
                description: 'Select the date when the hearing will take place.'
            },
            {
                selector: 'input[name="hearing_time"]',
                title: 'Hearing Time',
                description: 'Enter the time when the hearing is scheduled to begin.'
            },
            {
                selector: 'input[name="court_name"]',
                title: 'Court Name',
                description: 'Enter the name of the court where the hearing will take place.'
            }
        ],
        'reports.li_deadline_index': [
            {
                selector: '.content-header h1',
                title: 'Deadline Reports',
                description: 'This page provides comprehensive reports on case deadlines and upcoming procedures. Use these reports to stay on top of important dates.'
            },
            {
                selector: '.card-body',
                title: 'Report Filters',
                description: 'Use these filters to customize your deadline report. You can filter by date range, case type, attorney, or client.'
            },
            {
                selector: '.btn-primary',
                title: 'Generate Report',
                description: 'Click this button to generate the deadline report based on your selected filters.'
            }
        ]
    };
    
    // Load tutorial steps for current page
    function loadPageTutorial() {
        try {
            const currentPath = window.location.pathname;
            let tutorialKey = '';
            
            // Determine tutorial key based on current path
            if (currentPath.includes('/litigation/cases/index') || currentPath.includes('/litigation/cases')) {
                tutorialKey = 'cases.index';
            } else if (currentPath.includes('/cases/create') || currentPath.includes('/cases/add')) {
                tutorialKey = 'cases.create';
            } else if (currentPath.includes('/cases/') && currentPath.includes('/edit')) {
                tutorialKey = 'cases.edit';
            } else if (currentPath.includes('/associates/index')) {
                tutorialKey = 'associates.index';
            } else if (currentPath.includes('/associates/create') || currentPath.includes('/associates/add')) {
                tutorialKey = 'associates.create';
            } else if (currentPath.includes('/clients/index')) {
                tutorialKey = 'clients.index';
            } else if (currentPath.includes('/clients/create') || currentPath.includes('/clients/add')) {
                tutorialKey = 'clients.create';
            } else if (currentPath.includes('/documents/index')) {
                tutorialKey = 'documents.index';
            } else if (currentPath.includes('/documents/create') || currentPath.includes('/documents/add')) {
                tutorialKey = 'documents.create';
            } else if (currentPath.includes('/notes/index')) {
                tutorialKey = 'notes.index';
            } else if (currentPath.includes('/notes/create') || currentPath.includes('/notes/add')) {
                tutorialKey = 'notes.create';
            } else if (currentPath.includes('/hearing/index')) {
                tutorialKey = 'hearing.index';
            } else if (currentPath.includes('/hearing/create') || currentPath.includes('/hearing/add')) {
                tutorialKey = 'hearing.create';
            } else if (currentPath.includes('/reports/li_deadline_index')) {
                tutorialKey = 'reports.li_deadline_index';
            }
            
            // Load tutorial steps from configuration
            if (tutorialKey && TUTORIAL_CONFIG[tutorialKey]) {
                startTutorial(TUTORIAL_CONFIG[tutorialKey]);
            } else {
                // Fallback to basic tutorial
                const steps = [
                    {
                        selector: '.content-header h1',
                        title: 'Page Overview',
                        description: 'This is a page in the Litigation Management System. Use the navigation menu to access different features and sections.'
                    },
                    {
                        selector: '.btn-primary',
                        title: 'Primary Action',
                        description: 'This button represents the main action available on this page. Click it to perform the primary function.'
                    }
                ];
                startTutorial(steps);
            }
        } catch (error) {
            handleError(error, 'loadPageTutorial');
        }
    }
    
    // Initialize on DOM ready
    function init() {
        try {
            setupKeyboardNavigation();
            
            // Auto-start tutorial if URL parameter is present
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('tutorial') === 'start') {
                loadPageTutorial();
            }
        } catch (error) {
            handleError(error, 'init');
        }
    }
    
    // Expose global functions
    window.startTutorial = startTutorial;
    window.tutorialNext = tutorialNext;
    window.tutorialPrevious = tutorialPrevious;
    window.tutorialClose = tutorialClose;
    window.startPageTutorial = loadPageTutorial;
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>