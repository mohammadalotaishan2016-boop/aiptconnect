/**
 * HR Module JavaScript
 * Common functionality for the HR module
 */

(function() {
    'use strict';

    // HR Module Namespace
    window.HRModule = {
        // Initialize the module
        init: function() {
            this.initSidebar();
            this.initModals();
            this.initForms();
            this.initTables();
            this.initNotifications();
            this.initDatePickers();
            this.initSelect2();
            this.initCharts();
        },

        // Initialize sidebar functionality
        initSidebar: function() {
            const sidebarToggle = document.querySelector('.navbar-toggler');
            const sidebar = document.querySelector('.sidebar');

            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('show');
                });

                // Close sidebar when clicking outside on mobile
                document.addEventListener('click', function(e) {
                    if (window.innerWidth <= 768) {
                        if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                            sidebar.classList.remove('show');
                        }
                    }
                });
            }

            // Highlight active menu item
            const currentPath = window.location.pathname;
            const menuItems = document.querySelectorAll('.sidebar .nav-link');

            menuItems.forEach(function(item) {
                const href = item.getAttribute('href');
                if (href && currentPath.includes(href.replace('/hr', ''))) {
                    item.classList.add('active');
                }
            });
        },

        // Initialize modal functionality
        initModals: function() {
            // Auto-hide alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });

            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Initialize popovers
            const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
            popoverTriggerList.map(function(popoverTriggerEl) {
                return new bootstrap.Popover(popoverTriggerEl);
            });
        },

        // Initialize form functionality
        initForms: function() {
            // Form validation
            const forms = document.querySelectorAll('.needs-validation');
            forms.forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                });
            });

            // Auto-save forms
            const autoSaveForms = document.querySelectorAll('.auto-save');
            autoSaveForms.forEach(function(form) {
                const inputs = form.querySelectorAll('input, select, textarea');
                inputs.forEach(function(input) {
                    input.addEventListener('change', function() {
                        HRModule.autoSaveForm(form);
                    });
                });
            });

            // File upload preview
            const fileInputs = document.querySelectorAll('input[type="file"]');
            fileInputs.forEach(function(input) {
                input.addEventListener('change', function() {
                    HRModule.previewFile(this);
                });
            });
        },

        // Initialize table functionality
        initTables: function() {
            // Sortable tables
            const sortableTables = document.querySelectorAll('.table-sortable');
            sortableTables.forEach(function(table) {
                HRModule.makeTableSortable(table);
            });

            // Searchable tables
            const searchableTables = document.querySelectorAll('.table-searchable');
            searchableTables.forEach(function(table) {
                HRModule.makeTableSearchable(table);
            });

            // Exportable tables
            const exportableTables = document.querySelectorAll('.table-exportable');
            exportableTables.forEach(function(table) {
                HRModule.makeTableExportable(table);
            });
        },

        // Initialize notification system
        initNotifications: function() {
            // Show notification
            window.showNotification = function(message, type = 'info', duration = 5000) {
                const notification = document.createElement('div');
                notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
                notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
                notification.innerHTML = `
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;

                document.body.appendChild(notification);

                // Auto-remove after duration
                setTimeout(function() {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, duration);

                return notification;
            };

            // Success notification
            window.showSuccess = function(message) {
                return showNotification(message, 'success');
            };

            // Error notification
            window.showError = function(message) {
                return showNotification(message, 'danger');
            };

            // Warning notification
            window.showWarning = function(message) {
                return showNotification(message, 'warning');
            };

            // Info notification
            window.showInfo = function(message) {
                return showNotification(message, 'info');
            };
        },

        // Initialize date pickers
        initDatePickers: function() {
            // Initialize flatpickr if available
            if (typeof flatpickr !== 'undefined') {
                const dateInputs = document.querySelectorAll('input[type="date"], .date-picker');
                dateInputs.forEach(function(input) {
                    flatpickr(input, {
                        dateFormat: 'Y-m-d',
                        allowInput: true,
                        clickOpens: true
                    });
                });
            }
        },

        // Initialize Select2 if available
        initSelect2: function() {
            if (typeof $ !== 'undefined' && $.fn.select2) {
                $('.select2').select2({
                    theme: 'bootstrap-5',
                    width: '100%'
                });
            }
        },

        // Initialize charts if available
        initCharts: function() {
            // Chart.js integration
            if (typeof Chart !== 'undefined') {
                HRModule.initChartJS();
            }

            // ApexCharts integration
            if (typeof ApexCharts !== 'undefined') {
                HRModule.initApexCharts();
            }
        },

        // Auto-save form data
        autoSaveForm: function(form) {
            const formData = new FormData(form);
            const data = {};
            
            for (let [key, value] of formData.entries()) {
                data[key] = value;
            }

            // Save to localStorage
            const formId = form.id || 'form_' + Math.random().toString(36).substr(2, 9);
            localStorage.setItem('hr_form_' + formId, JSON.stringify(data));

            // Show auto-save indicator
            HRModule.showAutoSaveIndicator(form);
        },

        // Show auto-save indicator
        showAutoSaveIndicator: function(form) {
            let indicator = form.querySelector('.auto-save-indicator');
            
            if (!indicator) {
                indicator = document.createElement('div');
                indicator.className = 'auto-save-indicator text-muted small mt-2';
                form.appendChild(indicator);
            }

            indicator.textContent = 'Auto-saved at ' + new Date().toLocaleTimeString();
            indicator.style.opacity = '1';

            setTimeout(function() {
                indicator.style.opacity = '0.5';
            }, 2000);
        },

        // Preview uploaded file
        previewFile: function(input) {
            const file = input.files[0];
            if (!file) return;

            const preview = input.parentNode.querySelector('.file-preview');
            if (!preview) return;

            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="img-thumbnail" style="max-width: 200px;">`;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = `<div class="alert alert-info">File: ${file.name} (${(file.size / 1024).toFixed(2)} KB)</div>`;
            }
        },

        // Make table sortable
        makeTableSortable: function(table) {
            const headers = table.querySelectorAll('th[data-sortable]');
            
            headers.forEach(function(header) {
                header.style.cursor = 'pointer';
                header.addEventListener('click', function() {
                    HRModule.sortTable(table, Array.from(headers).indexOf(this));
                });
            });
        },

        // Sort table by column
        sortTable: function(table, columnIndex) {
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const isAscending = table.getAttribute('data-sort-direction') !== 'asc';

            rows.sort(function(a, b) {
                const aValue = a.cells[columnIndex].textContent.trim();
                const bValue = b.cells[columnIndex].textContent.trim();
                
                if (isAscending) {
                    return aValue.localeCompare(bValue);
                } else {
                    return bValue.localeCompare(aValue);
                }
            });

            // Clear tbody and append sorted rows
            tbody.innerHTML = '';
            rows.forEach(function(row) {
                tbody.appendChild(row);
            });

            // Update sort direction
            table.setAttribute('data-sort-direction', isAscending ? 'asc' : 'desc');
        },

        // Make table searchable
        makeTableSearchable: function(table) {
            const searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.className = 'form-control mb-3';
            searchInput.placeholder = 'Search table...';
            
            table.parentNode.insertBefore(searchInput, table);

            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');

                rows.forEach(function(row) {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            });
        },

        // Make table exportable
        makeTableExportable: function(table) {
            const exportButton = document.createElement('button');
            exportButton.className = 'btn btn-outline-secondary btn-sm mb-3';
            exportButton.textContent = 'Export CSV';
            
            table.parentNode.insertBefore(exportButton, table);

            exportButton.addEventListener('click', function() {
                HRModule.exportTableToCSV(table);
            });
        },

        // Export table to CSV
        exportTableToCSV: function(table) {
            const rows = Array.from(table.querySelectorAll('tr'));
            let csv = [];

            rows.forEach(function(row) {
                const cols = Array.from(row.querySelectorAll('td, th'));
                const rowData = cols.map(function(col) {
                    return '"' + col.textContent.replace(/"/g, '""') + '"';
                });
                csv.push(rowData.join(','));
            });

            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            
            if (link.download !== undefined) {
                const url = URL.createObjectURL(blob);
                link.setAttribute('href', url);
                link.setAttribute('download', 'table_export.csv');
                link.style.visibility = 'hidden';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        },

        // Initialize Chart.js
        initChartJS: function() {
            // Common chart configurations
            Chart.defaults.color = '#6c757d';
            Chart.defaults.font.family = 'inherit';
        },

        // Initialize ApexCharts
        initApexCharts: function() {
            // Common ApexCharts configurations
            Apex.theme = {
                mode: 'light',
                palette: 'palette1'
            };
        },

        // Utility function to format currency
        formatCurrency: function(amount, currency = 'USD') {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: currency
            }).format(amount);
        },

        // Utility function to format date
        formatDate: function(date, format = 'medium') {
            const d = new Date(date);
            const options = {
                short: { month: 'short', day: 'numeric' },
                medium: { year: 'numeric', month: 'short', day: 'numeric' },
                long: { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }
            };
            
            return d.toLocaleDateString('en-US', options[format] || options.medium);
        },

        // Utility function to format file size
        formatFileSize: function(bytes) {
            if (bytes === 0) return '0 Bytes';
            
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },

        // Utility function to debounce
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        // Utility function to throttle
        throttle: function(func, limit) {
            let inThrottle;
            return function() {
                const args = arguments;
                const context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        }
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            HRModule.init();
        });
    } else {
        HRModule.init();
    }

    // Export for use in other scripts
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = HRModule;
    }

})();
































