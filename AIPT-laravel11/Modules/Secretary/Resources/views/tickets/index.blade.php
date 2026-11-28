@extends('secretary::layouts.master')

@section('title', 'Tickets Management')
@section('page-title', 'Tickets')

@section('breadcrumbs')
<li class="breadcrumb-item active">Tickets</li>
@endsection

@push('styles')
<style>
    .ticket-mobile-card {
        border: 1px solid #e9ecef;
        border-radius: 12px;
        background: #fff;
        padding: 0.9rem 1rem;
        margin-bottom: 0.75rem;
    }
    .ticket-mobile-number {
        font-weight: 700;
        color: #1e3a5f;
    }
    .ticket-mobile-title {
        display: block;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1.35;
        margin: 0.35rem 0;
        overflow-wrap: anywhere;
        color: #212529;
    }
    .ticket-mobile-meta {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
        color: #6c757d;
        font-size: 0.85rem;
        margin-bottom: 0.75rem;
    }
    .ticket-mobile-actions .btn-group {
        display: flex;
        width: 100%;
    }
    .ticket-mobile-actions .btn {
        flex: 1;
        min-height: 44px;
    }
    @media (max-width: 991.98px) {
        .tickets-table-desktop { display: none !important; }
        .ticket-mobile-list { display: block; }
    }
    @media (min-width: 992px) {
        .ticket-mobile-list { display: none !important; }
    }
    @media (max-width: 575.98px) {
        .tickets-index-card > .card-header .card-tools {
            float: none;
            margin: 0.75rem 0 0;
        }
        .tickets-index-card > .card-header .card-tools .btn {
            display: block;
            width: 100%;
        }
        .filter-card { padding: 0.75rem; }
        #filter-form .filter-actions {
            flex-direction: column;
        }
        #filter-form .filter-actions .btn {
            width: 100%;
            margin-right: 0 !important;
            margin-bottom: 0.5rem;
        }
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card secretary-card tickets-index-card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-ticket-alt mr-2"></i>
                    Tickets Management
                </h3>
                <div class="card-tools">
                    <a href="{{ route('secretary.tickets.create') }}" class="btn btn-primary btn-secretary">
                        <i class="fas fa-plus mr-1"></i>
                        Create New Ticket
                    </a>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="card-body">
                <div class="filter-card">
                    <form method="GET" action="{{ route('secretary.tickets.index') }}" id="filter-form">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="status">Status</label>
                                    <select name="status" id="status" class="form-control select2">
                                        <option value="">All Statuses</option>
                                        <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>Open</option>
                                        <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
                                        <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>Closed</option>
                                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="priority">Priority</label>
                                    <select name="priority" id="priority" class="form-control select2">
                                        <option value="">All Priorities</option>
                                        <option value="low" {{ request('priority') == 'low' ? 'selected' : '' }}>Low</option>
                                        <option value="medium" {{ request('priority') == 'medium' ? 'selected' : '' }}>Medium</option>
                                        <option value="high" {{ request('priority') == 'high' ? 'selected' : '' }}>High</option>
                                        <option value="urgent" {{ request('priority') == 'urgent' ? 'selected' : '' }}>Urgent</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="category">Category</label>
                                    <select name="category" id="category" class="form-control select2">
                                        <option value="">All Categories</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" {{ (string) request('category') === (string) $category->id ? 'selected' : '' }}>
                                                {{ $category->category_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="assigned_to">Assigned To</label>
                                    <select name="assigned_to" id="assigned_to" class="form-control select2">
                                        <option value="">All Users</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}" {{ request('assigned_to') == $user->id ? 'selected' : '' }}>
                                                {{ $user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="created_from">Created from</label>
                                    <input type="date" name="created_from" id="created_from" class="form-control"
                                           value="{{ request('created_from') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="created_to">Created to</label>
                                    <input type="date" name="created_to" id="created_to" class="form-control"
                                           value="{{ request('created_to') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="client">{{ __('Client') }}</label>
                                    <select name="client" id="client" class="form-control select2"
                                            data-ajax-url="{{ route('secretary.tickets.lookups.prep_clients') }}">
                                        @if(request('client'))
                                            <option value="{{ request('client') }}" selected>{{ request('client') }}</option>
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="agent">{{ __('Agent') }}</label>
                                    <select name="agent" id="agent" class="form-control select2"
                                            data-ajax-url="{{ route('secretary.tickets.lookups.prep_agents') }}">
                                        @if(request('agent'))
                                            <option value="{{ request('agent') }}" selected>{{ request('agent') }}</option>
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="created_by">Created By</label>
                                    <select name="created_by" id="created_by" class="form-control select2">
                                        <option value="">All Users</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}" {{ request('created_by') == $user->id ? 'selected' : '' }}>
                                                {{ $user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3 d-flex align-items-end">
                                <div class="form-group mb-0">
                                    <div class="form-check">
                                        <input type="checkbox" name="overdue" id="overdue" class="form-check-input" value="1" {{ request('overdue') ? 'checked' : '' }}>
                                        <label for="overdue" class="form-check-label">Overdue only</label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="search">Search</label>
                                    <input type="text" name="search" id="search" class="form-control" 
                                           placeholder="Search by title, ticket number, or description..." 
                                           value="{{ request('search') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="country">{{ __('Country') }}</label>
                                    <select name="country" id="country" class="form-control select2"
                                            data-ajax-url="{{ route('secretary.tickets.lookups.prep_countries') }}">
                                        @if(request('country'))
                                            <option value="{{ request('country') }}" selected>{{ request('country') }}</option>
                                        @endif
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <div class="d-flex filter-actions">
                                        <button type="submit" class="btn btn-primary btn-secretary mr-2">
                                            <i class="fas fa-search mr-1"></i>
                                            Filter
                                        </button>
                                        <a href="{{ route('secretary.tickets.index') }}" class="btn btn-secondary btn-secretary">
                                            <i class="fas fa-times mr-1"></i>
                                            Clear
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                
                <div class="ticket-mobile-list" id="ticket-mobile-list"></div>

                <!-- Tickets Table -->
                <div class="table-responsive tickets-table-desktop">
                    <table class="table table-bordered table-striped data-table">
                        <thead>
                            <tr>
                                <th>Ticket #</th>
                                <th>Title</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Creator</th>
                                <th>Assigned To</th>
                                <th>Department</th>
                                <th>Due Date</th>
                                <th>Days Open</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- AJAX will populate this -->
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="pagination"></div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions Modal -->
<div class="modal fade" id="quickActionsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Quick Actions</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <button class="btn btn-primary btn-block mb-2" onclick="bulkAssign()">
                            <i class="fas fa-user-plus mr-1"></i>
                            Bulk Assign
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button class="btn btn-warning btn-block mb-2" onclick="bulkStatusUpdate()">
                            <i class="fas fa-edit mr-1"></i>
                            Bulk Status Update
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Priority Change Modal -->
<div class="modal fade" id="priorityModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change Priority</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="priorityForm">
                    <input type="hidden" id="ticketId" name="ticket_id">
                    <div class="form-group">
                        <label for="newPriority">Select new priority:</label>
                        <select class="form-control" id="newPriority" name="priority" required>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="priorityReason">Reason for change (optional):</label>
                        <textarea class="form-control" id="priorityReason" name="reason" rows="3" placeholder="Enter reason for priority change..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updatePriority()">Update Priority</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let currentPage = 1;
    let totalPages = 1;
    let isLoading = false;
    
    // Initialize filters from URL query (so links like ?status=open work)
    initFiltersFromUrl();

    // Load tickets on page load
    loadTickets();
    
    // Filter form submission
    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        currentPage = 1;
        loadTickets();
    });

    function initAjaxFilterSelect2(id, placeholder) {
        var $el = $('#' + id);
        if (!$el.length || typeof $el.select2 !== 'function') return;
        var url = $el.data('ajax-url');
        if (!url) return;

        $el.select2({
            placeholder: placeholder || 'All',
            allowClear: true,
            width: '100%',
            ajax: {
                url: url,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term || '', page: params.page || 1 };
                },
                processResults: function (data) { return data; },
                cache: true
            }
        });
    }

    initAjaxFilterSelect2('client', 'All clients');
    initAjaxFilterSelect2('agent', 'All agents');
    initAjaxFilterSelect2('country', 'All countries');

    // Auto-load when filter dropdowns / checkbox change
    $('#status, #priority, #category, #assigned_to, #created_by, #created_from, #created_to, #overdue, #client, #agent, #country').on('change', function() {
        currentPage = 1;
        loadTickets();
    });
    
    // Search input with debounce
    let searchTimeout;
    $('#search').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            currentPage = 1;
            loadTickets();
        }, 500);
    });
    
    // Pagination
    $(document).on('click', '.pagination a', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page && page !== currentPage) {
            currentPage = page;
            loadTickets();
        }
    });
    
    // Auto-refresh every 30 seconds
    setInterval(function() {
        if (!isLoading) {
            loadTickets();
        }
    }, 30000);
    
    function loadTickets() {
        if (isLoading) return;
        
        isLoading = true;
        showLoading();
        
        const filters = {
            page: currentPage,
            status: $('#status').val(),
            priority: $('#priority').val(),
            category: $('#category').val(),
            assigned_to: $('#assigned_to').val(),
            created_by: $('#created_by').val(),
            created_from: $('#created_from').val(),
            created_to: $('#created_to').val(),
            overdue: $('#overdue').is(':checked') ? 1 : '',
            search: $('#search').val(),
            client: $('#client').val(),
            agent: $('#agent').val(),
            country: $('#country').val()
        };

        syncUrl(filters);
        
        $.ajax({
            url: "{{ route('secretary.tickets.index') }}",
            method: 'GET',
            data: filters,
            success: function(response) {
                if (response.data) {
                    renderTickets(response.data);
                    renderPagination(response);
                } else {
                    renderTickets(response);
                }
                hideLoading();
                isLoading = false;
            },
            error: function(xhr) {
                console.error('Error loading tickets:', xhr);
                showAlert('error', 'Failed to load tickets. Please try again.');
                hideLoading();
                isLoading = false;
            }
        });
    }
    
    function escTicketText(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function renderTickets(tickets) {
        const tbody = $('.data-table tbody');
        const cards = $('#ticket-mobile-list');
        tbody.empty();
        cards.empty();
        
        if (tickets.length === 0) {
            tbody.html('<tr><td colspan="10" class="text-center">No tickets found</td></tr>');
            cards.html('<div class="text-center text-muted py-4">No tickets found</div>');
            return;
        }
        
        tickets.forEach(function(ticket) {
            const row = `
                <tr>
                    <td>${escTicketText(ticket.ticket_number || 'N/A')}</td>
                    <td>
                        <a href="/secretary/tickets/${ticket.id}" class="text-primary">
                            ${escTicketText(ticket.title || 'N/A')}
                        </a>
                        ${ticket.is_private ? ' <span class="badge badge-dark">Private</span>' : ''}
                    </td>
                    <td>${getPriorityBadge(ticket.priority)}</td>
                    <td>${getStatusBadge(ticket.status)}</td>
                    <td>${escTicketText(ticket.creator_name || 'N/A')}</td>
                    <td>${escTicketText(ticket.assignee_name || 'Unassigned')}</td>
                    <td>${escTicketText(ticket.department_name || 'N/A')}</td>
                    <td>${ticket.due_date ? formatDate(ticket.due_date) : 'N/A'}</td>
                    <td>${ticket.days_open || '0'} days</td>
                    <td>${getActionButtons(ticket.id)}</td>
                </tr>
            `;
            const card = `
                <article class="ticket-mobile-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <a href="/secretary/tickets/${ticket.id}" class="ticket-mobile-number">${escTicketText(ticket.ticket_number || 'N/A')}</a>
                        <div>${getPriorityBadge(ticket.priority)} ${getStatusBadge(ticket.status)}</div>
                    </div>
                    <a href="/secretary/tickets/${ticket.id}" class="ticket-mobile-title">${escTicketText(ticket.title || 'N/A')}</a>
                    ${ticket.is_private ? '<span class="badge badge-dark">Private</span>' : ''}
                    <div class="ticket-mobile-meta">
                        <span>${escTicketText(ticket.creator_name || 'N/A')}</span>
                        <span>${escTicketText(ticket.assignee_name || 'Unassigned')}</span>
                        <span>${ticket.due_date ? formatDate(ticket.due_date) : 'No due date'} · ${ticket.days_open || '0'} days</span>
                    </div>
                    <div class="ticket-mobile-actions">${getActionButtons(ticket.id)}</div>
                </article>
            `;
            tbody.append(row);
            cards.append(card);
        });
    }
    
    function renderPagination(response) {
        if (response.last_page <= 1) {
            $('.pagination').empty();
            return;
        }
        
        let pagination = '<nav><ul class="pagination">';
        
        // Previous button
        if (response.current_page > 1) {
            pagination += `<li class="page-item"><a class="page-link" href="#" data-page="${response.current_page - 1}">Previous</a></li>`;
        }
        
        // Page numbers
        for (let i = 1; i <= response.last_page; i++) {
            const activeClass = i === response.current_page ? 'active' : '';
            pagination += `<li class="page-item ${activeClass}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
        }
        
        // Next button
        if (response.current_page < response.last_page) {
            pagination += `<li class="page-item"><a class="page-link" href="#" data-page="${response.current_page + 1}">Next</a></li>`;
        }
        
        pagination += '</ul></nav>';
        $('.pagination').html(pagination);
    }
    
    function getPriorityBadge(priority) {
        const colors = {
            'urgent': 'danger',
            'high': 'warning',
            'medium': 'info',
            'low': 'secondary'
        };
        const color = colors[priority] || 'secondary';
        return `<span class="badge badge-${color}">${priority ? priority.charAt(0).toUpperCase() + priority.slice(1) : 'N/A'}</span>`;
    }
    
    function getStatusBadge(status) {
        const colors = {
            'open': 'primary',
            'in_progress': 'info',
            'pending': 'warning',
            'resolved': 'success',
            'closed': 'secondary',
            'cancelled': 'danger'
        };
        const color = colors[status] || 'secondary';
        const displayStatus = status ? status.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) : 'N/A';
        return `<span class="badge badge-${color}">${displayStatus}</span>`;
    }
    
    function getActionButtons(ticketId) {
        return `
            <div class="btn-group" role="group">
                <a href="/secretary/tickets/${ticketId}" class="btn btn-sm btn-info" title="View">
                    <i class="fas fa-eye"></i>
                </a>
                <a href="/secretary/tickets/${ticketId}/edit" class="btn btn-sm btn-primary" title="Edit">
                    <i class="fas fa-edit"></i>
                </a>
                <button type="button" class="btn btn-sm btn-warning" onclick="showPriorityModal(${ticketId})" title="Change Priority">
                    <i class="fas fa-exclamation-triangle"></i>
                </button>
                <button type="button" class="btn btn-sm btn-danger" onclick="deleteTicket(${ticketId})" title="Delete">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
    }
    
    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString();
    }
    
    function showLoading() {
        $('.data-table tbody').html('<tr><td colspan="10" class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>');
        $('#ticket-mobile-list').html('<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
    }
    
    function hideLoading() {
        // Loading will be replaced by actual data
    }

    function initFiltersFromUrl() {
        const params = new URLSearchParams(window.location.search);
        const page = parseInt(params.get('page') || '1', 10);
        currentPage = Number.isFinite(page) && page > 0 ? page : 1;

        const setIfPresent = (id, key) => {
            if (params.has(key)) {
                const val = params.get(key);
                $(id).val(val).trigger('change.select2');
            }
        };

        setIfPresent('#status', 'status');
        setIfPresent('#priority', 'priority');
        setIfPresent('#category', 'category');
        setIfPresent('#assigned_to', 'assigned_to');
        setIfPresent('#created_by', 'created_by');
        if (params.has('created_from')) {
            $('#created_from').val(params.get('created_from'));
        }
        if (params.has('created_to')) {
            $('#created_to').val(params.get('created_to'));
        }

        // client/agent/country are select2 AJAX; server-rendered <option selected> already covers initial display.

        if (params.get('overdue') === '1' || params.get('overdue') === 'true') {
            $('#overdue').prop('checked', true);
        }

        if (params.has('search')) {
            $('#search').val(params.get('search') || '');
        }
    }

    function syncUrl(filters) {
        const params = new URLSearchParams();
        Object.entries(filters).forEach(([k, v]) => {
            if (v === null || v === undefined) return;
            if (v === '') return;
            if (k === 'page' && (v === 1 || v === '1')) return;
            params.set(k, String(v));
        });
        const newUrl = `${window.location.pathname}${params.toString() ? '?' + params.toString() : ''}`;
        window.history.replaceState({}, '', newUrl);
    }

    // Make reload callable from other scripts (priority update, delete)
    window.reloadSecretaryTickets = loadTickets;
});

// Priority change functions
function showPriorityModal(ticketId = null) {
    if (ticketId) {
        $('#ticketId').val(ticketId);
    }
    $('#priorityModal').modal('show');
}

function updatePriority() {
    const ticketId = $('#ticketId').val();
    const newPriority = $('#newPriority').val();
    const reason = $('#priorityReason').val();
    
    if (!ticketId || !newPriority) {
        showAlert('error', 'Please select a ticket and priority.');
        return;
    }
    
    $.ajax({
        url: `/secretary/tickets/${ticketId}/priority`,
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            priority: newPriority,
            reason: reason
        },
        success: function(response) {
            if (response.success) {
                $('#priorityModal').modal('hide');
                showAlert('success', response.message);
                if (typeof window.reloadSecretaryTickets === 'function') {
                    window.reloadSecretaryTickets();
                }
            } else {
                showAlert('error', response.message);
            }
        },
        error: function(xhr) {
            console.error('Error updating priority:', xhr);
            showAlert('error', 'Failed to update priority. Please try again.');
        }
    });
}

function deleteTicket(ticketId) {
    if (confirm('Are you sure you want to delete this ticket?')) {
        $.ajax({
            url: "{{ route('secretary.tickets.index') }}/" + ticketId,
            type: 'DELETE',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    if (typeof window.reloadSecretaryTickets === 'function') {
                        window.reloadSecretaryTickets();
                    }
                    showAlert('success', response.message);
                } else {
                    showAlert('error', response.message);
                }
            },
            error: function() {
                showAlert('error', 'An error occurred while deleting the ticket.');
            }
        });
    }
}

function showAlert(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    
    const alert = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="fas ${icon} mr-2"></i>
            ${message}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    `;
    
    $('.content').prepend(alert);
    
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
}
</script>
@endpush
