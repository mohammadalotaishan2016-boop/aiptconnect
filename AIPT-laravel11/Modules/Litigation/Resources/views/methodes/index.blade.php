<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Litigation Status Management</title>

  @include('litigation::layouts.headerscript')
  
  <!-- Custom Modern Styles -->
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --danger-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Page Header */
    .page-header {
      background: var(--primary-gradient);
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
    }

    .page-header h1 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .breadcrumb-modern {
      background: rgba(255, 255, 255, 0.2);
      border-radius: 30px;
      padding: 0.5rem 1rem;
      margin-bottom: 0;
    }

    .breadcrumb-modern .breadcrumb-item a {
      color: white;
      text-decoration: none;
      font-weight: 500;
    }

    .breadcrumb-modern .breadcrumb-item.active {
      color: rgba(255, 255, 255, 0.8);
    }

    /* Modern Card */
    .card-modern {
      border: none;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      overflow: hidden;
      transition: all 0.3s ease;
      margin-bottom: 2rem;
    }

    .card-modern:hover {
      box-shadow: var(--hover-shadow);
      transform: translateY(-5px);
    }

    /* Status Card */
    .status-card {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .status-card::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      bottom: 0;
      width: 5px;
      background: var(--status-color, #667eea);
      transition: width 0.3s ease;
    }

    .status-card:hover {
      box-shadow: var(--hover-shadow);
      transform: translateX(5px);
    }

    .status-card:hover::before {
      width: 10px;
    }

    .status-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1rem;
    }

    .status-name {
      font-size: 1.25rem;
      font-weight: 700;
      color: #2d3748;
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .status-color-badge {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
      position: relative;
    }

    .status-color-badge::after {
      content: '';
      position: absolute;
      width: 60%;
      height: 60%;
      background: rgba(255, 255, 255, 0.3);
      border-radius: 50%;
    }

    .status-meta {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.875rem;
      color: #6c757d;
      margin-top: 0.5rem;
    }

    .status-actions {
      display: flex;
      gap: 0.5rem;
    }

    /* Action Buttons */
    .btn-modern {
      padding: 0.6rem 1.2rem;
      border-radius: 10px;
      font-weight: 600;
      border: none;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      position: relative;
      overflow: hidden;
    }

    .btn-modern::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: rgba(255, 255, 255, 0.2);
      transition: left 0.3s ease;
    }

    .btn-modern:hover::before {
      left: 100%;
    }

    .btn-modern:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .btn-primary-modern {
      background: var(--primary-gradient);
      color: white;
    }

    .btn-success-modern {
      background: var(--success-gradient);
      color: white;
    }

    .btn-danger-modern {
      background: var(--danger-gradient);
      color: white;
    }

    .btn-info-modern {
      background: var(--info-gradient);
      color: white;
    }

    /* Stats Cards */
    .stats-card {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
      text-align: center;
    }

    .stats-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--hover-shadow);
    }

    .stats-icon {
      width: 60px;
      height: 60px;
      border-radius: 15px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      color: white;
      margin: 0 auto 1rem;
    }

    .stats-value {
      font-size: 2.5rem;
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 0.5rem;
    }

    .stats-label {
      font-size: 0.875rem;
      color: #6c757d;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* Search Bar */
    .search-bar {
      background: white;
      padding: 1.5rem;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      margin-bottom: 2rem;
    }

    .search-input {
      border: 2px solid #e2e8f0;
      border-radius: 10px;
      padding: 0.75rem 1rem;
      padding-left: 3rem;
      transition: all 0.3s ease;
      width: 100%;
    }

    .search-input:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
      outline: none;
    }

    .search-wrapper {
      position: relative;
    }

    .search-icon {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #6c757d;
    }

    /* View Toggle */
    .view-toggle {
      display: flex;
      gap: 0.5rem;
      background: white;
      padding: 0.5rem;
      border-radius: 10px;
      box-shadow: var(--card-shadow);
    }

    .view-toggle button {
      padding: 0.5rem 1rem;
      border: none;
      background: transparent;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s ease;
      font-weight: 600;
      color: #6c757d;
    }

    .view-toggle button.active {
      background: var(--primary-gradient);
      color: white;
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .view-toggle button:hover:not(.active) {
      background: rgba(102, 126, 234, 0.1);
      color: #667eea;
    }

    /* Alert Modern */
    .alert-modern {
      border: none;
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: var(--card-shadow);
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .alert-success-modern {
      background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
      color: #155724;
    }

    .alert-modern i {
      font-size: 1.5rem;
    }

    /* Empty State */
    .empty-state {
      text-align: center;
      padding: 4rem 2rem;
      background: white;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
    }

    .empty-state-icon {
      font-size: 5rem;
      color: #e2e8f0;
      margin-bottom: 1.5rem;
    }

    /* Table View */
    .table-modern {
      background: white;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: var(--card-shadow);
    }

    .table-modern thead {
      background: var(--primary-gradient);
      color: white;
    }

    .table-modern thead th {
      font-weight: 700;
      padding: 1rem;
      border: none;
    }

    .table-modern tbody tr {
      transition: all 0.2s ease;
    }

    .table-modern tbody tr:hover {
      background: rgba(102, 126, 234, 0.05);
      transform: scale(1.01);
    }

    .table-modern tbody td {
      padding: 1rem;
      vertical-align: middle;
    }

    /* Color Preview */
    .color-preview {
      width: 50px;
      height: 50px;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
      border: 3px solid white;
      display: inline-block;
    }

    /* Trashed Items Styling */
    .status-card.trashed {
      opacity: 0.7;
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    }

    .status-card.trashed::before {
      background: #dc3545;
    }

    .status-card.trashed .status-name {
      text-decoration: line-through;
      opacity: 0.8;
    }

    .table-modern tbody tr.trashed {
      opacity: 0.7;
      background: #f8f9fa;
    }

    .table-modern tbody tr.trashed td {
      text-decoration: line-through;
    }

    /* Trash badge */
    .trash-badge {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
      padding: 0.25rem 0.75rem;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      display: inline-block;
      margin-left: 0.5rem;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .status-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
      }

      .status-actions {
        width: 100%;
        flex-direction: column;
      }

      .btn-modern {
        width: 100%;
        justify-content: center;
      }

      .view-toggle {
        flex-direction: column;
      }

      .view-toggle button {
        width: 100%;
      }

      .page-header h1 {
        font-size: 1.5rem;
      }
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('litigation::layouts.navbar')

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Page Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-6">
              <h1>
                <i class="fas {{ $showTrashed ? 'fa-trash-restore' : 'fa-flag' }} mr-2"></i>
                @if($showTrashed)
                  Trashed Status Types
                @else
                  Case Status Management
                @endif
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">
                @if($showTrashed)
                  View and manage deleted status types - restore or permanently delete
                @else
                  Manage litigation case status types and their visual indicators
                @endif
              </p>
            </div>
            <div class="col-md-6 text-right">
              <button class="btn btn-light btn-modern mb-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap"></i>
                Tutorial
              </button>
              <ol class="breadcrumb breadcrumb-modern float-right mb-0">
                <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('litigation.methodes.index') }}">Status Types</a></li>
                @if($showTrashed)
                  <li class="breadcrumb-item active">Trash</li>
                @else
                  <li class="breadcrumb-item active">Active</li>
                @endif
              </ol>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Alert Messages -->
        @if ($message = Session::get('success'))
          <div class="alert-modern alert-success-modern">
            <i class="fas fa-check-circle"></i>
            <div>
              <strong>Success!</strong>
              <p class="mb-0">{{ $message }}</p>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="position: absolute; right: 1rem; top: 1rem;">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        @if ($message = Session::get('error'))
          <div class="alert-modern" style="background: linear-gradient(135deg, #ffd6e8 0%, #ffe0d6 100%); color: #721c24;">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
              <strong>Error!</strong>
              <p class="mb-0">{{ $message }}</p>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="position: absolute; right: 1rem; top: 1rem;">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <!-- Statistics -->
        @php
          // Convert array to collection for easier manipulation
          $methodesCollection = collect($methodes);
          $totalCount = count($methodes);
          $uniqueColors = $methodesCollection->pluck('color')->unique()->count();
          $uniqueCreators = $methodesCollection->pluck('username')->unique()->count();
        @endphp

        <div class="row mb-4">
          <div class="col-md-3">
            <div class="stats-card">
              <div class="stats-icon" style="background: var(--primary-gradient);">
                <i class="fas fa-flag"></i>
              </div>
              <div class="stats-value">{{ $totalCount }}</div>
              <div class="stats-label">Total Status Types</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="stats-card">
              <div class="stats-icon" style="background: var(--success-gradient);">
                <i class="fas fa-palette"></i>
              </div>
              <div class="stats-value">{{ $uniqueColors }}</div>
              <div class="stats-label">Unique Colors</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="stats-card">
              <div class="stats-icon" style="background: var(--info-gradient);">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="stats-value">{{ $totalCount }}</div>
              <div class="stats-label">Active Status</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="stats-card">
              <div class="stats-icon" style="background: var(--warning-gradient);">
                <i class="fas fa-user"></i>
              </div>
              <div class="stats-value">{{ $uniqueCreators }}</div>
              <div class="stats-label">Created By</div>
            </div>
          </div>
        </div>

        <!-- Action Bar -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
          <div class="d-flex gap-2 flex-wrap">
            @if(!$showTrashed)
              <a href="{{ route('litigation.methodes.create') }}" class="btn btn-success-modern btn-modern">
                <i class="fas fa-plus-circle"></i>
                Add New Status
              </a>
              <a href="{{ route('litigation.methodes.trashed') }}" class="btn btn-modern" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                <i class="fas fa-trash-alt"></i>
                View Trash
              </a>
            @else
              <a href="{{ route('litigation.methodes.index') }}" class="btn btn-primary-modern btn-modern">
                <i class="fas fa-arrow-left"></i>
                Back to Active
              </a>
            @endif
          </div>

          <!-- View Toggle -->
          <div class="view-toggle">
            <button id="cardViewBtn" class="active" onclick="switchView('card')">
              <i class="fas fa-th-large mr-2"></i>Card View
            </button>
            <button id="tableViewBtn" onclick="switchView('table')">
              <i class="fas fa-table mr-2"></i>Table View
            </button>
          </div>
        </div>

        <!-- Search Bar -->
        <div class="search-bar">
          <div class="row">
            <div class="col-md-8">
              <div class="search-wrapper">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Search by status name or creator...">
              </div>
            </div>
            <div class="col-md-4">
              <button class="btn btn-info-modern btn-modern w-100" onclick="resetSearch()">
                <i class="fas fa-redo"></i>
                Reset
              </button>
            </div>
          </div>
        </div>

        <!-- Card View -->
        <div id="cardView">
          <div class="row">
            @forelse($methodes as $methode)
              <div class="col-md-6 col-lg-4 status-item" data-name="{{ strtolower($methode->_methode_name) }}" data-creator="{{ strtolower($methode->username) }}">
                <div class="status-card {{ $showTrashed ? 'trashed' : '' }}" style="--status-color: {{ $methode->color }};">
                  <div class="status-header">
                    <div class="status-name">
                      <div class="status-color-badge" style="background: {{ $methode->color }};">
                      </div>
                      <span>{{ $methode->_methode_name }}</span>
                      @if($showTrashed)
                        <span class="trash-badge">Deleted</span>
                      @endif
                    </div>
                  </div>

                  <div class="status-meta">
                    <i class="fas fa-user" style="color: {{ $methode->color }};"></i>
                    <strong>Created by:</strong> {{ $methode->username }}
                  </div>

                  <div class="status-meta">
                    <i class="fas fa-palette" style="color: {{ $methode->color }};"></i>
                    <strong>Color:</strong> 
                    <span style="color: {{ $methode->color }}; font-weight: 700;">{{ $methode->color }}</span>
                  </div>

                  <hr style="border-color: rgba(0,0,0,0.1); margin: 1rem 0;">

                  <div class="status-actions">
                    @if(!$showTrashed)
                      <a href="{{ route('litigation.methodes.edit', $methode->id) }}" class="btn btn-primary-modern btn-modern btn-sm">
                        <i class="fas fa-edit"></i>
                        Edit
                      </a>

                      <form action="{{ route('litigation.methodes.delete', $methode->id) }}" method="POST" style="flex: 1;" onsubmit="return confirm('Are you sure you want to move this status type to trash: {{ $methode->_methode_name }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger-modern btn-modern btn-sm w-100">
                          <i class="fas fa-trash"></i>
                          Delete
                        </button>
                      </form>
                    @else
                      <form action="{{ route('litigation.methodes.restore', $methode->id) }}" method="POST" style="flex: 1;" onsubmit="return confirm('Are you sure you want to restore this status type: {{ $methode->_methode_name }}?')">
                        @csrf
                        <button type="submit" class="btn btn-success-modern btn-modern btn-sm w-100">
                          <i class="fas fa-undo"></i>
                          Restore
                        </button>
                      </form>

                      <form action="{{ route('litigation.methodes.force-delete', $methode->id) }}" method="POST" style="flex: 1;" onsubmit="return confirm('⚠️ WARNING: This will PERMANENTLY delete this status type. This action cannot be undone!\n\nAre you absolutely sure you want to permanently delete: {{ $methode->_methode_name }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger-modern btn-modern btn-sm w-100">
                          <i class="fas fa-times-circle"></i>
                          Delete Forever
                        </button>
                      </form>
                    @endif
                  </div>
                </div>
              </div>
            @empty
              <div class="col-12">
                <div class="empty-state">
                  <div class="empty-state-icon">
                    <i class="fas {{ $showTrashed ? 'fa-trash-alt' : 'fa-flag' }}"></i>
                  </div>
                  @if($showTrashed)
                    <h3>No Trashed Status Types</h3>
                    <p class="text-muted">All status types are active. Deleted items will appear here.</p>
                    <a href="{{ route('litigation.methodes.index') }}" class="btn btn-primary-modern btn-modern mt-3">
                      <i class="fas fa-arrow-left"></i>
                      Back to Active Status Types
                    </a>
                  @else
                    <h3>No Status Types Found</h3>
                    <p class="text-muted">Get started by creating your first status type</p>
                    <a href="{{ route('litigation.methodes.create') }}" class="btn btn-success-modern btn-modern mt-3">
                      <i class="fas fa-plus-circle"></i>
                      Add New Status
                    </a>
                  @endif
                </div>
              </div>
            @endforelse
          </div>
        </div>

        <!-- Table View (Hidden by default) -->
        <div id="tableView" style="display: none;">
          <div class="table-modern">
            <table id="statusTable" class="table table-hover mb-0">
              <thead>
                <tr>
                  <th>Status Name</th>
                  <th>Color</th>
                  <th>Preview</th>
                  <th>Created By</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($methodes as $methode)
                  <tr class="status-item {{ $showTrashed ? 'trashed' : '' }}" data-name="{{ strtolower($methode->_methode_name) }}" data-creator="{{ strtolower($methode->username) }}">
                    <td>
                      <strong style="font-size: 1.1rem;">{{ $methode->_methode_name }}</strong>
                      @if($showTrashed)
                        <span class="trash-badge">Deleted</span>
                      @endif
                    </td>
                    <td>
                      <code style="background: rgba(102, 126, 234, 0.1); padding: 0.5rem 1rem; border-radius: 5px;">{{ $methode->color }}</code>
                    </td>
                    <td>
                      <div class="color-preview" style="background: {{ $methode->color }};"></div>
                    </td>
                    <td>
                      <i class="fas fa-user mr-2" style="color: {{ $methode->color }};"></i>
                      {{ $methode->username }}
                    </td>
                    <td>
                      <div class="btn-group btn-group-sm">
                        @if(!$showTrashed)
                          <a href="{{ route('litigation.methodes.edit', $methode->id) }}" class="btn btn-primary">
                            <i class="fas fa-edit"></i>
                          </a>
                          <form action="{{ route('litigation.methodes.delete', $methode->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to move this status type to trash: {{ $methode->_methode_name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                              <i class="fas fa-trash"></i>
                            </button>
                          </form>
                        @else
                          <form action="{{ route('litigation.methodes.restore', $methode->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to restore this status type: {{ $methode->_methode_name }}?')">
                            @csrf
                            <button type="submit" class="btn btn-success">
                              <i class="fas fa-undo"></i>
                            </button>
                          </form>
                          <form action="{{ route('litigation.methodes.force-delete', $methode->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('⚠️ WARNING: This will PERMANENTLY delete this status type. This action cannot be undone!\n\nAre you absolutely sure you want to permanently delete: {{ $methode->_methode_name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                              <i class="fas fa-times-circle"></i>
                            </button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center py-4">
                      <i class="fas {{ $showTrashed ? 'fa-trash-alt' : 'fa-inbox' }} fa-2x text-muted mb-2"></i><br>
                      <span class="text-muted">
                        @if($showTrashed)
                          No trashed status types found
                        @else
                          No status types found
                        @endif
                      </span>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

<script>
$(document).ready(function() {
  // View Toggle
  window.switchView = function(view) {
    if (view === 'card') {
      $('#cardView').show();
      $('#tableView').hide();
      $('#cardViewBtn').addClass('active');
      $('#tableViewBtn').removeClass('active');
      localStorage.setItem('statusView', 'card');
    } else {
      $('#cardView').hide();
      $('#tableView').show();
      $('#tableViewBtn').addClass('active');
      $('#cardViewBtn').removeClass('active');
      localStorage.setItem('statusView', 'table');
    }
  };

  // Load saved view preference
  const savedView = localStorage.getItem('statusView') || 'card';
  switchView(savedView);

  // Search functionality
  $('#searchInput').on('keyup', function() {
    const searchTerm = $(this).val().toLowerCase();
    
    $('.status-item').each(function() {
      const name = $(this).data('name') || '';
      const creator = $(this).data('creator') || '';
      
      if (name.includes(searchTerm) || creator.includes(searchTerm)) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
  });

  // Reset search
  window.resetSearch = function() {
    $('#searchInput').val('');
    $('.status-item').show();
  };

  // Initialize DataTable for table view
  if ($('#statusTable').length) {
    $('#statusTable').DataTable({
      "responsive": true,
      "lengthChange": true,
      "autoWidth": false,
      "pageLength": 10,
      "order": [[0, "asc"]],
      "language": {
        "search": "Search:",
        "lengthMenu": "Show _MENU_ entries",
        "info": "Showing _START_ to _END_ of _TOTAL_ entries"
      }
    });
  }

  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert-modern').fadeOut('slow');
  }, 5000);
});

// Tutorial functionality
function startPageTutorial() {
    const steps = [
        {
            selector: '.stats-card',
            title: 'Statistics Overview',
            description: 'View key statistics about your status types including total count, unique colors, and creators.'
        },
        {
            selector: '.view-toggle',
            title: 'View Toggle',
            description: 'Switch between card view and table view based on your preference. Your choice is saved automatically.'
        },
        {
            selector: '.search-bar',
            title: 'Search & Filter',
            description: 'Search for status types by name or creator. The results update instantly as you type.'
        },
        {
            selector: '.status-card',
            title: 'Status Card',
            description: 'Each card shows the status name, color preview, creator, and action buttons. The left border color matches the status color.'
        }
    ];
    
    if (typeof startTutorial === 'function') {
        startTutorial(steps);
    } else {
        alert('Tutorial system not available. Please check if the tutorial overlay is included.');
    }
}
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

</body>
</html>
