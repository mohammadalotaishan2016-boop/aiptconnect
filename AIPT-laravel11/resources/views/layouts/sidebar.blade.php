<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <style>
        /* Custom styles to differentiate main module collapse from inner collapse */
        .nav-sidebar>.nav-item>.nav-treeview {
            background-color: rgba(255, 255, 255, .05);
            padding-left: 10px;
            border-left: 2px solid rgba(255, 255, 255, .1);
            margin-left: 10px;
        }

        .nav-sidebar .nav-treeview .nav-treeview {
            background-color: rgba(0, 0, 0, .1);
            padding-left: 15px;
            border-left: 1px dashed rgba(255, 255, 255, .2);
            margin-left: 10px;
        }

        .nav-sidebar .nav-treeview .nav-link p {
            font-size: 0.95em;
        }

        .nav-sidebar .nav-treeview .nav-treeview .nav-link p {
            font-size: 0.9em;
            color: #c2c7d0;
        }
    </style>
    <!-- Brand Logo -->
    <a href="{{ route('home') }}" class="brand-link">
        <img src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
        <span class="brand-text font-weight-light">{{ config('app.name') }}</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel -->
     

        <!-- SidebarSearch Form -->
        <div class="form-inline">
            <div class="input-group" data-widget="sidebar-search">
                <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
                <div class="input-group-append">
                    <button class="btn btn-sidebar">
                        <i class="fas fa-search fa-fw"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                @if(auth()->check())
                @php
                $user = auth()->user();
                $deptId = $user->department_id;
                $roleId = $user->role_id;
                $isAdmin = ($roleId == 1);
                @endphp

                <li class="nav-item">
                    <a href="{{ route('my-team.index') }}" class="nav-link {{ request()->is('my-team*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-user-friends"></i>
                        <p>My team</p>
                    </a>
                </li>

                {{-- 1. ADMINISTRATION --}}
                @canany(['user-list', 'user-create', 'role-list', 'role-create', 'modules-manage', 'access-control-manage', 'system-updates.manage', 'client-portal-admin-dashboard', 'department-list', 'department-create'])
                <li class="nav-header">ADMINISTRATION</li>
                <li class="nav-item {{ request()->is('users*') || request()->is('roles*') || request()->is('modules*') || request()->is('access-control/ips*') || request()->is('admin/client-portal*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('users*') || request()->is('roles*') || request()->is('modules*') || request()->is('access-control/ips*') || request()->is('admin/client-portal*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-user-shield"></i>
                        <p>System Management <i class="fas fa-angle-left right"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        @can('user-list')
                        <li class="nav-item"><a href="{{ route('users.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Show Users</p>
                            </a></li>
                        @endcan
                        @can('user-create')
                        <li class="nav-item"><a href="{{ route('users.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Add User</p>
                            </a></li>
                        @endcan
                        @can('role-list')
                        <li class="nav-item"><a href="{{ route('roles.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Show Roles</p>
                            </a></li>
                        @endcan
                        @can('role-create')
                        <li class="nav-item"><a href="{{ route('roles.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Add Role</p>
                            </a></li>
                        @endcan
                        @can('modules-manage')
                        <li class="nav-item"><a href="{{ route('modules.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Manage Modules</p>
                            </a></li>
                        @endcan
                        @can('access-control-manage')
                        <li class="nav-item"><a href="{{ route('access-control.ips.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Allowed IPs</p>
                            </a></li>
                        @endcan
                        @can('system-updates.manage')
                        <li class="nav-item"><a href="{{ route('system-updates.manage') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>System Updates</p>
                            </a></li>
                        @endcan
                        @if (Route::has('admin.client-portal.dashboard'))
                        @can('client-portal-admin-dashboard')
                        <li class="nav-item"><a href="{{ route('admin.client-portal.dashboard') }}" class="nav-link {{ request()->is('admin/client-portal*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i>
                                <p>Client Portal</p>
                            </a></li>
                        @endcan
                        @endif
                        @can('department-list')
                        <li class="nav-item"><a href="{{ route('departments.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Show Departments</p>
                            </a></li>
                        @endcan
                        @can('department-create')
                        <li class="nav-item"><a href="{{ route('departments.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Add Department</p>
                            </a></li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                <li class="nav-header">SPECIALTIES & DEPARTMENTS</li>

                {{-- POA System (cross-module) --}}
                @if(Route::has('poa.dashboard') && auth()->user()->canEnterPoa())
                <li class="nav-item {{ request()->is('poa*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('poa*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-file-signature"></i>
                        <p>Power of Attorney <i class="fas fa-angle-left right"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        @canany(\Modules\POA\Policies\POADocumentPolicy::ENTRY_PERMISSIONS)
                        <li class="nav-item"><a href="{{ route('poa.dashboard') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>POA Dashboard</p></a></li>
                        <li class="nav-item"><a href="{{ route('poa.documents.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>All Documents</p></a></li>
                        @endcanany
                        @can('poa-document-create')
                        <li class="nav-item"><a href="{{ route('poa.wizard.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Create POA</p></a></li>
                        <li class="nav-item"><a href="{{ route('poa.batches.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>POA by country</p></a></li>
                        @endcan
                        @canany(['poa-report-view', 'poa-document-list', 'poa-document-list-all'])
                        <li class="nav-item"><a href="{{ route('poa.reports.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>POA Reports</p></a></li>
                        @endcanany
                    </ul>
                </li>
                @endif

                {{-- 2. TRADE MARKS (TM) - Dept ID: 2 --}}
                @if(Route::has('trademarks.home') && ($isAdmin || $deptId == 2 || $user->can('trademark.dashboard.view')))
                <li class="nav-item {{ request()->is('*trademark*') || request()->is('applicants*') || request()->is('associates*') || request()->is('clients*') || request()->is('procedures*') || request()->is('requirments*') || request()->is('poa*') || request()->is('methodes*') || request()->is('nice-classification*') || request()->is('recogniser*') || request()->is('audit-logs*') || request()->is('import-view*') || request()->is('delete-view*') || request()->is('notifications*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('*trademark*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-trademark"></i>
                        <p>Trade Marks (TM) <i class="fas fa-angle-left right"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item"><a href="{{ route('trademarks.home') }}" class="nav-link"><i class="fas fa-home nav-icon"></i>
                                <p>TM Home</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('trademarks.dashboard') }}" class="nav-link"><i class="fas fa-tachometer-alt nav-icon"></i>
                                <p>Dashboard</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('trademarkstkts.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>All Trademarks</p>
                            </a></li>

                        @can('trademark-pending-list')
                        <li class="nav-item"><a href="{{ route('trademarkstkts.pending') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Pending Approval</p>
                            </a></li>
                        @endcan

                        @can('trademark-tickets-create')
                        <li class="nav-item"><a href="{{ route('trademarkstkts.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Add New Trademark</p>
                            </a></li>
                        @endcan

                        <li class="nav-item"><a href="{{ route('trademarkstkts.renewals') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Renewals Management</p>
                            </a></li>
                        @can('trademark-list')
                        <li class="nav-item"><a href="{{ route('trademarks.email-sync.index') }}" class="nav-link {{ request()->routeIs('trademarks.email-sync.*') ? 'active' : '' }}"><i class="fas fa-envelope nav-icon"></i>
                                <p>Outlook Email Sync</p>
                            </a></li>
                        @endcan
                        <li class="nav-item"><a href="{{ route('trademarkstkts.brachedtrademarkstkts_view') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Breached Deadlines</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('trademarkstkts.empty') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>No Images TM</p>
                            </a></li>

                        @can('trademark-tickets-delete')
                        <li class="nav-item"><a href="{{ route('trademarkstkts.trashed') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                                <p>Trashed TM</p>
                            </a></li>
                        @endcan

                        <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-file-alt nav-icon"></i>
                                <p>Reports <i class="right fas fa-angle-left"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item"><a href="{{ route('trademarkstkts.request_report') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Advanced Search</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('trademarkstkts.actions_timeline_report') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Actions Timeline</p>
                                    </a></li>
                              
                                <li class="nav-item"><a href="{{ route('trademarks.statistics.index') }}" class="nav-link {{ request()->routeIs('trademarks.statistics.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Statistics</p>
                                    </a></li>
                            
                                <li class="nav-item"><a href="{{ route('trademarkstkts.client-export-form') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Client Export</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('countries.report') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Countries Report</p>
                                    </a></li>
                            </ul>
                        </li>

                        <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-database nav-icon"></i>
                                <p>TM Masters <i class="right fas fa-angle-left"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @can('applicant-list')
                                <li class="nav-item"><a href="{{ route('trademarks.applicants.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Applicants</p>
                                    </a></li>
                                @endcan
                                @can('associate-list')
                                <li class="nav-item"><a href="{{ route('associates.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Associates</p>
                                    </a></li>
                                @endcan
                                @can('client-list')
                                <li class="nav-item"><a href="{{ route('clients.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Clients</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('clients.country-analysis') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Country Analysis</p>
                                    </a></li>
                                @endcan
                                <li class="nav-item"><a href="{{ route('procedures.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Procedures</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('requirments.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Requirements</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('methodes.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Status Management</p>
                                    </a></li>
                            </ul>
                        </li>

                        <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-tools nav-icon"></i>
                                <p>TM Tools & Utilities <i class="right fas fa-angle-left"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item"><a href="{{ route('notifications.notificationall') }}" class="nav-link"><i class="fas fa-bell nav-icon"></i>
                                        <p>Notifications</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('import-view') }}" class="nav-link"><i class="fas fa-upload nav-icon"></i>
                                        <p>Excel Importing</p>
                                    </a></li>
                                @can('excel-import-manage')
                                <li class="nav-item"><a href="{{ route('delete-view') }}" class="nav-link"><i class="fas fa-trash-alt nav-icon"></i>
                                        <p>Excel Deleting</p>
                                    </a></li>
                                @endcan
                                @if(Route::has('poa.dashboard'))
                                @canany(\Modules\POA\Policies\POADocumentPolicy::ENTRY_PERMISSIONS)
                                <li class="nav-item"><a href="{{ route('poa.dashboard') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>POA System</p>
                                    </a></li>
                                @endcanany
                                @endif
                                @if(Route::has('poa.wizard.create'))
                                @can('poa-document-create')
                                <li class="nav-item"><a href="{{ route('poa.wizard.create') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Generate POA</p>
                                    </a></li>
                                @endcan
                                @endif
                                @if(Route::has('poa.reports.index'))
                                @canany(['poa-report-view', 'poa-document-list', 'poa-document-list-all'])
                                <li class="nav-item"><a href="{{ route('poa.reports.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>POA Reports</p>
                                    </a></li>
                                @endcanany
                                @endif
                                <li class="nav-item"><a href="{{ route('nice-classification.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Nice Classification</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('recogniser.dashboard') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Product Recogniser</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('audit-logs.dashboard') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                        <p>Audit Logs</p>
                                    </a></li>
                                @can('excel-import-manage')
                                <li class="nav-item"><a href="{{ route('proccess-view') }}" class="nav-link"><i class="fas fa-sync nav-icon"></i>
                                        <p>Process Images</p>
                                    </a></li>
                                <li class="nav-item"><a href="{{ route('calsses-seeding') }}" class="nav-link"><i class="fas fa-seedling nav-icon"></i>
                                        <p>Classes Seeding</p>
                                    </a></li>
                                @endcan
                            </ul>
                        </li>
                    </ul>
                </li>
                @endif

                {{-- 3. TEAMWATCH (TMW) - Dept ID: 7 --}}
                @php
                $isTmw = request()->is('tmw*');
                $isTmwDrafts = request()->routeIs('tmw.drafts.*');
                $isTmwTrademark = request()->routeIs('tmw.tm.*') || request()->routeIs('tmw.trademark.*');
                @endphp

                @if(Route::has('tmw.index') && ($isAdmin || $deptId == 7 || $user->can('teamwatch-dashboard-view')))

                <li class="nav-item {{ $isTmw ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isTmw ? 'active' : '' }}">
                        <i class="nav-icon fas fa-eye"></i>
                        <p>
                            TeamWatch (TMW)
                            <i class="fas fa-angle-left right"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">

                        {{-- Dashboard --}}
                        <li class="nav-item">
                            <a href="{{ route('tmw.index') }}" class="nav-link {{ request()->routeIs('tmw.index') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        {{-- Drafts --}}
                        <li class="nav-item {{ $isTmwDrafts ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $isTmwDrafts ? 'active' : '' }}">
                                <i class="nav-icon fas fa-file-alt"></i>
                                <p>
                                    Drafts
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>

                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('tmw.drafts.index') }}" class="nav-link {{ request()->routeIs('tmw.drafts.index') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>All Drafts</p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('tmw.drafts.create') }}" class="nav-link {{ request()->routeIs('tmw.drafts.create') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Create Draft</p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('tmw.drafts.autofiled') }}" class="nav-link {{ request()->routeIs('tmw.drafts.autofiled') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Auto-filed</p>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        {{-- Pro Search --}}
                        <li class="nav-item">
                            <a href="{{ route('tmw.trademark.search') }}"
                                class="nav-link {{ request()->routeIs('tmw.trademark.*') ? 'active' : '' }}"
                                style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius:5px; margin:5px 10px;">
                                <i class="nav-icon fas fa-search"></i>
                                <p>
                                    Pro Search
                                    <span class="badge badge-warning right">NEW</span>
                                </p>
                            </a>
                        </li>

                        {{-- Trademarks --}}
                        <li class="nav-item {{ $isTmwTrademark ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $isTmwTrademark ? 'active' : '' }}">
                                <i class="nav-icon fas fa-trademark"></i>
                                <p>
                                    Trademarks
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>

                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('tmw.trademark.search') }}" class="nav-link {{ request()->routeIs('tmw.trademark.search') ? 'active' : '' }}">
                                        <i class="fas fa-star nav-icon text-warning"></i>
                                        <p>Professional Search</p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('tmw.tm.index') }}" class="nav-link {{ request()->routeIs('tmw.tm.index') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Basic Search (Legacy)</p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="/api/litigation/teamwatch/trademarks/search" class="nav-link" target="_blank">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Search API</p>
                                        <span class="badge badge-info right">API</span>
                                    </a>
                                </li>

                                @if(Route::has('litigation.reports.teamwatch.summary'))
                                <li class="nav-item">
                                    <a href="{{ route('litigation.reports.teamwatch.summary') }}" class="nav-link {{ request()->routeIs('litigation.reports.teamwatch.summary') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Trademarks Summary</p>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>

                        {{-- External Tool --}}
                        <li class="nav-item">
                            <a href="https://1724-35-234-49-167.ngrok-free.app" class="nav-link" target="_blank">
                                <i class="nav-icon fas fa-image"></i>
                                <p>
                                    Image Detection Tool
                                    <span class="badge badge-warning right">External</span>
                                </p>
                            </a>
                        </li>

                        {{-- Reference --}}
                        <li class="nav-header">REFERENCE DATA</li>

                        <li class="nav-item">
                            <a href="{{ route('associates.index') }}" class="nav-link {{ request()->routeIs('associates.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-handshake"></i>
                                <p>Associates</p>
                            </a>
                        </li>

                        @if(Route::has('trademarks.applicants.index'))
                        <li class="nav-item">
                            <a href="{{ route('trademarks.applicants.index') }}" class="nav-link {{ request()->routeIs('trademarks.applicants.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-user-tie"></i>
                                <p>Applicants</p>
                            </a>
                        </li>
                        @endif

                        <li class="nav-item">
                            <a href="{{ route('clients.index') }}" class="nav-link {{ request()->routeIs('clients.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-building"></i>
                                <p>Clients</p>
                            </a>
                        </li>

                        {{-- Quick --}}
                        <li class="nav-header">QUICK LINKS</li>

                        <li class="nav-item">
                            <a href="{{ route('home') }}" class="nav-link">
                                <i class="nav-icon fas fa-arrow-left"></i>
                                <p>Back to Main App</p>
                            </a>
                        </li>

                    </ul>
                </li>

                @endif
                {{-- 4. LITIGATION - Dept ID: 8 --}}


                @if(Route::has('litigation.cases.index') && ($isAdmin || $deptId == 8 || $user->can('litigation-dashboard-view')))

                {{-- LITIGATION MAIN --}}
                <li class="nav-item {{ request()->is('litigation*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('litigation*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-balance-scale"></i>
                        <p>
                            LITIGATION
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">
                        @can('litigation-dashboard-view')

                        <li class="nav-item">
                            <a href="{{ route('litigation.reports.statistics') }}" class="nav-link ">
                                <i class="nav-icon fas fa-chart-line"></i>
                                <p> Dashboard Analytics </p>
                            </a>
                        </li>
                        @endcan

              @canany(['litigation-methods-list','litigation-methods-create'])

<li class="nav-item {{ request()->is('litigation/methodes*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/methodes*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user"></i>
        <p>
            Status
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-methods-create')
        <li class="nav-item">
            <a href="{{ route('litigation.methodes.create') }}"
               class="nav-link {{ request()->routeIs('litigation.methodes.create') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Add Status</p>
            </a>
        </li>
        @endcan

        @can('litigation-methods-list')
        <li class="nav-item">
            <a href="{{ route('litigation.methodes.index') }}"
               class="nav-link {{ request()->routeIs('litigation.methodes.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show Status</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

@endcanany

@canany(['litigation-procedures-list','litigation-procedures-create'])

<li class="nav-item {{ request()->is('litigation/procedures*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/procedures*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-cogs"></i>
        <p>
            Procedures
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-procedures-create')
        <li class="nav-item">
            <a href="{{ route('litigation.procedures.create') }}"
               class="nav-link {{ request()->routeIs('litigation.procedures.create') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Add procedure</p>
            </a>
        </li>
        @endcan

        @can('litigation-procedures-list')
        <li class="nav-item">
            <a href="{{ route('litigation.procedures.index') }}"
               class="nav-link {{ request()->routeIs('litigation.procedures.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show procedures</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

@endcanany

@canany(['litigation-clients-list','litigation-clients-create'])

<li class="nav-item {{ request()->is('litigation/clients*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/clients*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-users"></i>
        <p>
            Clients
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-clients-create')
        <li class="nav-item">
            <a href="{{ route('litigation.clients.create') }}"
               class="nav-link {{ request()->routeIs('litigation.clients.create') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Add Client</p>
            </a>
        </li>
        @endcan

        @can('litigation-clients-list')
        <li class="nav-item">
            <a href="{{ route('litigation.clients.index') }}"
               class="nav-link {{ request()->routeIs('litigation.clients.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show Clients</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

@endcanany

                     @canany(['litigation-associates-list','litigation-associates-create'])

<li class="nav-item {{ request()->is('litigation/associates*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/associates*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-friends"></i>
        <p>
            Associates
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-associates-create')
        <li class="nav-item">
            <a href="{{ route('litigation.associates.create') }}"
               class="nav-link {{ request()->routeIs('litigation.associates.create') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Add associate</p>
            </a>
        </li>
        @endcan

        @can('litigation-associates-list')
        <li class="nav-item">
            <a href="{{ route('litigation.associates.index') }}"
               class="nav-link {{ request()->routeIs('litigation.associates.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show associate</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

@endcanany

                @canany(['litigation-cases-list','litigation-cases-create'])

<li class="nav-item {{ request()->is('litigation/cases*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/cases*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-briefcase"></i>
        <p>
            Cases
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-cases-create')
        <li class="nav-item">
            <a href="{{ route('litigation.cases.create') }}"
               class="nav-link {{ request()->routeIs('litigation.cases.create') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Add Case</p>
            </a>
        </li>
        @endcan

        @can('litigation-cases-list')
        <li class="nav-item">
            <a href="{{ route('litigation.cases.index') }}"
               class="nav-link {{ request()->routeIs('litigation.cases.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show Cases</p>
            </a>
        </li>
        @endcan

        @can('litigation-reports-cases-select')
        <li class="nav-item">
            <a href="{{ route('litigation.cases.select') }}"
               class="nav-link {{ request()->routeIs('litigation.cases.select') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show Reports</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

@endcanany
                       @canany(['litigation-opponent-trademarks-list','litigation-opponent-trademarks-create'])

<li class="nav-item {{ request()->is('litigation/opponent-trademarks*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/opponent-trademarks*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-balance-scale-right"></i>
        <p>
            Opponent Trademarks
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-opponent-trademarks-create')
        <li class="nav-item">
            <a href="{{ route('litigation.opponent-trademarks.create') }}"
               class="nav-link {{ request()->routeIs('litigation.opponent-trademarks.create') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Add Opponent TM</p>
            </a>
        </li>
        @endcan

        @can('litigation-opponent-trademarks-list')
        <li class="nav-item">
            <a href="{{ route('litigation.opponent-trademarks.index') }}"
               class="nav-link {{ request()->routeIs('litigation.opponent-trademarks.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show Opponent TM</p>
            </a>
        </li>
        @endcan

        <li class="nav-item">
            <a href="{{ route('litigation.opponent-trademarks.trashed') }}"
               class="nav-link {{ request()->routeIs('litigation.opponent-trademarks.trashed') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Trashed Opponent TM</p>
            </a>
        </li>

        <li class="nav-item">
            <a href="{{ route('litigation.opponent-trademarks.report.select') }}"
               class="nav-link {{ request()->routeIs('litigation.opponent-trademarks.report.select') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Reports</p>
            </a>
        </li>

    </ul>
</li>

@endcanany

                    @canany(['litigation-requirements-list','litigation-requirements-create'])

<li class="nav-item {{ request()->is('litigation/requirments*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/requirments*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-tasks"></i>
        <p>
            Requirments
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-requirements-create')
        <li class="nav-item">
            <a href="{{ route('litigation.requirments.create') }}"
               class="nav-link {{ request()->routeIs('litigation.requirments.create') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Add Requirments</p>
            </a>
        </li>
        @endcan

        @can('litigation-requirements-list')
        <li class="nav-item">
            <a href="{{ route('litigation.requirments.index') }}"
               class="nav-link {{ request()->routeIs('litigation.requirments.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show Requirments</p>
            </a>
        </li>
        @endcan

        @can('litigation-requirements-select')
        <li class="nav-item">
            <a href="{{ route('litigation.requirments.select') }}"
               class="nav-link {{ request()->routeIs('litigation.requirments.select') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Select Requirments</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

@endcanany

           @canany(['litigation-requests-list','litigation-requests-create'])

<li class="nav-item {{ request()->is('litigation/requests*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/requests*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-ticket-alt"></i>
        <p>
            Tickets
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-requests-create')
        <li class="nav-item">
            <a href="{{ route('litigation.requests.create') }}"
               class="nav-link {{ request()->routeIs('litigation.requests.create') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Add Ticket</p>
            </a>
        </li>
        @endcan

        @can('litigation-requests-list')
        <li class="nav-item">
            <a href="{{ route('litigation.requests.index') }}"
               class="nav-link {{ request()->routeIs('litigation.requests.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Show Tickets</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

@endcanany

                    @canany(['litigation-reports-procedure-request','litigation-dashboard-view'])

<li class="nav-item {{ request()->is('litigation/reports*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/reports*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-chart-line"></i>
        <p>
            Reports & Analytics
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-dashboard-view')
        <li class="nav-item">
            <a href="{{ route('litigation.reports.statistics') }}"
               class="nav-link {{ request()->routeIs('litigation.reports.statistics') ? 'active' : '' }} bg-gradient-success text-white">
                <i class="far fa-circle nav-icon"></i>
                <p>
                    📊 Statistics Dashboard
                    <span class="badge badge-light ml-2">New</span>
                </p>
            </a>
        </li>
        @endcan

        @can('litigation-reports-procedure-request')
        <li class="nav-item">
            <a href="{{ route('litigation.reports.procedure.request_report') }}"
               class="nav-link {{ request()->routeIs('litigation.reports.procedure.request_report') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Next Procedure Report</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

@endcanany
                    <li class="nav-item {{ request()->is('litigation/reports/*search*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/reports/*search*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-external-link-alt"></i>
        <p>
            Access to other departments
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('litigation-reports-tm-request')
        <li class="nav-item">
            <a href="{{ route('litigation.reports.tmsearch.request_report') }}"
               target="_blank"
               class="nav-link {{ request()->routeIs('litigation.reports.tmsearch.request_report') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>to TM</p>
            </a>
        </li>
        @endcan

        @can('litigation-reports-pt-request')
        <li class="nav-item">
            <a href="{{ route('litigation.reports.ptsearch.request_report') }}"
               target="_blank"
               class="nav-link {{ request()->routeIs('litigation.reports.ptsearch.request_report') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>to PT</p>
            </a>
        </li>
        @endcan

    </ul>
</li>

                   @can('litigation-tutorial-index')

<li class="nav-item">
    <a href="{{ route('litigation.tutorial.index') }}"
       class="nav-link {{ request()->routeIs('litigation.tutorial.index') ? 'active' : '' }} bg-gradient-success text-white">
        <i class="nav-icon fas fa-graduation-cap"></i>
        <p>
            Module Tutorial
            <span class="badge badge-light ml-2">New</span>
        </p>
    </a>
</li>

@endcan


                       @can('litigation-deadlines-list')

<li class="nav-item {{ request()->is('litigation/hearing/deadlines*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('litigation/hearing/deadlines*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-check"></i>
        <p>
            Deadlines
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">
        <li class="nav-item">
            <a href="{{ route('litigation.hearing.deadlines.index') }}"
               class="nav-link {{ request()->routeIs('litigation.hearing.deadlines.index') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>to All Deadlines</p>
            </a>
        </li>
    </ul>

</li>

@endcan


                     @can('litigation.documents.upload')

<li class="nav-item {{ request()->is('import*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('import*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-upload"></i>
        <p>
            Uploading
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">
        <li class="nav-item">
            <a href="{{ route('import-view') }}"
               class="nav-link {{ request()->routeIs('import-view') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Uploading</p>
            </a>
        </li>
    </ul>

</li>

@endcan

                      <li class="nav-item {{ request()->is('acc-transactions*') ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ request()->is('acc-transactions*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-check"></i>
        <p>
            Transaction Approvals
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        <li class="nav-item">
            <a href="{{ route('acc-transactions.dashboard') }}"
               class="nav-link {{ request()->routeIs('acc-transactions.dashboard') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>📊 Approval Dashboard</p>
            </a>
        </li>

        <li class="nav-item">
            <a href="{{ route('acc-transactions.pending-for-role') }}"
               class="nav-link {{ request()->routeIs('acc-transactions.pending-for-role') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>⏳ Pending for Me</p>
            </a>
        </li>

        <li class="nav-item">
            <a href="{{ route('acc-transactions.waiting') }}"
               class="nav-link {{ request()->routeIs('acc-transactions.waiting') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>🔄 Waiting for Others</p>
            </a>
        </li>

    </ul>
</li>
                    </ul>
                </li>

                @endif
                {{-- 5. PATENTS - Dept ID: 1 --}}
                @if(Route::has('patent.search') && ($isAdmin || $deptId == 1 || $user->can('patent-dashboard-view')))
                <li class="nav-item {{ request()->is('patents*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('patents*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-lightbulb"></i>
                        <p>{{ __('Patents') }} <i class="fas fa-angle-left right"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a class="nav-link text-white {{ request()->routeIs('patent.search') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.search') }}">
                                <i class="fas fa-search me-2"></i> {{ __('Global Search') }}
                            </a>
                        </li>
                        <!-- Status -->
                        <li class="nav-item mb-1">
                            <a class="nav-link text-white dropdown-toggle {{ request()->is('patents/methodes*') || request()->is('patents/deadlines*') ? 'active' : '' }}"
                                data-bs-toggle="collapse" href="#statusMenu" role="button"
                                aria-expanded="{{ request()->is('patents/methodes*') || request()->is('patents/deadlines*') ? 'true' : 'false' }}">
                                <i class="fas fa-tasks me-2"></i> {{ __('Procedure') }}
                                {{-- Status oldest --}}
                            </a>
                            <div class="collapse {{ request()->is('patents/methodes*') || request()->is('patents/deadlines*') ? 'show' : '' }}" id="statusMenu">
                                <ul class="nav flex-column ms-3">
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.methodes.index') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.methodes.index') }}">
                                            <i class="fas fa-list me-1"></i> {{ __('Show Procedure') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.country_deadlines.index') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.country_deadlines.index') }}">
                                            <i class="fas fa-clock me-1"></i> {{ __('Country Deadlines') }}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>

                        <!-- Data Set (fix duplicate ID by changing it to 'dataSetMenu') -->
                        <li class="nav-item mb-1">
                            <a class="nav-link text-white dropdown-toggle"
                                data-bs-toggle="collapse" href="#dataSetMenu" role="button"
                                aria-expanded="false">
                                <i class="fas fa-database me-2"></i> {{ __('Data Set') }}
                            </a>
                            <div class="collapse" id="dataSetMenu">
                                <ul class="nav flex-column ms-3">
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.procedures.index') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.procedures.index') }}">
                                            <i class="fas fa-cogs me-2"></i> {{ __('Statuses') }}
                                            {{-- Procedure --}}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.associates.index') ? 'text-warning fw-bold' : '' }}" href="{{ route('patent.associates.index') }}">
                                            <i class="fas fa-user-friends me-1"></i> {{ __('Associates') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.applicants.index') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.applicants.index') }}">
                                            <i class="fas fa-user-check me-2"></i> {{ __('Applicants') }}
                                        </a>
                                    </li>
                                    <!-- Requirements -->
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.requirements.index') ? 'fw-bold text-warning' : '' }}"
                                            href="{{ route('patent.requirements.index') }}">
                                            <i class="fas fa-clipboard-check me-2"></i> {{ __('Requirements') }}
                                        </a>
                                    </li>

                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.service_types.index') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.service_types.index') }}">
                                            <i class="fas fa-ticket-alt me-2"></i> {{ __('Service Types') }}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>


                        <!-- Clients -->
                        <li class="nav-item mb-1">
                            <a class="nav-link text-white dropdown-toggle {{ request()->is('patents/clients*') ? 'active' : '' }}"
                                data-bs-toggle="collapse" href="#clientsMenu" role="button"
                                aria-expanded="{{ request()->is('patents/clients*') ? 'true' : 'false' }}">
                                <i class="fas fa-users me-2"></i> {{ __('Clients') }}
                            </a>
                            <div class="collapse {{ request()->is('patents/clients*') ? 'show' : '' }}" id="clientsMenu">
                                <ul class="nav flex-column ms-3">
                                    <li><a class="nav-link text-white" href="{{ route('patent.clients.index') }}">{{ __('Show Clients') }}</a></li>
                                    <li><a class="nav-link text-white" href="{{ route('patent.client-types.index') }}">{{ __('Client Types') }}</a></li>
                                </ul>
                            </div>
                        </li>

                        <!-- Applications -->
                        <li class="nav-item">
                            <a class="nav-link text-white {{ request()->routeIs('patent.applications.index') ? 'fw-bold text-warning' : '' }}"
                                href="{{ route('patent.applications.index') }}">
                                <i class="fas fa-file-alt me-2"></i> {{ __('Applications') }}
                            </a>
                        </li>

                        <!-- Deadlines -->
                        <li class="nav-item">
                            <a class="nav-link text-white {{ request()->routeIs('patent.deadlines.index') ? 'fw-bold text-warning' : '' }}"
                                href="{{ route('patent.deadlines.index') }}">
                                <i class="fas fa-calendar-alt me-2"></i> {{ __('Deadlines') }}
                            </a>
                        </li>

                        <!-- Annual Fees Management -->
                        <li class="nav-item mb-1">
                            <a class="nav-link text-white dropdown-toggle {{ request()->is('patents/annual-fees-management*') ? 'active' : '' }}"
                                data-bs-toggle="collapse" href="#annualFeesMenu" role="button"
                                aria-expanded="{{ request()->is('patents/annual-fees-management*') ? 'true' : 'false' }}">
                                <i class="fas fa-coins me-2"></i> {{ __('Annual Fees') }}
                            </a>
                            <div class="collapse {{ request()->is('patents/annual-fees-management*') ? 'show' : '' }}" id="annualFeesMenu">
                                <ul class="nav flex-column ms-3">
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.annual-fees-management.dashboard') ? 'fw-bold text-warning' : '' }}"
                                            href="{{ route('patent.annual-fees-management.dashboard') }}">
                                            <i class="fas fa-tachometer-alt me-1"></i> {{ __('Dashboard') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.annual-fees-management.index') ? 'fw-bold text-warning' : '' }}"
                                            href="{{ route('patent.annual-fees-management.index') }}">
                                            <i class="fas fa-list me-1"></i> {{ __('All Deadlines') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.annual-fees-management.client-confirmation') ? 'fw-bold text-warning' : '' }}"
                                            href="{{ route('patent.annual-fees-management.client-confirmation') }}">
                                            <i class="fas fa-user-check me-1"></i> {{ __('Client Confirmation') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.annual-fees-management.reports') ? 'fw-bold text-warning' : '' }}"
                                            href="{{ route('patent.annual-fees-management.reports') }}">
                                            <i class="fas fa-chart-pie me-1"></i> {{ __('Reports') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.annual-fees-management.probability-analytics') ? 'fw-bold text-warning' : '' }}"
                                            href="{{ route('patent.annual-fees-management.probability-analytics') }}">
                                            <i class="fas fa-brain me-1"></i> {{ __('AI Analytics') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.annual-fees-management.create') ? 'fw-bold text-warning' : '' }}"
                                            href="{{ route('patent.annual-fees-management.create') }}">
                                            <i class="fas fa-plus me-1"></i> {{ __('Add Deadline') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link text-white {{ request()->routeIs('patent.official-fees.*') ? 'fw-bold text-warning' : '' }}"
                                            href="{{ route('patent.official-fees.index') }}">
                                            <i class="fas fa-cog me-1"></i> {{ __('Official Fee Rules') }}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>

                        {{-- <!-- Copyright -->
    <li>
      <a class="nav-link text-white dropdown-toggle {{ request()->is('patents/copyrights*') ? 'active' : '' }}"
                        data-bs-toggle="collapse" href="#copyrightMenu" role="button"
                        aria-expanded="{{ request()->is('patents/copyrights*') ? 'true' : 'false' }}">
                        <i class="fas fa-copyright me-2"></i> Copyrights
                        </a>
                        <div class="collapse {{ request()->is('patents/copyrights*') ? 'show' : '' }}" id="copyrightMenu">
                            <ul class="nav flex-column ms-3">
                                <li><a class="nav-link text-white" href="{{ route('patent.copyrights.index') }}">All Copyrights</a></li>
                            </ul>
                        </div>
                </li> --}}

                <!-- Designs -->
                <li class="nav-item">
                    <a class="nav-link text-white {{ request()->routeIs('patent.design.index') ? 'fw-bold text-warning' : '' }}"
                        href="{{ route('patent.design.index') }}">
                        <i class="fas fa-drafting-compass me-2"></i> {{ __('Designs') }}
                    </a>
                </li>

                <!-- Utility Models -->
                {{-- <li>
      <a class="nav-link text-white dropdown-toggle {{ request()->is('patents/utility-models*') ? 'active' : '' }}"
                data-bs-toggle="collapse" href="#utilityMenu" role="button"
                aria-expanded="{{ request()->is('patents/utility-models*') ? 'true' : 'false' }}">
                <i class="fas fa-cogs me-2"></i> Utility Models
                </a>
                <div class="collapse {{ request()->is('patents/utility-models*') ? 'show' : '' }}" id="utilityMenu">
                    <ul class="nav flex-column ms-3">
                        <li><a class="nav-link text-white" href="{{ route('patent.utility.index') }}">All Utility Models</a></li>
                    </ul>
                </div>
                </li> --}}

                <!-- Requests -->
                <li class="nav-item">
                    <a class="nav-link text-white {{ request()->routeIs('patent.requests.index') ? 'fw-bold text-warning' : '' }}"
                        href="{{ route('patent.requests.index') }}">
                        <i class="fas fa-envelope me-2"></i> {{ __('Tickets') }}
                    </a>
                </li>

                <!-- Teams -->
                <li class="nav-item">
                    <a class="nav-link text-white {{ request()->routeIs('patent.teams.index') ? 'fw-bold text-warning' : '' }}"
                        href="{{ route('patent.teams.index') }}">
                        <i class="fas fa-users me-2"></i> {{ __('Teams') }}
                    </a>
                </li>

                <!-- Uploading -->
                <li class="nav-item">
                    <a class="nav-link text-white {{ request()->routeIs('patent.import-view') ? 'fw-bold text-warning' : '' }}"
                        href="{{ route('patent.import-view') }}">
                        <i class="fas fa-upload me-2"></i> {{ __('Uploading') }}
                    </a>
                </li>

                <!-- Transaction Approvals -->
                <li class="nav-item mb-1">
                    <a class="nav-link text-white dropdown-toggle {{ request()->is('acc-transactions*') ? 'active' : '' }}"
                        data-bs-toggle="collapse" href="#transactionApprovalsMenu" role="button"
                        aria-expanded="{{ request()->is('acc-transactions*') ? 'true' : 'false' }}">
                        <i class="fas fa-user-check me-2"></i> {{ __('Transaction Approvals') }}
                    </a>
                    <div class="collapse {{ request()->is('acc-transactions*') ? 'show' : '' }}" id="transactionApprovalsMenu">
                        <ul class="nav flex-column ms-3">
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('acc-transactions.dashboard') ? 'fw-bold text-warning' : '' }}" href="{{ route('acc-transactions.dashboard') }}">
                                    <i class="fas fa-tachometer-alt me-1"></i> 📊 {{ __('Approval Dashboard') }}
                                </a>
                            </li>
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('acc-transactions.pending-for-role') ? 'fw-bold text-warning' : '' }}" href="{{ route('acc-transactions.pending-for-role') }}">
                                    <i class="fas fa-clock me-1"></i> ⏳ {{ __('Pending for Me') }}
                                </a>
                            </li>
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('acc-transactions.waiting') ? 'fw-bold text-warning' : '' }}" href="{{ route('acc-transactions.waiting') }}">
                                    <i class="fas fa-hourglass-half me-1"></i> 🔄 {{ __('Waiting for Others') }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>



                <!-- Reports -->
                <li class="nav-item mb-1">
                    <a class="nav-link text-white dropdown-toggle {{ request()->is('patents/reports*') ? 'active' : '' }}"
                        data-bs-toggle="collapse" href="#reportsMenu" role="button"
                        aria-expanded="{{ request()->is('patents/reports*') ? 'true' : 'false' }}">
                        <i class="fas fa-chart-bar me-2"></i> {{ __('Reports & Analytics') }}
                    </a>
                    <div class="collapse {{ request()->is('patents/reports*') ? 'show' : '' }}" id="reportsMenu">
                        <ul class="nav flex-column ms-3">
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('patent.reports.index') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.reports.index') }}">
                                    <i class="fas fa-tachometer-alt me-1"></i> {{ __('Reports Dashboard') }}
                                </a>
                            </li>
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('patent.reports.summary') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.reports.summary') }}">
                                    <i class="fas fa-chart-line me-1"></i> {{ __('Summary Report') }}
                                </a>
                            </li>
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('patent.reports.detailed') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.reports.detailed') }}">
                                    <i class="fas fa-file-alt me-1"></i> {{ __('Detailed Report') }}
                                </a>
                            </li>
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('patent.reports.financial') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.reports.financial') }}">
                                    <i class="fas fa-dollar-sign me-1"></i> {{ __('Financial Report') }}
                                </a>
                            </li>
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('patent.reports.transaction-analysis') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.reports.transaction-analysis') }}">
                                    <i class="fas fa-analytics me-1"></i> {{ __('Transaction Analysis') }}
                                </a>
                            </li>
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('patent.reports.probability-analysis') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.reports.probability-analysis') }}">
                                    <i class="fas fa-percentage me-1"></i> {{ __('Probability Analysis') }}
                                </a>
                            </li>
                            <li>
                                <a class="nav-link text-white {{ request()->routeIs('patent.reports.forecasting') ? 'fw-bold text-warning' : '' }}" href="{{ route('patent.reports.forecasting') }}">
                                    <i class="fas fa-crystal-ball me-1"></i> {{ __('Forecasting') }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-white {{ request()->routeIs('patent.user.application') ? 'fw-bold text-warning' : '' }}"
                        href="{{ route('patent.user.application') }}">
                        <i class="fas fa-users me-2"></i> {{ __('my application') }}
                    </a>
                </li>


            </ul>
            </li>
            @endif

            <!-- {{-- 6. ACCOUNTING --}}
                @if(
                $isAdmin ||
                $user->hasRole('Accounting Manager') ||
                $user->hasRole('Accountant') ||
                $user->canAny([
                'accounting.dashboard.view',
                'accounting.clients.view',
                'accounting.invoices.view',
                'accounting.payments.view',
                'accounting.statements.view'
                ])
                )
                <li class="nav-item {{ request()->is('accounting*') || request()->routeIs('transactions.report.*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->is('accounting*') || request()->routeIs('transactions.report.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-calculator"></i>
                        <p>Accounting <i class="right fas fa-angle-left"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item"><a href="{{ route('accounting.dashboard') }}" class="nav-link {{ request()->routeIs('accounting.dashboard') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Dashboard</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('transactions.report.Tm.index') }}" class="nav-link {{ request()->routeIs('transactions.report.Tm.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>TM Transactions</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('transactions.report.Li.index') }}" class="nav-link {{ request()->routeIs('transactions.report.Li.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Litigation Transactions</p>
                            </a></li>
                        @can('accounting.clients.view')
                        <li class="nav-item"><a href="{{ route('accounting.clients.index') }}" class="nav-link {{ request()->routeIs('accounting.clients.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Clients</p>
                            </a></li>
                        @endcan
                        @can('accounting.invoices.view')
                        <li class="nav-item"><a href="{{ route('accounting.invoices.index') }}" class="nav-link {{ request()->routeIs('accounting.invoices.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Invoices</p>
                            </a></li>
                        @endcan
                        @can('accounting.payments.view')
                        <li class="nav-item"><a href="{{ route('accounting.invoice_payments.index') }}" class="nav-link {{ request()->routeIs('accounting.invoice_payments.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Payments</p>
                            </a></li>
                        @endcan
                        @can('accounting.statements.view')
                        <li class="nav-item"><a href="{{ route('accounting.statements.index') }}" class="nav-link {{ request()->routeIs('accounting.statements.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Statements</p>
                            </a></li>
                        @endcan
                        <li class="nav-item"><a href="{{ route('accounting.sections.index') }}" class="nav-link {{ request()->routeIs('accounting.sections.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Sections</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('accounting.services.index') }}" class="nav-link {{ request()->routeIs('accounting.services.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Services</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('accounting.official_fees.index') }}" class="nav-link {{ request()->routeIs('accounting.official_fees.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Official Fees</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('accounting.fee_schedules.index') }}" class="nav-link {{ request()->routeIs('accounting.fee_schedules.*') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Attorney Fees</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('accounting.reports.clients') }}" class="nav-link {{ request()->routeIs('accounting.reports.clients') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Client Reports</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('accounting.reports.invoices') }}" class="nav-link {{ request()->routeIs('accounting.reports.invoices') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Invoice Reports</p>
                            </a></li>
                        <li class="nav-item"><a href="{{ route('accounting.reports.payments') }}" class="nav-link {{ request()->routeIs('accounting.reports.payments') ? 'active' : '' }}"><i class="far fa-dot-circle nav-icon"></i>
                                <p>Payment Reports</p>
                            </a></li>
                    </ul>
                </li>
                @endif -->


            {{-- 6. ACCOUNTING - Dept ID: 9 --}}
            {{-- ACCOUNTING --}}
            @if(Route::has('accounting.dashboard') && (
            $isAdmin ||
            $user->hasRole('Accounting Manager') ||
            $user->canAny([
            'accounting.dashboard.view',
            'accounting.clients.view',
            'accounting.invoices.view',
            'accounting.payments.view',
            'accounting.statements.view'
            ])||$user->hasRole('Accountant')
            ))

            <li class="nav-item {{ request()->is('accounting*') || request()->routeIs('transactions.report.*') ? 'menu-open' : '' }}">

                <a href="#" class="nav-link {{ request()->is('accounting*') || request()->routeIs('transactions.report.*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-calculator"></i>
                    <p>Accounting <i class="right fas fa-angle-left"></i></p>
                </a>

                <ul class="nav nav-treeview">
                    <li class="nav-item mb-2">
                        <a href="{{ route('accounting.dashboard') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.dashboard') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    <!-- Transactions Section -->
                    <li class="nav-item">
                        <h6 class="px-3 mt-4 text-uppercase text-white-50">Transactions</h6>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('transactions.report.Tm.index') }}" class="nav-link">
                            <p> ⚙️ Action Transactions TradeMark</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('transactions.report.Li.index') }}" class="nav-link">
                            <p> ⚙️ Action Transactions litigation </p>
                        </a>
                    </li>

                    <!-- Management Section -->
                    <li class="nav-item">
                        <h6 class="px-3 mt-4 text-uppercase text-white-50">Management</h6>
                    </li>

                    <!-- Clients -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.clients.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.clients.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-users me-2"></i>
                            <span>Clients</span>
                        </a>
                    </li>

                    <!-- Invoices -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.invoices.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.invoices.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-file-invoice me-2"></i>
                            <span>Invoices</span>
                        </a>
                    </li>



                    <!-- Invoice Payments -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.invoice_payments.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.invoice_payments.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-credit-card me-2"></i>
                            <span>Payments</span>
                        </a>
                    </li>

                    <!-- Create Payment -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.invoice_payments.create') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.invoice_payments.create') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-plus me-2"></i>
                            <span>Create Payment</span>
                        </a>
                    </li>

                    <!-- Statements -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.statements.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.statements.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-file-alt me-2"></i>
                            <span>Statements</span>
                        </a>
                    </li>



                    <!-- Configuration Section -->
                    <li class="nav-item">
                        <h6 class="px-3 mt-4 text-uppercase text-white-50">Configuration</h6>
                    </li>

                    <!-- Sections -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.sections.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.sections.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-layer-group me-2"></i>
                            <span>Sections</span>
                        </a>
                    </li>

                    <!-- Issuer Branches -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.issuer_branches.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.issuer_branches.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-building me-2"></i>
                            <span>Issuer Branches</span>
                        </a>
                    </li>

                    <!-- Services -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.services.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.services.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-cogs me-2"></i>
                            <span>Services</span>
                        </a>
                    </li>

                    <!-- Official Fees (CRUD 1) -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.official_fees.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.official_fees.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-landmark me-2"></i>
                            <span>Official Fees</span>
                        </a>
                    </li>
                    <!-- Attorney Fees (CRUD 2) -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.fee_schedules.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.fee_schedules.*') || request()->routeIs('accounting.services.fees.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-gavel me-2"></i>
                            <span>Attorney Fees</span>
                        </a>
                    </li>

                    <!-- Attachments -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.attachments.all') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.attachments.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-paperclip me-2"></i>
                            <span>Attachments</span>
                        </a>
                    </li>

                    <!-- Reports Section -->
                    <li class="nav-item">
                        <h6 class="px-3 mt-4 text-uppercase text-white-50">Reports & Analytics</h6>
                    </li>

                    <!-- Financial Reports -->
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white" data-bs-toggle="collapse"
                            data-bs-target="#financial-reports">
                            <i class="fas fa-chart-line me-2"></i>
                            <span>Financial Reports</span>
                            <i class="fas fa-chevron-down ms-auto"></i>
                        </a>
                        <div class="collapse" id="financial-reports">
                            <ul class="nav flex-column ms-3">
                                <li class="nav-item">
                                    <a href="{{ route('accounting.financial-reports.profit-loss-statement') }}"
                                        class="nav-link text-white-50">
                                        <i class="fas fa-chart-pie me-2"></i>P&L Statement
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('accounting.financial-reports.aging-report') }}"
                                        class="nav-link text-white-50">
                                        <i class="fas fa-clock me-2"></i>Aging Report
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('accounting.financial-reports.trial-balance') }}"
                                        class="nav-link text-white-50">
                                        <i class="fas fa-balance-scale me-2"></i>Trial Balance
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('accounting.financial-reports.balance-sheet') }}"
                                        class="nav-link text-white-50">
                                        <i class="fas fa-file-invoice-dollar me-2"></i>Balance Sheet
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <!-- Client Reports -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.reports.clients') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.reports.clients') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-user-chart me-2"></i>
                            <span>Client Reports</span>
                        </a>
                    </li>

                    <!-- Invoice Reports -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.reports.invoices') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.reports.invoices') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-file-chart me-2"></i>
                            <span>Invoice Reports</span>
                        </a>
                    </li>

                    <!-- Payment Reports -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.reports.payments') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.reports.payments') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-money-bill-wave me-2"></i>
                            <span>Payment Reports</span>
                        </a>
                    </li>

                    <!-- Analytics -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.analytics.dashboard') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.analytics.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-chart-line me-2"></i>
                            <span>Analytics</span>
                        </a>
                    </li>

                    @if(Route::has('patent.reports.index') && Route::has('patent.reports.detailed'))
                    <!-- Patent Reports Section -->
                    <li class="nav-item">
                        <h6 class="px-3 mt-4 text-uppercase text-white-50">Patent Reports</h6>
                    </li>

                    <!-- Patent Transaction Reports -->
                    <li class="nav-item">
                        <a href="{{ route('patent.reports.index', ['from_accounting' => true]) }}"
                            class="nav-link text-white {{ request()->routeIs('patent.reports.*') ? 'active bg-primary' : '' }}"
                            target="_blank">
                            <i class="fas fa-chart-bar me-2"></i>
                            <span>Transaction Reports</span>
                        </a>
                    </li>

                    <!-- Patent & Design Transactions -->
                    <li class="nav-item">
                        <a href="{{ route('patent.reports.detailed') }}"
                            class="nav-link text-white {{ request()->is('patents/reports/detailed*') ? 'active bg-primary' : '' }}"
                            target="_blank">
                            <i class="fas fa-file-invoice me-2"></i>
                            <span>Patent & Design Transactions</span>
                        </a>
                    </li>
                    @endif

                    <!-- Settings Section -->
                    <li class="nav-item">
                        <h6 class="px-3 mt-4 text-uppercase text-white-50">Settings</h6>
                    </li>

                    <!-- Module Settings -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.settings.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.settings.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-cog me-2"></i>
                            <span>Module Settings</span>
                        </a>
                    </li>

                    <!-- User Management -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.users.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.users.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-user-cog me-2"></i>
                            <span>User Management</span>
                        </a>
                    </li>

                    <!-- Manager Section (Only for Accounting Managers) -->
                    @if (auth()->check() &&
                    (auth()->user()->hasRole('Accounting Manager') ||
                    auth()->user()->hasRole('SuperAdmin') ||
                    auth()->user()->department_id == 1))
                    <li class="nav-item">
                        <h6 class="px-3 mt-4 text-uppercase text-white-50">Manager Tools</h6>
                    </li>

                    <!-- Manager Dashboard -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.manager.dashboard') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.manager.dashboard') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            <span>Manager Dashboard</span>
                        </a>
                    </li>

                    <!-- Employee Management -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.manager.employees') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.manager.employees.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-users me-2"></i>
                            <span>Employee Management</span>
                        </a>
                    </li>

                    <!-- Approval Queue -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.manager.approval-queue') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.manager.approval-queue') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-clock me-2"></i>
                            <span>Approval Queue</span>
                        </a>
                    </li>
                    @endif

                    <!-- Employee Permission Management -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.permissions.employee-management') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.permissions.employee-management') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-users-cog me-2"></i>
                            <span>Employee Permissions</span>
                        </a>
                    </li>

                    <!-- Audit Log -->
                    <li class="nav-item">
                        <a href="{{ route('accounting.audit.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.audit.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-history me-2"></i>
                            <span>Audit Log</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('accounting.banks.index') }}"
                            class="nav-link text-white {{ request()->routeIs('accounting.banks.*') ? 'active bg-primary' : '' }}">
                            <i class="fas fa-university me-2"></i>
                            <span>Banks</span>
                        </a>
                    </li>



                </ul>

            </li>



            @endif
            {{-- 7. SECRETARY --}}
            @if(Route::has('secretary.tickets.index') && ($isAdmin || $deptId == 1 || $user->can('secretary-dashboard-view')))
            <li class="nav-item {{ request()->is('secretary*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->is('secretary*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-clipboard-list"></i>
                    <p>Atty Management <i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item {{ request()->routeIs('secretary.tickets.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('secretary.tickets.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-ticket-alt"></i>
                            <p>
                                Tickets
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('secretary.tickets.index') }}" class="nav-link {{ request()->routeIs('secretary.tickets.index') ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>All Tickets</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('secretary.tickets.create') }}" class="nav-link {{ request()->routeIs('secretary.tickets.create') ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Create Ticket</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('secretary.tickets.index', ['status' => 'open']) }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Open Tickets</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('secretary.tickets.index', ['assigned_to' => Auth::id()]) }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Assigned to Me</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('secretary.tickets.index', ['created_by' => Auth::id()]) }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>My Tickets</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('secretary.tickets.index', ['priority' => 'urgent']) }}" class="nav-link">
                                    <i class="far fa-circle nav-icon text-danger"></i>
                                    <p>Urgent Tickets</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('secretary.tickets.index', ['overdue' => '1']) }}" class="nav-link">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Overdue Tickets</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- Analytics & Reports -->
                    <li class="nav-item {{ request()->routeIs('secretary.reports.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('secretary.reports.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-chart-line"></i>
                            <p>
                                Analytics & Reports
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <!-- Professional Analytics Dashboard -->
                            <li class="nav-item">
                                <a href="{{ route('secretary.analytics.index') }}" class="nav-link {{ request()->routeIs('secretary.analytics.*') ? 'active' : '' }}">
                                    <i class="fas fa-chart-pie nav-icon"></i>
                                    <p>📊 Analytics Dashboard</p>
                                </a>
                            </li>

                            <!-- Report Generation -->
                            <li class="nav-item">
                                <a href="{{ route('secretary.reports.index') }}" class="nav-link {{ request()->routeIs('secretary.reports.index') ? 'active' : '' }}">
                                    <i class="fas fa-file-alt nav-icon"></i>
                                    <p>📋 Generate Reports</p>
                                </a>
                            </li>

                            <!-- Performance Reports -->
                            <li class="nav-item">
                                <a href="{{ route('secretary.reports.performance') }}" class="nav-link {{ request()->routeIs('secretary.reports.performance') ? 'active' : '' }}">
                                    <i class="fas fa-tachometer-alt nav-icon"></i>
                                    <p>⚡ Performance Report</p>
                                </a>
                            </li>

                            <!-- Executive Reports -->
                            <li class="nav-item">
                                <a href="#" class="nav-link" onclick="generateReport('executive')">
                                    <i class="fas fa-user-tie nav-icon"></i>
                                    <p>👔 Executive Summary</p>
                                </a>
                            </li>

                            <!-- Operational Reports -->
                            <li class="nav-item">
                                <a href="#" class="nav-link" onclick="generateReport('operational')">
                                    <i class="fas fa-cogs nav-icon"></i>
                                    <p>⚙️ Operational Report</p>
                                </a>
                            </li>

                            <!-- Technical Reports -->
                            <li class="nav-item">
                                <a href="#" class="nav-link" onclick="generateReport('technical')">
                                    <i class="fas fa-server nav-icon"></i>
                                    <p>🔧 Technical Health</p>
                                </a>
                            </li>

                            <!-- Financial Reports -->
                            <li class="nav-item">
                                <a href="#" class="nav-link" onclick="generateReport('financial')">
                                    <i class="fas fa-dollar-sign nav-icon"></i>
                                    <p>💰 Financial Analysis</p>
                                </a>
                            </li>

                            <!-- Quality Reports -->
                            <li class="nav-item">
                                <a href="#" class="nav-link" onclick="generateReport('quality')">
                                    <i class="fas fa-check-circle nav-icon"></i>
                                    <p>✅ Quality Assurance</p>
                                </a>
                            </li>

                            <!-- Export Options -->
                            <li class="nav-item">
                                <a href="#" class="nav-link" onclick="showExportOptions()">
                                    <i class="fas fa-download nav-icon"></i>
                                    <p>📥 Export Data</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- Settings -->
                    <li class="nav-item {{ request()->routeIs('secretary.settings.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('secretary.settings.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>
                                Settings
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('secretary.settings.categories') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Categories</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('secretary.settings.priorities') }}" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Priorities</p>
                                </a>
                            </li>
                        </ul>
                    </li>
@canany(['secretary-manager-dashboard','secretary-manager-tickets'])
<li class="nav-item {{ request()->routeIs('secretary.manger*') ? 'menu-open' : '' }}">
    
    <a href="#" class="nav-link {{ request()->routeIs('secretary.manger*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-cog"></i>
        <p>
            Manager
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>

    <ul class="nav nav-treeview">

        @can('secretary-manager-dashboard')
        <li class="nav-item">
            <a href="{{ route('secretary.manger.dashbord') }}"
               class="nav-link {{ request()->routeIs('secretary.manger.dashbord') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Manager Dashboard</p>
            </a>
        </li>
        @endcan

        @can('secretary-manager-tickets')
        <li class="nav-item">
            <a href="{{ route('secretary.manger') }}"
               class="nav-link {{ request()->routeIs('secretary.manger') ? 'active' : '' }}">
                <i class="far fa-circle nav-icon"></i>
                <p>Ticket Department</p>
            </a>
        </li>
        @endcan

    </ul>

</li>
@endcanany
           

                </ul>
            </li>
            @endif

            {{-- 8. HR MODULE - Dept ID: 10 --}}
            @if(Route::has('hr.employee.profile') && ($isAdmin || $deptId == 10 || $user->hasRole('HR Manager') || $user->can('hr-dashboard-view')))
            <li class="nav-header">HUMAN RESOURCES (HR)</li>
            <li class="nav-item {{ request()->is('hr*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->is('hr*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-users-cog"></i>
                    <p>HR Module <i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item"><a href="{{ route('hr.dashboard') }}" class="nav-link"><i class="fas fa-tachometer-alt nav-icon"></i>
                            <p>Main Dashboard</p>
                        </a></li>

                    @can('hr-employees-view')
                    <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-users nav-icon"></i>
                            <p>Employees <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item"><a href="{{ route('hr.employees.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                    <p>All Employees</p>
                                </a></li>
                            @can('hr-employees-create')
                            <li class="nav-item"><a href="{{ route('hr.employees.create') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                    <p>Add Employee</p>
                                </a></li>
                            @endcan
                        </ul>
                    </li>
                    @endcan

                    @can('hr-attendances-view')
                    <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-clock nav-icon"></i>
                            <p>Attendance <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item"><a href="{{ route('hr.attendances.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                    <p>Attendance Log</p>
                                </a></li>
                            <li class="nav-item"><a href="{{ route('hr.attendances.timesheet') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                    <p>Full Timesheet</p>
                                </a></li>
                        </ul>
                    </li>
                    @endcan

                    @can('hr-leaves-view')
                    <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-calendar-alt nav-icon"></i>
                            <p>Leaves & Excuses <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item"><a href="{{ route('hr.leaves.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                    <p>All Requests</p>
                                </a></li>
                            <li class="nav-item"><a href="{{ route('hr.leaves.calendar') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                    <p>Calendar</p>
                                </a></li>
                        </ul>
                    </li>
                    @endcan

                    @can('hr-payrolls-view')
                    <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-money-check-alt nav-icon"></i>
                            <p>Payroll <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item"><a href="{{ route('hr.payrolls.index') }}" class="nav-link"><i class="far fa-dot-circle nav-icon"></i>
                                    <p>Monthly Payroll</p>
                                </a></li>
                        </ul>
                    </li>
                    @endcan

                    <li class="nav-header"><small>MY SELF-SERVICE</small></li>
                    <li class="nav-item"><a href="{{ route('hr.employee.profile') }}" class="nav-link"><i class="fas fa-user-circle nav-icon"></i>
                            <p>My Profile</p>
                        </a></li>
                    <li class="nav-item"><a href="{{ route('hr.employee.leaves') }}" class="nav-link"><i class="fas fa-plane-departure nav-icon"></i>
                            <p>My Leaves</p>
                        </a></li>
                    <li class="nav-item"><a href="{{ route('hr.employee.salary') }}" class="nav-link"><i class="fas fa-hand-holding-usd nav-icon"></i>
                            <p>My Salary</p>
                        </a></li>
                </ul>
            </li>
            @endif

            {{-- 9. FEE MANAGEMENT --}}
            @if(Route::has('feemanagement.index') && ($isAdmin || $user->can('feemanagement-dashboard-view')))
            <li class="nav-item {{ request()->is('feemanagement*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->is('feemanagement*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-dollar-sign"></i>
                    <p>Fee Management <i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item"><a href="{{ route('feemanagement.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                            <p>Dashboard</p>
                        </a></li>
                    @can('feemanagement-admin')
                    <li class="nav-item"><a href="{{ route('feemanagement.categories.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                            <p>Fee Categories</p>
                        </a></li>
                    <li class="nav-item"><a href="{{ route('feemanagement.fee-types.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                            <p>Procedures</p>
                        </a></li>
                    @endcan
                    <li class="nav-item"><a href="{{ route('feemanagement.official-fees.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                            <p>Official Fees</p>
                        </a></li>
                    <li class="nav-item"><a href="{{ route('feemanagement.attorney-fees.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                            <p>Attorney Fees</p>
                        </a></li>
                </ul>
            </li>
            @endif

            <li class="nav-header">APPROVALS & SYSTEM</li>

            {{-- 10. TRANSACTION APPROVALS --}}
            @if($isAdmin || $user->can('transaction-approve'))
            <li class="nav-item {{ request()->is('acc-transactions*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->is('acc-transactions*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-check"></i>
                    <p>Transaction Approvals <i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item"><a href="{{ route('acc-transactions.dashboard') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                            <p>Dashboard</p>
                        </a></li>
                    <li class="nav-item"><a href="{{ route('acc-transactions.pending-for-role') }}" class="nav-link"><i class="far fa-circle nav-icon"></i>
                            <p>Pending for Me</p>
                        </a></li>
                </ul>
            </li>
            @endif

            {{-- 10. TRANSACTION APPROVALS --}}
            @if($isAdmin || $user->can('transaction-approve'))
            <li class="nav-item {{ request()->is('acc-transactions*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->is('acc-transactions*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-check"></i>
                    <p>Transaction Type <i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview">


                    <li class="nav-item">
                        <a href="{{ route('actions-type-transactions.index') }}" class="nav-link {{ request()->routeIs('actions-type-transactions.*') ? 'active' : 'text-dark' }}">
                            <p> ⚙️ Action Transactions Type</p>
                        </a>
                    </li>

                    @php
                    $allowedLower = ['litigations', 'patents', 'trademarks'];
                    $sidebarDepartments = \App\Models\Department::orderBy('department_name')->get()->filter(function ($d) use ($allowedLower) {
                    $name = strtolower(trim((string) ($d->department_name ?? '')));
                    return in_array($name, $allowedLower, true);
                    });
                    @endphp
                    @foreach($sidebarDepartments as $dept)
                    <li class="nav-item">
                        <a href="{{ route('actions-type-transactions.index', ['department_id' => $dept->id]) }}" class="nav-link">
                            <p>&nbsp;&nbsp;— {{ $dept->department_name }}</p>
                        </a>
                    </li>
                    @endforeach

                </ul>
            </li>
            @endif








            {{-- 11. MAIN DASHBOARD --}}
            <li class="nav-item">
                <a href="{{ route('home') }}" class="nav-link">
                    <i class="nav-icon fas fa-home"></i>
                    <p>Back to Main Dashboard</p>
                </a>
            </li>
            @endif
            @if(Route::has('companytasks.tickets.index'))
            @can('companytasks-ticket-list')
            <li class="nav-item {{ request()->is('companytasks*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->is('companytasks*') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-tasks text-info"></i>
                    <p>Company Tasks <i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    @can('companytasks-dashboard-view')
                    <li class="nav-item">
                        <a href="{{ route('companytasks.dashboard') }}" class="nav-link {{ request()->routeIs('companytasks.dashboard') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    @endcan
                    <li class="nav-item">
                        <a href="{{ route('companytasks.tickets.index') }}" class="nav-link {{ request()->routeIs('companytasks.tickets.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Tickets</p>
                        </a>
                    </li>
                    @can('companytasks-ticket-create')
                    <li class="nav-item">
                        <a href="{{ route('companytasks.tickets.create') }}" class="nav-link {{ request()->routeIs('companytasks.tickets.create') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>New ticket</p>
                        </a>
                    </li>
                    @endcan
                    <li class="nav-item">
                        <a href="{{ route('companytasks.kanban') }}" class="nav-link {{ request()->routeIs('companytasks.kanban') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Kanban</p>
                        </a>
                    </li>
                    @can('companytasks-chat-use')
                    <li class="nav-item">
                        <a href="{{ route('companytasks.chat.index') }}" class="nav-link {{ request()->routeIs('companytasks.chat.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Chat</p>
                        </a>
                    </li>
                    @endcan
                    @can('companytasks-template-manage')
                    <li class="nav-item">
                        <a href="{{ route('companytasks.templates.index') }}" class="nav-link {{ request()->routeIs('companytasks.templates.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Templates</p>
                        </a>
                    </li>
                    @endcan
                    @can('companytasks-recurring-manage')
                    <li class="nav-item">
                        <a href="{{ route('companytasks.recurring.index') }}" class="nav-link {{ request()->routeIs('companytasks.recurring.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Recurring</p>
                        </a>
                    </li>
                    @endcan
                    @can('companytasks-audit-view')
                    <li class="nav-item">
                        <a href="{{ route('companytasks.admin.logs') }}" class="nav-link {{ request()->routeIs('companytasks.admin.logs') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Audit</p>
                        </a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcan
            @endif
            @if(Route::has('tasks.dashboard'))
            @can('tasks-access')
            <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="nav-icon fas fa-list-check text-info"></i>
                    <p>Tasks <i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('tasks.dashboard') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tasks.workspaces.index') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Workspaces</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tasks.task-templates.index') }}" class="nav-link {{ request()->routeIs('tasks.task-templates.*') ? 'active' : '' }}">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Task templates</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tasks.chat.index') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Chat</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tasks.notifications.index') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Notifications</p>
                        </a>
                    </li>
                </ul>
            </li>
            @endcan
            @endif

            @if(Route::has('taskops.hub'))
            @can('taskops-work-item-list')
            <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="nav-icon fas fa-bolt text-warning"></i>
                    <p>TaskOps <i class="fas fa-angle-left right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('taskops.hub') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Hub</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('taskops.notifications.index') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Notifications</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('taskops.my-work') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>My work</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('taskops.kanban') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Board</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('taskops.work-items.index') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>All items</p>
                        </a>
                    </li>
                    @can('taskops-work-item-create')
                    <li class="nav-item">
                        <a href="{{ route('taskops.work-items.create') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>New work item</p>
                        </a>
                    </li>
                    @endcan
                    @can('taskops-reports-view')
                    <li class="nav-item">
                        <a href="{{ route('taskops.reports.index') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Reports &amp; export</p>
                        </a>
                    </li>
                    @endcan
                    @can('taskops-task-template-manage')
                    <li class="nav-item">
                        <a href="{{ route('taskops.task-templates.index') }}" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>Task templates</p>
                        </a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcan
            @endif

            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>