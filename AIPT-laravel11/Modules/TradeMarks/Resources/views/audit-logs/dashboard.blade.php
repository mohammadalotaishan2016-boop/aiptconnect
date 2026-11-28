<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Audit Logs Dashboard | TradeMarks Module</title>

  @include('layouts.headerscript')
  
  <style>
    .page-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 2.5rem 0;
      margin-bottom: 2rem;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .stats-card {
      background: white;
      border-radius: 15px;
      padding: 2rem;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transition: all 0.3s ease;
      margin-bottom: 1.5rem;
      border-left: 5px solid #667eea;
    }
    
    .stats-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }
    
    .stats-number {
      font-size: 2.5rem;
      font-weight: 700;
      color: #667eea;
      margin-bottom: 0.5rem;
    }
    
    .stats-label {
      color: #666;
      font-size: 0.95rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-weight: 600;
    }
    
    .stats-icon {
      font-size: 3rem;
      opacity: 0.2;
      position: absolute;
      right: 20px;
      top: 50%;
      transform: translateY(-50%);
    }
    
    .activity-card {
      background: white;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      margin-bottom: 1.5rem;
    }
    
    .activity-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 1.5rem;
      font-weight: 600;
      font-size: 1.2rem;
    }
    
    .activity-item {
      padding: 1.25rem;
      border-bottom: 1px solid #f0f0f0;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
    }
    
    .activity-item:hover {
      background: #f8f9ff;
      transform: translateX(5px);
    }
    
    .activity-item:last-child {
      border-bottom: none;
    }
    
    .activity-icon {
      width: 45px;
      height: 45px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 1rem;
      font-size: 1.2rem;
      flex-shrink: 0;
    }
    
    .event-created { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
    .event-updated { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
    .event-deleted { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; }
    .event-restored { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
    
    .activity-details h6 {
      margin: 0 0 0.25rem 0;
      font-weight: 600;
      color: #333;
      font-size: 1rem;
    }
    
    .activity-details p {
      margin: 0;
      color: #666;
      font-size: 0.85rem;
    }
    
    .activity-meta {
      margin-left: auto;
      text-align: right;
      color: #999;
      font-size: 0.8rem;
    }
    
    .chart-card {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      margin-bottom: 1.5rem;
    }
    
    .chart-card h5 {
      color: #333;
      font-weight: 600;
      margin-bottom: 1.5rem;
      padding-bottom: 0.75rem;
      border-bottom: 2px solid #f0f0f0;
    }
    
    .filter-buttons {
      background: white;
      padding: 1rem;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      margin-bottom: 1.5rem;
    }
    
    .filter-btn {
      padding: 0.5rem 1.5rem;
      border-radius: 20px;
      border: 2px solid #e0e0e0;
      background: white;
      color: #666;
      font-weight: 600;
      transition: all 0.3s ease;
      margin: 0 0.25rem;
    }
    
    .filter-btn:hover {
      border-color: #667eea;
      color: #667eea;
      transform: translateY(-2px);
    }
    
    .filter-btn.active {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-color: #667eea;
    }
    
    .badge-event {
      padding: 0.4rem 1rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 600;
      text-transform: uppercase;
    }
    
    .badge-created { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
    .badge-updated { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
    .badge-deleted { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; }
    .badge-restored { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('layouts.navbar')
  
  <!-- Main Sidebar Container -->
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    
    <!-- Page Header -->
    <div class="page-header">
      <div class="container-fluid">
        <div class="row align-items-center">
          <div class="col-md-8">
            <h1 class="mb-0">
              <i class="fas fa-history mr-2"></i>
              Audit Logs Dashboard
            </h1>
            <p class="mb-0 mt-2 opacity-75">Track all changes and activities in the TradeMarks module</p>
          </div>
          <div class="col-md-4 text-right">
            <a href="{{ route('audit-logs.index') }}" class="btn btn-light">
              <i class="fas fa-list mr-2"></i>View All Logs
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Date Range Filter -->
        <div class="filter-buttons text-center">
          <strong class="mr-3">Time Period:</strong>
          <button class="filter-btn {{ $dateRange == 7 ? 'active' : '' }}" onclick="window.location.href='?date_range=7'">
            Last 7 Days
          </button>
          <button class="filter-btn {{ $dateRange == 30 ? 'active' : '' }}" onclick="window.location.href='?date_range=30'">
            Last 30 Days
          </button>
          <button class="filter-btn {{ $dateRange == 90 ? 'active' : '' }}" onclick="window.location.href='?date_range=90'">
            Last 90 Days
          </button>
          <button class="filter-btn {{ $dateRange == 365 ? 'active' : '' }}" onclick="window.location.href='?date_range=365'">
            Last Year
          </button>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
          <div class="col-lg-3 col-md-6">
            <div class="stats-card" style="border-left-color: #667eea;">
              <div style="position: relative;">
                <div class="stats-number">{{ number_format($stats['total_activities']) }}</div>
                <div class="stats-label">Total Activities</div>
                <i class="fas fa-chart-line stats-icon" style="color: #667eea;"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-card" style="border-left-color: #11998e;">
              <div style="position: relative;">
                <div class="stats-number">{{ number_format($stats['total_trademarks']) }}</div>
                <div class="stats-label">Total Trademarks</div>
                <i class="fas fa-trademark stats-icon" style="color: #11998e;"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-card" style="border-left-color: #4facfe;">
              <div style="position: relative;">
                <div class="stats-number">{{ number_format($stats['total_changes']) }}</div>
                <div class="stats-label">Status Changes</div>
                <i class="fas fa-exchange-alt stats-icon" style="color: #4facfe;"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-card" style="border-left-color: #fa709a;">
              <div style="position: relative;">
                <div class="stats-number">{{ number_format($stats['unique_users']) }}</div>
                <div class="stats-label">Active Users</div>
                <i class="fas fa-users stats-icon" style="color: #fa709a;"></i>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- Recent Activity -->
          <div class="col-lg-8">
            <div class="activity-card">
              <div class="activity-header">
                <i class="fas fa-clock mr-2"></i>
                Recent Activity (Last {{ $dateRange }} Days)
              </div>
              <div class="activity-body">
                @if($recentActivities->count() > 0)
                  @foreach($recentActivities as $activity)
                  <div class="activity-item">
                    <div class="activity-icon event-updated">
                      @if(stripos($activity->type, 'create') !== false || stripos($activity->type, 'add') !== false)
                        <i class="fas fa-plus"></i>
                      @elseif(stripos($activity->type, 'update') !== false || stripos($activity->type, 'edit') !== false)
                        <i class="fas fa-edit"></i>
                      @elseif(stripos($activity->type, 'delete') !== false || stripos($activity->type, 'remove') !== false)
                        <i class="fas fa-trash"></i>
                      @elseif(stripos($activity->type, 'attach') !== false || stripos($activity->type, 'upload') !== false)
                        <i class="fas fa-paperclip"></i>
                      @elseif(stripos($activity->type, 'comment') !== false)
                        <i class="fas fa-comment"></i>
                      @else
                        <i class="fas fa-edit"></i>
                      @endif
                    </div>
                    <div class="activity-details flex-grow-1">
                      <h6>
                        <span class="badge badge-info badge-sm mr-2" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                          {{ $activity->entity_type }}
                        </span>
                        @if($activity->entity_type == 'Trademark' && $activity->trademark_name)
                          <a href="{{ route('trademarkstkts.show', $activity->trademark_id) }}" class="text-dark">
                            {{ Str::limit($activity->trademark_name, 35) }}
                          </a>
                        @elseif($activity->trademark_name)
                          {{ Str::limit($activity->trademark_name, 35) }}
                        @else
                          {{ $activity->entity_type }} Activity
                        @endif
                        <span class="badge badge-secondary badge-sm ml-1">{{ $activity->type }}</span>
                      </h6>
                      <p class="mb-0">
                        <i class="fas fa-user mr-1"></i><strong>{{ $activity->user_name ?? 'System' }}</strong>
                        @if($activity->comment)
                        <span class="mx-2">•</span>
                        {{ Str::limit($activity->comment, 70) }}
                        @endif
                        @if($activity->aiptref)
                        <span class="mx-2">•</span>
                        <i class="fas fa-hashtag"></i> {{ $activity->aiptref }}
                        @endif
                      </p>
                    </div>
                    <div class="activity-meta">
                      <div>{{ \Carbon\Carbon::parse($activity->created_at)->diffForHumans() }}</div>
                      <small>{{ \Carbon\Carbon::parse($activity->created_at)->format('M d, Y H:i') }}</small>
                    </div>
                  </div>
                  @endforeach
                @else
                  <div class="text-center py-5">
                    <i class="fas fa-inbox" style="font-size: 4rem; color: #ddd;"></i>
                    <p class="text-muted mt-3">No activity in the selected time period</p>
                  </div>
                @endif
              </div>
            </div>
          </div>

          <!-- Top Users -->
          <div class="col-lg-4">
            <div class="chart-card">
              <h5>
                <i class="fas fa-users mr-2" style="color: #667eea;"></i>
                Most Active Users
              </h5>
              @if($stats['activities_by_user']->count() > 0)
                @foreach($stats['activities_by_user'] as $userStat)
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <strong>{{ $userStat->user_name ?? 'Unknown' }}</strong>
                    <br>
                    <small class="text-muted">{{ $userStat->user_email ?? 'N/A' }}</small>
                  </div>
                  <span class="badge badge-primary" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); font-size: 1rem; padding: 0.5rem 1rem;">
                    {{ $userStat->count }}
                  </span>
                </div>
                @endforeach
              @else
                <p class="text-muted text-center">No user activity recorded</p>
              @endif
            </div>

            <!-- Activity Type Distribution -->
            <div class="chart-card">
              <h5>
                <i class="fas fa-chart-pie mr-2" style="color: #667eea;"></i>
                Activity Types
              </h5>
              @if($stats['activities_by_type']->count() > 0)
                @foreach($stats['activities_by_type'] as $typeActivity)
                <div class="mb-3">
                  <div class="d-flex justify-content-between mb-1">
                    <span class="badge-event badge-updated">
                      {{ ucfirst($typeActivity->type) }}
                    </span>
                    <strong>{{ $typeActivity->count }}</strong>
                  </div>
                  <div class="progress" style="height: 8px; border-radius: 10px;">
                    <div class="progress-bar" 
                         style="width: {{ ($typeActivity->count / max($stats['total_activities'], 1)) * 100 }}%; 
                                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    </div>
                  </div>
                </div>
                @endforeach
              @else
                <p class="text-muted text-center">No activity recorded</p>
              @endif
            </div>
          </div>
        </div>

        <!-- Module Entity Overview -->
        <div class="row mb-4">
          <div class="col-12">
            <div class="activity-card">
              <div class="activity-header">
                <i class="fas fa-database mr-2"></i>
                Module Entities Overview
              </div>
              <div class="p-4">
                <div class="row">
                  @foreach($stats['entity_breakdown'] as $entity)
                  <div class="col-lg-3 col-md-4 col-sm-6 mb-3">
                    <div class="entity-card" style="padding: 1rem; background: linear-gradient(135deg, #f8f9fc 0%, #fff 100%); border-radius: 10px; border-left: 4px solid #667eea;">
                      <div class="d-flex justify-content-between align-items-center">
                        <div>
                          <h6 class="mb-0" style="font-weight: 600; color: #333;">{{ $entity->type }}</h6>
                          <small class="text-muted">Total Records</small>
                        </div>
                        <div style="font-size: 1.75rem; font-weight: 700; color: #667eea;">
                          {{ number_format($entity->count) }}
                        </div>
                      </div>
                    </div>
                  </div>
                  @endforeach
                </div>
                
                <!-- Recent Additions Summary -->
                <div class="mt-4 pt-3" style="border-top: 2px solid #f0f0f0;">
                  <h6 class="mb-3" style="font-weight: 600; color: #333;">
                    <i class="fas fa-sparkles mr-2" style="color: #11998e;"></i>
                    New Additions (Last {{ $dateRange }} Days)
                  </h6>
                  <div class="row">
                    <div class="col-md-3">
                      <div class="text-center">
                        <div style="font-size: 2rem; font-weight: 700; color: #11998e;">{{ $stats['recent_trademarks'] }}</div>
                        <small class="text-muted">New Trademarks</small>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="text-center">
                        <div style="font-size: 2rem; font-weight: 700; color: #4facfe;">{{ $stats['recent_clients'] }}</div>
                        <small class="text-muted">New Clients</small>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="text-center">
                        <div style="font-size: 2rem; font-weight: 700; color: #f093fb;">{{ $stats['recent_applicants'] }}</div>
                        <small class="text-muted">New Applicants</small>
                      </div>
                    </div>
                    <div class="col-md-3">
                      <div class="text-center">
                        <div style="font-size: 2rem; font-weight: 700; color: #fa709a;">{{ $stats['recent_associates'] }}</div>
                        <small class="text-muted">New Associates</small>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Trademark-Specific Change Logs -->
        @if($trademarkChangeLogs->count() > 0)
        <div class="row">
          <div class="col-12">
            <div class="activity-card">
              <div class="activity-header">
                <i class="fas fa-exchange-alt mr-2"></i>
                Trademark Status & Procedure Changes
              </div>
              <div class="table-responsive">
                <table class="table table-hover mb-0">
                  <thead style="background: #f8f9fc;">
                    <tr>
                      <th>Trademark</th>
                      <th>Action</th>
                      <th>Field Changed</th>
                      <th>Changed By</th>
                      <th>Date</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($trademarkChangeLogs as $change)
                    <tr>
                      <td>
                        <a href="{{ route('trademarkstkts.show', $change->trademark_id) }}" class="text-dark font-weight-bold">
                          {{ $change->trademark_name ?? 'N/A' }}
                        </a>
                        <br>
                        <small class="text-muted">
                          <i class="fas fa-hashtag"></i> {{ $change->aiptref ?? 'N/A' }}
                        </small>
                      </td>
                      <td>
                        <span class="badge-event badge-updated">
                          Change
                        </span>
                      </td>
                      <td>
                        @if($change->old_status && $change->new_status)
                          <strong>Status Change:</strong>
                          <br>
                          <small>{{ $change->old_status }} → {{ $change->new_status }}</small>
                        @endif
                        @if($change->old_procedure && $change->new_procedure)
                          <br><strong>Procedure Change:</strong>
                          <br>
                          <small>{{ $change->old_procedure }} → {{ $change->new_procedure }}</small>
                        @endif
                        @if($change->change_reason)
                          <br><small class="text-muted">{{ Str::limit($change->change_reason, 50) }}</small>
                        @endif
                      </td>
                      <td>
                        <i class="fas fa-user mr-1"></i>{{ $change->user_name ?? 'System' }}
                      </td>
                      <td>
                        <small>{{ \Carbon\Carbon::parse($change->created_at)->diffForHumans() }}</small>
                        <br>
                        <small class="text-muted">{{ \Carbon\Carbon::parse($change->created_at)->format('M d, H:i') }}</small>
                      </td>
                    </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        @endif

        <!-- Entity Distribution Chart -->
        <div class="row">
          <div class="col-md-6">
            <div class="chart-card">
              <h5>
                <i class="fas fa-database mr-2" style="color: #667eea;"></i>
                Module Entities Distribution
              </h5>
              <canvas id="entityChart" height="200"></canvas>
            </div>
          </div>
          
          <div class="col-md-6">
            <div class="chart-card">
              <h5>
                <i class="fas fa-tasks mr-2" style="color: #667eea;"></i>
                Activity Types Distribution
              </h5>
              <canvas id="modelChart" height="200"></canvas>
            </div>
          </div>
        </div>

        <!-- Daily Activity Chart -->
        <div class="row">
          <div class="col-12">
            <div class="chart-card">
              <h5>
                <i class="fas fa-chart-line mr-2" style="color: #667eea;"></i>
                Daily Activity Trend
              </h5>
              <canvas id="activityChart" height="80"></canvas>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Entity Distribution Pie Chart
const entityCtx = document.getElementById('entityChart').getContext('2d');
new Chart(entityCtx, {
    type: 'doughnut',
    data: {
        labels: {!! json_encode($stats['entity_breakdown']->pluck('type')) !!},
        datasets: [{
            label: 'Total Records',
            data: {!! json_encode($stats['entity_breakdown']->pluck('count')) !!},
            backgroundColor: [
                'rgba(102, 126, 234, 0.8)',
                'rgba(17, 153, 142, 0.8)',
                'rgba(79, 172, 254, 0.8)',
                'rgba(250, 112, 154, 0.8)',
                'rgba(240, 147, 251, 0.8)',
                'rgba(254, 225, 64, 0.8)',
                'rgba(168, 237, 234, 0.8)'
            ],
            borderColor: '#fff',
            borderWidth: 3
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: true,
                position: 'right',
                labels: {
                    padding: 15,
                    font: { size: 12 }
                }
            },
            title: {
                display: true,
                text: 'All Module Entities',
                font: { size: 14, weight: 'bold' }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                cornerRadius: 8,
                callbacks: {
                    label: function(context) {
                        const label = context.label || '';
                        const value = context.parsed || 0;
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((value / total) * 100).toFixed(1);
                        return label + ': ' + value.toLocaleString() + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Activity Type Distribution Chart
const modelCtx = document.getElementById('modelChart').getContext('2d');
new Chart(modelCtx, {
    type: 'bar',
    data: {
        labels: {!! json_encode($stats['activities_by_type']->pluck('type')->map(function($type) { return ucfirst($type); })) !!},
        datasets: [{
            label: 'Activities',
            data: {!! json_encode($stats['activities_by_type']->pluck('count')) !!},
            backgroundColor: [
                'rgba(102, 126, 234, 0.8)',
                'rgba(17, 153, 142, 0.8)',
                'rgba(79, 172, 254, 0.8)',
                'rgba(250, 112, 154, 0.8)',
                'rgba(240, 147, 251, 0.8)',
                'rgba(254, 225, 64, 0.8)',
                'rgba(168, 237, 234, 0.8)',
                'rgba(210, 153, 194, 0.8)',
                'rgba(255, 236, 210, 0.8)',
                'rgba(252, 182, 159, 0.8)'
            ],
            borderColor: 'rgba(102, 126, 234, 1)',
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: false },
            title: {
                display: true,
                text: 'Activity by Type (Last ' + {{ $dateRange }} + ' Days)'
            }
        },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

// Daily Activity Chart
const activityCtx = document.getElementById('activityChart').getContext('2d');
new Chart(activityCtx, {
    type: 'line',
    data: {
        labels: {!! json_encode($stats['daily_activity']->pluck('date')->map(function($date) { return \Carbon\Carbon::parse($date)->format('M d'); })) !!},
        datasets: [{
            label: 'Daily Activities',
            data: {!! json_encode($stats['daily_activity']->pluck('count')) !!},
            borderColor: 'rgba(102, 126, 234, 1)',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointRadius: 5,
            pointHoverRadius: 8,
            pointBackgroundColor: '#667eea',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointHoverBackgroundColor: '#764ba2',
            pointHoverBorderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { 
                display: true,
                position: 'top'
            },
            title: {
                display: true,
                text: 'Daily Activity Trend (Last {{ $dateRange }} Days)',
                font: { size: 16, weight: 'bold' }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                cornerRadius: 8,
                callbacks: {
                    label: function(context) {
                        return 'Activities: ' + context.parsed.y;
                    }
                }
            }
        },
        scales: {
            y: { 
                beginAtZero: true,
                ticks: { stepSize: 1 },
                grid: { color: 'rgba(0, 0, 0, 0.05)' }
            },
            x: {
                grid: { display: false }
            }
        },
        interaction: {
            intersect: false,
            mode: 'index'
        }
    }
});

// Add animation on page load
$(document).ready(function() {
    $('.stats-card').each(function(index) {
        $(this).css('opacity', 0).delay(100 * index).animate({ opacity: 1 }, 500);
    });
});
</script>

</body>
</html>
