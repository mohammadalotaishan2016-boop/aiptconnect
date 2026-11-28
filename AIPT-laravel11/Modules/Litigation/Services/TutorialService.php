<?php

namespace Modules\Litigation\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Entities\TutorialProgress;
use Modules\Litigation\Entities\TutorialStep;
use Modules\Litigation\Entities\TutorialAnalytics;

class TutorialService
{
    /**
     * Get all tutorial steps with caching
     * 
     * @return array
     */
    public function getTutorialSteps(): array
    {
        return Cache::remember('tutorial_steps', 3600, function () {
            return [
                'welcome' => [
                    'id' => 'welcome',
                    'title' => 'Welcome to Litigation Module',
                    'description' => 'This comprehensive tutorial will guide you through the Litigation Module features and help you understand how to use each section effectively in your daily workflow.',
                    'type' => 'overview',
                    'icon' => 'fas fa-graduation-cap',
                    'next' => 'dashboard',
                    'previous' => null,
                    'estimated_time' => 2, // minutes
                    'difficulty' => 'beginner',
                    'features' => [
                        [
                            'icon' => 'fas fa-play-circle',
                            'title' => 'Interactive Learning',
                            'description' => 'Learn through hands-on examples and interactive demonstrations.'
                        ],
                        [
                            'icon' => 'fas fa-clock',
                            'title' => 'Self-Paced',
                            'description' => 'Complete the tutorial at your own pace with progress tracking.'
                        ],
                        [
                            'icon' => 'fas fa-certificate',
                            'title' => 'Certification',
                            'description' => 'Earn a completion certificate upon finishing the tutorial.'
                        ]
                    ],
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
                    'estimated_time' => 5,
                    'difficulty' => 'beginner',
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
                    'workflow' => [
                        'Check the dashboard daily for updates',
                        'Review statistics cards for workload overview',
                        'Monitor recent activities for new developments',
                        'Use quick search to find specific information',
                        'Set up notifications for important deadlines'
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
                    'estimated_time' => 8,
                    'difficulty' => 'intermediate',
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
                    'estimated_time' => 10,
                    'difficulty' => 'intermediate',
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
                    'estimated_time' => 12,
                    'difficulty' => 'intermediate',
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
                    'description' => 'Understand the various actions you can perform on cases and how to track case activities effectively.',
                    'type' => 'info',
                    'icon' => 'fas fa-tasks',
                    'image' => 'https://via.placeholder.com/600x300/607D8B/FFFFFF?text=Case+Actions',
                    'next' => 'audit_logs',
                    'previous' => 'edit_case',
                    'estimated_time' => 6,
                    'difficulty' => 'intermediate',
                    'features' => [
                        [
                            'icon' => 'fas fa-play',
                            'title' => 'Action Buttons',
                            'description' => 'Perform various actions like status updates, deadline management, case closure, and document management.'
                        ],
                        [
                            'icon' => 'fas fa-history',
                            'title' => 'Activity Tracking',
                            'description' => 'View all changes and activities related to the case in a comprehensive timeline format.'
                        ],
                        [
                            'icon' => 'fas fa-bell',
                            'title' => 'Notifications',
                            'description' => 'Set up automated notifications for important case events and deadline reminders.'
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
                    'description' => 'Learn how to view and understand the comprehensive audit log that tracks all case changes and activities.',
                    'type' => 'info',
                    'icon' => 'fas fa-history',
                    'image' => 'https://via.placeholder.com/600x300/795548/FFFFFF?text=Activity+Log',
                    'next' => 'reports',
                    'previous' => 'case_actions',
                    'estimated_time' => 5,
                    'difficulty' => 'beginner',
                    'features' => [
                        [
                            'icon' => 'fas fa-timeline',
                            'title' => 'Activity Timeline',
                            'description' => 'View a chronological timeline of all case activities and changes with detailed information.'
                        ],
                        [
                            'icon' => 'fas fa-user-check',
                            'title' => 'User Tracking',
                            'description' => 'See who made changes, when they were made, and what specific changes occurred.'
                        ],
                        [
                            'icon' => 'fas fa-sync',
                            'title' => 'Real-time Updates',
                            'description' => 'Activity log updates in real-time as changes are made to the case.'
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
                    'type' => 'info',
                    'icon' => 'fas fa-chart-bar',
                    'image' => 'https://via.placeholder.com/600x300/FF5722/FFFFFF?text=Reports+Analytics',
                    'next' => 'procedure_report',
                    'previous' => 'audit_logs',
                    'estimated_time' => 7,
                    'difficulty' => 'intermediate',
                    'features' => [
                        [
                            'icon' => 'fas fa-chart-line',
                            'title' => 'Performance Reports',
                            'description' => 'Generate reports on case performance, completion rates, and efficiency metrics.'
                        ],
                        [
                            'icon' => 'fas fa-calendar-alt',
                            'title' => 'Deadline Reports',
                            'description' => 'Track upcoming deadlines, overdue tasks, and procedure schedules.'
                        ],
                        [
                            'icon' => 'fas fa-download',
                            'title' => 'Export Options',
                            'description' => 'Export reports in various formats (PDF, Excel, CSV) for external analysis.'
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
                    'description' => 'Learn how to use the procedure date report to track upcoming deadlines and procedures effectively.',
                    'type' => 'info',
                    'icon' => 'fas fa-calendar-alt',
                    'image' => 'https://via.placeholder.com/600x300/3F51B5/FFFFFF?text=Procedure+Report',
                    'next' => 'completion',
                    'previous' => 'reports',
                    'estimated_time' => 8,
                    'difficulty' => 'intermediate',
                    'features' => [
                        [
                            'icon' => 'fas fa-filter',
                            'title' => 'Advanced Filtering',
                            'description' => 'Filter cases by date range, client, status, and other criteria to focus on specific data.'
                        ],
                        [
                            'icon' => 'fas fa-sort',
                            'title' => 'Smart Sorting',
                            'description' => 'Sort results by procedure date, priority, or other relevant fields for better organization.'
                        ],
                        [
                            'icon' => 'fas fa-export',
                            'title' => 'Export Capabilities',
                            'description' => 'Export filtered results for external analysis or sharing with team members.'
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
                    'estimated_time' => 2,
                    'difficulty' => 'beginner',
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
        });
    }

    /**
     * Get specific tutorial step
     * 
     * @param string $stepId
     * @return array|null
     */
    public function getTutorialStep(string $stepId): ?array
    {
        $steps = $this->getTutorialSteps();
        return $steps[$stepId] ?? null;
    }

    /**
     * Get user progress
     * 
     * @param int $userId
     * @return array
     */
    public function getUserProgress(int $userId): array
    {
        try {
            $progress = TutorialProgress::where('user_id', $userId)
                ->get()
                ->keyBy('step_id')
                ->toArray();

            return $progress;
        } catch (\Exception $e) {
            Log::error('Error getting user progress', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Get user step progress
     * 
     * @param int $userId
     * @param string $stepId
     * @return array
     */
    public function getUserStepProgress(int $userId, string $stepId): array
    {
        try {
            $progress = TutorialProgress::where('user_id', $userId)
                ->where('step_id', $stepId)
                ->first();

            return $progress ? $progress->toArray() : [
                'completed' => false,
                'time_spent' => 0,
                'last_accessed' => null
            ];
        } catch (\Exception $e) {
            Log::error('Error getting user step progress', [
                'user_id' => $userId,
                'step_id' => $stepId,
                'error' => $e->getMessage()
            ]);
            return [
                'completed' => false,
                'time_spent' => 0,
                'last_accessed' => null
            ];
        }
    }

    /**
     * Update user progress
     * 
     * @param int $userId
     * @param string $stepId
     * @param bool $completed
     * @param int $timeSpent
     * @param string $notes
     * @return array
     */
    public function updateUserProgress(int $userId, string $stepId, bool $completed, int $timeSpent = 0, string $notes = ''): array
    {
        try {
            DB::beginTransaction();

            $progress = TutorialProgress::updateOrCreate(
                [
                    'user_id' => $userId,
                    'step_id' => $stepId
                ],
                [
                    'completed' => $completed,
                    'time_spent' => $timeSpent,
                    'notes' => $notes,
                    'last_accessed' => now(),
                    'updated_at' => now()
                ]
            );

            // Update analytics
            $this->updateTutorialAnalytics($stepId, $completed, $timeSpent);

            DB::commit();

            return [
                'success' => true,
                'message' => 'Progress updated successfully',
                'data' => $progress
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating user progress', [
                'user_id' => $userId,
                'step_id' => $stepId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Failed to update progress'
            ];
        }
    }

    /**
     * Reset user progress
     * 
     * @param int $userId
     * @return array
     */
    public function resetUserProgress(int $userId): array
    {
        try {
            TutorialProgress::where('user_id', $userId)->delete();

            return [
                'success' => true,
                'message' => 'Tutorial progress reset successfully'
            ];

        } catch (\Exception $e) {
            Log::error('Error resetting user progress', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Failed to reset progress'
            ];
        }
    }

    /**
     * Check if tutorial is completed
     * 
     * @param int $userId
     * @return bool
     */
    public function isTutorialCompleted(int $userId): bool
    {
        try {
            $totalSteps = count($this->getTutorialSteps());
            $completedSteps = TutorialProgress::where('user_id', $userId)
                ->where('completed', true)
                ->count();

            return $completedSteps >= $totalSteps;
        } catch (\Exception $e) {
            Log::error('Error checking tutorial completion', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get completion percentage
     * 
     * @param int $userId
     * @return float
     */
    public function getCompletionPercentage(int $userId): float
    {
        try {
            $totalSteps = count($this->getTutorialSteps());
            $completedSteps = TutorialProgress::where('user_id', $userId)
                ->where('completed', true)
                ->count();

            return $totalSteps > 0 ? round(($completedSteps / $totalSteps) * 100, 2) : 0;
        } catch (\Exception $e) {
            Log::error('Error getting completion percentage', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return 0;
        }
    }

    /**
     * Get tutorial statistics
     * 
     * @return array
     */
    public function getTutorialStatistics(): array
    {
        try {
            $totalUsers = TutorialProgress::distinct('user_id')->count();
            $completedUsers = TutorialProgress::where('completed', true)
                ->distinct('user_id')
                ->count();

            return [
                'total_users' => $totalUsers,
                'completed_users' => $completedUsers,
                'completion_rate' => $totalUsers > 0 ? round(($completedUsers / $totalUsers) * 100, 2) : 0,
                'total_steps' => count($this->getTutorialSteps())
            ];
        } catch (\Exception $e) {
            Log::error('Error getting tutorial statistics', [
                'error' => $e->getMessage()
            ]);
            return [
                'total_users' => 0,
                'completed_users' => 0,
                'completion_rate' => 0,
                'total_steps' => 0
            ];
        }
    }

    /**
     * Get user tutorial statistics
     * 
     * @param int $userId
     * @return array
     */
    public function getUserTutorialStatistics(int $userId): array
    {
        try {
            $progress = TutorialProgress::where('user_id', $userId)->get();
            
            return [
                'total_time_spent' => $progress->sum('time_spent'),
                'steps_completed' => $progress->where('completed', true)->count(),
                'total_steps' => count($this->getTutorialSteps()),
                'completion_percentage' => $this->getCompletionPercentage($userId),
                'last_activity' => $progress->max('last_accessed')
            ];
        } catch (\Exception $e) {
            Log::error('Error getting user tutorial statistics', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return [
                'total_time_spent' => 0,
                'steps_completed' => 0,
                'total_steps' => 0,
                'completion_percentage' => 0,
                'last_activity' => null
            ];
        }
    }

    /**
     * Get step completion rate
     * 
     * @param string $stepId
     * @return float
     */
    public function getStepCompletionRate(string $stepId): float
    {
        try {
            $totalAttempts = TutorialProgress::where('step_id', $stepId)->count();
            $completedAttempts = TutorialProgress::where('step_id', $stepId)
                ->where('completed', true)
                ->count();

            return $totalAttempts > 0 ? round(($completedAttempts / $totalAttempts) * 100, 2) : 0;
        } catch (\Exception $e) {
            Log::error('Error getting step completion rate', [
                'step_id' => $stepId,
                'error' => $e->getMessage()
            ]);
            return 0;
        }
    }

    /**
     * Get last accessed time
     * 
     * @param int $userId
     * @return string|null
     */
    public function getLastAccessed(int $userId): ?string
    {
        try {
            $lastAccessed = TutorialProgress::where('user_id', $userId)
                ->max('last_accessed');

            return $lastAccessed ? $lastAccessed->format('Y-m-d H:i:s') : null;
        } catch (\Exception $e) {
            Log::error('Error getting last accessed time', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Get time spent on tutorial
     * 
     * @param int $userId
     * @return int
     */
    public function getTimeSpent(int $userId): int
    {
        try {
            return TutorialProgress::where('user_id', $userId)->sum('time_spent');
        } catch (\Exception $e) {
            Log::error('Error getting time spent', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return 0;
        }
    }

    /**
     * Get user preferences
     * 
     * @param int $userId
     * @return array
     */
    public function getUserPreferences(int $userId): array
    {
        // This would typically come from a user preferences table
        return [
            'auto_advance' => false,
            'show_tips' => true,
            'theme' => 'default',
            'language' => 'en'
        ];
    }

    /**
     * Get tutorial analytics
     * 
     * @return array
     */
    public function getTutorialAnalytics(): array
    {
        try {
            $analytics = TutorialAnalytics::first();
            
            if (!$analytics) {
                return [
                    'total_sessions' => 0,
                    'average_completion_time' => 0,
                    'most_popular_step' => null,
                    'drop_off_points' => [],
                    'user_engagement' => []
                ];
            }

            return $analytics->toArray();
        } catch (\Exception $e) {
            Log::error('Error getting tutorial analytics', [
                'error' => $e->getMessage()
            ]);
            return [
                'total_sessions' => 0,
                'average_completion_time' => 0,
                'most_popular_step' => null,
                'drop_off_points' => [],
                'user_engagement' => []
            ];
        }
    }

    /**
     * Export user progress
     * 
     * @param int $userId
     * @return string
     */
    public function exportUserProgress(int $userId): string
    {
        try {
            $progress = TutorialProgress::where('user_id', $userId)->get();
            $user = auth()->user();
            
            $exportData = [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'export_date' => now()->format('Y-m-d H:i:s')
                ],
                'progress' => $progress->toArray(),
                'statistics' => $this->getUserTutorialStatistics($userId)
            ];

            return json_encode($exportData, JSON_PRETTY_PRINT);
        } catch (\Exception $e) {
            Log::error('Error exporting user progress', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return json_encode(['error' => 'Export failed']);
        }
    }

    /**
     * Update tutorial analytics
     * 
     * @param string $stepId
     * @param bool $completed
     * @param int $timeSpent
     * @return void
     */
    private function updateTutorialAnalytics(string $stepId, bool $completed, int $timeSpent): void
    {
        try {
            TutorialAnalytics::updateOrCreate(
                ['id' => 1],
                [
                    'total_sessions' => DB::raw('total_sessions + 1'),
                    'last_updated' => now()
                ]
            );
        } catch (\Exception $e) {
            Log::error('Error updating tutorial analytics', [
                'step_id' => $stepId,
                'error' => $e->getMessage()
            ]);
        }
    }
}
