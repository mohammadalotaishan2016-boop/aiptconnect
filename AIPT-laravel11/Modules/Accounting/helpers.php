<?php

if (!function_exists('user_has_role')) {
    /**
     * Check if the authenticated user has a specific role
     *
     * @param string $roleName
     * @return bool
     */
    function user_has_role($roleName) {
        if (!auth()->check()) {
            return false;
        }
        
        $user = auth()->user();
        
        // Check if user has the role directly
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole($roleName);
        }
        
        // Check if user has the role through permissions
        if (method_exists($user, 'hasPermissionTo')) {
            return $user->hasPermissionTo($roleName);
        }
        
        // Fallback: check if user has any role that matches
        if (method_exists($user, 'roles')) {
            return $user->roles()->where('name', $roleName)->exists();
        }
        
        return false;
    }
}

if (!function_exists('user_has_permission')) {
    /**
     * Check if the authenticated user has a specific permission
     *
     * @param string $permissionName
     * @return bool
     */
    function user_has_permission($permissionName) {
        if (!auth()->check()) {
            return false;
        }
        
        $user = auth()->user();
        
        if (method_exists($user, 'hasPermissionTo')) {
            return $user->hasPermissionTo($permissionName);
        }
        
        return false;
    }
}

if (!function_exists('user_is_accounting_manager')) {
    /**
     * Check if the authenticated user is an accounting manager
     *
     * @return bool
     */
    function user_is_accounting_manager() {
        return user_has_role('accounting-manager') || 
               user_has_role('admin') || 
               user_has_role('super-admin');
    }
}

if (!function_exists('user_is_accounting_employee')) {
    /**
     * Check if the authenticated user is an accounting employee
     *
     * @return bool
     */
    function user_is_accounting_employee() {
        return user_has_role('accounting-employee') || 
               user_has_role('accounting-manager') || 
               user_has_role('admin') || 
               user_has_role('super-admin');
    }
}

if (!function_exists('user_has_accounting_access')) {
    /**
     * Check if the authenticated user has access to accounting module
     *
     * @return bool
     */
    function user_has_accounting_access() {
        if (!auth()->check()) {
            return false;
        }
        
        $user = auth()->user();
        
        // Check if user has accounting department access
        $accountingDepartments = [1, 2, 3, 4, 5, 6, 8];
        
        if (in_array($user->department_id, $accountingDepartments)) {
            return true;
        }
        
        // Check if user has accounting permissions
        if (user_has_permission('accounting-access')) {
            return true;
        }
        
        // Check if user has accounting roles
        if (user_has_role(['accounting-manager', 'accounting-employee', 'accounting-viewer'])) {
            return true;
        }
        
        // Check if user is admin or super admin
        if (user_has_role(['admin', 'super-admin'])) {
            return true;
        }
        
        return false;
    }
}

if (!function_exists('money')) {
    /**
     * Format a number as currency
     *
     * @param float $amount
     * @param string $currency
     * @param string $locale
     * @return string
     */
    function money($amount, $currency = 'USD', $locale = 'en_US') {
        if ($amount === null || $amount === '') {
            return '$0.00';
        }

        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'SAR' => 'SAR ',
            'AED' => 'AED ',
        ];
        $symbol = $symbols[$currency] ?? $currency . ' ';

        if (class_exists('NumberFormatter')) {
            try {
                $formatter = new \NumberFormatter($locale, \NumberFormatter::CURRENCY);
                return $formatter->formatCurrency((float) $amount, $currency);
            } catch (\Exception $e) {
                // Fallback below
            }
        }

        return $symbol . number_format((float) $amount, 2);
    }
}

if (!function_exists('format_currency')) {
    /**
     * Format currency with custom options
     *
     * @param float $amount
     * @param string $currency
     * @param int $decimals
     * @return string
     */
    function format_currency($amount, $currency = 'USD', $decimals = 2) {
        if ($amount === null || $amount === '') {
            return '$0.00';
        }
        
        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'SAR' => 'SAR ',
            'AED' => 'AED ',
        ];
        
        $symbol = $symbols[$currency] ?? '$';
        return $symbol . number_format($amount, $decimals);
    }
} 