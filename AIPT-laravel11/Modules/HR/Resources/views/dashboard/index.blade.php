@extends('hr::layouts.app')

@section('page-title', 'HR Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Welcome back, {{ auth()->user()->name ?? 'User' }}!</h1>
                <p class="text-blue-100 mt-2">Here's what's happening in your HR department today.</p>
            </div>
            <div class="text-right">
                <p class="text-2xl font-bold">{{ now()->format('l, F j, Y') }}</p>
                <p class="text-blue-100">{{ now()->format('g:i A') }}</p>
            </div>
        </div>
    </div>

    <!-- Role-based Dashboard Content -->
    @if(auth()->user()->hasRole('hr-team'))
        @include('hr::dashboard.hr-team')
    @elseif(auth()->user()->hasRole('manager'))
        @include('hr::dashboard.manager')
    @else
        @include('hr::dashboard.employee')
    @endif

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-user-plus text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Add Employee</h3>
                    <p class="text-gray-600">Register new employee</p>
                </div>
            </div>
            <a href="{{ route('hr.employees.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700">
                Get Started
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-calendar-check text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Leave Requests</h3>
                    <p class="text-gray-600">Review pending requests</p>
                </div>
            </div>
            <a href="{{ route('hr.leaves.index') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700">
                View All
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                    <i class="fas fa-chart-bar text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Reports</h3>
                    <p class="text-gray-600">Generate HR reports</p>
                </div>
            </div>
            <a href="{{ route('hr.reports.index') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-purple-600 text-white text-sm font-medium rounded-md hover:bg-purple-700">
                View Reports
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-orange-100 text-orange-600">
                    <i class="fas fa-cog text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Settings</h3>
                    <p class="text-gray-600">Configure HR module</p>
                </div>
            </div>
            <a href="{{ route('hr.leave-types.index') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-orange-600 text-white text-sm font-medium rounded-md hover:bg-orange-700">
                Configure
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Recent Activity</h3>
        </div>
        <div class="p-6">
            <div class="space-y-4">
                @forelse($recentActivities ?? [] as $activity)
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                                <i class="fas fa-info text-blue-600 text-sm"></i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-900">{{ $activity->description }}</p>
                            <p class="text-sm text-gray-500">{{ $activity->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8">
                        <i class="fas fa-inbox text-gray-400 text-4xl mb-4"></i>
                        <p class="text-gray-500">No recent activity</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-refresh dashboard data every 5 minutes
    setInterval(function() {
        // You can add AJAX calls here to refresh dashboard data
        console.log('Refreshing dashboard data...');
    }, 300000);
</script>
@endpush

