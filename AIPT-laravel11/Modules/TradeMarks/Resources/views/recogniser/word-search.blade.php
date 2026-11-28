<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Single Word Search - Product Recogniser</title>
  @include('layouts.headerscript')
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic&display=swap" rel="stylesheet">
  <style>
    .search-input-area {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 40px;
      border-radius: 15px;
      margin-bottom: 30px;
    }
    .search-input-large {
      font-size: 1.5rem;
      padding: 15px;
      border-radius: 10px;
      font-family: 'Noto Sans Arabic', sans-serif;
    }
    .language-tab {
      cursor: pointer;
      padding: 15px 30px;
      border-radius: 10px 10px 0 0;
      background: rgba(255,255,255,0.2);
      transition: all 0.3s;
      display: inline-block;
      margin-right: 10px;
    }
    .language-tab.active {
      background: white;
      color: #667eea;
      font-weight: bold;
    }
    .language-tab:hover {
      background: rgba(255,255,255,0.3);
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  @include('layouts.navbar')
  @include('trademarks::layouts.sidebar')

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-spell-check"></i> Single Word Search</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item active">Word Search</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        @if ($errors->any())
          <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h5><i class="icon fas fa-ban"></i> Validation Error!</h5>
            <ul>
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        @if (session('error'))
          <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h5><i class="icon fas fa-ban"></i> Error!</h5>
            {{ session('error') }}
          </div>
        @endif

        <form action="{{ route('recogniser.word.process') }}" method="POST" id="searchForm">
          @csrf

          <!-- Search Input Area -->
          <div class="search-input-area">
            <div class="text-center mb-3">
              <span class="language-tab active" data-lang="ar" onclick="switchLanguage('ar')">
                <i class="fas fa-language"></i> العربية
              </span>
              <span class="language-tab" data-lang="en" onclick="switchLanguage('en')">
                <i class="fas fa-language"></i> English
              </span>
            </div>

            <input type="hidden" name="language" id="language" value="ar">

            <div class="form-group">
              <input type="text" class="form-control search-input-large" id="search_term" name="search_term" 
                     placeholder="ادخل اسم المنتج للبحث..." required value="{{ old('search_term') }}" 
                     autocomplete="off" autofocus dir="rtl">
            </div>

            <div class="text-center">
              <button type="submit" class="btn btn-light btn-lg" id="searchBtn">
                <i class="fas fa-search"></i> <span id="searchBtnText">بحث</span>
              </button>
            </div>
          </div>

          <!-- Search Configuration -->
          <div class="row">
            <!-- Parameters -->
            <div class="col-md-6">
              <div class="card">
                <div class="card-header bg-info">
                  <h3 class="card-title"><i class="fas fa-sliders-h"></i> Search Parameters</h3>
                </div>
                <div class="card-body">
                  <div class="form-group">
                    <label for="country"><i class="fas fa-globe"></i> Country *</label>
                    <select class="form-control select2" id="country" name="country" required style="width: 100%;">
                      <option value="">-- Select Country --</option>
                      @foreach ($countries as $country)
                        <option value="{{ $country->id }}" {{ old('country') == $country->id ? 'selected' : '' }}>
                          {{ $country->country_name }}
                        </option>
                      @endforeach
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="class"><i class="fas fa-tag"></i> Trademark Class (Optional)</label>
                    <input type="number" class="form-control" id="class" name="class" 
                           min="1" max="45" placeholder="1-45" value="{{ old('class') }}">
                    <small class="form-text text-muted">Leave empty to search all classes</small>
                  </div>

                  <div class="form-group">
                    <label for="product_number"><i class="fas fa-hashtag"></i> Product Number (Optional)</label>
                    <input type="text" class="form-control" id="product_number" name="product_number" 
                           placeholder="Product Number" value="{{ old('product_number') }}">
                  </div>

                  <div class="form-group">
                    <label for="limit"><i class="fas fa-list-ol"></i> Maximum Results</label>
                    <select class="form-control" id="limit" name="limit">
                      <option value="25" {{ old('limit', 50) == 25 ? 'selected' : '' }}>25 Results</option>
                      <option value="50" {{ old('limit', 50) == 50 ? 'selected' : '' }}>50 Results</option>
                      <option value="75" {{ old('limit', 50) == 75 ? 'selected' : '' }}>75 Results</option>
                      <option value="100" {{ old('limit', 50) == 100 ? 'selected' : '' }}>100 Results</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <!-- Search Algorithms -->
            <div class="col-md-6">
              <div class="card">
                <div class="card-header bg-success">
                  <h3 class="card-title"><i class="fas fa-search-plus"></i> Search Algorithms</h3>
                </div>
                <div class="card-body">
                  <p class="text-muted">Select search algorithms to use:</p>
                  
                  <div class="custom-control custom-switch mb-3">
                    <input type="checkbox" class="custom-control-input" name="search_modes[]" value="exact" id="mode_exact" checked>
                    <label class="custom-control-label" for="mode_exact">
                      <strong><i class="fas fa-equals text-primary"></i> Exact Match</strong>
                      <small class="d-block text-muted">Full-text search for exact words</small>
                    </label>
                  </div>

                  <div class="custom-control custom-switch mb-3">
                    <input type="checkbox" class="custom-control-input" name="search_modes[]" value="fuzzy" id="mode_fuzzy" checked>
                    <label class="custom-control-label" for="mode_fuzzy">
                      <strong><i class="fas fa-not-equal text-success"></i> Fuzzy Match</strong>
                      <small class="d-block text-muted">Similar spelling patterns</small>
                    </label>
                  </div>

                  <div class="custom-control custom-switch mb-3">
                    <input type="checkbox" class="custom-control-input" name="search_modes[]" value="phonetic" id="mode_phonetic">
                    <label class="custom-control-label" for="mode_phonetic">
                      <strong><i class="fas fa-volume-up text-warning"></i> Phonetic Search</strong>
                      <small class="d-block text-muted">Words that sound similar</small>
                    </label>
                  </div>

                  <div class="custom-control custom-switch mb-3">
                    <input type="checkbox" class="custom-control-input" name="search_modes[]" value="semantic" id="mode_semantic" checked>
                    <label class="custom-control-label" for="mode_semantic">
                      <strong><i class="fas fa-brain text-info"></i> Synonym Search</strong>
                      <small class="d-block text-muted">Find synonyms like "cap" → "hat", "shampoo" → "hair wash"</small>
                    </label>
                  </div>

                  <div class="callout callout-info">
                    <h5><i class="fas fa-info-circle"></i> Quick Tip</h5>
                    <p class="mb-0">Enabling all algorithms provides the most comprehensive results but may take slightly longer.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="card">
            <div class="card-body text-center">
              <button type="submit" class="btn btn-success btn-lg px-5">
                <i class="fas fa-search"></i> Search Now
              </button>
              <a href="{{ route('recogniser.dashboard') }}" class="btn btn-secondary btn-lg px-5">
                <i class="fas fa-arrow-left"></i> Back
              </a>
            </div>
          </div>

        </form>

        <!-- Search Examples -->
        <div class="card collapsed-card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-question-circle"></i> Search Examples</h3>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-plus"></i>
              </button>
            </div>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6">
                <h5>Arabic Examples:</h5>
                <ul>
                  <li><strong>شامبو</strong> - Will find: شامبو، غسول شعر، منظف شعر</li>
                  <li><strong>صابون</strong> - Will find: صابون، صابونة، منظف</li>
                  <li><strong>عطر</strong> - Will find: عطر، عطور، معطر، بارفان</li>
                </ul>
              </div>
              <div class="col-md-6">
                <h5>English Examples:</h5>
                <ul>
                  <li><strong>shampoo</strong> - Will find: shampoo, hair wash, hair cleaner</li>
                  <li><strong>soap</strong> - Will find: soap, cleanser, wash</li>
                  <li><strong>perfume</strong> - Will find: perfume, fragrance, scent</li>
                </ul>
              </div>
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

<script>
$(function () {
  // Initialize Select2
  $('.select2').select2({
    theme: 'bootstrap4'
  });

  // Form submission with loading state
  $('#searchForm').on('submit', function() {
    const searchBtn = $('#searchBtn');
    searchBtn.html('<i class="fas fa-spinner fa-spin"></i> جاري البحث...');
    searchBtn.prop('disabled', true);
  });
});

function switchLanguage(lang) {
  const searchInput = document.getElementById('search_term');
  const languageInput = document.getElementById('language');
  const searchBtnText = document.getElementById('searchBtnText');
  
  // Update active tab
  document.querySelectorAll('.language-tab').forEach(tab => {
    tab.classList.remove('active');
  });
  document.querySelector(`.language-tab[data-lang="${lang}"]`).classList.add('active');
  
  // Update language value
  languageInput.value = lang;
  
  // Update placeholder and direction
  if (lang === 'ar') {
    searchInput.placeholder = 'ادخل اسم المنتج للبحث...';
    searchInput.dir = 'rtl';
    searchInput.style.fontFamily = "'Noto Sans Arabic', sans-serif";
    searchBtnText.textContent = 'بحث';
  } else {
    searchInput.placeholder = 'Enter product name to search...';
    searchInput.dir = 'ltr';
    searchInput.style.fontFamily = "'Arial', sans-serif";
    searchBtnText.textContent = 'Search';
  }
  
  searchInput.focus();
}

// Quick examples
function searchExample(term, lang) {
  document.getElementById('search_term').value = term;
  switchLanguage(lang);
}
</script>

</body>
</html>

