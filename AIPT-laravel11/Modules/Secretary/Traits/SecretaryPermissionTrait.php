<?php

namespace Modules\Secretary\Traits;

trait SecretaryPermissionTrait
{
    /**
     * Check if user can view dashboard
     */
    public function canViewDashboard()
    {
        return auth()->user()->can('secretary-dashboard-view');
    }

    /**
     * Check if user can manage tickets
     */
    public function canManageTickets()
    {
        return auth()->user()->can('secretary-ticket-list') || 
               auth()->user()->can('secretary-ticket-create') ||
               auth()->user()->can('secretary-ticket-edit');
    }

    /**
     * Check if user can create tickets
     */
    public function canCreateTickets()
    {
        return auth()->user()->can('secretary-ticket-create');
    }

    /**
     * Check if user can edit tickets
     */
    public function canEditTickets()
    {
        return auth()->user()->can('secretary-ticket-edit');
    }

    /**
     * Check if user can delete tickets
     */
    public function canDeleteTickets()
    {
        return auth()->user()->can('secretary-ticket-delete');
    }

    /**
     * Check if user can assign tickets
     */
    public function canAssignTickets()
    {
        return auth()->user()->can('secretary-ticket-assign');
    }

    /**
     * Check if user can update ticket status
     */
    public function canUpdateTicketStatus()
    {
        return auth()->user()->can('secretary-ticket-status-update');
    }

    /**
     * Check if user can update ticket priority
     */
    public function canUpdateTicketPriority()
    {
        return auth()->user()->can('secretary-ticket-priority-update');
    }

    /**
     * Check if user can manage comments
     */
    public function canManageComments()
    {
        return auth()->user()->can('secretary-comment-create') ||
               auth()->user()->can('secretary-comment-edit') ||
               auth()->user()->can('secretary-comment-delete');
    }

    /**
     * Check if user can create comments
     */
    public function canCreateComments()
    {
        return auth()->user()->can('secretary-comment-create');
    }

    /**
     * Check if user can edit comments
     */
    public function canEditComments()
    {
        return auth()->user()->can('secretary-comment-edit');
    }

    /**
     * Check if user can delete comments
     */
    public function canDeleteComments()
    {
        return auth()->user()->can('secretary-comment-delete');
    }

    /**
     * Check if user can create internal comments
     */
    public function canCreateInternalComments()
    {
        return auth()->user()->can('secretary-comment-internal');
    }

    /**
     * Check if user can manage attachments
     */
    public function canManageAttachments()
    {
        return auth()->user()->can('secretary-attachment-upload') ||
               auth()->user()->can('secretary-attachment-download') ||
               auth()->user()->can('secretary-attachment-delete');
    }

    /**
     * Check if user can upload attachments
     */
    public function canUploadAttachments()
    {
        return auth()->user()->can('secretary-attachment-upload');
    }

    /**
     * Check if user can download attachments
     */
    public function canDownloadAttachments()
    {
        return auth()->user()->can('secretary-attachment-download');
    }

    /**
     * Check if user can delete attachments
     */
    public function canDeleteAttachments()
    {
        return auth()->user()->can('secretary-attachment-delete');
    }

    /**
     * Check if user can view reports
     */
    public function canViewReports()
    {
        return auth()->user()->can('secretary-report-view');
    }

    /**
     * Check if user can view analytics
     */
    public function canViewAnalytics()
    {
        return auth()->user()->can('secretary-report-analytics');
    }

    /**
     * Check if user can view performance reports
     */
    public function canViewPerformanceReports()
    {
        return auth()->user()->can('secretary-report-performance');
    }

    /**
     * Check if user can export data
     */
    public function canExportData()
    {
        return auth()->user()->can('secretary-report-export') ||
               auth()->user()->can('secretary-ticket-export');
    }

    /**
     * Check if user can manage settings
     */
    public function canManageSettings()
    {
        return auth()->user()->can('secretary-settings-view') ||
               auth()->user()->can('secretary-settings-update');
    }

    /**
     * Check if user can manage categories
     */
    public function canManageCategories()
    {
        return auth()->user()->can('secretary-settings-categories');
    }

    /**
     * Check if user can manage priorities
     */
    public function canManagePriorities()
    {
        return auth()->user()->can('secretary-settings-priorities');
    }

    /**
     * Check if user has admin privileges
     */
    public function isSecretaryAdmin()
    {
        return auth()->user()->hasRole('Secretary Admin') || 
               auth()->user()->hasRole('SuperAdmin') ||
               auth()->user()->can('secretary-admin-all');
    }

    /**
     * Check if user can perform bulk actions
     */
    public function canPerformBulkActions()
    {
        return auth()->user()->can('secretary-ticket-bulk-actions');
    }

    /**
     * Check if user can import data
     */
    public function canImportData()
    {
        return auth()->user()->can('secretary-ticket-import');
    }

    /**
     * Check if user can merge tickets
     */
    public function canMergeTickets()
    {
        return auth()->user()->can('secretary-ticket-merge');
    }

    /**
     * Check if user can duplicate tickets
     */
    public function canDuplicateTickets()
    {
        return auth()->user()->can('secretary-ticket-duplicate');
    }
}
