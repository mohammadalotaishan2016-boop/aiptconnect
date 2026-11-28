<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Module Management - {{ config('app.name') }}</title>

  @include('layouts.headerscript')
  
  <style>
    .module-card {
      transition: all 0.3s ease;
      border-left: 4px solid #007bff;
      height: 100%;
    }
    
    .module-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.15);
    }
    
    .module-card.disabled {
      border-left-color: #6c757d;
      opacity: 0.7;
    }
    
    .module-card.enabled {
      border-left-color: #28a745;
    }
    
    .module-icon {
      font-size: 3rem;
      margin-bottom: 1rem;
      display: inline-block;
    }
    
    .module-status-badge {
      position: absolute;
      top: 10px;
      right: 10px;
    }
    
    .toggle-switch {
      position: relative;
      display: inline-block;
      width: 60px;
      height: 34px;
    }
    
    .toggle-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    
    .toggle-slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 34px;
    }
    
    .toggle-slider:before {
      position: absolute;
      content: "";
      height: 26px;
      width: 26px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }
    
    input:checked + .toggle-slider {
      background-color: #28a745;
    }
    
    input:checked + .toggle-slider:before {
      transform: translateX(26px);
    }
    
    .module-description {
      color: #6c757d;
      font-size: 0.9rem;
      min-height: 60px;
    }
    
    .loading-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      display: none;
      justify-content: center;
      align-items: center;
      z-index: 9999;
    }
    
    .loading-overlay.show {
      display: flex;
    }
    
    .page-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
      border-radius: 0.5rem;
    }
    
    .stats-card {
      background: white;
      border-radius: 0.5rem;
      padding: 1.5rem;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      text-align: center;
    }
    
    .stats-number {
      font-size: 2.5rem;
      font-weight: bold;
      margin-bottom: 0.5rem;
    }
    
    .stats-label {
      color: #6c757d;
      font-size: 0.9rem;
      text-transform: uppercase;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  @include('layouts.navbar')

  <!-- Main Sidebar Container -->
  @include('layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header">
          <div class="row">
            <div class="col-md-12 text-center">
              <h1 class="mb-2">
                <i class="fas fa-cubes"></i> Module Management
              </h1>
              <p class="mb-0">Enable or disable system modules to customize your application</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
          <div class="col-md-4">
            <div class="stats-card">
              <div class="stats-number text-primary">{{ count($modulesData) }}</div>
              <div class="stats-label">Total Modules</div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="stats-card">
              <div class="stats-number text-success">{{ collect($modulesData)->where('enabled', true)->count() }}</div>
              <div class="stats-label">Enabled Modules</div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="stats-card">
              <div class="stats-number text-secondary">{{ collect($modulesData)->where('enabled', false)->count() }}</div>
              <div class="stats-label">Disabled Modules</div>
            </div>
          </div>
        </div>

        <!-- Bulk Actions -->
        <div class="row mb-4">
          <div class="col-md-12 text-center">
            <button class="btn btn-success btn-lg mr-3" id="enableAllBtn">
              <i class="fas fa-check-circle"></i> Enable All Modules
            </button>
            <button class="btn btn-danger btn-lg" id="disableAllBtn">
              <i class="fas fa-times-circle"></i> Disable All Modules
            </button>
          </div>
        </div>

        <!-- Alert Messages -->
        <div id="alertContainer"></div>

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle"></i> {{ session('success') }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        <!-- Modules Grid -->
        <div class="row">
          @forelse($modulesData as $module)
          <div class="col-md-6 col-lg-4 mb-4">
            <div class="card module-card {{ $module['enabled'] ? 'enabled' : 'disabled' }}" data-module="{{ $module['name'] }}">
              
              <!-- Status Badge -->
              <span class="badge module-status-badge {{ $module['enabled'] ? 'badge-success' : 'badge-secondary' }}">
                {{ $module['enabled'] ? 'Enabled' : 'Disabled' }}
              </span>
              
              <div class="card-body">
                <!-- Module Icon -->
                <div class="text-center">
                  <div class="module-icon">
                    @switch($module['name'])
                      @case('Accounting')
                        <i class="fas fa-calculator text-primary"></i>
                        @break
                      @case('HR')
                        <i class="fas fa-users text-info"></i>
                        @break
                      @case('Patent')
                        <i class="fas fa-lightbulb text-warning"></i>
                        @break
                      @case('Litigation')
                        <i class="fas fa-gavel text-danger"></i>
                        @break
                      @case('TradeMarks')
                        <i class="fas fa-trademark text-success"></i>
                        @break
                      @case('TeamWatch')
                        <i class="fas fa-eye text-purple"></i>
                        @break
                      @case('Secretary')
                        <i class="fas fa-ticket-alt text-primary"></i>
                        @break
                      @case('Translation')
                        <i class="fas fa-language text-secondary"></i>
                        @break
                      @case('FeeManagement')
                        <i class="fas fa-money-bill-wave text-success"></i>
                        @break
                      @case('TaskOps')
                        <i class="fas fa-bolt text-warning"></i>
                        @break
                      @case('Tasks')
                        <i class="fas fa-tasks text-info"></i>
                        @break
                      @case('Assistant')
                        <i class="fas fa-robot text-info"></i>
                        @break
                      @default
                        <i class="fas fa-cube text-muted"></i>
                    @endswitch
                  </div>
                </div>
                
                <!-- Module Name -->
                <h4 class="card-title text-center mb-3">{{ $module['name'] }}</h4>
                
                <!-- Module Description -->
                <p class="module-description text-center">{{ $module['description'] }}</p>
                
                <!-- Module URL -->
                <div class="text-center mb-3">
                  <div class="alert alert-info py-2 mb-0" style="font-size: 0.85rem;">
                    <i class="fas fa-link"></i> <strong>URL:</strong> 
                    <code>{{ $module['url'] }}</code>
                  </div>
                </div>
                
                <!-- Access Button -->
                @if($module['enabled'])
                <div class="text-center mb-3">
                  <a href="{{ $module['url'] }}" 
                     class="btn btn-primary btn-sm" 
                     target="_blank"
                     style="width: 100%;">
                    <i class="fas fa-external-link-alt"></i> Access Module
                  </a>
                </div>
                @else
                <div class="text-center mb-3">
                  <button class="btn btn-secondary btn-sm" 
                          disabled
                          style="width: 100%;">
                    <i class="fas fa-lock"></i> Module Disabled
                  </button>
                </div>
                @endif
                
                <!-- Toggle Switch -->
                <div class="text-center mt-3">
                  <label class="toggle-switch">
                    <input type="checkbox" 
                           class="module-toggle" 
                           data-module="{{ $module['name'] }}" 
                           {{ $module['enabled'] ? 'checked' : '' }}>
                    <span class="toggle-slider"></span>
                  </label>
                </div>
                
                <!-- Module Info -->
                <div class="mt-3 text-center">
                  <small class="text-muted">
                    <i class="fas fa-info-circle"></i> Click toggle to {{ $module['enabled'] ? 'disable' : 'enable' }}
                  </small>
                </div>
              </div>
            </div>
          </div>
          @empty
          <div class="col-12">
            <div class="alert alert-info text-center">
              <i class="fas fa-info-circle"></i> No modules found in the system.
            </div>
          </div>
          @endforelse
        </div>

      </div>
    </section>
  </div>

  <!-- Footer -->
  @include('layouts.footer')
</div>

<!-- Loading Overlay -->
<div class="loading-overlay">
  <div class="spinner-border text-light" role="status" style="width: 3rem; height: 3rem;">
    <span class="sr-only">Loading...</span>
  </div>
</div>

@include('layouts.footerscript')

<script>
$(document).ready(function() {
  // Setup CSRF token for AJAX requests
  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
  });

  // Handle module toggle
  $('.module-toggle').change(function() {
    const moduleName = $(this).data('module');
    const isEnabled = $(this).is(':checked');
    const $card = $(this).closest('.module-card');
    const $badge = $card.find('.module-status-badge');
    const $toggle = $(this);
    
    // Show loading overlay
    $('.loading-overlay').addClass('show');
    
    // Make AJAX request
    $.ajax({
      url: `/modules/${moduleName}/toggle`,
      method: 'POST',
      data: {
        _token: $('meta[name="csrf-token"]').attr('content')
      },
      success: function(response) {
        if (response.success) {
          // Update UI
          const $accessBtnContainer = $card.find('.text-center').eq(2); // Access button container
          const moduleUrl = $card.find('code').text();
          
          if (response.enabled) {
            $card.removeClass('disabled').addClass('enabled');
            $badge.removeClass('badge-secondary').addClass('badge-success').text('Enabled');
            
            // Update access button to enabled state
            $accessBtnContainer.html(`
              <a href="${moduleUrl}" 
                 class="btn btn-primary btn-sm" 
                 target="_blank"
                 style="width: 100%;">
                <i class="fas fa-external-link-alt"></i> Access Module
              </a>
            `);
          } else {
            $card.removeClass('enabled').addClass('disabled');
            $badge.removeClass('badge-success').addClass('badge-secondary').text('Disabled');
            
            // Update access button to disabled state
            $accessBtnContainer.html(`
              <button class="btn btn-secondary btn-sm" 
                      disabled
                      style="width: 100%;">
                <i class="fas fa-lock"></i> Module Disabled
              </button>
            `);
          }
          
          // Show success message
          showAlert('success', response.message);
          
          // Update statistics
          updateStatistics();
        } else {
          // Revert toggle
          $toggle.prop('checked', !isEnabled);
          showAlert('danger', response.message);
        }
      },
      error: function(xhr) {
        // Revert toggle
        $toggle.prop('checked', !isEnabled);
        
        const errorMessage = xhr.responseJSON?.message || 'An error occurred while toggling the module';
        showAlert('danger', errorMessage);
      },
      complete: function() {
        // Hide loading overlay
        $('.loading-overlay').removeClass('show');
      }
    });
  });

  // Show alert function
  function showAlert(type, message) {
    const alertHtml = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i> ${message}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    `;
    
    $('#alertContainer').html(alertHtml);
    
    // Auto dismiss after 5 seconds
    setTimeout(function() {
      $('#alertContainer .alert').fadeOut('slow', function() {
        $(this).remove();
      });
    }, 5000);
  }

  // Update statistics
  function updateStatistics() {
    const totalModules = $('.module-card').length;
    const enabledModules = $('.module-card.enabled').length;
    const disabledModules = $('.module-card.disabled').length;
    
    $('.stats-card').eq(0).find('.stats-number').text(totalModules);
    $('.stats-card').eq(1).find('.stats-number').text(enabledModules);
    $('.stats-card').eq(2).find('.stats-number').text(disabledModules);
  }

  // Handle Enable All button
  $('#enableAllBtn').click(function() {
    if (!confirm('Are you sure you want to enable all modules? This will enable all disabled modules in the system.')) {
      return;
    }
    
    // Disable button to prevent multiple clicks
    $(this).prop('disabled', true);
    
    // Show loading overlay
    $('.loading-overlay').addClass('show');
    
    $.ajax({
      url: '/modules/enable-all',
      method: 'POST',
      data: {
        _token: $('meta[name="csrf-token"]').attr('content')
      },
      success: function(response) {
        if (response.success) {
          // Reload the page to reflect all changes
          showAlert('success', response.message);
          
          // Update all module cards to enabled state
          $('.module-card').each(function() {
            const $card = $(this);
            const $badge = $card.find('.module-status-badge');
            const $toggle = $card.find('.module-toggle');
            const $accessBtnContainer = $card.find('.text-center').eq(2);
            const moduleUrl = $card.find('code').text();
            
            // Update card
            $card.removeClass('disabled').addClass('enabled');
            $badge.removeClass('badge-secondary').addClass('badge-success').text('Enabled');
            $toggle.prop('checked', true);
            
            // Update access button
            $accessBtnContainer.html(`
              <a href="${moduleUrl}" 
                 class="btn btn-primary btn-sm" 
                 target="_blank"
                 style="width: 100%;">
                <i class="fas fa-external-link-alt"></i> Access Module
              </a>
            `);
          });
          
          // Update statistics
          updateStatistics();
          
          // Re-enable button after 2 seconds
          setTimeout(function() {
            $('#enableAllBtn').prop('disabled', false);
          }, 2000);
        } else {
          showAlert('danger', response.message);
          $('#enableAllBtn').prop('disabled', false);
        }
      },
      error: function(xhr) {
        const errorMessage = xhr.responseJSON?.message || 'An error occurred while enabling all modules';
        showAlert('danger', errorMessage);
        $('#enableAllBtn').prop('disabled', false);
      },
      complete: function() {
        // Hide loading overlay
        $('.loading-overlay').removeClass('show');
      }
    });
  });

  // Handle Disable All button
  $('#disableAllBtn').click(function() {
    if (!confirm('Are you sure you want to disable all modules? This will disable all enabled modules in the system and may affect system functionality.')) {
      return;
    }
    
    // Disable button to prevent multiple clicks
    $(this).prop('disabled', true);
    
    // Show loading overlay
    $('.loading-overlay').addClass('show');
    
    $.ajax({
      url: '/modules/disable-all',
      method: 'POST',
      data: {
        _token: $('meta[name="csrf-token"]').attr('content')
      },
      success: function(response) {
        if (response.success) {
          // Reload the page to reflect all changes
          showAlert('success', response.message);
          
          // Update all module cards to disabled state
          $('.module-card').each(function() {
            const $card = $(this);
            const $badge = $card.find('.module-status-badge');
            const $toggle = $card.find('.module-toggle');
            const $accessBtnContainer = $card.find('.text-center').eq(2);
            
            // Update card
            $card.removeClass('enabled').addClass('disabled');
            $badge.removeClass('badge-success').addClass('badge-secondary').text('Disabled');
            $toggle.prop('checked', false);
            
            // Update access button
            $accessBtnContainer.html(`
              <button class="btn btn-secondary btn-sm" 
                      disabled
                      style="width: 100%;">
                <i class="fas fa-lock"></i> Module Disabled
              </button>
            `);
          });
          
          // Update statistics
          updateStatistics();
          
          // Re-enable button after 2 seconds
          setTimeout(function() {
            $('#disableAllBtn').prop('disabled', false);
          }, 2000);
        } else {
          showAlert('danger', response.message);
          $('#disableAllBtn').prop('disabled', false);
        }
      },
      error: function(xhr) {
        const errorMessage = xhr.responseJSON?.message || 'An error occurred while disabling all modules';
        showAlert('danger', errorMessage);
        $('#disableAllBtn').prop('disabled', false);
      },
      complete: function() {
        // Hide loading overlay
        $('.loading-overlay').removeClass('show');
      }
    });
  });
});
</script>

</body>
</html>
