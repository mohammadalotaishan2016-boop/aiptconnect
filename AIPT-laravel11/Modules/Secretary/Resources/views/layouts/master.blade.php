<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Atty Mohamed Decisions Module') - {{ config('app.name') }}</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap4.min.css">
    <!-- Summernote (rich textarea like requirements edit) -->
    <link rel="stylesheet" href="{{ asset('plugins/summernote/summernote-bs4.min.css') }}">
    
    <style>
        .secretary-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); 
            transition: transform 0.2s ease-in-out;
        }
        
        .secretary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
        }
        
        .priority-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
        }
        
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
        }
        
        .ticket-card {
            border-left: 4px solid #007bff;
            margin-bottom: 1rem;
        }
        
        .ticket-card.urgent {
            border-left-color: #dc3545;
        }
        
        .ticket-card.high {
            border-left-color: #fd7e14;
        }
        
        .ticket-card.medium {
            border-left-color: #ffc107;
        }
        
        .ticket-card.low {
            border-left-color: #28a745;
        }
        
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .stats-card.success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        
        .stats-card.warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .stats-card.info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        .stats-card.danger {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }
        
        .timeline-item {
            position: relative;
            padding-left: 2rem;
            margin-bottom: 1.5rem;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #007bff;
        }
        
        .timeline-item::after {
            content: '';
            position: absolute;
            left: 5px;
            top: 12px;
            width: 2px;
            height: calc(100% + 1rem);
            background: #e9ecef;
        }
        
        .timeline-item:last-child::after {
            display: none;
        }
        
        .btn-secretary {
            border-radius: 0.5rem;
            font-weight: 500;
            transition: all 0.2s ease-in-out;
        }
        
        .btn-secretary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        .filter-card {
            background: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .ticket-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .attachment-item {
            display: block;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            margin: 0 0 0.75rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 0.25rem;
            border: 1px solid #dee2e6;
        }
        
        .comment-bubble {
            background: #f8f9fa;
            border-radius: 1rem;
            padding: 1rem;
            margin-bottom: 1rem;
            position: relative;
        }
        
        .comment-bubble.internal {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        
        .comment-bubble::before {
            content: '';
            position: absolute;
            left: -8px;
            top: 20px;
            width: 0;
            height: 0;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-right: 8px solid #f8f9fa;
        }
        
        .comment-bubble.internal::before {
            border-right-color: #fff3cd;
        }

        /* Bidi-safe text editing (Arabic/English mixed) */
        .secretary-bidi-auto {
            direction: auto;
            unicode-bidi: plaintext;
            text-align: start;
        }

        /* Summernote editable area needs explicit bidi handling */
        .note-editor.note-frame .note-editing-area .note-editable {
            direction: auto;
            unicode-bidi: plaintext;
            text-align: start;
        }

        .note-editor.note-frame .note-editing-area .note-editable p,
        .note-editor.note-frame .note-editing-area .note-editable div {
            unicode-bidi: inherit;
        }

        .select2-container {
            max-width: 100% !important;
        }

        /* iPhone 16 Pro Max portrait is 440px wide. */
        @media (max-width: 480px) {
            html, body {
                overflow-x: hidden;
            }
            .content-wrapper,
            .content,
            .container-fluid,
            .card,
            .card-body {
                max-width: 100%;
            }
            .container-fluid {
                padding-left: 0.75rem;
                padding-right: 0.75rem;
            }
            .content-header h1 {
                font-size: 1.25rem;
                overflow-wrap: anywhere;
            }
            .content-header .breadcrumb {
                float: none !important;
                flex-wrap: wrap;
                padding-left: 0;
                background: transparent;
            }
            .main-header .nav-link.dropdown-toggle {
                max-width: 8.5rem;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .main-header > a.sidebar-link {
                display: none !important;
            }
            img, iframe, video, audio, canvas, svg {
                max-width: 100%;
            }
            .comment-bubble {
                margin-left: 0;
                overflow-wrap: anywhere;
            }
            .comment-bubble::before {
                display: none;
            }
            .pagination {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
    </style>
    
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <!-- Navbar -->
    @include('secretary::layouts.navbar')
    
    <!-- Main Sidebar Container -->
    @include('secretary::layouts.sidebar')
    
    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">@yield('page-title', 'Atty Management  Module')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('secretary.dashboard') }}">Atty Management </a></li>
                            @yield('breadcrumbs')
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle mr-2"></i>
                        {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <strong>Please fix the following errors:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                
                @yield('content')
            </div>
        </section>
    </div>
    
    <!-- Footer -->
    @include('secretary::layouts.footer')
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- DataTables -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap4.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- Summernote -->
<script src="{{ asset('plugins/summernote/summernote-bs4.min.js') }}"></script>

<script>
    $(document).ready(function() {
        // Initialize Select2
        $('.select2').select2({
            theme: 'bootstrap-5',
            placeholder: 'Select an option',
            allowClear: true
        });
        
        // Initialize DataTables
        if ($.fn.DataTable) {
            $('.data-table').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[0, 'desc']],
                columnDefs: [
                    { orderable: false, targets: -1 }
                ]
            });
        }
        
        // Auto-hide alerts
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
        
        // Confirm delete actions
        $('[data-confirm-delete]').on('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to delete this item?')) {
                $(this).closest('form').submit();
            }
        });
    });

    // Initialize Summernote editors (opt-in via .js-summernote)
    $(document).ready(function () {
        if (typeof $.fn.summernote !== 'function') return;
        var wordToolbar = [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
            ['fontname', ['fontname']],
            ['fontsize', ['fontsize']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['height', ['height']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'hr']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ];
        var basicToolbar = [
            ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['link', 'table', 'hr']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ];

        $('.js-summernote').each(function () {
            var $el = $(this);
            if ($el.data('summernote')) return;
            var height = parseInt($el.data('height') || '180', 10);
            var word = $el.hasClass('js-summernote-word');
            $el.summernote({
                height: isNaN(height) ? 180 : height,
                placeholder: word ? 'Edit like Word…' : ($el.attr('placeholder') || ''),
                toolbar: word ? wordToolbar : basicToolbar,
                fontNames: ['Times New Roman', 'Arial', 'Courier New', 'Georgia', 'Tahoma', 'Verdana'],
                fontSizes: ['8', '9', '10', '11', '12', '14', '16', '18', '24', '36'],
                callbacks: word ? {
                    onInit: function () {
                        $el.next('.note-editor').find('.note-editable').css({
                            'font-family': "'Times New Roman', Times, serif",
                            'font-size': '12pt',
                            'background': '#fff'
                        });
                    }
                } : {}
            });

            // Make the underlying textarea bidi-safe too (used by codeview and form submit).
            $el.addClass('secretary-bidi-auto').attr('dir', 'auto');
        });

        // Keep Summernote content direction aligned with typed language.
        function secretaryFirstStrongDir(text) {
            if (!text) return null;
            // Arabic/Hebrew blocks => rtl
            var rtl = /[\u0590-\u05FF\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/;
            // Latin letters/digits => ltr
            var ltr = /[A-Za-z0-9]/;
            for (var i = 0; i < text.length; i++) {
                var ch = text[i];
                if (rtl.test(ch)) return 'rtl';
                if (ltr.test(ch)) return 'ltr';
            }
            return null;
        }

        function secretarySyncSummernoteDir($textarea) {
            if (!$textarea || !$textarea.length) return;
            var $editor = $textarea.next('.note-editor');
            if (!$editor.length) return;
            var $editable = $editor.find('.note-editable');
            if (!$editable.length) return;

            var plain = String($editable.text() || '').trim();
            var dir = secretaryFirstStrongDir(plain) || 'auto';
            $editable.attr('dir', dir);
            // Let CSS handle alignment via text-align:start
        }

        // Bind after init to avoid expensive observers.
        $(document).on('keyup paste input', '.note-editor .note-editable', function () {
            var $editable = $(this);
            var $textarea = $editable.closest('.note-editor').prev('textarea.js-summernote');
            secretarySyncSummernoteDir($textarea);
        });

        // Initial pass
        $('textarea.js-summernote').each(function () {
            secretarySyncSummernoteDir($(this));
        });
    });
    
    // Setup CSRF token for AJAX requests
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@auth
@include('layouts.partials.notification-poll')
@endauth

@stack('scripts')
</body>
</html>

