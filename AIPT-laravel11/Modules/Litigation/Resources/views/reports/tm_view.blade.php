<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trademark Search - Litigation Reports</title>
  @include('litigation::layouts.headerscript')

  <style>
    /* Modern Design System */
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --danger-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --tm-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Hero Section */
    .hero-section {
      background: var(--tm-gradient);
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

    /* Search Card */
    .search-card {
      background: white;
      border-radius: 20px;
      box-shadow: var(--card-shadow);
      padding: 3rem;
      max-width: 800px;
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
      background: var(--tm-gradient);
      color: white;
      width: 50px;
      height: 50px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    /* Form Styling */
    .form-group-modern {
      margin-bottom: 2rem;
    }

    .form-label-modern {
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 0.75rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 1.1rem;
    }

    .form-label-modern i {
      color: #f5576c;
      font-size: 1.2rem;
    }

    .select2-container--default .select2-selection--single {
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.75rem;
      height: auto;
      transition: all 0.3s ease;
    }

    .select2-container--default .select2-selection--single:hover {
      border-color: #cbd5e0;
    }

    .select2-container--default.select2-container--focus .select2-selection--single {
      border-color: #f5576c;
      box-shadow: 0 0 0 4px rgba(245, 87, 108, 0.1);
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      padding: 0.25rem 0.5rem;
      font-size: 1rem;
      line-height: 1.5;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 100%;
      right: 10px;
    }

    /* Search Input */
    .search-input-wrapper {
      position: relative;
    }

    .search-input-modern {
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      padding: 1rem 1.25rem;
      padding-right: 4rem;
      transition: all 0.3s ease;
      font-size: 1.1rem;
      width: 100%;
    }

    .search-input-modern:focus {
      border-color: #f5576c;
      box-shadow: 0 0 0 4px rgba(245, 87, 108, 0.1);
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
      background: var(--tm-gradient);
      color: white;
      border: none;
      border-radius: 10px;
      padding: 0.75rem 1.5rem;
      font-weight: 700;
      transition: all 0.3s ease;
      cursor: pointer;
      box-shadow: 0 5px 15px rgba(245, 87, 108, 0.3);
    }

    .search-btn-modern:hover {
      transform: translateY(-50%) scale(1.05);
      box-shadow: 0 8px 20px rgba(245, 87, 108, 0.4);
    }

    .search-btn-modern i {
      font-size: 1.2rem;
    }

    /* Info Cards */
    .info-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1.5rem;
      margin-bottom: 3rem;
    }

    .info-card {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
      border-left: 5px solid transparent;
    }

    .info-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--hover-shadow);
    }

    .info-card.tm {
      border-left-color: #f5576c;
    }

    .info-card.name {
      border-left-color: #667eea;
    }

    .info-card.filing {
      border-left-color: #0cebeb;
    }

    .info-card-icon {
      width: 60px;
      height: 60px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.75rem;
      color: white;
      margin-bottom: 1rem;
    }

    .info-card-title {
      font-weight: 700;
      color: #2d3748;
      font-size: 1rem;
      margin-bottom: 0.5rem;
    }

    .info-card-description {
      color: #6c757d;
      font-size: 0.875rem;
      line-height: 1.5;
    }

    /* Search Type Options */
    .search-type-options {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin-bottom: 2rem;
    }

    .search-type-option {
      background: white;
      border: 3px solid #e2e8f0;
      border-radius: 12px;
      padding: 1.25rem;
      cursor: pointer;
      transition: all 0.3s ease;
      text-align: center;
      position: relative;
    }

    .search-type-option:hover {
      border-color: #f5576c;
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(245, 87, 108, 0.2);
    }

    .search-type-option.active {
      border-color: #f5576c;
      background: linear-gradient(135deg, #fff5f7 0%, #ffe8ec 100%);
      box-shadow: 0 5px 20px rgba(245, 87, 108, 0.3);
    }

    .search-type-option input[type="radio"] {
      position: absolute;
      opacity: 0;
    }

    .search-type-option i {
      font-size: 2rem;
      margin-bottom: 0.75rem;
      color: #f5576c;
    }

    .search-type-option-title {
      font-weight: 700;
      color: #2d3748;
      font-size: 1rem;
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

      .search-type-options {
        grid-template-columns: 1fr;
      }
    }

    /* Country and Class filters: searchable dropdowns, same height as the search input next to them */
    .tm-filter-select .select2-container--default .select2-selection--single {
      padding: 1rem 0.75rem;
    }

    .tm-filter-select .select2-container--default .select2-selection--single .select2-selection__rendered {
      padding: 0 0.5rem;
      font-size: 1.1rem;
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
              <i class="fas fa-trademark"></i>
            </div>
            <h1>Trademark Search</h1>
            <p>Search and find trademark information quickly and efficiently</p>
            <ol class="breadcrumb breadcrumb-modern d-inline-flex mt-3">
              <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('litigation.reports.statistics') }}">Reports</a></li>
              <li class="breadcrumb-item active">TM Search</li>
            </ol>
          </div>
        </div>

        <!-- Info Cards -->
        <div class="info-cards">
          <div class="info-card tm">
            <div class="info-card-icon" style="background: var(--tm-gradient);">
              <i class="fas fa-trademark"></i>
            </div>
            <div class="info-card-title">By TM Name</div>
            <div class="info-card-description">Search for trademarks by their registered name or brand</div>
          </div>

          <div class="info-card name">
            <div class="info-card-icon" style="background: var(--primary-gradient);">
              <i class="fas fa-fingerprint"></i>
            </div>
            <div class="info-card-title">By AIPT Reference</div>
            <div class="info-card-description">Find trademarks using your internal AIPT reference number</div>
          </div>

          <div class="info-card filing">
            <div class="info-card-icon" style="background: var(--success-gradient);">
              <i class="fas fa-file-alt"></i>
            </div>
            <div class="info-card-title">By Filing Number</div>
            <div class="info-card-description">Locate trademarks by their official filing or registration number</div>
          </div>
        </div>

        <!-- Search Card -->
        <div class="search-card">
          <div class="search-card-title">
            <i class="fas fa-search"></i>
            Search Criteria
          </div>

          <form action="{{ route('litigation.reports.tmsearch.report') }}" method="GET">
            
            <!-- Search Type Selection -->
            <div class="form-group-modern">
              <label class="form-label-modern">
                <i class="fas fa-filter"></i>
                Search By
              </label>
              
              <div class="search-type-options">
                <label class="search-type-option" id="typeOption1">
                  <input type="radio" name="type" value="1" checked>
                  <i class="fas fa-trademark"></i>
                  <div class="search-type-option-title">TM Name</div>
                </label>

                <label class="search-type-option" id="typeOption2">
                  <input type="radio" name="type" value="2">
                  <i class="fas fa-fingerprint"></i>
                  <div class="search-type-option-title">AIPT Ref</div>
                </label>

                <label class="search-type-option" id="typeOption3">
                  <input type="radio" name="type" value="3">
                  <i class="fas fa-file-alt"></i>
                  <div class="search-type-option-title">Filing No</div>
                </label>
              </div>
            </div>

            <!-- Country, class and search term on one row (stacked on small screens) -->
            <div class="row">
              <!-- Country -->
              <div class="col-md-3">
                <div class="form-group-modern tm-filter-select" id="countryFilter">
                  <label class="form-label-modern" for="countries">
                    <i class="fas fa-globe"></i>
                    Country
                  </label>
                  <select class="form-control" id="countries" name="countries">
                    <option value="0">All Countries</option>
                    @foreach ($countries as $country)
                      <option value="{{ $country->id }}" @selected((int) request('countries') === $country->id)>{{ $country->country_name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <!-- Class (Nice classification 1-45) -->
              <div class="col-md-3">
                <div class="form-group-modern tm-filter-select" id="classFilter">
                  <label class="form-label-modern" for="tmClass">
                    <i class="fas fa-layer-group"></i>
                    Class
                  </label>
                  <select class="form-control" id="tmClass" name="class">
                    <option value="0">All Classes</option>
                    @for ($tmClassNo = 1; $tmClassNo <= 45; $tmClassNo++)
                      <option value="{{ $tmClassNo }}" @selected((int) request('class') === $tmClassNo)>Class {{ $tmClassNo }}</option>
                    @endfor
                  </select>
                </div>
              </div>

              <!-- Search Input -->
              <div class="col-md-6">
                <div class="form-group-modern">
                  <label class="form-label-modern">
                    <i class="fas fa-keyboard"></i>
                    Enter Search Term
                  </label>

                  <div class="search-input-wrapper">
                    <input
                      type="search"
                      class="search-input-modern"
                      placeholder="Type your keywords here..."
                      name="search"
                      id="searchInput"
                      required
                      autocomplete="off"
                    >
                    <button type="submit" class="search-btn-modern">
                      <i class="fas fa-search"></i>
                      Search
                    </button>
                  </div>

                  <small class="text-muted mt-2 d-block">
                    <i class="fas fa-lightbulb mr-1"></i>
                    <span id="searchHint">Enter the trademark name to search</span>
                  </small>
                </div>
              </div>
            </div>

            <!-- Quick Actions -->
            <div class="text-center mt-4" style="padding-top: 2rem; border-top: 2px solid #f1f5f9;">
              <button type="submit" class="btn-modern" style="background: var(--tm-gradient); color: white;">
                <i class="fas fa-search"></i>
                Start Search
              </button>
              <button type="reset" class="btn-modern" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white;" onclick="resetForm()">
                <i class="fas fa-redo"></i>
                Reset Form
              </button>
            </div>
          </form>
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
  // Initialize Select2
  $('.select2').select2({
    theme: 'bootstrap4',
    placeholder: 'Choose search type...',
    width: '100%'
  });

  // Country and Class: dropdowns with a search box (default theme: the page styles .select2-container--default)
  $('#countries, #tmClass').select2({
    width: '100%'
  });

  // Search type option selection
  $('.search-type-option').on('click', function() {
    $('.search-type-option').removeClass('active');
    $(this).addClass('active');
    $(this).find('input[type="radio"]').prop('checked', true);
    updateSearchHint();
  });

  // Set initial active state
  $('.search-type-option').first().addClass('active');

  // Update search hint based on selected type
  function updateSearchHint() {
    const selectedValue = $('input[name="type"]:checked').val();
    const hints = {
      '1': 'Enter the trademark name to search',
      '2': 'Enter the AIPT reference number (e.g., AIPT-TM-2025-001)',
      '3': 'Enter the filing or registration number'
    };
    $('#searchHint').text(hints[selectedValue] || 'Enter your search term');
    
    // Update placeholder
    const placeholders = {
      '1': 'e.g., Nike, Apple, Coca-Cola...',
      '2': 'e.g., AIPT-TM-2025-001',
      '3': 'e.g., 12345/2025'
    };
    $('#searchInput').attr('placeholder', placeholders[selectedValue] || 'Type your keywords here...');
  }

  // Radio button change
  $('input[name="type"]').on('change', updateSearchHint);

  // Initialize hint
  updateSearchHint();

  // Focus effect
  $('#searchInput').on('focus', function() {
    $(this).parent().addClass('focused');
  }).on('blur', function() {
    $(this).parent().removeClass('focused');
  });

  // Reset form
  window.resetForm = function() {
    $('.search-type-option').removeClass('active');
    $('.search-type-option').first().addClass('active');
    $('#searchInput').val('');
    updateSearchHint();
  };
});

// Tutorial functionality
function startPageTutorial() {
  const steps = [
    {
      selector: '.hero-section',
      title: 'Trademark Search',
      description: 'This powerful search tool helps you find trademark information from the TM module database.'
    },
    {
      selector: '.info-cards',
      title: 'Search Options',
      description: 'You can search by TM Name, AIPT Reference, or Filing Number. Each search type is designed for different use cases.'
    },
    {
      selector: '.search-type-options',
      title: 'Select Search Type',
      description: 'Choose how you want to search. Click on any option to select it. The search field will update with relevant hints.'
    },
    {
      selector: '.search-input-wrapper',
      title: 'Enter Search Term',
      description: 'Type your keywords here. The placeholder and hint text will guide you based on your selected search type.'
    },
    {
      selector: '.search-btn-modern',
      title: 'Search Button',
      description: 'Click to start the search. Results will be displayed on the next page with all matching trademarks.'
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
