<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Country Analysis - AIP&T</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    
    <style>
        :root {
            --primary-color: #0ea5e9;
            --primary-dark: #0284c7;
            --secondary-color: #64748b;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: #1e293b;
            --bg-card-hover: #334155;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --border-color: #334155;
            --gcc-color: #f97316;
            --other-color: #14b8a6;
            --accent-gradient: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 50%, #14b8a6 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--text-primary);
            background: var(--bg-primary);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 0% 0%, rgba(14, 165, 233, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(20, 184, 166, 0.15) 0%, transparent 50%),
                var(--bg-primary);
            z-index: -1;
        }

        body::after {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                repeating-linear-gradient(
                    0deg,
                    transparent,
                    transparent 2px,
                    rgba(14, 165, 233, 0.03) 2px,
                    rgba(14, 165, 233, 0.03) 4px
                );
            animation: gridMove 20s linear infinite;
            z-index: -1;
            pointer-events: none;
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
            position: relative;
            z-index: 1;
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 3rem;
            padding: 4rem 2rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            position: relative;
            overflow: hidden;
            animation: slideInTop 0.8s ease-out;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--accent-gradient);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        @keyframes slideInTop {
            from {
                opacity: 0;
                transform: translateY(-40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dashboard-title {
            font-size: 3.2rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
            z-index: 1;
            letter-spacing: -1px;
            line-height: 1.2;
        }

        .dashboard-subtitle {
            font-size: 1.2rem;
            color: var(--text-secondary);
            font-weight: 400;
        }

        .filter-section {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 2.5rem;
            border-radius: 24px;
            margin-bottom: 2rem;
            animation: slideInUp 0.8s ease-out 0.2s both;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            position: relative;
        }

        .filter-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--accent-gradient);
            border-radius: 24px 24px 0 0;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .filter-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 2.5rem;
            border-radius: 20px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            animation: cardSlideIn 0.6s ease-out;
            animation-fill-mode: both;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        @keyframes cardSlideIn {
            from {
                opacity: 0;
                transform: translateX(-30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--accent-gradient);
            transform: scaleY(0);
            transform-origin: top;
            transition: transform 0.4s ease;
        }

        .stat-card:hover::before {
            transform: scaleY(1);
        }

        .stat-card:hover {
            transform: translateY(-10px);
            background: var(--bg-card-hover);
            border-color: var(--primary-color);
            box-shadow: 
                0 20px 50px rgba(14, 165, 233, 0.3),
                0 0 0 1px rgba(14, 165, 233, 0.1) inset;
        }

        .stat-card.gcc::before {
            background: linear-gradient(180deg, var(--gcc-color), #fb923c);
        }

        .stat-card.other::before {
            background: linear-gradient(180deg, var(--other-color), #2dd4bf);
        }

        .stat-card.total::before {
            background: linear-gradient(180deg, var(--success-color), #4ade80);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.1), transparent);
            border-radius: 0 16px 0 100px;
        }

        .stat-icon {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            opacity: 0.8;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-block;
            filter: drop-shadow(0 4px 8px rgba(14, 165, 233, 0.3));
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.15) translateY(-5px);
            opacity: 1;
            filter: drop-shadow(0 8px 16px rgba(14, 165, 233, 0.5));
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            transition: all 0.3s ease;
            letter-spacing: -2px;
        }

        .stat-card.gcc .stat-number {
            background: linear-gradient(135deg, var(--gcc-color), #fb923c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-card.other .stat-number {
            background: linear-gradient(135deg, var(--other-color), #2dd4bf);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-card.total .stat-number {
            background: linear-gradient(135deg, var(--success-color), #4ade80);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 1.1rem;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }

        .chart-container {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 2.5rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            transition: all 0.4s ease;
            animation: slideInUp 0.8s ease-out 0.3s both;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }

        .chart-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--accent-gradient);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s ease;
        }

        .chart-container:hover::before {
            transform: scaleX(1);
        }

        .chart-container:hover {
            transform: translateY(-8px);
            border-color: var(--primary-color);
            box-shadow: 
                0 20px 50px rgba(14, 165, 233, 0.3),
                0 0 0 1px rgba(14, 165, 233, 0.1) inset;
        }

        .chart-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 2rem;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 1.1rem;
        }

        .chart-wrapper {
            position: relative;
            height: 400px;
            margin: 0 auto;
        }

        .clients-table {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            overflow: hidden;
            animation: slideInUp 0.8s ease-out 0.4s both;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .table-header {
            background: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 50%, #14b8a6 100%);
            border-bottom: 2px solid var(--border-color);
            color: white;
            padding: 2rem 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .table-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: rgba(255, 255, 255, 0.3);
        }

        .table-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin: 0;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
            z-index: 1;
        }

        .table-responsive {
            border-radius: 0 0 16px 16px;
        }

        .table th {
            background-color: #f1f5f9;
            border: none;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 700;
            color: #1e293b;
            padding: 1.25rem 1rem;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        /* Make table data text black for better readability */
        .table tbody td,
        .table tbody td strong,
        .table tbody td a {
            color: #1e293b !important;
        }

        .table tbody td .badge {
            color: white !important;
        }

        .table td {
            border: none;
            border-bottom: 1px solid #e2e8f0;
            padding: 1.25rem 1rem;
            vertical-align: middle;
            color: #1e293b;
            font-weight: 500;
        }

        .table tbody tr {
            transition: all 0.3s ease;
            background: #ffffff;
            position: relative;
        }

        .table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .table tbody tr:hover {
            background: #e0f2fe;
            transform: translateX(8px);
            border-left: 3px solid var(--primary-color);
            box-shadow: -4px 0 12px rgba(14, 165, 233, 0.2);
        }

        .table tbody tr:hover td {
            color: #0f172a;
        }

        /* Prevent text overlap */
        .table td {
            position: relative;
            z-index: 1;
            overflow: visible;
        }

        .table td > div {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .table td strong {
            position: relative;
            z-index: 1;
            display: inline-block;
            word-wrap: break-word;
            max-width: 100%;
        }

        .country-flag {
            width: 24px;
            height: 18px;
            border-radius: 3px;
            margin-right: 0.5rem;
            object-fit: cover;
        }

        .badge-gcc {
            background: linear-gradient(135deg, var(--gcc-color), #fb923c);
            color: white;
            padding: 0.5rem 1.25rem;
            border-radius: 12px;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.4);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .badge-gcc:hover {
            transform: scale(1.08) translateY(-2px);
            box-shadow: 0 6px 25px rgba(249, 115, 22, 0.5);
        }

        .badge-other {
            background: linear-gradient(135deg, var(--other-color), #2dd4bf);
            color: white;
            padding: 0.5rem 1.25rem;
            border-radius: 12px;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(20, 184, 166, 0.4);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .badge-other:hover {
            transform: scale(1.08) translateY(-2px);
            box-shadow: 0 6px 25px rgba(20, 184, 166, 0.5);
        }

        .badge-total {
            background: linear-gradient(135deg, var(--success-color), #4ade80);
            color: white;
            padding: 0.5rem 1.25rem;
            border-radius: 12px;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.4);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .badge-total:hover {
            transform: scale(1.08) translateY(-2px);
            box-shadow: 0 6px 25px rgba(34, 197, 94, 0.5);
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 5rem 2rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .spinner-border {
            width: 4rem;
            height: 4rem;
            border-width: 4px;
            border-color: var(--primary-color);
            border-right-color: transparent;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .loading-spinner p {
            margin-top: 2rem;
            font-size: 1.1rem;
            font-weight: 700;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .no-data {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }

        .no-data i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Badge styling for dark theme */
        .badge.bg-light {
            background: var(--bg-secondary) !important;
            color: var(--text-primary) !important;
            border: 1px solid var(--border-color);
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-weight: 600;
        }

        .badge.bg-primary {
            background: var(--accent-gradient) !important;
            color: white !important;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.3);
        }

        .badge.bg-info {
            background: linear-gradient(135deg, var(--info-color), #22d3ee) !important;
            color: white !important;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-weight: 700;
        }

        .badge.bg-warning {
            background: linear-gradient(135deg, var(--warning-color), #fbbf24) !important;
            color: var(--bg-primary) !important;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-weight: 700;
        }
        
        /* Modal styling */
        .modal-content {
            border-radius: 24px;
            border: 1px solid var(--border-color);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            background: var(--bg-card);
        }
        .modal-header {
            background: var(--bg-secondary);
            border-bottom: 2px solid var(--border-color);
            color: var(--text-primary);
            border-radius: 24px 24px 0 0;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }

        .modal-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--accent-gradient);
        }
        .modal-title {
            position: relative;
            z-index: 1;
        }

        .modal-title i {
            margin-right: 10px;
        }

        .modal-body {
            background: var(--bg-card);
            color: var(--text-primary);
        }

        .country-item {
            transition: all 0.3s ease;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
        }

        .country-item:hover {
            background: var(--bg-card-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.2);
            border-color: var(--primary-color);
        }
        .stat-card.other:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        /* Modal card styling */
        .modal-body .card {
            border: 1px solid var(--border-color);
            border-radius: 16px;
            transition: all 0.3s ease;
        }

        .modal-body .card.bg-light {
            background: var(--bg-secondary) !important;
            border-color: var(--border-color);
        }

        .modal-body .card.bg-warning {
            background: linear-gradient(135deg, var(--warning-color), #fbbf24) !important;
            border: none;
        }

        .modal-body .card.bg-info {
            background: linear-gradient(135deg, var(--info-color), #22d3ee) !important;
            border: none;
        }

        .modal-body .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
        }

        .modal-body .card-body {
            color: var(--text-primary);
        }

        .modal-body .card.bg-warning .card-body,
        .modal-body .card.bg-info .card-body {
            color: white;
        }
        
        .client-country-breakdown {
            transition: all 0.3s ease;
        }
        .client-country-breakdown:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .select2-container--bootstrap-5 .select2-selection {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            min-height: 48px;
            background: var(--bg-secondary);
        }

        .select2-container--bootstrap-5 .select2-selection--single {
            height: 48px !important;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            background: var(--bg-secondary);
            transition: all 0.3s ease;
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            line-height: 46px;
            padding-left: 16px;
            color: var(--text-primary);
        }

        .select2-container--bootstrap-5 .select2-selection--single:hover {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }

        .select2-container--bootstrap-5.select2-container--focus .select2-selection--single {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
        }

        .select2-dropdown {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            background: var(--bg-card);
        }

        .select2-results__option {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .select2-results__option--highlighted {
            background: var(--bg-card-hover);
            color: var(--primary-color);
        }

        .select2-results__option[aria-selected="true"] {
            background: var(--accent-gradient);
            color: white;
        }

        .form-select-lg {
            font-size: 1.1rem;
            padding: 0.75rem 1rem;
            background: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
            border-radius: 12px;
        }

        .form-select-lg:focus {
            background: var(--bg-card);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
            color: var(--text-primary);
        }

        .input-group .form-select {
            border-left: none;
            background: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        .input-group .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
        }

        /* Pagination Styles */
        .pagination .page-link {
            color: var(--text-primary);
            border-color: var(--border-color);
            background: var(--bg-card);
            padding: 0.5rem 0.75rem;
            transition: all 0.3s ease;
        }

        .pagination .page-link:hover {
            color: var(--primary-color);
            background: var(--bg-card-hover);
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .pagination .page-item.active .page-link {
            background: var(--accent-gradient);
            border-color: transparent;
            color: white;
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.4);
        }

        .pagination .page-item.disabled .page-link {
            color: var(--text-secondary);
            background: var(--bg-secondary);
            border-color: var(--border-color);
            opacity: 0.5;
        }

        .pagination-sm .page-link {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .form-select-sm {
            background: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
            border-radius: 8px;
        }

        .form-select-sm:focus {
            background: var(--bg-card);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
            color: var(--text-primary);
        }

        .form-label {
            color: var(--text-primary);
        }

        .text-muted {
            color: var(--text-secondary) !important;
        }

        .text-white-50 {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        .btn-primary {
            background: var(--accent-gradient);
            border: none;
            border-radius: 12px;
            padding: 0.875rem 2rem;
            font-weight: 700;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 20px rgba(14, 165, 233, 0.4);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(14, 165, 233, 0.6);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-outline-primary {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 700;
            transition: all 0.3s ease;
            background: transparent;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }

        .btn-outline-primary:hover {
            background: var(--accent-gradient);
            border-color: transparent;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(14, 165, 233, 0.4);
        }

        .btn-outline-secondary {
            border: 2px solid var(--border-color);
            color: var(--text-secondary);
            background: transparent;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 700;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }

        .btn-outline-secondary:hover {
            background: var(--bg-card-hover);
            border-color: var(--text-secondary);
            color: var(--text-primary);
            transform: translateY(-2px);
        }

        /* Search input styles */
        #clientSearchInput {
            background: var(--bg-secondary) !important;
            border-color: var(--border-color) !important;
            color: var(--text-primary) !important;
            font-weight: 500;
            border-radius: 12px;
        }

        #clientSearchInput::placeholder {
            color: var(--text-secondary);
        }

        #clientSearchInput:focus {
            background: var(--bg-card) !important;
            border-color: var(--primary-color) !important;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
            color: var(--text-primary) !important;
        }

        #clearSearchBtn {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            transition: all 0.3s ease;
            border-radius: 12px;
        }

        #clearSearchBtn:hover {
            background: var(--bg-card-hover);
            color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .input-group-text {
            background: var(--bg-secondary) !important;
            border-color: var(--border-color) !important;
            color: var(--text-primary) !important;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 1rem;
            }
            
            .dashboard-title {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .chart-wrapper {
                height: 300px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header">
            <h1 class="dashboard-title">
                <i class="fas fa-globe-americas"></i>
                Client Country Analysis
            </h1>
            <p class="dashboard-subtitle">
                Comprehensive trademark portfolio analysis by client nationality
            </p>
            <div id="currentSelection" class="mt-3">
                <span class="badge bg-light text-dark fs-6">
                    <i class="fas fa-info-circle"></i>
                    Currently viewing: <strong id="selectedCountry">All Countries</strong>
                </span>
                <div id="quickStats" class="mt-2" style="display: none;">
                    <small class="text-white-50">
                        <i class="fas fa-chart-line"></i>
                        <span id="quickStatsText">Loading statistics...</span>
                    </small>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="filter-title mb-0">
                    <i class="fas fa-filter"></i>
                    Filter by Country
                </h3>
                <div class="badge bg-primary fs-6">
                    <i class="fas fa-info-circle"></i>
                    Select a country to analyze or view all countries
                </div>
            </div>
            <form id="countryFilterForm">
                <div class="row">
                    <div class="col-md-6">
                        <label for="countrySelect" class="form-label fw-bold">
                            <i class="fas fa-globe"></i>
                            Select Country
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <select id="countrySelect" name="country_id" class="form-select form-select-lg">
                                <option value="">🌍 All Countries</option>
                                @if(count($countries) > 0)
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}" 
                                                data-code="{{ $country->code }}"
                                                data-name="{{ $country->country_name }}">
                                            {{ $country->country_name }} ({{ $country->code }})
                                        </option>
                                    @endforeach
                                @else
                                    <option value="" disabled>No countries available</option>
                                @endif
                            </select>
                        </div>
                        <div class="form-text">
                            <i class="fas fa-lightbulb text-warning"></i>
                            Choose a specific country or select "All Countries" for global analysis
                            <span class="badge bg-light text-dark ms-2" id="countryCount">
                                {{ count($countries) }} countries available
                            </span>
                            @if(config('app.debug'))
                                <div class="mt-2">
                                    <small class="text-muted">
                                        Debug: {{ count($countries) }} countries loaded
                                        @if(count($countries) > 0)
                                            - First: {{ $countries[0]->country_name ?? 'N/A' }}
                                        @endif
                                    </small>
                                </div>
                            @endif
                            @if(count($countries) == 0)
                                <div class="alert alert-warning mt-2">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>Warning:</strong> No countries found in the database. Please check your database connection and ensure the countries table has data.
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" id="selectAllBtn" class="btn btn-outline-primary w-100" 
                                title="Select all countries (Ctrl+A)">
                            <i class="fas fa-globe"></i>
                            All Countries
                        </button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" id="clearSelectionBtn" class="btn btn-outline-secondary w-100"
                                title="Clear selection (Esc)">
                            <i class="fas fa-times"></i>
                            Clear
                        </button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i>
                            Analyze
                        </button>
                    </div>
                </div>
            </form>
            <div class="mt-3">
                <div class="row">
                    <div class="col-md-8">
                        <small class="text-muted">
                            <i class="fas fa-lightbulb text-warning"></i>
                            <strong>Quick Tips:</strong> Use <kbd>Ctrl+A</kbd> to select all countries, <kbd>Esc</kbd> to clear selection, or type to search countries in the dropdown above.
                        </small>
                    </div>
                    <div class="col-md-4 text-end">
                        <small class="text-muted">
                            <i class="fas fa-keyboard text-info"></i>
                            <strong>Search:</strong> Type country name or code to filter
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Loading Spinner -->
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Analyzing data...</p>
        </div>



        <!-- Statistics Cards -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card total">
                <div class="stat-icon">
                    <i class="fas fa-users text-success"></i>
                </div>
                <div class="stat-number" id="totalClients">0</div>
                <div class="stat-label">Total Clients</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-trademark text-primary"></i>
                </div>
                <div class="stat-number" id="totalTrademarks">0</div>
                <div class="stat-label">Total Trademarks</div>
            </div>
            <div class="stat-card gcc">
                <div class="stat-icon">
                    <i class="fas fa-flag text-warning"></i>
                </div>
                <div class="stat-number" id="gccTrademarks">0</div>
                <div class="stat-label">GCC Trademarks</div>
            </div>
            <div class="stat-card other" style="cursor: pointer;" onclick="showCountryBreakdown()">
                <div class="stat-icon">
                    <i class="fas fa-globe text-info"></i>
                </div>
                <div class="stat-number" id="otherTrademarks">0</div>
                <div class="stat-label">Other Countries <i class="fas fa-external-link-alt"></i></div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="row">
            <div class="col-lg-6">
                <div class="chart-container">
                    <h3 class="chart-title">
                        <i class="fas fa-chart-pie"></i>
                        Trademark Distribution
                    </h3>
                    <div class="chart-wrapper">
                        <canvas id="trademarkDistributionChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-container">
                    <h3 class="chart-title">
                        <i class="fas fa-chart-doughnut"></i>
                        GCC vs Other Countries
                    </h3>
                    <div class="chart-wrapper">
                        <canvas id="gccComparisonChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Clients Table -->
        <div class="clients-table">
            <div class="table-header">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="table-title mb-0">
                        <i class="fas fa-table"></i>
                        Clients by Country
                    </h3>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-light" id="exportTableExcelBtn" title="Export to Excel">
                            <i class="fas fa-file-excel text-success"></i>
                            Excel
                        </button>
                        <button type="button" class="btn btn-sm btn-light" id="exportTablePdfBtn" title="Export to PDF">
                            <i class="fas fa-file-pdf text-danger"></i>
                            PDF
                        </button>
                        <button type="button" class="btn btn-sm btn-light" id="exportTableCsvBtn" title="Export to CSV">
                            <i class="fas fa-file-csv text-primary"></i>
                            CSV
                        </button>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <div></div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="input-group" style="width: 350px;">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="fas fa-search text-primary"></i>
                            </span>
                            <input type="text" id="clientSearchInput" class="form-control border-start-0" 
                                   placeholder="Search client name...">
                            <button type="button" id="clearSearchBtn" class="btn btn-sm" style="display: none;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="d-flex align-items-center">
                            <label for="perPageSelect" class="form-label me-2 mb-0 text-white">Show:</label>
                            <select id="perPageSelect" class="form-select form-select-sm" style="width: auto;">
                                <option value="5">5</option>
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="clientsTable">
                    <thead>
                        <tr>
                            <th>Client Name</th>
                            <th>Country</th>
                            <th>Total Trademarks</th>
                            <th>GCC Trademarks</th>
                            <th>Other Countries</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="clientsTableBody">
                        <!-- Data will be loaded here -->
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="d-flex justify-content-between align-items-center p-3 border-top">
                <div id="paginationInfo" class="text-muted">
                    <!-- Pagination info will be loaded here -->
                </div>
                <nav aria-label="Clients pagination">
                    <ul class="pagination pagination-sm mb-0" id="paginationControls">
                        <!-- Pagination controls will be loaded here -->
                    </ul>
                </nav>
            </div>
        </div>

        <!-- No Data Message -->
        <div class="no-data" id="noDataMessage" style="display: none;">
            <i class="fas fa-inbox"></i>
            <h4>No Data Available</h4>
            <p>No clients found for the selected country. Try selecting a different country or view all countries.</p>
        </div>
    </div>

    <!-- Country Breakdown Modal -->
    <div class="modal fade" id="countryBreakdownModal" tabindex="-1" aria-labelledby="countryBreakdownModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="countryBreakdownModalLabel">
                        <i class="fas fa-globe"></i>
                        <span id="modalClientName">Trademark Distribution by Country</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary">
                                <i class="fas fa-chart-pie"></i>
                                GCC Countries
                            </h6>
                            <div id="gccCountriesList" class="mb-4">
                                <!-- GCC countries will be loaded here -->
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-info">
                                <i class="fas fa-globe-americas"></i>
                                Other Countries
                            </h6>
                            <div id="otherCountriesList" class="mb-4">
                                <!-- Other countries will be loaded here -->
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h6 class="text-success">
                            <i class="fas fa-chart-bar"></i>
                            Summary
                        </h6>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h4 class="text-primary" id="modalTotalTrademarks">0</h4>
                                        <small class="text-muted">Total Trademarks</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-warning">
                                    <div class="card-body text-center">
                                        <h4 class="text-white" id="modalGccTrademarks">0</h4>
                                        <small class="text-white">GCC Trademarks</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-info">
                                    <div class="card-body text-center">
                                        <h4 class="text-white" id="modalOtherTrademarks">0</h4>
                                        <small class="text-white">Other Countries</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-success" id="exportExcelBtn">
                            <i class="fas fa-file-excel"></i>
                            Export Excel
                        </button>
                        <button type="button" class="btn btn-danger" id="exportPdfBtn">
                            <i class="fas fa-file-pdf"></i>
                            Export PDF
                        </button>
                        <button type="button" class="btn btn-primary" id="exportCsvBtn">
                            <i class="fas fa-file-csv"></i>
                            Export CSV
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- SheetJS for Excel export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <!-- jsPDF for PDF export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <!-- jsPDF AutoTable for PDF tables -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

    <script>
        $(document).ready(function() {
            
            // Initialize Select2 with enhanced features
            $('#countrySelect').select2({
                theme: 'bootstrap-5',
                placeholder: '🌍 Search and select a country...',
                allowClear: true,
                width: '100%',
                minimumInputLength: 0,
                language: {
                    noResults: function() {
                        return "No countries found. Try a different search term.";
                    },
                    searching: function() {
                        return "Searching countries...";
                    },
                    inputTooShort: function() {
                        return "Please enter at least 1 character to search.";
                    }
                },
                templateResult: function(country) {
                    if (country.loading) {
                        return country.text;
                    }
                    
                    if (country.id === '') {
                        return $('<span><i class="fas fa-globe me-2"></i>' + country.text + '</span>');
                    }
                    
                    var $result = $(
                        '<div class="d-flex align-items-center">' +
                            '<div class="me-2">' +
                                '<i class="fas fa-flag text-primary"></i>' +
                            '</div>' +
                            '<div>' +
                                '<div class="fw-bold">' + country.text + '</div>' +
                                '<small class="text-muted">Click to analyze this country</small>' +
                            '</div>' +
                        '</div>'
                    );
                    return $result;
                },
                templateSelection: function(country) {
                    if (country.id === '') {
                        return $('<span><i class="fas fa-globe me-2"></i>' + country.text + '</span>');
                    }
                    return $('<span><i class="fas fa-flag me-2"></i>' + country.text + '</span>');
                },
                escapeMarkup: function(markup) {
                    return markup;
                }
            });

            // Initialize charts
            let trademarkDistributionChart = null;
            let gccComparisonChart = null;
            
            // Pagination variables
            let currentPage = 1;
            let perPage = 10;
            let searchQuery = '';
            
            // Country breakdown data
            let countryBreakdownData = [];
            
            // Store current clients data for export
            let currentClientsData = [];

            // Load initial data
            loadCountryData();
            
            // Add event listener for client country breakdown clicks
            $(document).on('click', '.client-country-breakdown', function() {
                const clientId = $(this).data('client-id');
                const clientName = $(this).data('client-name');
                showClientCountryBreakdown(clientId, clientName);
            });

            // Add event listeners for export buttons
            $(document).on('click', '#exportCsvBtn', function() {
                exportCountryBreakdown('csv');
            });

            $(document).on('click', '#exportExcelBtn', function() {
                exportCountryBreakdown('excel');
            });

            $(document).on('click', '#exportPdfBtn', function() {
                exportCountryBreakdown('pdf');
            });

            // Export buttons for main clients table
            $(document).on('click', '#exportTableCsvBtn', function() {
                exportClientsTable('csv');
            });

            $(document).on('click', '#exportTableExcelBtn', function() {
                exportClientsTable('excel');
            });

            $(document).on('click', '#exportTablePdfBtn', function() {
                exportClientsTable('pdf');
            });

            // Keyboard shortcuts
            $(document).on('keydown', function(e) {
                // Ctrl + A for select all countries
                if (e.ctrlKey && e.key === 'a') {
                    e.preventDefault();
                    $('#selectAllBtn').click();
                }
                // Escape to clear selection
                if (e.key === 'Escape') {
                    $('#clearSelectionBtn').click();
                }
            });

            // Form submission
            $('#countryFilterForm').on('submit', function(e) {
                e.preventDefault();
                loadCountryData();
            });

            // Country selection change
            $('#countrySelect').on('change', function() {
                loadCountryData(1); // Reset to page 1 when country changes
            });

            // Per page change
            $('#perPageSelect').on('change', function() {
                perPage = parseInt($(this).val());
                loadCountryData(1); // Reset to page 1 when per page changes
            });

            // Pagination click handlers
            $(document).on('click', '.pagination a', function(e) {
                e.preventDefault();
                const page = parseInt($(this).data('page'));
                if (page && page !== currentPage) {
                    loadCountryData(page);
                }
            });

            // Client search functionality
            let searchTimeout;
            $('#clientSearchInput').on('keyup', function() {
                const value = $(this).val().trim();
                
                // Show/hide clear button
                if (value.length > 0) {
                    $('#clearSearchBtn').show();
                } else {
                    $('#clearSearchBtn').hide();
                }
                
                // Debounce search (wait 500ms after user stops typing)
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    searchQuery = value;
                    loadCountryData(1); // Reset to page 1 when searching
                }, 500);
            });

            // Clear search button
            $('#clearSearchBtn').on('click', function() {
                $('#clientSearchInput').val('');
                $(this).hide();
                searchQuery = '';
                loadCountryData(1);
            });

            // Update search results counter
            $('#countrySelect').on('select2:open', function() {
                setTimeout(function() {
                    const results = $('.select2-results__option:not(.select2-results__option--loading)').length;
                    if (results > 0) {
                        $('#countryCount').text(results + ' countries found');
                    }
                }, 100);
            });

            $('#countrySelect').on('select2:close', function() {
                $('#countryCount').text('{{ count($countries) }} countries available');
            });

            // Select All Countries button
            $('#selectAllBtn').on('click', function() {
                $('#countrySelect').val('').trigger('change');
                $(this).addClass('btn-primary').removeClass('btn-outline-primary');
                $(this).html('<i class="fas fa-check"></i> All Selected');
                
                // Reset button after 2 seconds
                setTimeout(function() {
                    $('#selectAllBtn').removeClass('btn-primary').addClass('btn-outline-primary');
                    $('#selectAllBtn').html('<i class="fas fa-globe"></i> All Countries');
                }, 2000);
            });

            // Clear Selection button
            $('#clearSelectionBtn').on('click', function() {
                $('#countrySelect').val('').trigger('change');
                $(this).addClass('btn-secondary').removeClass('btn-outline-secondary');
                $(this).html('<i class="fas fa-check"></i> Cleared');
                
                // Reset button after 2 seconds
                setTimeout(function() {
                    $('#clearSelectionBtn').removeClass('btn-secondary').addClass('btn-outline-secondary');
                    $('#clearSelectionBtn').html('<i class="fas fa-times"></i> Clear');
                }, 2000);
            });

            function loadCountryData(page = 1) {
                const countryId = $('#countrySelect').val();
                const selectedOption = $('#countrySelect option:selected');
                const countryName = selectedOption.data('name') || 'All Countries';
                
                // Update current selection display
                $('#selectedCountry').text(countryName);
                
                // Update current page
                currentPage = page;
                
                showLoading(true);
                
                $.ajax({
                    url: '{{ route("clients.country-analysis-data") }}',
                    method: 'GET',
                    data: {
                        country_id: countryId,
                        page: currentPage,
                        per_page: perPage,
                        search: searchQuery,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        updateStatistics(response);
                        updateCharts(response);
                        updateTable(response);
                        updatePagination(response.pagination);
                        countryBreakdownData = response.country_breakdown || [];
                        currentClientsData = response.clients || []; // Store clients data for export
                        showLoading(false);
                    },
                    error: function(xhr, status, error) {
                        console.error('Error loading data:', error);
                        showError('Failed to load data. Please try again.');
                        showLoading(false);
                    }
                });
            }

            function updateStatistics(data) {
                $('#totalClients').text(data.total_clients || 0);
                $('#totalTrademarks').text(data.total_trademarks || 0);
                $('#gccTrademarks').text(data.gcc_trademarks || 0);
                $('#otherTrademarks').text(data.other_trademarks || 0);
                
                // Update quick stats in header
                const quickStatsText = `${data.total_clients || 0} clients • ${data.total_trademarks || 0} trademarks • ${data.gcc_trademarks || 0} GCC • ${data.other_trademarks || 0} Other`;
                $('#quickStatsText').text(quickStatsText);
                $('#quickStats').show();
            }

            function updateCharts(data) {
                // Trademark Distribution Chart
                const distributionCtx = document.getElementById('trademarkDistributionChart').getContext('2d');
                if (trademarkDistributionChart) {
                    trademarkDistributionChart.destroy();
                }
                
                trademarkDistributionChart = new Chart(distributionCtx, {
                    type: 'pie',
                    data: {
                        labels: ['GCC Countries', 'Other Countries'],
                        datasets: [{
                            data: [data.gcc_trademarks || 0, data.other_trademarks || 0],
                            backgroundColor: [
                                '#ff6b35',
                                '#4ecdc4'
                            ],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                    }
                                }
                            }
                        }
                    }
                });

                // GCC Comparison Chart
                const gccCtx = document.getElementById('gccComparisonChart').getContext('2d');
                if (gccComparisonChart) {
                    gccComparisonChart.destroy();
                }
                
                gccComparisonChart = new Chart(gccCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['GCC Trademarks', 'Other Countries'],
                        datasets: [{
                            data: [data.gcc_trademarks || 0, data.other_trademarks || 0],
                            backgroundColor: [
                                '#ff6b35',
                                '#4ecdc4'
                            ],
                            borderWidth: 3,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            function updateTable(data) {
                const tbody = $('#clientsTableBody');
                // Clear and remove all existing rows completely - use both methods to ensure clean state
                tbody.empty();
                tbody.html('');

                if (!data.clients || data.clients.length === 0) {
                    $('#noDataMessage').show();
                    return;
                }

                $('#noDataMessage').hide();

                data.clients.forEach(function(client) {
                    // Escape HTML to prevent any rendering issues and ensure clean text
                    const clientName = $('<div>').text(client.client_name || '').html();
                    const countryName = $('<div>').text(client.country_name || '').html();
                    
                    const row = `
                        <tr>
                            <td>
                                <strong>${clientName}</strong>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-light text-dark me-2">${client.country_code || ''}</span>
                                    ${countryName}
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-total">${client.total_trademarks}</span>
                            </td>
                            <td>
                                <span class="badge badge-gcc">${client.gcc_trademarks}</span>
                            </td>
                            <td>
                                <span class="badge badge-other client-country-breakdown" style="cursor: pointer;" 
                                      data-client-id="${client.id}" 
                                      data-client-name="${client.client_name}">
                                    ${client.other_trademarks} <i class="fas fa-external-link-alt"></i>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="/clients/${client.id}" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="/clients/${client.id}/edit" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    `;
                    tbody.append(row);
                });
            }

            function updatePagination(pagination) {
                const info = $('#paginationInfo');
                const controls = $('#paginationControls');
                
                // Update pagination info
                const start = ((pagination.current_page - 1) * pagination.per_page) + 1;
                const end = Math.min(pagination.current_page * pagination.per_page, pagination.total);
                
                let infoText = `Showing ${start} to ${end} of ${pagination.total} clients`;
                
                // Add search indicator if search is active
                if (searchQuery && searchQuery.length > 0) {
                    infoText += ` <span class="badge bg-info ms-2"><i class="fas fa-filter"></i> Filtered by: "${searchQuery}"</span>`;
                }
                
                info.html(infoText);
                
                // Update pagination controls
                controls.empty();
                
                if (pagination.total_pages <= 1) {
                    return;
                }
                
                // Previous button
                const prevBtn = `
                    <li class="page-item ${!pagination.has_prev ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${pagination.current_page - 1}">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                `;
                controls.append(prevBtn);
                
                // Page numbers
                const startPage = Math.max(1, pagination.current_page - 2);
                const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
                
                if (startPage > 1) {
                    controls.append(`<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>`);
                    if (startPage > 2) {
                        controls.append(`<li class="page-item disabled"><span class="page-link">...</span></li>`);
                    }
                }
                
                for (let i = startPage; i <= endPage; i++) {
                    const activeClass = i === pagination.current_page ? 'active' : '';
                    controls.append(`<li class="page-item ${activeClass}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`);
                }
                
                if (endPage < pagination.total_pages) {
                    if (endPage < pagination.total_pages - 1) {
                        controls.append(`<li class="page-item disabled"><span class="page-link">...</span></li>`);
                    }
                    controls.append(`<li class="page-item"><a class="page-link" href="#" data-page="${pagination.total_pages}">${pagination.total_pages}</a></li>`);
                }
                
                // Next button
                const nextBtn = `
                    <li class="page-item ${!pagination.has_next ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${pagination.current_page + 1}">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                `;
                controls.append(nextBtn);
            }

            function showLoading(show) {
                if (show) {
                    $('#loadingSpinner').show();
                    $('#statsGrid, .chart-container, .clients-table').hide();
                } else {
                    $('#loadingSpinner').hide();
                    $('#statsGrid, .chart-container, .clients-table').show();
                }
            }

            function showError(message) {
                // You can implement a toast notification or alert here
                alert(message);
            }



            // Country breakdown modal functions
            function showCountryBreakdown() {
                if (countryBreakdownData.length === 0) {
                    alert('No country breakdown data available.');
                    return;
                }
                
                $('#modalClientName').text('Trademark Distribution by Country');
                updateCountryBreakdownModal();
                $('#countryBreakdownModal').modal('show');
            }

            function showClientCountryBreakdown(clientId, clientName) {
                // Show loading
                $('#modalClientName').text(`Loading data for ${clientName}...`);
                $('#countryBreakdownModal').modal('show');
                
                // Fetch client-specific country breakdown
                $.ajax({
                    url: '{{ route("clients.country-analysis-data") }}',
                    method: 'GET',
                    data: {
                        client_id: clientId,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success && response.client_breakdown) {
                            $('#modalClientName').text(`${clientName} - Trademark Distribution by Country`);
                            updateClientCountryBreakdownModal(response.client_breakdown);
                        } else {
                            alert('No data available for this client.');
                            $('#countryBreakdownModal').modal('hide');
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('Failed to load client data. Please try again.');
                        $('#countryBreakdownModal').modal('hide');
                    }
                });
            }

            function updateCountryBreakdownModal() {
                const gccCountries = countryBreakdownData.filter(country => country.category === 'GCC');
                const otherCountries = countryBreakdownData.filter(country => country.category === 'Other');
                
                // Update GCC countries list
                const gccList = $('#gccCountriesList');
                gccList.empty();
                
                if (gccCountries.length === 0) {
                    gccList.html('<p class="text-muted">No GCC trademarks found</p>');
                } else {
                    gccCountries.forEach(country => {
                        const countryItem = `
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                <div>
                                    <strong>${country.country_name}</strong>
                                    <span class="badge bg-light text-dark ms-2">${country.country_code}</span>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-warning text-dark me-2">${country.trademark_count}</span>
                                    <small class="text-muted">${country.percentage}%</small>
                                </div>
                            </div>
                        `;
                        gccList.append(countryItem);
                    });
                }
                
                // Update Other countries list
                const otherList = $('#otherCountriesList');
                otherList.empty();
                
                if (otherCountries.length === 0) {
                    otherList.html('<p class="text-muted">No other country trademarks found</p>');
                } else {
                    otherCountries.forEach(country => {
                        const countryItem = `
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                <div>
                                    <strong>${country.country_name}</strong>
                                    <span class="badge bg-light text-dark ms-2">${country.country_code}</span>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-info text-white me-2">${country.trademark_count}</span>
                                    <small class="text-muted">${country.percentage}%</small>
                                </div>
                            </div>
                        `;
                        otherList.append(countryItem);
                    });
                }
                
                // Update summary cards
                const totalTrademarks = countryBreakdownData.reduce((sum, country) => sum + parseInt(country.trademark_count), 0);
                const gccTrademarks = gccCountries.reduce((sum, country) => sum + parseInt(country.trademark_count), 0);
                const otherTrademarks = otherCountries.reduce((sum, country) => sum + parseInt(country.trademark_count), 0);
                
                $('#modalTotalTrademarks').text(totalTrademarks);
                $('#modalGccTrademarks').text(gccTrademarks);
                $('#modalOtherTrademarks').text(otherTrademarks);
            }

            function updateClientCountryBreakdownModal(clientBreakdown) {
                const gccCountries = clientBreakdown.filter(country => country.category === 'GCC');
                const otherCountries = clientBreakdown.filter(country => country.category === 'Other');
                
                // Update GCC countries list
                const gccList = $('#gccCountriesList');
                gccList.empty();
                
                if (gccCountries.length === 0) {
                    gccList.html('<p class="text-muted">No GCC trademarks found</p>');
                } else {
                    gccCountries.forEach(country => {
                        const countryItem = `
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded country-item">
                                <div>
                                    <strong>${country.country_name}</strong>
                                    <span class="badge bg-light text-dark ms-2">${country.country_code}</span>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-warning text-dark me-2">${country.trademark_count}</span>
                                    <small class="text-muted">${country.percentage}%</small>
                                </div>
                            </div>
                        `;
                        gccList.append(countryItem);
                    });
                }
                
                // Update Other countries list
                const otherList = $('#otherCountriesList');
                otherList.empty();
                
                if (otherCountries.length === 0) {
                    otherList.html('<p class="text-muted">No other country trademarks found</p>');
                } else {
                    otherCountries.forEach(country => {
                        const countryItem = `
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded country-item">
                                <div>
                                    <strong>${country.country_name}</strong>
                                    <span class="badge bg-light text-dark ms-2">${country.country_code}</span>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-info text-white me-2">${country.trademark_count}</span>
                                    <small class="text-muted">${country.percentage}%</small>
                                </div>
                            </div>
                        `;
                        otherList.append(countryItem);
                    });
                }
                
                // Update summary cards
                const totalTrademarks = clientBreakdown.reduce((sum, country) => sum + parseInt(country.trademark_count), 0);
                const gccTrademarks = gccCountries.reduce((sum, country) => sum + parseInt(country.trademark_count), 0);
                const otherTrademarks = otherCountries.reduce((sum, country) => sum + parseInt(country.trademark_count), 0);
                
                $('#modalTotalTrademarks').text(totalTrademarks);
                $('#modalGccTrademarks').text(gccTrademarks);
                $('#modalOtherTrademarks').text(otherTrademarks);
            }

            // Make exportCountryBreakdown globally accessible
            window.exportCountryBreakdown = function(format = 'csv') {
                // Get current data (either from overall breakdown or client-specific)
                let dataToExport = countryBreakdownData;
                let fileName = 'country_breakdown';
                
                // Check if we're in client-specific mode
                const modalTitle = $('#modalClientName').text();
                
                if (modalTitle.includes(' - ')) {
                    const clientName = modalTitle.split(' - ')[0];
                    fileName = clientName.replace(/[^a-zA-Z0-9]/g, '_').toLowerCase() + '_country_breakdown';
                    // Use the data from the modal display
                    dataToExport = getCurrentModalData();
                }
                
                if (!dataToExport || dataToExport.length === 0) {
                    alert('No data to export.');
                    return;
                }
                
                switch(format) {
                    case 'excel':
                        exportToExcel(dataToExport, fileName);
                        break;
                    case 'pdf':
                        exportToPDF(dataToExport, fileName, modalTitle);
                        break;
                    case 'csv':
                    default:
                        exportToCSV(dataToExport, fileName);
                        break;
                }
            };

            function getCurrentModalData() {
                // Extract data from the modal display
                const gccCountries = [];
                const otherCountries = [];
                
                $('#gccCountriesList .d-flex').each(function() {
                    const $this = $(this);
                    const countryName = $this.find('strong').text();
                    const countryCode = $this.find('.badge').text();
                    const trademarkCount = parseInt($this.find('.badge.bg-warning').text());
                    const percentage = parseFloat($this.find('small').text().replace('%', ''));
                    
                    gccCountries.push({
                        country_name: countryName,
                        country_code: countryCode,
                        trademark_count: trademarkCount,
                        percentage: percentage,
                        category: 'GCC'
                    });
                });
                
                $('#otherCountriesList .d-flex').each(function() {
                    const $this = $(this);
                    const countryName = $this.find('strong').text();
                    const countryCode = $this.find('.badge').text();
                    const trademarkCount = parseInt($this.find('.badge.bg-info').text());
                    const percentage = parseFloat($this.find('small').text().replace('%', ''));
                    
                    otherCountries.push({
                        country_name: countryName,
                        country_code: countryCode,
                        trademark_count: trademarkCount,
                        percentage: percentage,
                        category: 'Other'
                    });
                });
                
                return [...gccCountries, ...otherCountries];
            }

            window.exportToCSV = function(data, fileName) {
                if (!data || data.length === 0) {
                    alert('No data to export');
                    return;
                }
                
                try {
                    let csvContent = "Country,Code,Category,Trademark Count,Percentage\n";
                    data.forEach(country => {
                        csvContent += `"${country.country_name}","${country.country_code}","${country.category}","${country.trademark_count}","${country.percentage}%"\n`;
                    });
                    
                    // Create and download file
                    const element = document.createElement('a');
                    const file = new Blob([csvContent], {type: 'text/csv'});
                    element.href = URL.createObjectURL(file);
                    element.download = `${fileName}.csv`;
                    document.body.appendChild(element);
                    element.click();
                    document.body.removeChild(element);
                } catch (error) {
                    alert('Error exporting CSV: ' + error.message);
                }
            };

            window.exportToExcel = function(data, fileName) {
                try {
                    // Check if XLSX is available
                    if (typeof XLSX === 'undefined') {
                        throw new Error('XLSX library not loaded');
                    }
                    
                    // Prepare data for Excel
                    const excelData = [
                        ['Country', 'Code', 'Category', 'Trademark Count', 'Percentage']
                    ];
                    
                    data.forEach(country => {
                        excelData.push([
                            country.country_name,
                            country.country_code,
                            country.category,
                            country.trademark_count,
                            `${country.percentage}%`
                        ]);
                    });
                    
                    // Create workbook
                    const wb = XLSX.utils.book_new();
                    const ws = XLSX.utils.aoa_to_sheet(excelData);
                    
                    // Set column widths
                    ws['!cols'] = [
                        { width: 20 }, // Country
                        { width: 10 }, // Code
                        { width: 15 }, // Category
                        { width: 15 }, // Count
                        { width: 12 }  // Percentage
                    ];
                    
                    XLSX.utils.book_append_sheet(wb, ws, 'Country Breakdown');
                    XLSX.writeFile(wb, `${fileName}.xlsx`);
                } catch (error) {
                    alert('Error exporting Excel: ' + error.message);
                }
            };

            window.exportToPDF = function(data, fileName, title) {
                try {
                    // Check if jsPDF is available
                    if (typeof window.jspdf === 'undefined') {
                        throw new Error('jsPDF library not loaded');
                    }
                    
                    const { jsPDF } = window.jspdf;
                    const doc = new jsPDF();
                
                // Add title
                doc.setFontSize(16);
                doc.text(title || 'Trademark Distribution by Country', 14, 22);
                
                // Add date
                doc.setFontSize(10);
                doc.text(`Generated on: ${new Date().toLocaleDateString()}`, 14, 30);
                
                // Prepare table data
                const tableData = data.map(country => [
                    country.country_name,
                    country.country_code,
                    country.category,
                    country.trademark_count.toString(),
                    `${country.percentage}%`
                ]);
                
                // Add table
                doc.autoTable({
                    head: [['Country', 'Code', 'Category', 'Trademark Count', 'Percentage']],
                    body: tableData,
                    startY: 40,
                    styles: {
                        fontSize: 10,
                        cellPadding: 3
                    },
                    headStyles: {
                        fillColor: [52, 144, 220],
                        textColor: 255,
                        fontStyle: 'bold'
                    },
                    alternateRowStyles: {
                        fillColor: [245, 245, 245]
                    },
                    columnStyles: {
                        0: { cellWidth: 40 }, // Country
                        1: { cellWidth: 15 }, // Code
                        2: { cellWidth: 25 }, // Category
                        3: { cellWidth: 25 }, // Count
                        4: { cellWidth: 20 }  // Percentage
                    }
                });
                
                // Add summary
                const finalY = doc.lastAutoTable.finalY + 10;
                doc.setFontSize(12);
                doc.text('Summary:', 14, finalY);
                
                const totalTrademarks = data.reduce((sum, country) => sum + country.trademark_count, 0);
                const gccTrademarks = data.filter(c => c.category === 'GCC').reduce((sum, country) => sum + country.trademark_count, 0);
                const otherTrademarks = data.filter(c => c.category === 'Other').reduce((sum, country) => sum + country.trademark_count, 0);
                
                doc.setFontSize(10);
                doc.text(`Total Trademarks: ${totalTrademarks}`, 14, finalY + 10);
                doc.text(`GCC Trademarks: ${gccTrademarks}`, 14, finalY + 20);
                doc.text(`Other Countries: ${otherTrademarks}`, 14, finalY + 30);
                
                doc.save(`${fileName}.pdf`);
                } catch (error) {
                    alert('Error exporting PDF: ' + error.message);
                }
            };

            // Export functions for clients table
            function exportClientsTable(format = 'csv') {
                if (!currentClientsData || currentClientsData.length === 0) {
                    alert('No data to export. Please load the table first.');
                    return;
                }

                const selectedCountry = $('#countrySelect option:selected').text();
                const countryName = selectedCountry === 'All Countries' ? 'all_countries' : selectedCountry.replace(/[^a-zA-Z0-9]/g, '_').toLowerCase();
                const fileName = `clients_by_country_${countryName}_${new Date().toISOString().split('T')[0]}`;

                switch(format) {
                    case 'excel':
                        exportClientsToExcel(currentClientsData, fileName);
                        break;
                    case 'pdf':
                        exportClientsToPDF(currentClientsData, fileName, selectedCountry);
                        break;
                    case 'csv':
                    default:
                        exportClientsToCSV(currentClientsData, fileName);
                        break;
                }
            }

            function exportClientsToCSV(data, fileName) {
                try {
                    let csvContent = "Client Name,Country Code,Country Name,Total Trademarks,GCC Trademarks,Other Countries\n";
                    data.forEach(client => {
                        const clientName = (client.client_name || '').replace(/"/g, '""');
                        const countryCode = client.country_code || '';
                        const countryName = (client.country_name || '').replace(/"/g, '""');
                        csvContent += `"${clientName}","${countryCode}","${countryName}","${client.total_trademarks}","${client.gcc_trademarks}","${client.other_trademarks}"\n`;
                    });
                    
                    const element = document.createElement('a');
                    const file = new Blob([csvContent], {type: 'text/csv;charset=utf-8;'});
                    element.href = URL.createObjectURL(file);
                    element.download = `${fileName}.csv`;
                    document.body.appendChild(element);
                    element.click();
                    document.body.removeChild(element);
                } catch (error) {
                    alert('Error exporting CSV: ' + error.message);
                }
            }

            function exportClientsToExcel(data, fileName) {
                try {
                    if (typeof XLSX === 'undefined') {
                        throw new Error('XLSX library not loaded');
                    }
                    
                    const excelData = [
                        ['Client Name', 'Country Code', 'Country Name', 'Total Trademarks', 'GCC Trademarks', 'Other Countries']
                    ];
                    
                    data.forEach(client => {
                        excelData.push([
                            client.client_name || '',
                            client.country_code || '',
                            client.country_name || '',
                            client.total_trademarks || 0,
                            client.gcc_trademarks || 0,
                            client.other_trademarks || 0
                        ]);
                    });
                    
                    const wb = XLSX.utils.book_new();
                    const ws = XLSX.utils.aoa_to_sheet(excelData);
                    
                    ws['!cols'] = [
                        { width: 30 }, // Client Name
                        { width: 12 }, // Country Code
                        { width: 25 }, // Country Name
                        { width: 18 }, // Total Trademarks
                        { width: 18 }, // GCC Trademarks
                        { width: 18 }  // Other Countries
                    ];
                    
                    XLSX.utils.book_append_sheet(wb, ws, 'Clients by Country');
                    XLSX.writeFile(wb, `${fileName}.xlsx`);
                } catch (error) {
                    alert('Error exporting Excel: ' + error.message);
                }
            }

            function exportClientsToPDF(data, fileName, countryFilter) {
                try {
                    if (typeof window.jspdf === 'undefined') {
                        throw new Error('jsPDF library not loaded');
                    }
                    
                    const { jsPDF } = window.jspdf;
                    const doc = new jsPDF();
                
                    // Add title
                    doc.setFontSize(16);
                    doc.text('Clients by Country', 14, 22);
                    
                    // Add filter info
                    doc.setFontSize(10);
                    doc.text(`Country Filter: ${countryFilter}`, 14, 30);
                    doc.text(`Generated on: ${new Date().toLocaleDateString()}`, 14, 36);
                    
                    // Prepare table data
                    const tableData = data.map(client => [
                        (client.client_name || '').substring(0, 30), // Truncate long names
                        client.country_code || '',
                        (client.country_name || '').substring(0, 25),
                        (client.total_trademarks || 0).toString(),
                        (client.gcc_trademarks || 0).toString(),
                        (client.other_trademarks || 0).toString()
                    ]);
                    
                    // Add table
                    doc.autoTable({
                        head: [['Client Name', 'Country Code', 'Country Name', 'Total', 'GCC', 'Other']],
                        body: tableData,
                        startY: 45,
                        styles: {
                            fontSize: 9,
                            cellPadding: 2
                        },
                        headStyles: {
                            fillColor: [14, 165, 233],
                            textColor: 255,
                            fontStyle: 'bold'
                        },
                        alternateRowStyles: {
                            fillColor: [245, 245, 245]
                        },
                        columnStyles: {
                            0: { cellWidth: 50 }, // Client Name
                            1: { cellWidth: 20 }, // Country Code
                            2: { cellWidth: 40 }, // Country Name
                            3: { cellWidth: 18 }, // Total
                            4: { cellWidth: 18 }, // GCC
                            5: { cellWidth: 18 }  // Other
                        }
                    });
                    
                    // Add summary
                    const finalY = doc.lastAutoTable.finalY + 10;
                    doc.setFontSize(12);
                    doc.text('Summary:', 14, finalY);
                    
                    const totalClients = data.length;
                    const totalTrademarks = data.reduce((sum, client) => sum + (parseInt(client.total_trademarks) || 0), 0);
                    const totalGcc = data.reduce((sum, client) => sum + (parseInt(client.gcc_trademarks) || 0), 0);
                    const totalOther = data.reduce((sum, client) => sum + (parseInt(client.other_trademarks) || 0), 0);
                    
                    doc.setFontSize(10);
                    doc.text(`Total Clients: ${totalClients}`, 14, finalY + 10);
                    doc.text(`Total Trademarks: ${totalTrademarks}`, 14, finalY + 20);
                    doc.text(`GCC Trademarks: ${totalGcc}`, 14, finalY + 30);
                    doc.text(`Other Countries: ${totalOther}`, 14, finalY + 40);
                    
                    doc.save(`${fileName}.pdf`);
                } catch (error) {
                    alert('Error exporting PDF: ' + error.message);
                }
            }
        });
    </script>
</body>
</html>
