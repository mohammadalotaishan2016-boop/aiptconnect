<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Client Profile - Litigation Module</title>

  @include('litigation::layouts.headerscript')
  
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --info-gradient: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
    }

    .profile-hero {
      background: var(--primary-gradient);
      color: white;
      padding: 3rem 2rem;
      border-radius: 15px;
      margin-bottom: 2rem;
      box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
      position: relative;
      overflow: hidden;
    }

    .profile-hero::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 400px;
      height: 400px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      animation: float 8s ease-in-out infinite;
    }

    .profile-hero::after {
      content: '';
      position: absolute;
      bottom: -30%;
      left: -5%;
      width: 300px;
      height: 300px;
      background: rgba(255, 255, 255, 0.08);
      border-radius: 50%;
      animation: float 10s ease-in-out infinite reverse;
    }

    @keyframes float {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-30px) rotate(15deg); }
    }

    .profile-header {
      position: relative;
      z-index: 1;
      display: flex;
      align-items: center;
      gap: 2rem;
    }

    .profile-avatar {
      width: 120px;
      height: 120px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 3rem;
      border: 4px solid rgba(255, 255, 255, 0.3);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    .profile-info h1 {
      margin: 0 0 0.5rem 0;
      font-size: 2.5rem;
      font-weight: 700;
    }

    .profile-meta {
      display: flex;
      gap: 1.5rem;
      flex-wrap: wrap;
      margin-top: 1rem;
    }

    .meta-item {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      background: rgba(255, 255, 255, 0.15);
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-size: 0.95rem;
    }

    .meta-item i {
      opacity: 0.9;
    }

    .profile-actions {
      position: relative;
      z-index: 1;
      display: flex;
      gap: 1rem;
      margin-top: 1.5rem;
      flex-wrap: wrap;
    }

    .action-btn {
      padding: 0.75rem 1.5rem;
      border-radius: 10px;
      border: none;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      text-decoration: none;
    }

    .action-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .btn-edit {
      background: white;
      color: #667eea;
    }

    .btn-delete {
      background: rgba(255, 107, 107, 0.2);
      color: white;
      border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .btn-back {
      background: rgba(255, 255, 255, 0.2);
      color: white;
      border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .info-cards-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2rem;
    }

    .info-card {
      background: white;
      border-radius: 15px;
      padding: 2rem;
      box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .info-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: var(--primary-gradient);
    }

    .info-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 35px rgba(0, 0, 0, 0.12);
    }

    .card-icon {
      width: 60px;
      height: 60px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.8rem;
      margin-bottom: 1.5rem;
    }

    .card-icon.purple {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .card-icon.pink {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
    }

    .card-icon.blue {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      color: white;
    }

    .card-icon.green {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      color: white;
    }

    .card-title {
      font-size: 0.85rem;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }

    .card-value {
      font-size: 1.5rem;
      font-weight: 700;
      color: #333;
      margin-bottom: 0.25rem;
    }

    .card-description {
      font-size: 0.9rem;
      color: #666;
    }

    .details-card {
      background: white;
      border-radius: 15px;
      box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
      overflow: hidden;
      margin-bottom: 2rem;
    }

    .details-header {
      background: var(--primary-gradient);
      color: white;
      padding: 1.5rem 2rem;
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .details-header h3 {
      margin: 0;
      font-size: 1.3rem;
      font-weight: 600;
    }

    .details-body {
      padding: 2rem;
    }

    .detail-row {
      display: grid;
      grid-template-columns: 200px 1fr;
      gap: 1.5rem;
      padding: 1.25rem 0;
      border-bottom: 1px solid #f0f0f0;
    }

    .detail-row:last-child {
      border-bottom: none;
    }

    .detail-label {
      font-weight: 600;
      color: #555;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .detail-label i {
      color: #667eea;
      width: 20px;
    }

    .detail-value {
      color: #333;
      font-size: 1.05rem;
    }

    .detail-value.badge {
      display: inline-block;
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.9rem;
    }

    .badge-purple {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .badge-green {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      color: white;
    }

    .breadcrumb-modern {
      background: white;
      padding: 1rem 1.5rem;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
      margin-bottom: 1.5rem;
    }

    .breadcrumb-modern .breadcrumb {
      margin: 0;
      background: transparent;
    }

    .breadcrumb-modern .breadcrumb-item a {
      color: #667eea;
      text-decoration: none;
      font-weight: 500;
    }

    .breadcrumb-modern .breadcrumb-item a:hover {
      color: #764ba2;
    }

    .breadcrumb-modern .breadcrumb-item.active {
      color: #666;
    }

    .empty-state {
      text-align: center;
      padding: 3rem;
      color: #999;
    }

    .empty-state i {
      font-size: 4rem;
      margin-bottom: 1rem;
      opacity: 0.5;
    }

    @media (max-width: 768px) {
      .profile-hero {
        padding: 2rem 1.5rem;
      }

      .profile-header {
        flex-direction: column;
        text-align: center;
      }

      .profile-avatar {
        width: 100px;
        height: 100px;
        font-size: 2.5rem;
      }

      .profile-info h1 {
        font-size: 1.8rem;
      }

      .profile-meta {
        justify-content: center;
      }

      .profile-actions {
        justify-content: center;
      }

      .info-cards-grid {
        grid-template-columns: 1fr;
      }

      .detail-row {
        grid-template-columns: 1fr;
        gap: 0.5rem;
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
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-user mr-2"></i>Client Profile</h1>
          </div>
          <div class="col-sm-6">
            <div class="d-flex justify-content-end align-items-center">
              <button class="btn btn-info btn-sm mr-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Breadcrumb -->
        <div class="breadcrumb-modern">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('litigation') }}"><i class="fas fa-home mr-1"></i>Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('litigation.clients.index') }}">Clients</a></li>
            <li class="breadcrumb-item active">{{ $client[0]->client_name }}</li>
          </ol>
        </div>

        <!-- Profile Hero -->
        <div class="profile-hero">
          <div class="profile-header">
            <div class="profile-avatar">
              <i class="fas fa-user"></i>
            </div>
            <div class="profile-info">
              <h1>{{ $client[0]->client_name }}</h1>
              <div class="profile-meta">
                <div class="meta-item">
                  <i class="fas fa-envelope"></i>
                  <span>{{ $client[0]->email ?? 'No email provided' }}</span>
                </div>
                <div class="meta-item">
                  <i class="fas fa-fingerprint"></i>
                  <span>ID: {{ $client[0]->id }}</span>
                </div>
                @if(isset($client[0]->created_at))
                <div class="meta-item">
                  <i class="fas fa-calendar-plus"></i>
                  <span>Joined {{ \Carbon\Carbon::parse($client[0]->created_at)->format('M d, Y') }}</span>
                </div>
                @endif
              </div>
              <div class="profile-actions">
                <a href="{{ route('litigation.clients.edit', $client[0]->id) }}" class="action-btn btn-edit">
                  <i class="fas fa-edit"></i> Edit Client
                </a>
                <form action="{{ route('litigation.clients.delete', $client[0]->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this client?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="action-btn btn-delete">
                    <i class="fas fa-trash"></i> Delete
                  </button>
                </form>
                <a href="{{ route('litigation.clients.index') }}" class="action-btn btn-back">
                  <i class="fas fa-arrow-left"></i> Back to List
                </a>
              </div>
            </div>
          </div>
        </div>

        <!-- Info Cards Grid -->
        <div class="info-cards-grid">
          <!-- Country Card -->
          <div class="info-card">
            <div class="card-icon purple">
              <i class="fas fa-flag"></i>
            </div>
            <div class="card-title">Country</div>
            <div class="card-value">
              @php
                $country = collect($countries)->firstWhere('id', $client[0]->country_id);
              @endphp
              {{ $country ? $country->name : 'Not specified' }}
            </div>
            <div class="card-description">Client's country location</div>
          </div>

          <!-- Client Type Card -->
          <div class="info-card">
            <div class="card-icon pink">
              <i class="fas fa-tag"></i>
            </div>
            <div class="card-title">Client Type</div>
            <div class="card-value">
              @php
                $clientType = collect($type_clients)->firstWhere('id', $client[0]->type_clients_id);
              @endphp
              {{ $clientType ? $clientType->type_client_name : 'Not specified' }}
            </div>
            <div class="card-description">Client classification</div>
          </div>

          <!-- Contact Card -->
          <div class="info-card">
            <div class="card-icon blue">
              <i class="fas fa-at"></i>
            </div>
            <div class="card-title">Email Address</div>
            <div class="card-value" style="font-size: 1.2rem; word-break: break-all;">
              {{ $client[0]->email ?? 'N/A' }}
            </div>
            <div class="card-description">Primary contact email</div>
          </div>
        </div>

        <!-- Detailed Information Card -->
        <div class="details-card">
          <div class="details-header">
            <i class="fas fa-info-circle" style="font-size: 1.5rem;"></i>
            <h3>Detailed Information</h3>
          </div>
          <div class="details-body">
            <div class="detail-row">
              <div class="detail-label">
                <i class="fas fa-fingerprint"></i>
                <span>Client ID</span>
              </div>
              <div class="detail-value">
                <code style="background: #f5f5f5; padding: 0.25rem 0.75rem; border-radius: 5px;">{{ $client[0]->id }}</code>
              </div>
            </div>

            <div class="detail-row">
              <div class="detail-label">
                <i class="fas fa-user"></i>
                <span>Full Name</span>
              </div>
              <div class="detail-value">
                {{ $client[0]->client_name }}
              </div>
            </div>

            <div class="detail-row">
              <div class="detail-label">
                <i class="fas fa-envelope"></i>
                <span>Email Address</span>
              </div>
              <div class="detail-value">
                {{ $client[0]->email ?? 'Not provided' }}
              </div>
            </div>

            <div class="detail-row">
              <div class="detail-label">
                <i class="fas fa-flag"></i>
                <span>Country</span>
              </div>
              <div class="detail-value">
                @php
                  $countryDetail = collect($countries)->firstWhere('id', $client[0]->country_id);
                @endphp
                <span class="badge detail-value badge-purple">
                  {{ $countryDetail ? $countryDetail->name : 'Not specified' }}
                </span>
              </div>
            </div>

            <div class="detail-row">
              <div class="detail-label">
                <i class="fas fa-tag"></i>
                <span>Client Type</span>
              </div>
              <div class="detail-value">
                @php
                  $clientTypeDetail = collect($type_clients)->firstWhere('id', $client[0]->type_clients_id);
                @endphp
                <span class="badge detail-value badge-green">
                  {{ $clientTypeDetail ? $clientTypeDetail->type_client_name : 'Not specified' }}
                </span>
              </div>
            </div>

            @if(isset($client[0]->created_at))
            <div class="detail-row">
              <div class="detail-label">
                <i class="fas fa-calendar-plus"></i>
                <span>Created Date</span>
              </div>
              <div class="detail-value">
                {{ \Carbon\Carbon::parse($client[0]->created_at)->format('F d, Y \a\t g:i A') }}
                <small style="color: #999; margin-left: 1rem;">({{ \Carbon\Carbon::parse($client[0]->created_at)->diffForHumans() }})</small>
              </div>
            </div>
            @endif

            @if(isset($client[0]->updated_at))
            <div class="detail-row">
              <div class="detail-label">
                <i class="fas fa-calendar-check"></i>
                <span>Last Updated</span>
              </div>
              <div class="detail-value">
                {{ \Carbon\Carbon::parse($client[0]->updated_at)->format('F d, Y \a\t g:i A') }}
                <small style="color: #999; margin-left: 1rem;">({{ \Carbon\Carbon::parse($client[0]->updated_at)->diffForHumans() }})</small>
              </div>
            </div>
            @endif
          </div>
        </div>

      </div>
    </section>
    <!-- /.content -->
  </div>

  @include('litigation::layouts.footer')
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

<script>
$(function () {
  // Add smooth animations
  $('.info-card, .details-card').hide().fadeIn(600);
  
  // Stagger animation for info cards
  $('.info-card').each(function(index) {
    $(this).css('animation-delay', (index * 0.1) + 's');
  });
});
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

<script>
// Page-specific tutorial steps
function startPageTutorial() {
    const steps = [
        {
            selector: '.profile-hero',
            title: 'Client Profile Header',
            description: 'This section shows the client\'s basic information including name, email, ID, and join date. Quick action buttons allow you to edit or delete the client.'
        },
        {
            selector: '.info-cards-grid',
            title: 'Quick Information Cards',
            description: 'These cards provide a quick overview of the client\'s key information: country, client type, and contact email.'
        },
        {
            selector: '.details-card',
            title: 'Detailed Information',
            description: 'This section displays all client details in an organized format, including creation and last update timestamps.'
        },
        {
            selector: '.profile-actions',
            title: 'Quick Actions',
            description: 'Use these buttons to edit the client, delete them, or return to the clients list.'
        }
    ];
    
    startTutorial(steps);
}
</script>

</body>
</html>
