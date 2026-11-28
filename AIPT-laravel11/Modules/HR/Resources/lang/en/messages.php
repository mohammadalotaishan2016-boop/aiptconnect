<?php

return [
    // General Messages
    'created_successfully' => ':item created successfully.',
    'updated_successfully' => ':item updated successfully.',
    'deleted_successfully' => ':item deleted successfully.',
    'action_completed' => 'Action completed successfully.',
    'action_failed' => 'Action failed. Please try again.',
    'access_denied' => 'Access denied. You do not have permission to perform this action.',
    'not_found' => ':item not found.',
    'validation_failed' => 'Please check your input and try again.',

    // Employee Messages
    'employee' => 'Employee',
    'employees' => 'Employees',
    'employee_created' => 'Employee created successfully.',
    'employee_updated' => 'Employee updated successfully.',
    'employee_deleted' => 'Employee deleted successfully.',
    'employee_not_found' => 'Employee not found.',
    'employee_already_exists' => 'Employee already exists with this information.',

    // Department Messages
    'department' => 'Department',
    'departments' => 'Departments',
    'department_created' => 'Department created successfully.',
    'department_updated' => 'Department updated successfully.',
    'department_deleted' => 'Department deleted successfully.',
    'department_not_found' => 'Department not found.',
    'department_has_employees' => 'Cannot delete department with active employees.',

    // Position Messages
    'position' => 'Position',
    'positions' => 'Positions',
    'position_created' => 'Position created successfully.',
    'position_updated' => 'Position updated successfully.',
    'position_deleted' => 'Position deleted successfully.',
    'position_not_found' => 'Position not found.',

    // Leave Messages
    'leave' => 'Leave',
    'leaves' => 'Leaves',
    'leave_request_created' => 'Leave request submitted successfully.',
    'leave_request_updated' => 'Leave request updated successfully.',
    'leave_request_deleted' => 'Leave request deleted successfully.',
    'leave_request_approved' => 'Leave request approved successfully.',
    'leave_request_rejected' => 'Leave request rejected successfully.',
    'leave_request_cancelled' => 'Leave request cancelled successfully.',
    'leave_request_not_found' => 'Leave request not found.',
    'insufficient_leave_balance' => 'Insufficient leave balance.',
    'leave_dates_invalid' => 'Leave dates are invalid.',

    // Attendance Messages
    'attendance' => 'Attendance',
    'attendance_recorded' => 'Attendance recorded successfully.',
    'attendance_updated' => 'Attendance updated successfully.',
    'attendance_deleted' => 'Attendance deleted successfully.',
    'attendance_not_found' => 'Attendance record not found.',
    'attendance_already_recorded' => 'Attendance already recorded for this date.',

    // Performance Messages
    'performance' => 'Performance',
    'performance_review_created' => 'Performance review created successfully.',
    'performance_review_updated' => 'Performance review updated successfully.',
    'performance_review_deleted' => 'Performance review deleted successfully.',
    'performance_review_not_found' => 'Performance review not found.',

    // Training Messages
    'training' => 'Training',
    'trainings' => 'Trainings',
    'training_created' => 'Training created successfully.',
    'training_updated' => 'Training updated successfully.',
    'training_deleted' => 'Training deleted successfully.',
    'training_not_found' => 'Training not found.',
    'enrollment_successful' => 'Successfully enrolled in training.',
    'enrollment_failed' => 'Failed to enroll in training.',

    // Excuse Messages
    'excuse' => 'Excuse',
    'excuses' => 'Excuses',
    'excuse_created' => 'Excuse request submitted successfully.',
    'excuse_updated' => 'Excuse request updated successfully.',
    'excuse_deleted' => 'Excuse request deleted successfully.',
    'excuse_approved' => 'Excuse request approved successfully.',
    'excuse_rejected' => 'Excuse request rejected successfully.',
    'excuse_not_found' => 'Excuse request not found.',
    'monthly_limit_exceeded' => 'Monthly excuse limit exceeded (max 3 per month).',

    // Salary Confirmation Messages
    'salary_confirmation' => 'Salary Confirmation',
    'salary_confirmations' => 'Salary Confirmations',
    'salary_confirmed' => 'Salary confirmed successfully.',
    'salary_disputed' => 'Salary dispute submitted successfully.',
    'salary_marked_set' => 'Salary marked as set successfully.',
    'salary_confirmation_not_found' => 'Salary confirmation not found.',
    'salary_already_confirmed' => 'Salary already confirmed for this month.',

    // Document Messages
    'document' => 'Document',
    'documents' => 'Documents',
    'document_uploaded' => 'Document uploaded successfully.',
    'document_updated' => 'Document updated successfully.',
    'document_deleted' => 'Document deleted successfully.',
    'document_not_found' => 'Document not found.',
    'document_downloaded' => 'Document downloaded successfully.',

    // Recruitment Messages
    'recruitment' => 'Recruitment',
    'recruitments' => 'Recruitments',
    'recruitment_created' => 'Recruitment process created successfully.',
    'recruitment_updated' => 'Recruitment process updated successfully.',
    'recruitment_deleted' => 'Recruitment process deleted successfully.',
    'recruitment_not_found' => 'Recruitment process not found.',

    // Onboarding Messages
    'onboarding' => 'Onboarding',
    'onboardings' => 'Onboardings',
    'onboarding_created' => 'Onboarding process created successfully.',
    'onboarding_updated' => 'Onboarding process updated successfully.',
    'onboarding_deleted' => 'Onboarding process deleted successfully.',
    'onboarding_not_found' => 'Onboarding process not found.',

    // Compensation Messages
    'compensation' => 'Compensation',
    'compensations' => 'Compensations',
    'compensation_created' => 'Compensation record created successfully.',
    'compensation_updated' => 'Compensation record updated successfully.',
    'compensation_deleted' => 'Compensation record deleted successfully.',
    'compensation_not_found' => 'Compensation record not found.',

    // Payroll Messages
    'payroll' => 'Payroll',
    'payrolls' => 'Payrolls',
    'payroll_created' => 'Payroll created successfully.',
    'payroll_updated' => 'Payroll updated successfully.',
    'payroll_deleted' => 'Payroll deleted successfully.',
    'payroll_not_found' => 'Payroll not found.',
    'payroll_processed' => 'Payroll processed successfully.',

    // Benefit Messages
    'benefit' => 'Benefit',
    'benefits' => 'Benefits',
    'benefit_created' => 'Benefit created successfully.',
    'benefit_updated' => 'Benefit updated successfully.',
    'benefit_deleted' => 'Benefit deleted successfully.',
    'benefit_not_found' => 'Benefit not found.',

    // Work Schedule Messages
    'work_schedule' => 'Work Schedule',
    'work_schedules' => 'Work Schedules',
    'work_schedule_created' => 'Work schedule created successfully.',
    'work_schedule_updated' => 'Work schedule updated successfully.',
    'work_schedule_deleted' => 'Work schedule deleted successfully.',
    'work_schedule_not_found' => 'Work schedule not found.',

    // Validation Messages
    'required_field' => 'The :field field is required.',
    'invalid_email' => 'Please enter a valid email address.',
    'invalid_date' => 'Please enter a valid date.',
    'invalid_number' => 'Please enter a valid number.',
    'min_length' => 'The :field must be at least :min characters.',
    'max_length' => 'The :field may not be greater than :max characters.',
    'unique_field' => 'The :field has already been taken.',
    'date_after' => 'The :field must be a date after :date.',
    'date_before' => 'The :field must be a date before :date.',

    // Status Messages
    'status_active' => 'Active',
    'status_inactive' => 'Inactive',
    'status_pending' => 'Pending',
    'status_approved' => 'Approved',
    'status_rejected' => 'Rejected',
    'status_cancelled' => 'Cancelled',
    'status_completed' => 'Completed',
    'status_in_progress' => 'In Progress',

    // Error Messages
    'general_error' => 'An error occurred. Please try again.',
    'database_error' => 'Database error occurred. Please contact support.',
    'file_upload_error' => 'File upload failed. Please try again.',
    'permission_error' => 'You do not have permission to perform this action.',
    'session_expired' => 'Your session has expired. Please login again.',

    // Success Messages
    'operation_successful' => 'Operation completed successfully.',
    'changes_saved' => 'Your changes have been saved.',
    'record_updated' => 'Record updated successfully.',
    'record_deleted' => 'Record deleted successfully.',

    // Confirmation Messages
    'confirm_delete' => 'Are you sure you want to delete this :item?',
    'confirm_action' => 'Are you sure you want to perform this action?',
    'action_cannot_be_undone' => 'This action cannot be undone.',

    // Info Messages
    'no_records_found' => 'No records found.',
    'loading' => 'Loading...',
    'processing' => 'Processing...',
    'please_wait' => 'Please wait...',

    // Button Labels
    'save' => 'Save',
    'update' => 'Update',
    'delete' => 'Delete',
    'cancel' => 'Cancel',
    'submit' => 'Submit',
    'approve' => 'Approve',
    'reject' => 'Reject',
    'confirm' => 'Confirm',
    'dispute' => 'Dispute',
    'view' => 'View',
    'edit' => 'Edit',
    'create' => 'Create',
    'back' => 'Back',
    'next' => 'Next',
    'previous' => 'Previous',
    'close' => 'Close',
    'search' => 'Search',
    'filter' => 'Filter',
    'export' => 'Export',
    'import' => 'Import',

    // Form Labels
    'first_name' => 'First Name',
    'last_name' => 'Last Name',
    'email' => 'Email',
    'phone' => 'Phone',
    'address' => 'Address',
    'date_of_birth' => 'Date of Birth',
    'hire_date' => 'Hire Date',
    'department' => 'Department',
    'position' => 'Position',
    'manager' => 'Manager',
    'salary' => 'Salary',
    'status' => 'Status',
    'description' => 'Description',
    'start_date' => 'Start Date',
    'end_date' => 'End Date',
    'reason' => 'Reason',
    'notes' => 'Notes',
    'comments' => 'Comments',
    'rating' => 'Rating',
    'score' => 'Score',
    'type' => 'Type',
    'category' => 'Category',
    'amount' => 'Amount',
    'currency' => 'Currency',
    'duration' => 'Duration',
    'location' => 'Location',
    'capacity' => 'Capacity',
    'enrolled' => 'Enrolled',
    'completed' => 'Completed',
    'pending' => 'Pending',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'cancelled' => 'Cancelled',
    'active' => 'Active',
    'inactive' => 'Inactive',
    'total' => 'Total',
    'used' => 'Used',
    'remaining' => 'Remaining',
    'available' => 'Available',
    'required' => 'Required',
    'optional' => 'Optional',
    'yes' => 'Yes',
    'no' => 'No',
    'true' => 'True',
    'false' => 'False',
];
































