<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include(\App\Helpers\SidebarHelper::getSidebar())


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Dashboard</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Dashboard v1</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">

         
    

<div class="container">
    <h2>Create Transaction TradeMark</h2>
    
    @php
        // Check if this is an office action transaction
        $isOfficeAction = isset($is_office_action) && $is_office_action === true;
        
        // Check if this is a GCC country
        $isGCCCountry = false;
        $countryName = '';
        $entityType = 'trademark'; // default
        
        if (isset($check_trademark) && isset($check_trademark[0]->country_name)) {
            $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
            $isGCCCountry = in_array($check_trademark[0]->country_name, $gccCountries);
            $countryName = $check_trademark[0]->country_name;
        }
        
        // Determine entity type based on related_table
        if (isset($related_table)) {
            switch($related_table) {
                case 'li_cases':
                    $entityType = 'case';
                    break;
                case 'pt_patent_tkts':
                    $entityType = 'patent';
                    break;
                case 'trade_mark_tickets':
                default:
                    $entityType = 'trademark';
                    break;
            }
        }
    @endphp
    
    @if($isOfficeAction)
        <div class="alert alert-warning" style="border-left: 4px solid #ffc107;">
            <i class="fas fa-file-alt"></i>
            <strong>Office Action Transaction:</strong> 
            This is an <strong>Office Action</strong> transaction. Transaction limits do not apply to this type of transaction.
        </div>
    @elseif($isGCCCountry)
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>GCC Country Transaction Limit:</strong> 
            For {{ $countryName }}, you can create up to <strong>3 transactions maximum</strong> 
            (Filing, Publication, and Final Registration).
        </div>
    @else
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Non-GCC transaction rule:</strong> 
            You can create <strong>one transaction per type</strong> per {{ $entityType }}. To add another, choose a different transaction type (e.g. Office Action, Publication).
        </div>
    @endif

    <form action="{{ route('acc-transactions.store', [$ActionsTypeTransaction->id , $firstColumn]) }}" method="POST">
        @csrf


<?php //dd($ActionsTypeTransaction); ?>
<div class="mb-3">
<label>transaction type </label>
<input type="text"  value="{{ $ActionsTypeTransaction->name }}" 
class="form-control" required readonly>
</div>


 <div class="mb-3">
              <label>Add to Bill</label>

    <input type="text"  
    @if(1 == $ActionsTypeTransaction->has_bills)
    value="Yes"
    @else
     value="No"
    @endif
    readonly  class="form-control" required>


        </div>

<script>
  // Transaction type handler - only add event listener if element exists
  const transactionTypeElement = document.getElementById('transaction_type');
  if (transactionTypeElement) {
    transactionTypeElement.addEventListener('change', function() {
      // get the selected <option>
      const opt = this.options[this.selectedIndex];
      // parse the JSON out of the data attribute
      const ranks = opt.getAttribute('data-role-ranks') || '[]';
      // set it as the textarea's value
      const roleRanksElement = document.getElementById('role_ranks');
      if (roleRanksElement) {
        roleRanksElement.value = ranks;
      }
    });
  }
</script>


          @if(session('success') || session('error'))
              <script>
                  @if(session('success'))
                      alert('{{ session('success') }}');
                  @endif
                  
                  @if(session('error'))
                      alert('{{ session('error') }}');
                  @endif
              </script>
          @endif

          <div class="mb-3">
            <label>AIPT Reference No</label>
             <input type="text" name="aiptrefno" value="{{ $aiptref }}" class="form-control" required readonly>
        </div>

        <div class="mb-3">
            <label>Client Reference No</label>
             <input type="text" name="clientref" value="{{ $clientref }}" class="form-control" required readonly>
        </div>

        <div class="mb-3">
            <label>department </label>
             <input type="text" name="department" value="{{ $department[0]->department_name }}" class="form-control" required readonly>
        </div>


        <div class="mb-3">
            <label>Country</label>
            <input type="text" name="country" value="{{ $country_name }}" class="form-control" required readonly>
        </div>

 
          <div class="mb-3">
        <label>Procedure</label>
        <input type="text" name="procedure" value="{{ $procedure_name ? $procedure_name : 'no procedure' }}" class="form-control"  readonly>
        </div>
        
      <div class="mb-3">
    <label>Transaction Date</label>
    <input type="date"
           name="transaction_date"
           value="{{ old('transaction_date', isset($transaction->transaction_date) ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') : '') }}"
           class="form-control"
           required>
</div>
<div class="mb-3">
    <label>Payment Status</label>
    <select name="is_paid" class="form-control" required>
        <option value="">-- Select Status --</option>
        <option value="Paid"
            {{ (isset($transaction) && $transaction->is_paid == 'Paid') ? 'selected' : '' }}>
            Paid
        </option>
           <option value="Partial"
            {{ (isset($transaction) && $transaction->is_paid == 'Partial') ? 'selected' : '' }}>
            Partial
        </option>
        <option value="Not Paid"
            {{ (isset($transaction) && $transaction->is_paid == 'Not Paid') ? 'selected' : '' }}>
            Not Paid
        </option>
    </select>
        <div class="mb-3">
            <label>Deadline</label>
            <input type="date" name="deadline" value= "{{ $deadline_dates_messages }}"  @if(!is_null($deadline_dates_messages)) readonly @endif class="form-control" >
        </div>

        <div class="mb-3">
            <label>Bill Deadline</label>
            <input type="date" name="bill_deadline" class="form-control" >
        </div>
      
        <div class="mb-3">
            <label>type & value</label>
            <input type="text" name="type" value="{{$Type}}" class="form-control" required readonly>
        </div>

        <div class="mb-3">
            <input type="text" name="id_type" value = {{$id_type}}  class="form-control" required readonly>
        </div>
        
 <div class="mb-3">
    <label for="currency">Currency</label>
    <select name="currency_code" id="currency" class="form-control select2" required onchange="updateExchangeRate()">
        <option value="" readonly selected>Loading currencies...</option>
    </select>
</div>

<div class="mb-3">
    <label>Value</label>
    <input type="number" step="0.00000001" name="value" id="value" class="form-control" oninput="convertToUSD()" required>
</div>

<div class="mb-3">
    <label>Exchange Rate</label>
    <input type="number" step="0.00000001" name="exchange_rate" id="exchange_rate" class="form-control" readonly required>
</div>

<div class="mb-3">
    <label>Value (USD)</label>
    <input type="number" step="0.00000001" name="value_usd" id="value_usd" class="form-control" readonly required>
</div>


<script>
let rates = {};

async function fetchCurrencies() {
    try {
        const res = await fetch('/fetch-currencies');
        const contentType = res.headers.get('content-type');

        // Check if JSON response
        if (!res.ok || !contentType || !contentType.includes('application/json')) {
            const raw = await res.text();
            console.error('Invalid response:', raw); // log the HTML or text
            alert('Failed to load currencies (invalid response)');
            return;
        }

        const data = await res.json();
        rates = data.rates;

        const currencySelect = document.getElementById('currency');
        currencySelect.innerHTML = '<option value="" readonly selected>Select currency</option>';

        for (const [code, rate] of Object.entries(rates)) {
            const option = document.createElement('option');
            option.value = code;
            option.setAttribute('data-rate', rate);
            option.textContent = `${code} - Rate: ${rate.toFixed(4)}`;
            currencySelect.appendChild(option);
        }

        // Optional: auto-select a currency
        if (rates['EGP']) {
            currencySelect.value = 'EGP';
            updateExchangeRate();
        }

    } catch (error) {
        console.error('Fetch error:', error);
        alert('Failed to fetch currencies (network or CORS error)');
    }
}

function updateExchangeRate() {
    const selected = document.getElementById('currency').selectedOptions[0];
    const rate = parseFloat(selected.getAttribute('data-rate')) || 1;
    document.getElementById('exchange_rate').value = rate;
    convertToUSD();
}

function convertToUSD() {
    const value = parseFloat(document.getElementById('value').value) || 0;
    const rate = parseFloat(document.getElementById('exchange_rate').value) || 1;
    const usd = value / rate;
    document.getElementById('value_usd').value = usd.toFixed(8);
}

document.addEventListener('DOMContentLoaded', fetchCurrencies);

// GCC Countries validation
const gccCountries = ['Saudi Arabia', 'United Arab Emirates', 'Bahrain'];
const countryField = document.querySelector('input[name="country"]');
const valueField = document.getElementById('value');
const valueUsdField = document.getElementById('value_usd');
const exchangeRateField = document.getElementById('exchange_rate');
const currencyField = document.getElementById('currency');

function validateGCCRequirements() {
    const country = countryField.value;
    const isGCCCountry = gccCountries.includes(country);
    
    if (!isGCCCountry) {
        // Show alert for non-GCC countries
        showGCCAlert();
        
        // Make required fields more prominent
        [valueField, valueUsdField, exchangeRateField, currencyField].forEach(field => {
            if (field) {
                field.required = true;
                field.style.borderColor = '#dc3545';
                field.style.backgroundColor = '#fff5f5';
            }
        });
    } else {
        // Hide alert and reset styling for GCC countries
        hideGCCAlert();
        [valueField, valueUsdField, exchangeRateField, currencyField].forEach(field => {
            if (field) {
                field.style.borderColor = '';
                field.style.backgroundColor = '';
            }
        });
    }
}

function showGCCAlert() {
    // Remove existing alert if any
    hideGCCAlert();
    
    const alertDiv = document.createElement('div');
    alertDiv.id = 'gcc-alert';
    alertDiv.className = 'alert alert-warning alert-dismissible fade show';
    alertDiv.innerHTML = `
        <strong>⚠️ Invoice Values Required!</strong><br>
        For countries outside Saudi Arabia, United Arab Emirates, and Bahrain, you must provide Costs in one Invoice.
        <button type="button" class="close" onclick="hideGCCAlert()">
            <span>&times;</span>
        </button>
    `;
    
    // Insert at the top after the page title
    const pageTitle = document.querySelector('h2');
    pageTitle.insertAdjacentElement('afterend', alertDiv);
}

function hideGCCAlert() {
    const existingAlert = document.getElementById('gcc-alert');
    if (existingAlert) {
        existingAlert.remove();
    }
}

// Add event listeners
if (countryField) {
    countryField.addEventListener('change', validateGCCRequirements);
    // Check on page load
    validateGCCRequirements();
}

// Form submission validation
document.querySelector('form').addEventListener('submit', function(e) {
    const country = countryField.value;
    const isGCCCountry = gccCountries.includes(country);
    
    if (!isGCCCountry) {
        const requiredFields = [valueField, valueUsdField, exchangeRateField, currencyField];
        const missingFields = requiredFields.filter(field => !field.value);
        
        if (missingFields.length > 0) {
            e.preventDefault();
            alert('For countries outside Saudi Arabia, United Arab Emirates, and Bahrain, you must provide all invoice values.');
            missingFields[0].focus();
            return false;
        }
    }
});
</script>

        <div class="mb-3">
            
            <input type="text" name="related_table" value="{{$related_table}}" readonly hidden  class="form-control" required>
        </div>

        <div class="mb-3">
             
            <input type="number" name="related_id" value="{{$id}}" readonly hidden class="form-control" required>
        </div>

        @if($isOfficeAction)
        <div class="mb-3">
            <input type="hidden" name="is_office_action" value="true">
        </div>
        @endif

        <div class="mb-3">

            <label>Description</label>
            <textarea name="description" class="form-control" @if(!$isOfficeAction) readonly @endif>{{ $ActionsTypeTransaction->draft }}</textarea>
        </div>
       
        <button type="submit" class="btn btn-primary">Save Transaction</button>
    </form>
</div>


            
    </section>
    <!-- /.content -->
  </div>

  @include('layouts.footer')
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')
<script>
  $(function () {
    //Initialize Select2 Elements
    $('.select2').select2()

    //Initialize Select2 Elements
    $('.select2bs4').select2({
      theme: 'bootstrap4'
    })
  });
</script>
</body>
</html>
