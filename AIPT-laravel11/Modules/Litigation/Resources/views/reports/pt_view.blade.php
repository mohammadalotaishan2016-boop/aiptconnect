<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Patent Search - Litigation Reports</title>
  @include('litigation::layouts.headerscript')

  <style>
    /* Modern Design System - Patent Theme */
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --danger-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --pt-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      --pt-secondary: linear-gradient(135deg, #0cebeb 0%, #29ffc6 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Hero Section */
    .hero-section {
      background: var(--pt-gradient);
      color: white;
      padding: 4rem 0;
      margin-bottom: 3rem;
      border-radius: 20px;
      box-shadow: var(--card-shadow);
      position: relative;
      overflow: hidden;
    }

    .hero-section::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 500px;
      height: 500px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      animation: float 6s ease-in-out infinite;
    }

    .hero-section::after {
      content: '';
      position: absolute;
      bottom: -30%;
      left: -5%;
      width: 400px;
      height: 400px;
      background: rgba(255, 255, 255, 0.08);
      border-radius: 50%;
      animation: float 8s ease-in-out infinite reverse;
    }

    @keyframes float {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-20px); }
    }

    .hero-content {
      position: relative;
      z-index: 1;
      text-align: center;
    }

    .hero-content h1 {
      font-size: 3rem;
      font-weight: 800;
      margin-bottom: 1rem;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }

    .hero-content p {
      font-size: 1.25rem;
      opacity: 0.95;
      max-width: 600px;
      margin: 0 auto;
    }

    .hero-icon {
      font-size: 5rem;
      margin-bottom: 1rem;
      opacity: 0.9;
      animation: pulse 2s ease-in-out infinite;
    }

    @keyframes pulse {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.05); }
    }

    /* Info Cards */
    .info-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1.5rem;
      margin-bottom: 3rem;
    }

    .info-card {
      background: white;
      border-radius: 15px;
      padding: 2rem;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
      border-left: 5px solid transparent;
      position: relative;
      overflow: hidden;
    }

    .info-card::before {
      content: '';
      position: absolute;
      top: 0;
      right: 0;
      width: 100px;
      height: 100px;
      background: var(--card-gradient);
      opacity: 0.05;
      border-radius: 0 15px 0 100%;
    }

    .info-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--hover-shadow);
    }

    .info-card.invention {
      border-left-color: #11998e;
      --card-gradient: var(--pt-gradient);
    }

    .info-card.application {
      border-left-color: #0cebeb;
      --card-gradient: var(--pt-secondary);
    }

    .info-card.granted {
      border-left-color: #20e3b2;
      --card-gradient: var(--success-gradient);
    }

    .info-card-icon {
      width: 70px;
      height: 70px;
      border-radius: 15px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      color: white;
      margin-bottom: 1.25rem;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .info-card-number {
      font-size: 2.5rem;
      font-weight: 800;
      color: #2d3748;
      margin-bottom: 0.5rem;
    }

    .info-card-title {
      font-weight: 700;
      color: #2d3748;
      font-size: 1.1rem;
      margin-bottom: 0.75rem;
    }

    .info-card-description {
      color: #6c757d;
      font-size: 0.9rem;
      line-height: 1.5;
    }

    /* Search Card */
    .search-card {
      background: white;
      border-radius: 20px;
      box-shadow: var(--card-shadow);
      padding: 3rem;
      max-width: 900px;
      margin: 0 auto;
      transition: all 0.3s ease;
    }

    .search-card:hover {
      box-shadow: var(--hover-shadow);
      transform: translateY(-5px);
    }

    .search-card-title {
      font-size: 1.75rem;
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 2rem;
      text-align: center;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 1rem;
    }

    .search-card-title i {
      background: var(--pt-gradient);
      color: white;
      width: 50px;
      height: 50px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3);
    }

    /* Search Input */
    .search-input-wrapper {
      position: relative;
    }

    .search-input-icon {
      position: absolute;
      left: 1.5rem;
      top: 50%;
      transform: translateY(-50%);
      font-size: 1.5rem;
      color: #11998e;
      z-index: 2;
    }

    .search-input-modern {
      border: 3px solid #e2e8f0;
      border-radius: 50px;
      padding: 1.25rem 2rem;
      padding-left: 4.5rem;
      padding-right: 10rem;
      transition: all 0.3s ease;
      font-size: 1.1rem;
      width: 100%;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    .search-input-modern:focus {
      border-color: #11998e;
      box-shadow: 0 0 0 5px rgba(17, 153, 142, 0.1), 0 10px 25px rgba(0, 0, 0, 0.1);
      outline: none;
      transform: translateY(-2px);
    }

    .search-input-modern:hover {
      border-color: #cbd5e0;
    }

    .search-input-modern::placeholder {
      color: #cbd5e0;
      font-style: italic;
    }

    /* Search Button */
    .search-btn-modern {
      position: absolute;
      right: 8px;
      top: 50%;
      transform: translateY(-50%);
      background: var(--pt-gradient);
      color: white;
      border: none;
      border-radius: 40px;
      padding: 0.875rem 2rem;
      font-weight: 700;
      font-size: 1rem;
      transition: all 0.3s ease;
      cursor: pointer;
      box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3);
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .search-btn-modern:hover {
      transform: translateY(-50%) scale(1.05);
      box-shadow: 0 8px 20px rgba(17, 153, 142, 0.4);
    }

    .search-btn-modern i {
      font-size: 1.2rem;
    }

    /* Search Suggestions */
    .search-suggestions {
      background: linear-gradient(135deg, #e0f7fa 0%, #e1f5fe 100%);
      border-radius: 15px;
      padding: 1.5rem;
      margin-top: 2rem;
    }

    .suggestions-title {
      font-weight: 700;
      color: #01579b;
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .suggestion-tags {
      display: flex;
      gap: 0.75rem;
      flex-wrap: wrap;
    }

    .suggestion-tag {
      background: white;
      border: 2px solid #11998e;
      color: #11998e;
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.875rem;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .suggestion-tag:hover {
      background: var(--pt-gradient);
      color: white;
      border-color: transparent;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3);
    }

    /* Breadcrumb */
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

    /* Button Modern */
    .btn-modern {
      padding: 0.875rem 2rem;
      border-radius: 12px;
      font-weight: 600;
      border: none;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.75rem;
      position: relative;
      overflow: hidden;
      font-size: 1rem;
      text-decoration: none;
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
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    /* Responsive */
    @media (max-width: 768px) {
      .hero-content h1 {
        font-size: 2rem;
      }

      .search-card {
        padding: 2rem 1.5rem;
      }

      .info-cards {
        grid-template-columns: 1fr;
      }

      .search-input-modern {
        padding-right: 2rem;
      }

      .search-btn-modern {
        position: static;
        transform: none;
        width: 100%;
        justify-content: center;
        margin-top: 1rem;
      }

      .search-btn-modern:hover {
        transform: translateY(-2px);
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

  <div class="content-wrapper">
    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Hero Section -->
        <div class="hero-section">
          <div class="hero-content">
            <div class="hero-icon">
              <i class="fas fa-lightbulb"></i>
            </div>
            <h1>Patent Search</h1>
            <p>Search and discover patent information from the PT module database</p>
            <ol class="breadcrumb breadcrumb-modern d-inline-flex mt-3">
              <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('litigation.reports.statistics') }}">Reports</a></li>
              <li class="breadcrumb-item active">PT Search</li>
            </ol>
          </div>
        </div>

        <!-- Info Cards -->
        <div class="info-cards">
          <div class="info-card invention">
            <div class="info-card-icon" style="background: var(--pt-gradient);">
              <i class="fas fa-lightbulb"></i>
            </div>
            <div class="info-card-number">∞</div>
            <div class="info-card-title">Innovations</div>
            <div class="info-card-description">
              Search through all patent applications and granted patents in our database
            </div>
          </div>

          <div class="info-card application">
            <div class="info-card-icon" style="background: var(--pt-secondary);">
              <i class="fas fa-file-contract"></i>
            </div>
            <div class="info-card-number">PT</div>
            <div class="info-card-title">Patent Module</div>
            <div class="info-card-description">
              Integrated search accessing the complete PT (Patent) module records
            </div>
          </div>

          <div class="info-card granted">
            <div class="info-card-icon" style="background: var(--success-gradient);">
              <i class="fas fa-certificate"></i>
            </div>
            <div class="info-card-number">360°</div>
            <div class="info-card-title">Complete Data</div>
            <div class="info-card-description">
              View applicants, associates, procedures, status, and all patent details
            </div>
          </div>
        </div>

        <!-- Search Card -->
        <div class="search-card">
          <div class="search-card-title">
            <i class="fas fa-search"></i>
            Enter Your Search Query
          </div>

          <form action="{{ route('litigation.reports.ptsearch.report') }}" method="GET">
            
            <!-- Search Input -->
            <div class="search-input-wrapper">
              <i class="fas fa-lightbulb search-input-icon"></i>
              <input 
                type="search" 
                class="search-input-modern" 
                placeholder="Search by patent title, application number, or inventor name..." 
                name="search"
                id="searchInput"
                required
                autocomplete="off"
              >
              <button type="submit" class="search-btn-modern">
                <i class="fas fa-search"></i>
                <span>Search Patents</span>
              </button>
            </div>

            <small class="text-muted mt-3 d-block text-center">
              <i class="fas fa-info-circle mr-1"></i>
              Enter keywords related to the patent you're looking for. Search works across multiple fields.
            </small>
          </form>

          <!-- Search Suggestions -->
          <div class="search-suggestions">
            <div class="suggestions-title">
              <i class="fas fa-star"></i>
              Quick Search Examples
            </div>
            <div class="suggestion-tags">
              <span class="suggestion-tag" onclick="quickSearch('renewable energy')">
                <i class="fas fa-bolt mr-1"></i>Renewable Energy
              </span>
              <span class="suggestion-tag" onclick="quickSearch('medical device')">
                <i class="fas fa-heartbeat mr-1"></i>Medical Device
              </span>
              <span class="suggestion-tag" onclick="quickSearch('software')">
                <i class="fas fa-code mr-1"></i>Software
              </span>
              <span class="suggestion-tag" onclick="quickSearch('biotechnology')">
                <i class="fas fa-dna mr-1"></i>Biotechnology
              </span>
              <span class="suggestion-tag" onclick="quickSearch('mechanical')">
                <i class="fas fa-cog mr-1"></i>Mechanical
              </span>
            </div>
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
$(function () {
  // Quick search function
  window.quickSearch = function(term) {
    $('#searchInput').val(term);
    $('#searchInput').focus();
  };

  // Focus animation
  $('#searchInput').on('focus', function() {
    $(this).parent().addClass('focused');
  }).on('blur', function() {
    $(this).parent().removeClass('focused');
  });

  // Enter key submission
  $('#searchInput').on('keypress', function(e) {
    if (e.which === 13) {
      $(this).closest('form').submit();
    }
  });
});

// Tutorial functionality
function startPageTutorial() {
  const steps = [
    {
      selector: '.hero-section',
      title: 'Patent Search',
      description: 'This powerful search tool helps you find patent information from the PT module database quickly and efficiently.'
    },
    {
      selector: '.info-cards',
      title: 'Search Capabilities',
      description: 'Search across all innovations, patent applications, and granted patents with complete data access.'
    },
    {
      selector: '.search-input-wrapper',
      title: 'Search Input',
      description: 'Enter any keywords related to the patent you\'re looking for. The search works across patent titles, application numbers, inventor names, and more.'
    },
    {
      selector: '.search-suggestions',
      title: 'Quick Examples',
      description: 'Click on any suggestion tag to quickly populate the search field with example terms. Great for exploring the database.'
    },
    {
      selector: '.search-btn-modern',
      title: 'Start Search',
      description: 'Click this button or press Enter to execute your search. Results will be displayed on the next page.'
    }
  ];
  
  if (typeof startTutorial === 'function') {
    startTutorial(steps);
  } else {
    alert('Tutorial system not available.');
  }
}
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

</body>
</html>
