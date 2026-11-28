@extends('litigation::layouts.app')

@section('title', 'Litigation Module Tutorial')

@section('content')
<div class="tutorial-container">
    <!-- Tutorial Header -->
    <div class="tutorial-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="tutorial-title">
                        <i class="fas fa-graduation-cap mr-3"></i>
                        Litigation Module Tutorial
                    </h1>
                    <p class="tutorial-subtitle">Learn how to use the Litigation Module effectively</p>
                </div>
                <div class="col-md-4 text-right">
                    <div class="tutorial-progress">
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" style="width: 0%" id="progress-bar"></div>
                        </div>
                        <small class="text-muted">Step <span id="current-step">1</span> of <span id="total-steps">10</span></small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tutorial Content -->
    <div class="tutorial-content">
        <div class="container-fluid">
            <div class="row">
                <!-- Tutorial Steps Sidebar -->
                <div class="col-md-3">
                    <div class="tutorial-sidebar">
                        <h5 class="sidebar-title">Tutorial Steps</h5>
                        <div class="steps-list" id="steps-list">
                            <!-- Steps will be populated by JavaScript -->
                        </div>
                        
                        <div class="sidebar-actions mt-4">
                            <button class="btn btn-outline-primary btn-sm btn-block" onclick="resetTutorial()">
                                <i class="fas fa-redo mr-2"></i>Reset Tutorial
                            </button>
                            <button class="btn btn-outline-secondary btn-sm btn-block" onclick="skipTutorial()">
                                <i class="fas fa-forward mr-2"></i>Skip Tutorial
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Main Tutorial Area -->
                <div class="col-md-9">
                    <div class="tutorial-main">
                        <!-- Step Content -->
                        <div class="step-content" id="step-content">
                            <div class="text-center">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="sr-only">Loading...</span>
                                </div>
                                <p class="mt-2">Loading tutorial...</p>
                            </div>
                        </div>

                        <!-- Navigation -->
                        <div class="tutorial-navigation">
                            <div class="row">
                                <div class="col-md-6">
                                    <button class="btn btn-secondary" id="prev-btn" onclick="previousStep()" disabled>
                                        <i class="fas fa-arrow-left mr-2"></i>Previous
                                    </button>
                                </div>
                                <div class="col-md-6 text-right">
                                    <button class="btn btn-primary" id="next-btn" onclick="nextStep()">
                                        Next<i class="fas fa-arrow-right ml-2"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tutorial Overlay (for page highlighting) -->
<div class="tutorial-overlay" id="tutorial-overlay" style="display: none;">
    <div class="highlight-box" id="highlight-box"></div>
    <div class="highlight-tooltip" id="highlight-tooltip">
        <div class="tooltip-content">
            <h6 id="tooltip-title"></h6>
            <p id="tooltip-description"></p>
        </div>
        <div class="tooltip-arrow"></div>
    </div>
</div>

<style>
.tutorial-container {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.tutorial-header {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    padding: 2rem 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.tutorial-title {
    color: white;
    font-weight: 700;
    margin: 0;
}

.tutorial-subtitle {
    color: rgba(255, 255, 255, 0.8);
    margin: 0.5rem 0 0 0;
}

.tutorial-progress .progress {
    height: 8px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 4px;
}

.tutorial-progress .progress-bar {
    background: #28a745;
    border-radius: 4px;
    transition: width 0.3s ease;
}

.tutorial-content {
    padding: 2rem 0;
}

.tutorial-sidebar {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    height: fit-content;
    position: sticky;
    top: 2rem;
}

.sidebar-title {
    color: #495057;
    font-weight: 600;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

.steps-list {
    max-height: 400px;
    overflow-y: auto;
}

.step-item {
    padding: 0.75rem;
    margin-bottom: 0.5rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}

.step-item:hover {
    background: #f8f9fa;
}

.step-item.active {
    background: #e3f2fd;
    border-left-color: #2196f3;
}

.step-item.completed {
    background: #e8f5e8;
    border-left-color: #28a745;
}

.step-item.completed .step-icon {
    color: #28a745;
}

.step-icon {
    margin-right: 0.5rem;
    width: 20px;
    text-align: center;
}

.step-title {
    font-weight: 600;
    color: #495057;
    margin: 0;
    font-size: 0.9rem;
}

.tutorial-main {
    background: white;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.step-content {
    padding: 2rem;
    min-height: 400px;
}

.step-header {
    text-align: center;
    margin-bottom: 2rem;
}

.step-icon-large {
    font-size: 4rem;
    color: #2196f3;
    margin-bottom: 1rem;
}

.step-title-large {
    font-size: 2rem;
    font-weight: 700;
    color: #495057;
    margin-bottom: 1rem;
}

.step-description {
    font-size: 1.1rem;
    color: #6c757d;
    line-height: 1.6;
}

.highlights-section {
    margin: 2rem 0;
}

.highlight-item {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
}

.highlight-title {
    font-weight: 600;
    color: #495057;
    margin-bottom: 0.5rem;
}

.highlight-description {
    color: #6c757d;
    margin: 0;
}

.step-actions {
    text-align: center;
    margin-top: 2rem;
}

.step-actions .btn {
    margin: 0 0.5rem;
    min-width: 150px;
}

.tutorial-navigation {
    background: #f8f9fa;
    padding: 1.5rem;
    border-top: 1px solid #e9ecef;
}

.tutorial-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    z-index: 9999;
    pointer-events: none;
}

.highlight-box {
    position: absolute;
    border: 3px solid #2196f3;
    border-radius: 8px;
    background: rgba(33, 150, 243, 0.1);
    box-shadow: 0 0 20px rgba(33, 150, 243, 0.5);
    transition: all 0.3s ease;
}

.highlight-tooltip {
    position: absolute;
    background: white;
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    max-width: 300px;
    z-index: 10000;
}

.tooltip-arrow {
    position: absolute;
    width: 0;
    height: 0;
    border-left: 10px solid transparent;
    border-right: 10px solid transparent;
    border-top: 10px solid white;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
}

.tooltip-title {
    font-weight: 600;
    color: #495057;
    margin-bottom: 0.5rem;
}

.tooltip-description {
    color: #6c757d;
    margin: 0;
    font-size: 0.9rem;
}

/* New tutorial sections */
.step-image-section {
    text-align: center;
    margin: 2rem 0;
}

.step-image {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.features-section {
    margin: 2rem 0;
}

.feature-card {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1.5rem;
    height: 100%;
    transition: all 0.3s ease;
}

.feature-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.feature-icon {
    font-size: 2rem;
    color: #2196f3;
    margin-bottom: 1rem;
    text-align: center;
}

.feature-title {
    font-weight: 600;
    color: #495057;
    margin-bottom: 0.75rem;
}

.feature-description {
    color: #6c757d;
    margin: 0;
    line-height: 1.5;
}

.workflow-section, .step-by-step-section {
    margin: 2rem 0;
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1.5rem;
}

.workflow-list, .step-list {
    margin: 0;
    padding-left: 1.5rem;
}

.workflow-list li, .step-list li {
    margin-bottom: 0.75rem;
    color: #495057;
    line-height: 1.5;
}

.tips-section {
    margin: 2rem 0;
    background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
    border-radius: 8px;
    padding: 1.5rem;
    border-left: 4px solid #2196f3;
}

.next-steps-section {
    margin: 2rem 0;
    background: linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%);
    border-radius: 8px;
    padding: 1.5rem;
    border-left: 4px solid #4CAF50;
}

.tips-list {
    margin: 0;
    padding-left: 0;
    list-style: none;
}

.tips-list li {
    margin-bottom: 0.75rem;
    color: #495057;
    line-height: 1.5;
    display: flex;
    align-items: flex-start;
}

.tips-list li i {
    margin-top: 0.25rem;
    margin-right: 0.75rem;
    flex-shrink: 0;
}

.next-steps-list {
    margin: 0;
    padding-left: 0;
    list-style: none;
}

.next-steps-list li {
    margin-bottom: 0.75rem;
    color: #495057;
    line-height: 1.5;
    display: flex;
    align-items: flex-start;
}

.next-steps-list li i {
    margin-top: 0.25rem;
    margin-right: 0.75rem;
    flex-shrink: 0;
}

/* Section headers */
.features-section h5,
.workflow-section h5,
.step-by-step-section h5,
.tips-section h5,
.next-steps-section h5 {
    color: #495057;
    font-weight: 600;
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

@media (max-width: 768px) {
    .tutorial-sidebar {
        position: relative;
        top: 0;
        margin-bottom: 2rem;
    }
    
    .step-content {
        padding: 1rem;
    }
    
    .step-title-large {
        font-size: 1.5rem;
    }
    
    .feature-card {
        margin-bottom: 1rem;
    }
    
    .step-image {
        max-width: 100%;
    }
}
</style>

<script>
let currentStepId = 'welcome';
let tutorialSteps = {};
let currentStepIndex = 0;
let totalSteps = 0;

// Initialize tutorial
document.addEventListener('DOMContentLoaded', function() {
    loadTutorialSteps();
    loadStep('welcome');
});

// Load all tutorial steps
function loadTutorialSteps() {
    // Tutorial steps are already available from the controller
    tutorialSteps = @json($tutorialSteps);
    totalSteps = Object.keys(tutorialSteps).length;
    
    console.log('Tutorial steps loaded:', tutorialSteps);
    console.log('Total steps:', totalSteps);
    
    updateStepsList();
    updateProgress();
}

// Update steps list in sidebar
function updateStepsList() {
    const stepsList = document.getElementById('steps-list');
    const stepIds = Object.keys(tutorialSteps);
    
    stepsList.innerHTML = '';
    
    stepIds.forEach((stepId, index) => {
        const step = tutorialSteps[stepId];
        if (!step) return;
        
        const stepItem = document.createElement('div');
        stepItem.className = `step-item ${stepId === currentStepId ? 'active' : ''}`;
        stepItem.onclick = () => loadStep(stepId);
        
        stepItem.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas ${step.icon} step-icon"></i>
                <div>
                    <div class="step-title">${step.title}</div>
                </div>
            </div>
        `;
        
        stepsList.appendChild(stepItem);
    });
}

// Load specific step
function loadStep(stepId) {
    currentStepId = stepId;
    const stepIds = Object.keys(tutorialSteps);
    currentStepIndex = stepIds.indexOf(stepId);
    
    const step = tutorialSteps[stepId];
    if (!step) return;
    
    updateStepsList();
    updateProgress();
    updateNavigation();
    
    // Update step content
    const stepContent = document.getElementById('step-content');
    
    let featuresHtml = '';
    if (step.features) {
        featuresHtml = `
            <div class="features-section">
                <h5><i class="fas fa-star mr-2"></i>Key Features</h5>
                <div class="row">
                    ${step.features.map(feature => `
                        <div class="col-md-6 mb-3">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas ${feature.icon}"></i>
                                </div>
                                <div class="feature-content">
                                    <h6 class="feature-title">${feature.title}</h6>
                                    <p class="feature-description">${feature.description}</p>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
    }

    let workflowHtml = '';
    if (step.workflow) {
        workflowHtml = `
            <div class="workflow-section">
                <h5><i class="fas fa-list-ol mr-2"></i>Workflow Steps</h5>
                <ol class="workflow-list">
                    ${step.workflow.map(step => `<li>${step}</li>`).join('')}
                </ol>
            </div>
        `;
    }

    let stepByStepHtml = '';
    if (step.step_by_step) {
        stepByStepHtml = `
            <div class="step-by-step-section">
                <h5><i class="fas fa-list-ol mr-2"></i>Step-by-Step Guide</h5>
                <ol class="step-list">
                    ${step.step_by_step.map(step => `<li>${step}</li>`).join('')}
                </ol>
            </div>
        `;
    }

    let tipsHtml = '';
    if (step.tips) {
        tipsHtml = `
            <div class="tips-section">
                <h5><i class="fas fa-lightbulb mr-2"></i>Pro Tips</h5>
                <ul class="tips-list">
                    ${step.tips.map(tip => `<li><i class="fas fa-check-circle text-success mr-2"></i>${tip}</li>`).join('')}
                </ul>
            </div>
        `;
    }

    let nextStepsHtml = '';
    if (step.next_steps) {
        nextStepsHtml = `
            <div class="next-steps-section">
                <h5><i class="fas fa-arrow-right mr-2"></i>Next Steps</h5>
                <ul class="next-steps-list">
                    ${step.next_steps.map(step => `<li><i class="fas fa-arrow-circle-right text-primary mr-2"></i>${step}</li>`).join('')}
                </ul>
            </div>
        `;
    }

    let imageHtml = '';
    if (step.image) {
        imageHtml = `
            <div class="step-image-section">
                <img src="${step.image}" alt="${step.title}" class="step-image">
            </div>
        `;
    }
    
    let actionsHtml = '';
    if (step.actions) {
        actionsHtml = `
            <div class="step-actions">
                ${step.actions.map(action => `
                    <button class="btn ${action.class}" onclick="handleAction('${action.action}')">
                        ${action.text}
                    </button>
                `).join('')}
            </div>
        `;
    }
    
    stepContent.innerHTML = `
        <div class="step-header">
            <div class="step-icon-large">
                <i class="fas ${step.icon}"></i>
            </div>
            <h2 class="step-title-large">${step.title}</h2>
            <p class="step-description">${step.description}</p>
        </div>
        ${imageHtml}
        ${featuresHtml}
        ${workflowHtml}
        ${stepByStepHtml}
        ${nextStepsHtml}
        ${tipsHtml}
        ${actionsHtml}
    `;
    
    // If this is a page step, navigate to the page
    if (step.type === 'page' && step.page_url) {
        // Add a delay before navigation
        setTimeout(() => {
            window.open(step.page_url, '_blank');
        }, 1000);
    }
}

// Update progress bar
function updateProgress() {
    const progress = ((currentStepIndex + 1) / totalSteps) * 100;
    document.getElementById('progress-bar').style.width = progress + '%';
    document.getElementById('current-step').textContent = currentStepIndex + 1;
    document.getElementById('total-steps').textContent = totalSteps;
}

// Update navigation buttons
function updateNavigation() {
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    
    prevBtn.disabled = currentStepIndex === 0;
    nextBtn.disabled = currentStepIndex === totalSteps - 1;
    
    if (currentStepIndex === totalSteps - 1) {
        nextBtn.innerHTML = 'Complete<i class="fas fa-check ml-2"></i>';
    } else {
        nextBtn.innerHTML = 'Next<i class="fas fa-arrow-right ml-2"></i>';
    }
}

// Navigation functions
function nextStep() {
    const stepIds = Object.keys(tutorialSteps);
    if (currentStepIndex < totalSteps - 1) {
        loadStep(stepIds[currentStepIndex + 1]);
    }
}

function previousStep() {
    const stepIds = Object.keys(tutorialSteps);
    if (currentStepIndex > 0) {
        loadStep(stepIds[currentStepIndex - 1]);
    }
}

// Handle action buttons
function handleAction(action) {
    switch (action) {
        case 'next':
            nextStep();
            break;
        case 'previous':
            previousStep();
            break;
        case 'complete':
            completeTutorial();
            break;
        case 'restart':
            resetTutorial();
            break;
    }
}

// Complete tutorial
function completeTutorial() {
    alert('Congratulations! You have completed the Litigation Module tutorial.');
    window.location.href = '{{ route("litigation") }}';
}

// Reset tutorial
function resetTutorial() {
    if (confirm('Are you sure you want to reset the tutorial progress?')) {
        fetch('{{ route("litigation.tutorial.reset") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        }).then(() => {
            loadStep('welcome');
        });
    }
}

// Skip tutorial
function skipTutorial() {
    if (confirm('Are you sure you want to skip the tutorial?')) {
        window.location.href = '{{ route("litigation") }}';
    }
}
</script>
@endsection
