<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Nwidart\Modules\Facades\Module;

class ModuleController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:modules-manage', ['only' => ['index', 'disableAll', 'enableAll', 'disable', 'enable', 'status', 'toggle']]);

        $this->middleware('auth');
    }

    /**
     * Display the module management page
     */
    public function index()
    {
        $modules = Module::all();
        $modulesData = [];

        // Define module URLs and descriptions
        $moduleInfo = [
            'Accounting' => [
                'url' => '/accounting',
                'description' => 'Financial management, invoicing, and accounting operations',
                'icon' => 'calculator'
            ],
            'Secretary' => [
                'url' => '/secretary/dashboard',
                'description' => 'Secretary module for managing tickets from users',
                'icon' => 'ticket-alt'
            ],
            'HR' => [
                'url' => '/hr',
                'description' => 'Human resources management, employee records, and payroll',
                'icon' => 'users'
            ],
            'Patent' => [
                'url' => '/patents',
                'description' => 'Patent application tracking and intellectual property management',
                'icon' => 'lightbulb'
            ],
            'Litigation' => [
                'url' => '/litigation',
                'description' => 'Legal case management and litigation tracking',
                'icon' => 'gavel'
            ],
            'TradeMarks' => [
                'url' => '/trademarks',
                'description' => 'Trademark registration and management system',
                'icon' => 'trademark'
            ],
            'TeamWatch' => [
                'url' => '/tmw',
                'description' => 'Team monitoring and watch services',
                'icon' => 'eye'
            ],
            'Translation' => [
                'url' => '/translation',
                'description' => 'Document translation and localization services',
                'icon' => 'language'
            ],
            'FeeManagement' => [
                'url' => '/fee-management',
                'description' => 'Fee management, official fees, and attorney fees tracking',
                'icon' => 'money-bill-wave'
            ],
            'ClientPortal' => [
                'url' => '/admin/client-portal/dashboard',
                'description' => 'Client portal for clients to access their trademarks, patents, and cases',
                'icon' => 'user-circle'
            ],
            'TaskOps' => [
                'url' => '/task-ops/hub',
                'description' => 'Operations Hub — work items, Kanban, team chat on tasks, reports & CSV export',
                'icon' => 'bolt'
            ],
            'Tasks' => [
                'url' => '/tasks',
                'description' => 'Workspace-based task management (Kanban, list, calendar, chat, templates, timers, notifications)',
                'icon' => 'tasks'
            ],
        ];

        foreach ($modules as $module) {
            $moduleName = $module->getName();
            $info = $moduleInfo[$moduleName] ?? [
                'url' => '#',
                'description' => $module->getDescription() ?? 'No description available',
                'icon' => 'cube'
            ];

            $modulesData[] = [
                'name' => $moduleName,
                'description' => $info['description'],
                'url' => $info['url'],
                'icon' => $info['icon'],
                'enabled' => $module->isEnabled(),
                'path' => $module->getPath(),
                'priority' => $module->get('priority', 0)
            ];
        }

        // Sort by priority
        usort($modulesData, function($a, $b) {
            return $a['priority'] <=> $b['priority'];
        });

        return view('modules.index', compact('modulesData'));
    }

    /**
     * Enable a module
     */
    public function enable($moduleName)
    {
        try {
            $module = Module::find($moduleName);
            
            if (!$module) {
                return response()->json([
                    'success' => false,
                    'message' => 'Module not found'
                ], 404);
            }

            if ($module->isEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Module is already enabled'
                ]);
            }

            $module->enable();

            // Clear cache
            Artisan::call('cache:clear');
            Artisan::call('config:clear');

            return response()->json([
                'success' => true,
                'message' => "Module '{$moduleName}' has been enabled successfully"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error enabling module: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Disable a module
     */
    public function disable($moduleName)
    {
        try {
            $module = Module::find($moduleName);
            
            if (!$module) {
                return response()->json([
                    'success' => false,
                    'message' => 'Module not found'
                ], 404);
            }

            if ($module->isDisabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Module is already disabled'
                ]);
            }

            $module->disable();

            // Clear cache
            Artisan::call('cache:clear');
            Artisan::call('config:clear');

            return response()->json([
                'success' => true,
                'message' => "Module '{$moduleName}' has been disabled successfully"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error disabling module: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle module status
     */
    public function toggle(Request $request, $moduleName)
    {
        try {
            $module = Module::find($moduleName);
            
            if (!$module) {
                return response()->json([
                    'success' => false,
                    'message' => 'Module not found'
                ], 404);
            }

            if ($module->isEnabled()) {
                $module->disable();
                $action = 'disabled';
            } else {
                $module->enable();
                $action = 'enabled';
            }

            // Clear cache
            Artisan::call('cache:clear');
            Artisan::call('config:clear');

            return response()->json([
                'success' => true,
                'message' => "Module '{$moduleName}' has been {$action} successfully",
                'enabled' => $module->isEnabled()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error toggling module: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get module status
     */
    public function status($moduleName)
    {
        try {
            $module = Module::find($moduleName);
            
            if (!$module) {
                return response()->json([
                    'success' => false,
                    'message' => 'Module not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'enabled' => $module->isEnabled(),
                'name' => $module->getName(),
                'description' => $module->getDescription()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error getting module status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Enable all modules
     */
    public function enableAll()
    {
        try {
            $modules = Module::all();
            $enabledCount = 0;
            $errors = [];

            foreach ($modules as $module) {
                try {
                    if ($module->isDisabled()) {
                        $module->enable();
                        $enabledCount++;
                    }
                } catch (\Exception $e) {
                    $errors[] = "Failed to enable {$module->getName()}: {$e->getMessage()}";
                }
            }

            // Clear cache
            Artisan::call('cache:clear');
            Artisan::call('config:clear');

            $message = "Successfully enabled {$enabledCount} module(s)";
            if (count($errors) > 0) {
                $message .= ". Errors: " . implode(', ', $errors);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'enabled_count' => $enabledCount,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error enabling all modules: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Disable all modules
     */
    public function disableAll()
    {
        try {
            $modules = Module::all();
            $disabledCount = 0;
            $errors = [];

            foreach ($modules as $module) {
                try {
                    if ($module->isEnabled()) {
                        $module->disable();
                        $disabledCount++;
                    }
                } catch (\Exception $e) {
                    $errors[] = "Failed to disable {$module->getName()}: {$e->getMessage()}";
                }
            }

            // Clear cache
            Artisan::call('cache:clear');
            Artisan::call('config:clear');

            $message = "Successfully disabled {$disabledCount} module(s)";
            if (count($errors) > 0) {
                $message .= ". Errors: " . implode(', ', $errors);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'disabled_count' => $disabledCount,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error disabling all modules: ' . $e->getMessage()
            ], 500);
        }
    }
}
