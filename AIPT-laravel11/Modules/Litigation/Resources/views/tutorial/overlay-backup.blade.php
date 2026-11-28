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

/* Tutorial step indicator */
.tutorial-step-indicator {
    position: fixed;
    top: 20px;
    right: 20px;
    background: #2196f3;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    z-index: 10001;
    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.3);
}

/* Pulse animation for highlighted elements */
@keyframes tutorial-pulse {
    0% { box-shadow: 0 0 0 0 rgba(33, 150, 243, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(33, 150, 243, 0); }
    100% { box-shadow: 0 0 0 0 rgba(33, 150, 243, 0); }
}

.highlight-box.pulse {
    animation: tutorial-pulse 2s infinite;
}
</style>

<script>
let tutorialSteps = [];
let currentTutorialStep = 0;
let isTutorialActive = false;

// Initialize tutorial overlay
function initTutorialOverlay() {
    // Add overlay to body if not exists
    if (!document.getElementById('tutorial-overlay')) {
        const overlay = document.createElement('div');
        overlay.innerHTML = `
            <div class="tutorial-overlay" id="tutorial-overlay" style="display: none;">
                <div class="highlight-box" id="highlight-box"></div>
                <div class="highlight-tooltip" id="highlight-tooltip">
                    <div class="tooltip-content">
                        <h6 id="tooltip-title"></h6>
                        <p id="tooltip-description"></p>
                        <div class="tooltip-actions">
                            <button class="btn btn-sm btn-primary" onclick="tutorialNext()">Next</button>
                            <button class="btn btn-sm btn-secondary" onclick="tutorialPrevious()">Previous</button>
                            <button class="btn btn-sm btn-outline-danger" onclick="tutorialClose()">Close</button>
                        </div>
                    </div>
                    <div class="tooltip-arrow"></div>
                </div>
            </div>
        `;
        document.body.appendChild(overlay.firstElementChild);
    }
}

// Start tutorial with steps
function startTutorial(steps) {
    tutorialSteps = steps;
    currentTutorialStep = 0;
    isTutorialActive = true;
    
    initTutorialOverlay();
    showTutorialStep(0);
    
    // Add step indicator
    addStepIndicator();
}

// Show specific tutorial step
function showTutorialStep(stepIndex) {
    if (stepIndex < 0 || stepIndex >= tutorialSteps.length) {
        closeTutorial();
        return;
    }
    
    const step = tutorialSteps[stepIndex];
    const overlay = document.getElementById('tutorial-overlay');
    const highlightBox = document.getElementById('highlight-box');
    const tooltip = document.getElementById('highlight-tooltip');
    const tooltipTitle = document.getElementById('tooltip-title');
    const tooltipDescription = document.getElementById('tooltip-description');
    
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
            tooltip.querySelector('.tooltip-arrow').style.transform = 'translateX(-50%) rotate(180deg)';
            tooltip.querySelector('.tooltip-arrow').style.top = '-12px';
            tooltip.querySelector('.tooltip-arrow').style.bottom = 'auto';
        } else {
            tooltip.querySelector('.tooltip-arrow').style.transform = 'translateX(-50%)';
            tooltip.querySelector('.tooltip-arrow').style.top = 'auto';
            tooltip.querySelector('.tooltip-arrow').style.bottom = '-12px';
        }
        
        tooltip.style.left = tooltipLeft + 'px';
        tooltip.style.top = tooltipTop + 'px';
        
        // Update tooltip content
        tooltipTitle.textContent = step.title;
        tooltipDescription.textContent = step.description;
        
        // Update step indicator
        updateStepIndicator(stepIndex + 1, tutorialSteps.length);
        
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
}

// Next tutorial step
function tutorialNext() {
    currentTutorialStep++;
    showTutorialStep(currentTutorialStep);
}

// Previous tutorial step
function tutorialPrevious() {
    currentTutorialStep--;
    showTutorialStep(currentTutorialStep);
}

// Close tutorial
function tutorialClose() {
    const overlay = document.getElementById('tutorial-overlay');
    if (overlay) {
        overlay.style.display = 'none';
    }
    isTutorialActive = false;
    removeStepIndicator();
}

// Add step indicator
function addStepIndicator() {
    const indicator = document.createElement('div');
    indicator.id = 'tutorial-step-indicator';
    indicator.className = 'tutorial-step-indicator';
    document.body.appendChild(indicator);
}

// Update step indicator
function updateStepIndicator(current, total) {
    const indicator = document.getElementById('tutorial-step-indicator');
    if (indicator) {
        indicator.textContent = `Step ${current} of ${total}`;
    }
}

// Remove step indicator
function removeStepIndicator() {
    const indicator = document.getElementById('tutorial-step-indicator');
    if (indicator) {
        indicator.remove();
    }
}

// Keyboard navigation
document.addEventListener('keydown', function(e) {
    if (!isTutorialActive) return;
    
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
});

// Auto-start tutorial if URL parameter is present
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('tutorial') === 'start') {
        // Load tutorial steps for current page
        loadPageTutorial();
    }
});

// Load tutorial steps for current page
function loadPageTutorial() {
    const currentPath = window.location.pathname;
    let steps = [];
    
    // Define tutorial steps for different pages
    if (currentPath.includes('/litigation/cases/index') || currentPath.includes('/litigation/cases')) {
        steps = [
            {
                selector: '.dataTables_wrapper',
                title: 'Cases Table',
                description: 'This table shows all your litigation cases. You can sort columns, search, and filter cases here.'
            },
            {
                selector: '.btn-primary',
                title: 'Add New Case',
                description: 'Click this button to create a new litigation case.'
            },
            {
                selector: '.search-input',
                title: 'Search & Filter',
                description: 'Use the search box and filters to quickly find specific cases.'
            },
            {
                selector: '.table tbody tr',
                title: 'Case Rows',
                description: 'Each row represents a case. Click on a case to view or edit its details.'
            }
        ];
    } else if (currentPath.includes('/cases/create')) {
        steps = [
            {
                selector: 'form',
                title: 'Case Creation Form',
                description: 'Fill in all required fields to create a new litigation case. Fields marked with * are mandatory.'
            },
            {
                selector: '.btn-submit',
                title: 'Save Case',
                description: 'Click here to save your new case after filling all the required details.'
            }
        ];
    } else if (currentPath.includes('/cases/') && currentPath.includes('/edit')) {
        steps = [
            {
                selector: '.case-section:first-of-type',
                title: 'Case Information',
                description: 'This section contains the basic case information including title, case number, and client details.'
            },
            {
                selector: '.procedure-section',
                title: 'Next Procedure',
                description: 'Set the next procedure and its due date for the case. This helps track upcoming deadlines.'
            },
            {
                selector: '.file-upload-section',
                title: 'File Management',
                description: 'Upload and manage case-related documents and files here.'
            },
            {
                selector: '.case-actions',
                title: 'Case Actions',
                description: 'Perform various actions like status updates, deadline management, and case closure.'
            },
            {
                selector: '.timeline',
                title: 'Activity Log',
                description: 'View a comprehensive timeline of all changes and activities related to this case.'
            },
            {
                selector: '.btn_submit',
                title: 'Save Changes',
                description: 'Click here to save all your changes to the case.'
            }
        ];
    } else if (currentPath.includes('/associates')) {
        steps = [
            {
                selector: '.dataTables_wrapper',
                title: 'Associates Table',
                description: 'This table shows all your legal associates. You can manage their information and contact details here.'
            },
            {
                selector: '.btn-primary',
                title: 'Add New Associate',
                description: 'Click this button to add a new legal associate to your system.'
            }
        ];
    } else if (currentPath.includes('/clients')) {
        steps = [
            {
                selector: '.dataTables_wrapper',
                title: 'Clients Table',
                description: 'This table shows all your clients. You can manage their information and case assignments here.'
            },
            {
                selector: '.btn-primary',
                title: 'Add New Client',
                description: 'Click this button to add a new client to your system.'
            }
        ];
    } else if (currentPath.includes('/documents')) {
        steps = [
            {
                selector: '.dataTables_wrapper',
                title: 'Documents Table',
                description: 'This table shows all case-related documents. You can upload, download, and manage files here.'
            },
            {
                selector: '.btn-primary',
                title: 'Upload Document',
                description: 'Click this button to upload a new document to the case.'
            }
        ];
    } else if (currentPath.includes('/notes')) {
        steps = [
            {
                selector: '.dataTables_wrapper',
                title: 'Notes Table',
                description: 'This table shows all case notes and comments. You can add, edit, and manage notes here.'
            },
            {
                selector: '.btn-primary',
                title: 'Add Note',
                description: 'Click this button to add a new note to the case.'
            }
        ];
    } else if (currentPath.includes('/hearing')) {
        steps = [
            {
                selector: '.dataTables_wrapper',
                title: 'Hearings Table',
                description: 'This table shows all scheduled hearings and court dates. You can manage hearing information here.'
            },
            {
                selector: '.btn-primary',
                title: 'Schedule Hearing',
                description: 'Click this button to schedule a new hearing for the case.'
            }
        ];
    } else if (currentPath.includes('/reports')) {
        steps = [
            {
                selector: '.card-body',
                title: 'Reports Section',
                description: 'This section contains various reports and analytics for your litigation cases.'
            },
            {
                selector: '.btn-primary',
                title: 'Generate Report',
                description: 'Click this button to generate specific reports based on your criteria.'
            }
        ];
    }
    
    if (steps.length > 0) {
        startTutorial(steps);
    }
}
</script>
