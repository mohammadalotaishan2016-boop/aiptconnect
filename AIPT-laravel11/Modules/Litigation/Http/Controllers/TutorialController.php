<?php

namespace Modules\Litigation\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use App\Traits\LogsErrors;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Modules\Litigation\Services\TutorialService;
use Modules\Litigation\Events\TutorialCompleted;
use Modules\Litigation\Events\TutorialStepCompleted;

class TutorialController extends Controller
{
    use LogsErrors;

    protected $tutorialService;

    public function __construct(TutorialService $tutorialService)
    {
        $this->tutorialService = $tutorialService;
        $this->middleware('auth');
        $this->middleware('permission:litigation-tutorial-index', ['only' => ['index']]);
        $this->middleware('permission:litigation-tutorial-test', ['only' => ['test']]);
        $this->middleware('permission:litigation-tutorial-step', ['only' => ['step']]);
        $this->middleware('permission:litigation-tutorial-progress', ['only' => ['progress']]);
        $this->middleware('permission:litigation-tutorial-update-progress', ['only' => ['updateProgress']]);
        $this->middleware('permission:litigation-tutorial-reset', ['only' => ['reset']]);
        $this->middleware('permission:litigation-tutorial-analytics', ['only' => ['analytics']]);
        $this->middleware('permission:litigation-tutorial-export', ['only' => ['exportProgress']]);
    }

    /**
     * Display the tutorial wizard with comprehensive user data
     * 
     * @return View
     */
    public function index(): View
    {
        try {
            $user = auth()->user();
            $tutorialSteps = $this->tutorialService->getTutorialSteps();
            $userProgress = $this->tutorialService->getUserProgress($user->id);
            $tutorialStats = $this->tutorialService->getTutorialStatistics();
            $userPreferences = $this->tutorialService->getUserPreferences($user->id);
            
            // Log tutorial access
            Log::info('Tutorial accessed', [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);

            return view('litigation::tutorial.index', compact(
                'tutorialSteps', 
                'userProgress', 
                'tutorialStats', 
                'userPreferences'
            ));
        } catch (\Exception $e) {
            Log::error('Tutorial index error', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return view('litigation::tutorial.error', [
                'error' => 'Unable to load tutorial. Please try again later.',
                'error_code' => 'TUTORIAL_LOAD_ERROR'
            ]);
        }
    }

    /**
     * Test tutorial data with comprehensive debugging
     * 
     * @return View
     */
    public function test(): View
    {
        // developer page: not available on production
        abort_unless(app()->environment(['local', 'testing']), 404);

        try {
            $tutorialSteps = $this->tutorialService->getTutorialSteps();

            return view('litigation::tutorial.test', compact('tutorialSteps'));
        } catch (\Exception $e) {
            $ref = $this->logError($e, 'Tutorial test error', [
                'trace' => $e->getTraceAsString()
            ]);

            return view('litigation::tutorial.error', [
                'error' => "The tutorial could not be loaded. Please try again or contact support (ref: $ref).",
                'error_code' => 'TUTORIAL_TEST_ERROR'
            ]);
        }
    }


    /**
     * Get specific tutorial step with validation and caching
     * 
     * @param string $stepId
     * @return JsonResponse
     */
    public function step(string $stepId): JsonResponse
    {
        try {
            // Validate step ID
            $validator = Validator::make(['step_id' => $stepId], [
                'step_id' => 'required|string|max:50'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Invalid step ID',
                    'errors' => $validator->errors()
                ], 400);
            }

            // Check cache first
            $cacheKey = "tutorial_step_{$stepId}";
            $step = Cache::remember($cacheKey, 3600, function () use ($stepId) {
                return $this->tutorialService->getTutorialStep($stepId);
            });

            if (!$step) {
                Log::warning('Tutorial step not found', [
                    'step_id' => $stepId,
                    'user_id' => auth()->id(),
                    'available_steps' => array_keys($this->tutorialService->getTutorialSteps())
                ]);
                
                return response()->json([
                    'success' => false,
                    'error' => 'Step not found',
                    'step_id' => $stepId
                ], 404);
            }

            // Add user-specific data
            $step['user_progress'] = $this->tutorialService->getUserStepProgress(auth()->id(), $stepId);
            $step['completion_rate'] = $this->tutorialService->getStepCompletionRate($stepId);

            return response()->json([
                'success' => true,
                'data' => $step
            ]);

        } catch (\Exception $e) {
            Log::error('Tutorial step error', [
                'step_id' => $stepId,
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Unable to load tutorial step',
                'error_code' => 'TUTORIAL_STEP_ERROR'
            ], 500);
        }
    }

    /**
     * Get comprehensive tutorial progress for user
     * 
     * @return JsonResponse
     */
    public function progress(): JsonResponse
    {
        try {
            $user = auth()->user();
            $progress = $this->tutorialService->getUserProgress($user->id);
            $statistics = $this->tutorialService->getUserTutorialStatistics($user->id);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'progress' => $progress,
                    'statistics' => $statistics,
                    'completion_percentage' => $this->tutorialService->getCompletionPercentage($user->id),
                    'last_accessed' => $this->tutorialService->getLastAccessed($user->id),
                    'time_spent' => $this->tutorialService->getTimeSpent($user->id)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Tutorial progress error', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Unable to load progress',
                'error_code' => 'TUTORIAL_PROGRESS_ERROR'
            ], 500);
        }
    }

    /**
     * Update tutorial progress with comprehensive tracking
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function updateProgress(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'step_id' => 'required|string|max:50',
                'completed' => 'boolean',
                'time_spent' => 'integer|min:0',
                'notes' => 'string|max:500'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $user = auth()->user();
            $stepId = $request->input('step_id');
            $completed = $request->input('completed', false);
            $timeSpent = $request->input('time_spent', 0);
            $notes = $request->input('notes', '');

            // Update progress
            $result = $this->tutorialService->updateUserProgress(
                $user->id, 
                $stepId, 
                $completed, 
                $timeSpent, 
                $notes
            );

            if ($result['success']) {
                // Fire event if step completed
                if ($completed) {
                    event(new TutorialStepCompleted($user, $stepId, $timeSpent));
                }

                // Check if tutorial is fully completed
                if ($this->tutorialService->isTutorialCompleted($user->id)) {
                    event(new TutorialCompleted($user));
                }

                Log::info('Tutorial progress updated', [
                    'user_id' => $user->id,
                    'step_id' => $stepId,
                    'completed' => $completed,
                    'time_spent' => $timeSpent
                ]);
            }

            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'completion_percentage' => $this->tutorialService->getCompletionPercentage($user->id),
                'is_tutorial_completed' => $this->tutorialService->isTutorialCompleted($user->id)
            ]);

        } catch (\Exception $e) {
            Log::error('Tutorial progress update error', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'request_data' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Unable to update progress',
                'error_code' => 'TUTORIAL_UPDATE_ERROR'
            ], 500);
        }
    }

    /**
     * Reset tutorial progress with confirmation
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function reset(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'confirm' => 'required|boolean|accepted'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Confirmation required to reset tutorial',
                    'errors' => $validator->errors()
                ], 400);
            }

            $user = auth()->user();
            $result = $this->tutorialService->resetUserProgress($user->id);

            if ($result['success']) {
                Log::info('Tutorial progress reset', [
                    'user_id' => $user->id,
                    'reset_by' => 'user_request'
                ]);
            }

            return response()->json([
                'success' => $result['success'],
                'message' => $result['message']
            ]);

        } catch (\Exception $e) {
            Log::error('Tutorial reset error', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Unable to reset tutorial',
                'error_code' => 'TUTORIAL_RESET_ERROR'
            ], 500);
        }
    }

    /**
     * Get tutorial analytics and statistics
     * 
     * @return JsonResponse
     */
    public function analytics(): JsonResponse
    {
        try {
            $analytics = $this->tutorialService->getTutorialAnalytics();
            
            return response()->json([
                'success' => true,
                'data' => $analytics
            ]);

        } catch (\Exception $e) {
            Log::error('Tutorial analytics error', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Unable to load analytics',
                'error_code' => 'TUTORIAL_ANALYTICS_ERROR'
            ], 500);
        }
    }

    /**
     * Export tutorial progress for user
     * 
     * @return Response
     */
    public function exportProgress(): Response
    {
        try {
            $user = auth()->user();
            $progressData = $this->tutorialService->exportUserProgress($user->id);
            
            $filename = "tutorial_progress_{$user->id}_" . date('Y-m-d_H-i-s') . ".json";
            
            return response($progressData)
                ->header('Content-Type', 'application/json')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");

        } catch (\Exception $e) {
            Log::error('Tutorial export error', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Unable to export progress',
                'error_code' => 'TUTORIAL_EXPORT_ERROR'
            ], 500);
        }
    }

    /**
     * Get all tutorial steps
     */
    private function getTutorialSteps()
    {
        return [
            'welcome' => [
                'id' => 'welcome',
                'title' => 'Welcome to Litigation Module',
                'description' => 'This tutorial will guide you through the Litigation Module features and help you understand how to use each section effectively.',
                'type' => 'overview',
                'icon' => 'fas fa-graduation-cap',
                'next' => 'dashboard',
                'previous' => null,
                'actions' => [
                    [
                        'text' => 'Start Tutorial',
                        'class' => 'btn btn-primary btn-lg',
                        'action' => 'next'
                    ]
                ]
            ],
            'dashboard' => [
                'id' => 'dashboard',
                'title' => 'Dashboard Overview',
                'description' => 'The dashboard provides a comprehensive overview of all your litigation cases, recent activities, and key metrics. This is your central command center for managing all litigation activities.',
                'type' => 'info',
                'icon' => 'fas fa-tachometer-alt',
                'image' => 'https://via.placeholder.com/600x300/4CAF50/FFFFFF?text=Dashboard+Overview',
                'next' => 'cases_list',
                'previous' => 'welcome',
                'features' => [
                    [
                        'icon' => 'fas fa-chart-bar',
                        'title' => 'Statistics Cards',
                        'description' => 'View key metrics including total cases, pending procedures, upcoming deadlines, and case status distribution. These cards provide instant insights into your workload.'
                    ],
                    [
                        'icon' => 'fas fa-clock',
                        'title' => 'Recent Activities',
                        'description' => 'Track recent case updates, new filings, deadline reminders, and important notifications. Stay informed about all case developments.'
                    ],
                    [
                        'icon' => 'fas fa-bell',
                        'title' => 'Notifications',
                        'description' => 'Receive alerts for upcoming deadlines, case updates, and important events. Never miss a critical date again.'
                    ],
                    [
                        'icon' => 'fas fa-search',
                        'title' => 'Quick Search',
                        'description' => 'Quickly find cases, clients, or documents using the global search functionality. Access any information within seconds.'
                    ]
                ],
                'tips' => [
                    'Check the dashboard daily to stay updated on all case activities',
                    'Use the statistics cards to monitor your workload and priorities',
                    'Set up notifications to never miss important deadlines',
                    'The dashboard adapts to show the most relevant information for your role'
                ],
                'actions' => [
                    [
                        'text' => 'Next: Cases Management',
                        'class' => 'btn btn-primary',
                        'action' => 'next'
                    ],
                    [
                        'text' => 'Previous',
                        'class' => 'btn btn-secondary',
                        'action' => 'previous'
                    ]
                ]
            ],
            'cases_list' => [
                'id' => 'cases_list',
                'title' => 'Cases Management',
                'description' => 'The cases management system is the heart of your litigation workflow. Here you can view, search, filter, and manage all your litigation cases efficiently.',
                'type' => 'info',
                'icon' => 'fas fa-folder-open',
                'image' => 'https://via.placeholder.com/600x300/2196F3/FFFFFF?text=Cases+Management',
                'next' => 'create_case',
                'previous' => 'dashboard',
                'features' => [
                    [
                        'icon' => 'fas fa-table',
                        'title' => 'Advanced Data Table',
                        'description' => 'View all cases in a sortable, searchable table with pagination. Sort by any column, search across all fields, and navigate through large datasets easily.'
                    ],
                    [
                        'icon' => 'fas fa-plus-circle',
                        'title' => 'Add New Case',
                        'description' => 'Create new litigation cases with a comprehensive form. Include all necessary details like client information, case type, and initial procedures.'
                    ],
                    [
                        'icon' => 'fas fa-filter',
                        'title' => 'Smart Filtering',
                        'description' => 'Filter cases by status, client, date range, case type, and more. Save frequently used filters for quick access.'
                    ],
                    [
                        'icon' => 'fas fa-search',
                        'title' => 'Global Search',
                        'description' => 'Search across case numbers, titles, client names, and case details. Find any case instantly with intelligent search suggestions.'
                    ],
                    [
                        'icon' => 'fas fa-eye',
                        'title' => 'Quick Actions',
                        'description' => 'View case details, edit information, manage documents, and perform case actions directly from the list view.'
                    ]
                ],
                'workflow' => [
                    'Browse all cases in the main table',
                    'Use filters to narrow down results',
                    'Search for specific cases or clients',
                    'Click on a case to view detailed information',
                    'Use quick actions for common tasks'
                ],
                'tips' => [
                    'Use the column headers to sort cases by any field',
                    'Save your most-used filters for quick access',
                    'The search function works across all case fields',
                    'Use the status indicators to quickly identify case priorities',
                    'Export case data for external analysis when needed'
                ],
                'actions' => [
                    [
                        'text' => 'Next: Creating Cases',
                        'class' => 'btn btn-primary',
                        'action' => 'next'
                    ],
                    [
                        'text' => 'Previous',
                        'class' => 'btn btn-secondary',
                        'action' => 'previous'
                    ]
                ]
            ],
            'create_case' => [
                'id' => 'create_case',
                'title' => 'Creating a New Case',
                'description' => 'Creating a new litigation case is straightforward with our comprehensive case creation form. Follow this step-by-step guide to ensure all necessary information is captured.',
                'type' => 'info',
                'icon' => 'fas fa-plus-circle',
                'image' => 'https://via.placeholder.com/600x300/FF9800/FFFFFF?text=Creating+New+Case',
                'next' => 'edit_case',
                'previous' => 'cases_list',
                'features' => [
                    [
                        'icon' => 'fas fa-edit',
                        'title' => 'Comprehensive Form',
                        'description' => 'Fill in all case details including title, case number, client information, case type, and initial status. The form guides you through each required field.'
                    ],
                    [
                        'icon' => 'fas fa-asterisk',
                        'title' => 'Required Fields',
                        'description' => 'Fields marked with * are mandatory and must be completed before saving. The system will highlight any missing required information.'
                    ],
                    [
                        'icon' => 'fas fa-user',
                        'title' => 'Client Information',
                        'description' => 'Select or add client details, including contact information and case-specific notes. Link cases to existing clients or create new client records.'
                    ],
                    [
                        'icon' => 'fas fa-calendar',
                        'title' => 'Important Dates',
                        'description' => 'Set filing dates, deadlines, and other important case milestones. These dates will appear in your dashboard and deadline reminders.'
                    ],
                    [
                        'icon' => 'fas fa-save',
                        'title' => 'Save & Continue',
                        'description' => 'Save your case and continue to add more details, upload documents, or set up procedures. You can always edit case information later.'
                    ]
                ],
                'step_by_step' => [
                    '1. Click "Add New Case" from the cases list',
                    '2. Fill in the case title and description',
                    '3. Select or add client information',
                    '4. Choose case type and status',
                    '5. Set important dates and deadlines',
                    '6. Add any initial notes or comments',
                    '7. Click "Save Case" to create the case',
                    '8. Continue to add procedures and documents'
                ],
                'tips' => [
                    'Use descriptive case titles for easy identification',
                    'Always verify client information before saving',
                    'Set realistic deadlines to avoid overdue notifications',
                    'Add detailed case descriptions for better organization',
                    'Save frequently while filling out long forms'
                ],
                'actions' => [
                    [
                        'text' => 'Next: Editing Cases',
                        'class' => 'btn btn-primary',
                        'action' => 'next'
                    ],
                    [
                        'text' => 'Previous',
                        'class' => 'btn btn-secondary',
                        'action' => 'previous'
                    ]
                ]
            ],
            'edit_case' => [
                'id' => 'edit_case',
                'title' => 'Editing Case Details',
                'description' => 'The case editing interface provides comprehensive tools to manage all aspects of your litigation cases. Update information, manage procedures, and track case progress efficiently.',
                'type' => 'info',
                'icon' => 'fas fa-edit',
                'image' => 'https://via.placeholder.com/600x300/9C27B0/FFFFFF?text=Editing+Case+Details',
                'next' => 'case_actions',
                'previous' => 'create_case',
                'features' => [
                    [
                        'icon' => 'fas fa-info-circle',
                        'title' => 'Case Information',
                        'description' => 'Update case details, client information, case status, and important dates. All changes are automatically tracked in the audit log.'
                    ],
                    [
                        'icon' => 'fas fa-calendar-check',
                        'title' => 'Next Procedure',
                        'description' => 'Set the next procedure and its due date for the case. This helps track upcoming deadlines and case progression.'
                    ],
                    [
                        'icon' => 'fas fa-file-upload',
                        'title' => 'File Management',
                        'description' => 'Upload and manage case-related documents, evidence, and files. Organize documents by category and access them easily.'
                    ],
                    [
                        'icon' => 'fas fa-history',
                        'title' => 'Activity Log',
                        'description' => 'View a comprehensive timeline of all changes and activities related to the case. Track who made changes and when.'
                    ],
                    [
                        'icon' => 'fas fa-save',
                        'title' => 'Auto-Save',
                        'description' => 'Changes are automatically saved as you work. Never lose important case information due to technical issues.'
                    ]
                ],
                'workflow' => [
                    'Open the case from the cases list',
                    'Review current case information',
                    'Update any necessary details',
                    'Set or modify next procedure',
                    'Upload relevant documents',
                    'Add notes or comments',
                    'Save changes and continue'
                ],
                'tips' => [
                    'Always review the activity log to see recent changes',
                    'Set realistic procedure dates to avoid overdue notifications',
                    'Upload documents immediately after receiving them',
                    'Use descriptive file names for easy identification',
                    'Add detailed notes for important case developments'
                ],
                'actions' => [
                    [
                        'text' => 'Next: Case Actions',
                        'class' => 'btn btn-primary',
                        'action' => 'next'
                    ],
                    [
                        'text' => 'Previous',
                        'class' => 'btn btn-secondary',
                        'action' => 'previous'
                    ]
                ]
            ],
            'case_actions' => [
                'id' => 'case_actions',
                'title' => 'Case Actions & Activities',
                'description' => 'Understand the various actions you can perform on cases and how to track case activities.',
                'type' => 'page',
                'icon' => 'fas fa-tasks',
                'page_url' => null, // Will be set dynamically
                'next' => 'audit_logs',
                'previous' => 'edit_case',
                'highlights' => [
                    [
                        'element' => '.case-actions',
                        'title' => 'Action Buttons',
                        'description' => 'Perform various actions like status updates, deadline management, and case closure.'
                    ],
                    [
                        'element' => '.activity-log',
                        'title' => 'Activity Tracking',
                        'description' => 'View all changes and activities related to the case.'
                    ]
                ],
                'actions' => [
                    [
                        'text' => 'Next: Audit Logs',
                        'class' => 'btn btn-primary',
                        'action' => 'next'
                    ],
                    [
                        'text' => 'Previous',
                        'class' => 'btn btn-secondary',
                        'action' => 'previous'
                    ]
                ]
            ],
            'audit_logs' => [
                'id' => 'audit_logs',
                'title' => 'Case Activity Log',
                'description' => 'Learn how to view and understand the comprehensive audit log that tracks all case changes.',
                'type' => 'page',
                'icon' => 'fas fa-history',
                'page_url' => null, // Will be set dynamically
                'next' => 'reports',
                'previous' => 'case_actions',
                'highlights' => [
                    [
                        'element' => '.timeline',
                        'title' => 'Activity Timeline',
                        'description' => 'View a chronological timeline of all case activities and changes.'
                    ],
                    [
                        'element' => '.timeline-item',
                        'title' => 'Activity Items',
                        'description' => 'Each item shows who made changes, when, and what was changed.'
                    ],
                    [
                        'element' => '.btn-refresh',
                        'title' => 'Refresh Activity',
                        'description' => 'Click to refresh and see the latest case activities.'
                    ]
                ],
                'actions' => [
                    [
                        'text' => 'Next: Reports',
                        'class' => 'btn btn-primary',
                        'action' => 'next'
                    ],
                    [
                        'text' => 'Previous',
                        'class' => 'btn btn-secondary',
                        'action' => 'previous'
                    ]
                ]
            ],
            'reports' => [
                'id' => 'reports',
                'title' => 'Reports & Analytics',
                'description' => 'Learn how to generate and use various reports for case management and analysis.',
                'type' => 'page',
                'icon' => 'fas fa-chart-bar',
                'page_url' => route('litigation.reports.procedure.request_report'),
                'next' => 'procedure_report',
                'previous' => 'audit_logs',
                'highlights' => [
                    [
                        'element' => '.report-cards',
                        'title' => 'Report Options',
                        'description' => 'Access different types of reports for case analysis.'
                    ],
                    [
                        'element' => '.btn-generate',
                        'title' => 'Generate Reports',
                        'description' => 'Click to generate specific reports based on your criteria.'
                    ]
                ],
                'actions' => [
                    [
                        'text' => 'Next: Procedure Report',
                        'class' => 'btn btn-primary',
                        'action' => 'next'
                    ],
                    [
                        'text' => 'Previous',
                        'class' => 'btn btn-secondary',
                        'action' => 'previous'
                    ]
                ]
            ],
            'procedure_report' => [
                'id' => 'procedure_report',
                'title' => 'Next Procedure Date Report',
                'description' => 'Learn how to use the procedure date report to track upcoming deadlines and procedures.',
                'type' => 'page',
                'icon' => 'fas fa-calendar-alt',
                'page_url' => route('litigation.reports.procedure.request_report'),
                'next' => 'completion',
                'previous' => 'reports',
                'highlights' => [
                    [
                        'element' => '.filter-form',
                        'title' => 'Report Filters',
                        'description' => 'Use filters to narrow down cases by date, client, status, and more.'
                    ],
                    [
                        'element' => '.btn-show-all',
                        'title' => 'Show All Cases',
                        'description' => 'Click to view all cases with procedure dates without filters.'
                    ],
                    [
                        'element' => '.report-results',
                        'title' => 'Report Results',
                        'description' => 'View filtered results with case details and procedure dates.'
                    ]
                ],
                'actions' => [
                    [
                        'text' => 'Next: Completion',
                        'class' => 'btn btn-primary',
                        'action' => 'next'
                    ],
                    [
                        'text' => 'Previous',
                        'class' => 'btn btn-secondary',
                        'action' => 'previous'
                    ]
                ]
            ],
            'completion' => [
                'id' => 'completion',
                'title' => 'Tutorial Complete! 🎉',
                'description' => 'Congratulations! You have successfully completed the Litigation Module tutorial. You now have a comprehensive understanding of all the key features and how to use them effectively in your daily workflow.',
                'type' => 'completion',
                'icon' => 'fas fa-trophy',
                'image' => 'https://via.placeholder.com/600x300/4CAF50/FFFFFF?text=Congratulations!',
                'next' => null,
                'previous' => 'procedure_report',
                'features' => [
                    [
                        'icon' => 'fas fa-graduation-cap',
                        'title' => 'Knowledge Gained',
                        'description' => 'You now understand how to create, manage, and track litigation cases effectively using our comprehensive system.'
                    ],
                    [
                        'icon' => 'fas fa-rocket',
                        'title' => 'Ready to Go',
                        'description' => 'You are ready to start using the Litigation Module for your real cases and improve your workflow efficiency.'
                    ],
                    [
                        'icon' => 'fas fa-users',
                        'title' => 'Team Collaboration',
                        'description' => 'You can now collaborate effectively with your team using the shared case management and activity tracking features.'
                    ],
                    [
                        'icon' => 'fas fa-chart-line',
                        'title' => 'Performance Tracking',
                        'description' => 'You understand how to use reports and analytics to track case progress and identify areas for improvement.'
                    ]
                ],
                'next_steps' => [
                    'Start creating your first case using the knowledge gained',
                    'Explore the reports section to understand case analytics',
                    'Set up notifications for important deadlines',
                    'Invite team members to collaborate on cases',
                    'Customize your dashboard to show the most relevant information'
                ],
                'tips' => [
                    'Bookmark the tutorial for future reference',
                    'Use the help system if you need assistance',
                    'Check for system updates regularly',
                    'Provide feedback to help improve the system',
                    'Share your experience with other team members'
                ],
                'actions' => [
                    [
                        'text' => 'Start Using Module',
                        'class' => 'btn btn-success btn-lg',
                        'action' => 'complete'
                    ],
                    [
                        'text' => 'Restart Tutorial',
                        'class' => 'btn btn-primary',
                        'action' => 'restart'
                    ]
                ]
            ]
        ];
    }
}
