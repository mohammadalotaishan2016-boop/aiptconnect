<?php

namespace App\Helpers;

class SidebarHelper
{
    /**
     * Get the appropriate sidebar based on user department and context.
     * Used by acc-transactions (dashboard, create, edit, etc.) and other shared pages.
     *
     * NOTE: There is no sidebar middleware. The sidebar is chosen only here when the view
     * calls @include(\App\Helpers\SidebarHelper::getSidebar()). Order: (1) query params
     * from_module / from_litigation / from_patent / from_teamwatch, then (2) current
     * user's department_id. Litigation (7), Patent (8), TeamWatch (3) get module sidebars;
     * others get main app sidebar.
     *
     * @param string|null $fromModule
     * @param int|null $departmentId
     * @return string
     */
    public static function getSidebar($fromModule = null, $departmentId = null)
    {
        $user = auth()->user();
        $departmentId = $departmentId ?? ($user ? $user->department_id : null);
        $fromModule = $fromModule ?? request()->get('from_module');

        $fromLitigation = request()->get('from_litigation');
        $fromPatent = request()->get('from_patent');
        $fromTeamwatch = request()->get('from_teamwatch');
        $isFromLitigation = $fromLitigation === 'true' || $fromLitigation === true;
        $isFromPatent = $fromPatent === 'true' || $fromPatent === true;
        $isFromTeamwatch = $fromTeamwatch === 'true' || $fromTeamwatch === true;

        $selectedSidebar = 'layouts.sidebar';
        if ($fromModule === 'litigation' || $isFromLitigation || $departmentId == 7) {
            $selectedSidebar = 'litigation::layouts.sidebar';
        } elseif ($fromModule === 'patent' || $isFromPatent || $departmentId == 8) {
            $selectedSidebar = 'patent::layouts.sidebar';
        } elseif ($fromModule === 'teamwatch' || $isFromTeamwatch || $departmentId == 3) {
            $selectedSidebar = 'teamwatch::layouts.sidebar';
        }

        return $selectedSidebar;
    }
    
    /**
     * Get department name by ID
     * 
     * @param int $departmentId
     * @return string
     */
    public static function getDepartmentName($departmentId)
    {
        $departments = [
            1 => 'Admin',
            2 => 'IT',
            3 => 'TeamWatch',
            4 => 'Translation',
            5 => 'HR',
            6 => 'Trademarks',
            7 => 'Litigation',
            8 => 'Patents',
            9 => 'Accounting',
        ];
        
        return $departments[$departmentId] ?? 'Unknown';
    }
    
    /**
     * Get module name by department ID
     * 
     * @param int $departmentId
     * @return string
     */
    public static function getModuleName($departmentId)
    {
        $modules = [
            1 => 'admin',
            2 => 'it',
            3 => 'teamwatch',
            4 => 'translation',
            5 => 'hr',
            6 => 'trademark',
            7 => 'litigation',
            8 => 'patent',
            9 => 'accounting',
        ];
        
        return $modules[$departmentId] ?? 'main';
    }
    
    /**
     * Check if a module has its own sidebar
     * 
     * @param int $departmentId
     * @return bool
     */
    public static function hasModuleSidebar($departmentId)
    {
        $modulesWithSidebars = [3, 7, 8]; // TeamWatch, Litigation, Patents
        
        return in_array($departmentId, $modulesWithSidebars);
    }
}
