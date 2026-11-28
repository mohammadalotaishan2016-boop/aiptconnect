<?php

return [
    'accepted' => 'The :attribute must be accepted.',
    'accepted_if' => 'The :attribute must be accepted when :other is :value.',
    'active_url' => 'The :attribute is not a valid URL.',
    'after' => 'The :attribute must be a date after :date.',
    'after_or_equal' => 'The :attribute must be a date after or equal to :date.',
    'alpha' => 'The :attribute must only contain letters.',
    'alpha_dash' => 'The :attribute must only contain letters, numbers, dashes and underscores.',
    'alpha_num' => 'The :attribute must only contain letters and numbers.',
    'array' => 'The :attribute must be an array.',
    'ascii' => 'The :attribute must only contain single-byte alphanumeric characters and symbols.',
    'before' => 'The :attribute must be a date before :date.',
    'before_or_equal' => 'The :attribute must be a date before or equal to :date.',
    'between' => [
        'array' => 'The :attribute must have between :min and :max items.',
        'file' => 'The :attribute must be between :min and :max kilobytes.',
        'numeric' => 'The :attribute must be between :min and :max.',
        'string' => 'The :attribute must be between :min and :max characters.',
    ],
    'boolean' => 'The :attribute field must be true or false.',
    'can' => 'The :attribute field contains an unauthorized value.',
    'confirmed' => 'The :attribute confirmation does not match.',
    'current_password' => 'The password is incorrect.',
    'date' => 'The :attribute is not a valid date.',
    'date_equals' => 'The :attribute must be a date equal to :date.',
    'date_format' => 'The :attribute does not match the format :format.',
    'decimal' => 'The :attribute must have :decimal decimal places.',
    'declined' => 'The :attribute must be declined.',
    'declined_if' => 'The :attribute must be declined when :other is :value.',
    'different' => 'The :attribute and :other must be different.',
    'digits' => 'The :attribute must be :digits digits.',
    'digits_between' => 'The :attribute must be between :min and :max digits.',
    'dimensions' => 'The :attribute has invalid image dimensions.',
    'distinct' => 'The :attribute field has a duplicate value.',
    'doesnt_end_with' => 'The :attribute may not end with one of the following: :values.',
    'doesnt_start_with' => 'The :attribute may not start with one of the following: :values.',
    'email' => 'The :attribute must be a valid email address.',
    'ends_with' => 'The :attribute must end with one of the following: :values.',
    'enum' => 'The selected :attribute is invalid.',
    'exists' => 'The selected :attribute is invalid.',
    'extensions' => 'The :attribute must have one of the following extensions: :values.',
    'file' => 'The :attribute must be a file.',
    'filled' => 'The :attribute field must have a value.',
    'gt' => [
        'array' => 'The :attribute must have more than :value items.',
        'file' => 'The :attribute must be greater than :value kilobytes.',
        'numeric' => 'The :attribute must be greater than :value.',
        'string' => 'The :attribute must be greater than :value characters.',
    ],
    'gte' => [
        'array' => 'The :attribute must have :value items or more.',
        'file' => 'The :attribute must be greater than or equal to :value kilobytes.',
        'numeric' => 'The :attribute must be greater than or equal to :value.',
        'string' => 'The :attribute must be greater than or equal to :value characters.',
    ],
    'hex_color' => 'The :attribute must be a valid hexadecimal color.',
    'image' => 'The :attribute must be an image.',
    'in' => 'The selected :attribute is invalid.',
    'in_array' => 'The :attribute field does not exist in :other.',
    'integer' => 'The :attribute must be an integer.',
    'ip' => 'The :attribute must be a valid IP address.',
    'ipv4' => 'The :attribute must be a valid IPv4 address.',
    'ipv6' => 'The :attribute must be a valid IPv6 address.',
    'json' => 'The :attribute must be a valid JSON string.',
    'lowercase' => 'The :attribute must be lowercase.',
    'lt' => [
        'array' => 'The :attribute must have less than :value items.',
        'file' => 'The :attribute must be less than :value kilobytes.',
        'numeric' => 'The :attribute must be less than :value.',
        'string' => 'The :attribute must be less than :value characters.',
    ],
    'lte' => [
        'array' => 'The :attribute must not have more than :value items.',
        'file' => 'The :attribute must be less than or equal to :value kilobytes.',
        'numeric' => 'The :attribute must be less than or equal to :value.',
        'string' => 'The :attribute must be less than or equal to :value characters.',
    ],
    'mac_address' => 'The :attribute must be a valid MAC address.',
    'max' => [
        'array' => 'The :attribute must not have more than :max items.',
        'file' => 'The :attribute must not be greater than :max kilobytes.',
        'numeric' => 'The :attribute must not be greater than :max.',
        'string' => 'The :attribute must not be greater than :max characters.',
    ],
    'max_digits' => 'The :attribute must not have more than :max digits.',
    'mimes' => 'The :attribute must be a file of type: :values.',
    'mimetypes' => 'The :attribute must be a file of type: :values.',
    'min' => [
        'array' => 'The :attribute must have at least :min items.',
        'file' => 'The :attribute must be at least :min kilobytes.',
        'numeric' => 'The :attribute must be at least :min.',
        'string' => 'The :attribute must be at least :min characters.',
    ],
    'min_digits' => 'The :attribute must have at least :min digits.',
    'missing' => 'The :attribute field is missing.',
    'missing_if' => 'The :attribute field is missing when :other is :value.',
    'missing_unless' => 'The :attribute field is missing unless :other is :value.',
    'missing_with' => 'The :attribute field is missing when :values is present.',
    'missing_with_all' => 'The :attribute field is missing when :values are present.',
    'multiple_of' => 'The :attribute must be a multiple of :value.',
    'not_in' => 'The selected :attribute is invalid.',
    'not_regex' => 'The :attribute format is invalid.',
    'numeric' => 'The :attribute must be a number.',
    'password' => [
        'letters' => 'The :attribute must contain at least one letter.',
        'mixed' => 'The :attribute must contain at least one uppercase and one lowercase letter.',
        'numbers' => 'The :attribute must contain at least one number.',
        'symbols' => 'The :attribute must contain at least one symbol.',
        'uncompromised' => 'The given :attribute has appeared in a data leak. Please choose a different :attribute.',
    ],
    'present' => 'The :attribute field must be present.',
    'present_if' => 'The :attribute field must be present when :other is :value.',
    'present_unless' => 'The :attribute field must be present unless :other is :value.',
    'present_with' => 'The :attribute field must be present when :values is present.',
    'present_with_all' => 'The :attribute field must be present when :values are present.',
    'prohibited' => 'The :attribute field is prohibited.',
    'prohibited_if' => 'The :attribute field is prohibited when :other is :value.',
    'prohibited_unless' => 'The :attribute field is prohibited unless :other is :value.',
    'prohibits' => 'The :attribute field prohibits :other from being present.',
    'regex' => 'The :attribute format is invalid.',
    'required' => 'The :attribute field is required.',
    'required_array_keys' => 'The :attribute field must contain entries for: :values.',
    'required_if' => 'The :attribute field is required when :other is :value.',
    'required_if_accepted' => 'The :attribute field is required when :other is accepted.',
    'required_unless' => 'The :attribute field is required unless :other is in :values.',
    'required_with' => 'The :attribute field is required when :values is present.',
    'required_with_all' => 'The :attribute field is required when :values are present.',
    'required_without' => 'The :attribute field is required when :values is not present.',
    'required_without_all' => 'The :attribute field is required when none of :values are present.',
    'same' => 'The :attribute and :other must match.',
    'size' => [
        'array' => 'The :attribute must contain :size items.',
        'file' => 'The :attribute must be :size kilobytes.',
        'numeric' => 'The :attribute must be :size.',
        'string' => 'The :attribute must be :size characters.',
    ],
    'starts_with' => 'The :attribute must start with one of the following: :values.',
    'string' => 'The :attribute must be a string.',
    'timezone' => 'The :attribute must be a valid timezone.',
    'unique' => 'The :attribute has already been taken.',
    'uploaded' => 'The :attribute failed to upload.',
    'uppercase' => 'The :attribute must be uppercase.',
    'url' => 'The :attribute format is invalid.',
    'ulid' => 'The :attribute must be a valid ULID.',
    'uuid' => 'The :attribute must be a valid UUID.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "rule.attribute" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
        'employee_id' => [
            'required' => 'Please select an employee.',
            'exists' => 'The selected employee does not exist.',
        ],
        'department_id' => [
            'required' => 'Please select a department.',
            'exists' => 'The selected department does not exist.',
        ],
        'position_id' => [
            'required' => 'Please select a position.',
            'exists' => 'The selected position does not exist.',
        ],
        'manager_id' => [
            'exists' => 'The selected manager does not exist.',
        ],
        'leave_type' => [
            'required' => 'Please select a leave type.',
            'in' => 'The selected leave type is invalid.',
        ],
        'start_date' => [
            'required' => 'Please select a start date.',
            'date' => 'Please enter a valid start date.',
            'after_or_equal' => 'Start date must be today or a future date.',
        ],
        'end_date' => [
            'required' => 'Please select an end date.',
            'date' => 'Please enter a valid end date.',
            'after' => 'End date must be after start date.',
        ],
        'reason' => [
            'required' => 'Please provide a reason.',
            'string' => 'Reason must be text.',
            'max' => 'Reason cannot exceed :max characters.',
        ],
        'salary' => [
            'required' => 'Please enter the salary amount.',
            'numeric' => 'Salary must be a number.',
            'min' => 'Salary must be at least :min.',
        ],
        'email' => [
            'required' => 'Please enter an email address.',
            'email' => 'Please enter a valid email address.',
            'unique' => 'This email address is already registered.',
        ],
        'phone' => [
            'required' => 'Please enter a phone number.',
            'string' => 'Phone number must be text.',
            'max' => 'Phone number cannot exceed :max characters.',
        ],
        'hire_date' => [
            'required' => 'Please select a hire date.',
            'date' => 'Please enter a valid hire date.',
            'before_or_equal' => 'Hire date cannot be in the future.',
        ],
        'date_of_birth' => [
            'required' => 'Please select a date of birth.',
            'date' => 'Please enter a valid date of birth.',
            'before' => 'Date of birth must be in the past.',
        ],
        'excuse_limit' => [
            'exceeded' => 'You have exceeded the monthly excuse limit (max 3 per month).',
        ],
        'leave_balance' => [
            'insufficient' => 'Insufficient leave balance for the requested period.',
        ],
        'file' => [
            'required' => 'Please select a file to upload.',
            'file' => 'The uploaded file is invalid.',
            'mimes' => 'The file must be one of the following types: :values.',
            'max' => 'The file size cannot exceed :max kilobytes.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [
        'name' => 'name',
        'username' => 'username',
        'email' => 'email address',
        'password' => 'password',
        'password_confirmation' => 'password confirmation',
        'city' => 'city',
        'country' => 'country',
        'address' => 'address',
        'phone' => 'phone number',
        'mobile' => 'mobile number',
        'age' => 'age',
        'sex' => 'sex',
        'gender' => 'gender',
        'day' => 'day',
        'month' => 'month',
        'year' => 'year',
        'hour' => 'hour',
        'minute' => 'minute',
        'second' => 'second',
        'title' => 'title',
        'content' => 'content',
        'description' => 'description',
        'excerpt' => 'excerpt',
        'date' => 'date',
        'time' => 'time',
        'available' => 'available',
        'size' => 'size',
        'first_name' => 'first name',
        'last_name' => 'last name',
        'full_name' => 'full name',
        'employee_id' => 'employee',
        'department_id' => 'department',
        'position_id' => 'position',
        'manager_id' => 'manager',
        'leave_type' => 'leave type',
        'start_date' => 'start date',
        'end_date' => 'end date',
        'total_days' => 'total days',
        'reason' => 'reason',
        'status' => 'status',
        'salary' => 'salary',
        'hire_date' => 'hire date',
        'date_of_birth' => 'date of birth',
        'phone_number' => 'phone number',
        'emergency_contact' => 'emergency contact',
        'bank_account' => 'bank account',
        'tax_id' => 'tax ID',
        'social_security_number' => 'social security number',
        'passport_number' => 'passport number',
        'drivers_license' => 'driver\'s license',
        'work_permit' => 'work permit',
        'visa_number' => 'visa number',
        'training_title' => 'training title',
        'training_description' => 'training description',
        'training_duration' => 'training duration',
        'training_cost' => 'training cost',
        'performance_rating' => 'performance rating',
        'performance_comments' => 'performance comments',
        'attendance_date' => 'attendance date',
        'check_in_time' => 'check-in time',
        'check_out_time' => 'check-out time',
        'working_hours' => 'working hours',
        'overtime_hours' => 'overtime hours',
        'excuse_reason' => 'excuse reason',
        'excuse_date' => 'excuse date',
        'salary_month' => 'salary month',
        'salary_year' => 'salary year',
        'salary_amount' => 'salary amount',
        'benefit_name' => 'benefit name',
        'benefit_description' => 'benefit description',
        'benefit_cost' => 'benefit cost',
        'document_title' => 'document title',
        'document_type' => 'document type',
        'document_file' => 'document file',
        'recruitment_position' => 'recruitment position',
        'recruitment_description' => 'recruitment description',
        'onboarding_employee' => 'onboarding employee',
        'onboarding_status' => 'onboarding status',
        'compensation_type' => 'compensation type',
        'compensation_amount' => 'compensation amount',
        'payroll_period' => 'payroll period',
        'payroll_total' => 'payroll total',
        'work_schedule_name' => 'work schedule name',
        'work_schedule_description' => 'work schedule description',
        'shift_name' => 'shift name',
        'shift_start_time' => 'shift start time',
        'shift_end_time' => 'shift end time',
    ],
];
































