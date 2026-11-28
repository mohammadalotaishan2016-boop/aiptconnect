# TradeMarks Module Sidebar Integration Guide

## Sidebar Created

A comprehensive sidebar has been created for the TradeMarks module with the following structure:

### 📁 File Location
`Modules/TradeMarks/Resources/views/layouts/sidebar.blade.php`

### 🎯 Features Included

#### 1. **Dashboard**
- Main dashboard with analytics

#### 2. **Trademarks Management**
- All Trademarks (listing)
- Add New Trademark
- Renewals Management
- Advanced Search & Reports
- Client Export
- Breached Deadlines

#### 3. **Applicants**
- All Applicants
- Add Applicant
- Trashed Applicants

#### 4. **Associates**
- All Associates
- Add Associate
- Trashed Associates

#### 5. **Procedures**
- All Procedures
- Add Procedure

#### 6. **Requirements**
- All Requirements
- Add Requirement

#### 7. **Status Management**
- All Status
- Add Status

#### 8. **Nice Classification** (Tools & Utilities)
- Browse Classes
- Search Products

#### 9. **Product Recogniser** (AI-Powered)
- Dashboard
- Word Search
- Excel Upload
- Enhanced Search
- Selection History

#### 10. **Audit Logs** (Monitoring)
- All Logs
- Dashboard
- Statistics

## 🔧 How to Use

### Option 1: Use Module Sidebar (Recommended)

Update your trademark views to use the module's master layout:

```blade
@extends('trademarks::layouts.master')

@section('title', 'Your Page Title')

@section('content')
    <!-- Your content here -->
@endsection
```

### Option 2: Include in Existing Views

If you want to keep using the main app layout but include the module sidebar:

```blade
<!-- In your view -->
@include('trademarks::layouts.sidebar')
```

### Option 3: Update Existing Views

The existing trademark views (like `trademarkstkts.blade.php`) can be updated to use the module sidebar:

```blade
<!-- Replace this -->
@include('layouts.sidebar')

<!-- With this -->
@include('trademarks::layouts.sidebar')
```

## 📝 Customization

### Change Active State
The sidebar automatically highlights the active menu based on the current URL using:
```blade
{{ Request::is('trademarks/trademarkstkts*') ? 'active' : '' }}
```

### Add New Menu Items
To add a new menu item, add this structure:

```blade
<li class="nav-item">
  <a href="{{ route('your.route') }}" class="nav-link {{ Request::is('trademarks/your-path*') ? 'active' : '' }}">
    <i class="nav-icon fas fa-your-icon"></i>
    <p>Your Menu Title</p>
  </a>
</li>
```

### Add Submenu
For a submenu with dropdown:

```blade
<li class="nav-item {{ Request::is('trademarks/section*') ? 'menu-open' : '' }}">
  <a href="#" class="nav-link {{ Request::is('trademarks/section*') ? 'active' : '' }}">
    <i class="nav-icon fas fa-icon"></i>
    <p>
      Section Title
      <i class="fas fa-angle-left right"></i>
    </p>
  </a>
  <ul class="nav nav-treeview">
    <li class="nav-item">
      <a href="{{ route('your.route') }}" class="nav-link">
        <i class="far fa-circle nav-icon"></i>
        <p>Submenu Item</p>
      </a>
    </li>
  </ul>
</li>
```

## 🎨 Icons Used

The sidebar uses Font Awesome icons:
- `fa-tachometer-alt` - Dashboard
- `fa-trademark` - Trademarks
- `fa-user-tie` - Applicants
- `fa-user-friends` - Associates
- `fa-tasks` - Procedures
- `fa-clipboard-check` - Requirements
- `fa-flag` - Status
- `fa-layer-group` - Nice Classification
- `fa-brain` - Product Recogniser
- `fa-history` - Audit Logs

## 🔒 Permissions

To add permission checks to menu items:

```blade
@can('trademark-list')
<li class="nav-item">
  <a href="{{ route('trademarkstkts.index') }}" class="nav-link">
    <i class="nav-icon fas fa-trademark"></i>
    <p>Trademarks</p>
  </a>
</li>
@endcan
```

## 📱 Responsive Design

The sidebar is fully responsive and uses AdminLTE's sidebar features:
- Collapsible on mobile
- Hover effect on desktop
- Auto-collapse on smaller screens
- Tree menu with smooth animations

## 🎯 Integration Examples

### Example 1: Update trademarkstkts.blade.php

```blade
<!DOCTYPE html>
<html lang="en">
<head>
  <!-- head content -->
  @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  @include('layouts.navbar')
  
  <!-- Use module sidebar -->
  @include('trademarks::layouts.sidebar')

  <div class="content-wrapper">
    <!-- Your content -->
  </div>

  @include('layouts.footer')
</div>
@include('layouts.footerscript')
</body>
</html>
```

### Example 2: Use Master Layout

```blade
@extends('trademarks::layouts.master')

@section('title', 'Trademark Management')

@section('content')
<section class="content-header">
  <h1>Your Page Title</h1>
</section>

<section class="content">
  <!-- Your content here -->
</section>
@endsection
```

## 🚀 Quick Start

1. **To use the new sidebar immediately:**
   ```bash
   php artisan view:clear
   ```

2. **Update your main trademark view:**
   - Open: `resources/views/trademarkstkts.blade.php`
   - Replace: `@include('layouts.sidebar')`
   - With: `@include('trademarks::layouts.sidebar')`

3. **Or use the master layout:**
   ```blade
   @extends('trademarks::layouts.master')
   ```

## ✅ Benefits

- ✅ Organized by functionality
- ✅ Clear visual hierarchy
- ✅ All features easily accessible
- ✅ Active state indication
- ✅ Consistent with AdminLTE theme
- ✅ Fully responsive
- ✅ Easy to maintain
- ✅ Supports permissions
- ✅ Module-specific branding

## 📊 Menu Structure Overview

```
Dashboard
├── TradeMarks Management
│   ├── All Trademarks
│   ├── Add New
│   ├── Renewals
│   ├── Reports
│   ├── Client Export
│   └── Breached Deadlines
├── Applicants
│   ├── All/Add/Trashed
├── Associates
│   ├── All/Add/Trashed
├── Procedures
│   ├── All/Add
├── Requirements
│   ├── All/Add
├── Status Management
│   ├── All/Add
├── [TOOLS & UTILITIES]
├── Nice Classification
│   ├── Browse/Search
├── Product Recogniser
│   ├── Dashboard/Search/History
├── [MONITORING]
├── Audit Logs
│   ├── Logs/Dashboard/Statistics
└── [QUICK LINKS]
    └── Back to Main
```

Your TradeMarks module now has a professional, organized sidebar! 🎉






