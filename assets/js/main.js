/**
 * Smart AI Library Management System - Main JavaScript
 */

// ✅ Use window.APP_URL (set in layout)
$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Dark mode toggle
    $('#darkModeToggle').click(function(e) {
        e.preventDefault();
        const isDark = document.body.classList.toggle('dark-mode');
        document.cookie = `dark_mode=${isDark ? 'enabled' : 'disabled'}; path=/; max-age=${60*60*24*365}`;
        updateDarkModeIcon(isDark);
    });

    // Check initial dark mode
    if (document.cookie.includes('dark_mode=enabled')) {
        document.body.classList.add('dark-mode');
        updateDarkModeIcon(true);
    }

    function updateDarkModeIcon(isDark) {
        const icon = $('#darkModeToggle i');
        if (isDark) {
            icon.removeClass('fa-moon').addClass('fa-sun');
        } else {
            icon.removeClass('fa-sun').addClass('fa-moon');
        }
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);

    // DataTables initialization
    if ($.fn.DataTable) {
        $('.datatable').DataTable({
            responsive: true,
            pageLength: 25,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "No entries found",
                infoFiltered: "(filtered from _MAX_ total entries)",
                zeroRecords: "No matching records found"
            },
            dom: 'Bfrtip',
            buttons: [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ]
        });
    }

    // Global AJAX setup
    if (typeof window.CSRF_TOKEN !== 'undefined') {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': window.CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
    }

    // Global error handling for AJAX
    $(document).ajaxError(function(event, jqXHR, settings, error) {
        if (jqXHR.status === 403) {
            Swal.fire({
                icon: 'error',
                title: 'Access Denied',
                text: 'You do not have permission to perform this action'
            });
        } else if (jqXHR.status === 401) {
            Swal.fire({
                icon: 'warning',
                title: 'Session Expired',
                text: 'Please login again',
                timer: 3000,
                showConfirmButton: false
            }).then(() => {
                const baseUrl = typeof window.APP_URL !== 'undefined' ? window.APP_URL : '';
                window.location.href = baseUrl + '/views/auth/login.php';
            });
        } else {
            console.error('AJAX Error:', error);
        }
    });
});

// =============================================
// ✅ ALL FUNCTIONS USE window.APP_URL
// =============================================

/**
 * Load notifications from API
 */
function loadNotifications() {
    const baseUrl = typeof window.APP_URL !== 'undefined' ? window.APP_URL : '';
    if (!baseUrl) return;
    
    $.ajax({
        url: baseUrl + '/api/notifications',
        method: 'GET',
        data: { limit: 5 },
        success: function(response) {
            if (response.success && response.data) {
                const notifications = response.data;
                const unreadCount = notifications.filter(n => !n.is_read).length;
                
                $('#notificationBadge').text(unreadCount);
                $('#notificationBadge').toggle(unreadCount > 0);
                
                const items = $('#notificationItems');
                if (notifications.length === 0) {
                    items.html('<div class="text-center text-muted py-3">No notifications</div>');
                } else {
                    let html = '';
                    notifications.forEach(function(n) {
                        const iconMap = {
                            'info': 'fa-info-circle text-info',
                            'success': 'fa-check-circle text-success',
                            'warning': 'fa-exclamation-triangle text-warning',
                            'error': 'fa-times-circle text-danger'
                        };
                        const icon = iconMap[n.type] || 'fa-bell text-secondary';
                        const unreadClass = n.is_read ? '' : 'unread';
                        
                        html += `
                            <div class="notification-item ${unreadClass}" data-id="${n.id}">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas ${icon} notification-icon"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="fw-bold">${n.title}</div>
                                        <div class="small">${n.message}</div>
                                        <div class="text-muted small">${timeAgo(n.created_at)}</div>
                                    </div>
                                    ${!n.is_read ? `<button class="btn btn-sm btn-link mark-read" data-id="${n.id}"><i class="fas fa-check"></i></button>` : ''}
                                </div>
                            </div>
                        `;
                    });
                    items.html(html);
                    
                    $('.mark-read').click(function(e) {
                        e.stopPropagation();
                        const id = $(this).data('id');
                        markNotificationRead(id);
                    });
                    
                    $('.notification-item').click(function() {
                        const id = $(this).data('id');
                        if (!$(this).hasClass('unread')) {
                            markNotificationRead(id);
                        }
                    });
                }
            }
        },
        error: function() {
            console.error('Failed to load notifications');
        }
    });
}

/**
 * Mark notification as read
 */
function markNotificationRead(id) {
    const baseUrl = typeof window.APP_URL !== 'undefined' ? window.APP_URL : '';
    if (!baseUrl) return;
    
    $.ajax({
        url: baseUrl + '/api/notifications/' + id,
        method: 'PUT',
        data: { is_read: true },
        success: function(response) {
            if (response.success) {
                loadNotifications();
            }
        },
        error: function() {
            console.error('Failed to mark notification as read');
        }
    });
}

/**
 * Time ago helper
 */
function timeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return 'Just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return minutes + 'm ago';
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return hours + 'h ago';
    const days = Math.floor(hours / 24);
    if (days < 30) return days + 'd ago';
    const months = Math.floor(days / 30);
    if (months < 12) return months + 'mo ago';
    const years = Math.floor(months / 12);
    return years + 'y ago';
}

/**
 * Validate ISBN
 */
function validateISBN(isbn) {
    isbn = isbn.replace(/[^0-9xX]/g, '');
    if (isbn.length === 10) {
        let sum = 0;
        for (let i = 0; i < 9; i++) {
            sum += (10 - i) * parseInt(isbn[i]);
        }
        const check = isbn[9];
        const checkDigit = (check === 'x' || check === 'X') ? 10 : parseInt(check);
        sum += checkDigit;
        return sum % 11 === 0;
    } else if (isbn.length === 13) {
        let sum = 0;
        for (let i = 0; i < 12; i++) {
            sum += (i % 2 === 0) ? parseInt(isbn[i]) : 3 * parseInt(isbn[i]);
        }
        const checkDigit = (10 - (sum % 10)) % 10;
        return checkDigit === parseInt(isbn[12]);
    }
    return false;
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return 'Ks ' + parseFloat(amount).toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

/**
 * Generate barcode image URL (using external API)
 */
function generateBarcodeImage(data, format = 'CODE128') {
    return `https://barcode.tec-it.com/barcode.ashx?data=${encodeURIComponent(data)}&code=${format}&dpi=96&datatype=Code128`;
}

/**
 * Print barcode label
 */
function printBarcode(data, title = '') {
    const printWindow = window.open('', '_blank', 'width=400,height=300');
    printWindow.document.write(`
        <html>
        <head><title>Barcode Label</title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 20px; }
            .label { border: 1px solid #ddd; padding: 20px; border-radius: 5px; }
            .barcode-img { max-width: 100%; }
            .title { font-weight: bold; margin: 10px 0; }
        </style>
        </head>
        <body>
        <div class="label">
            <div class="title">${title}</div>
            <img class="barcode-img" src="${generateBarcodeImage(data)}" alt="Barcode">
            <div>${data}</div>
        </div>
        <script>
            window.onload = function() { window.print(); }
        <\/script>
        </body>
        </html>
    `);
    printWindow.document.close();
}

/**
 * Export table to CSV
 */
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (const row of rows) {
        const cells = row.querySelectorAll('td, th');
        const rowData = [];
        for (const cell of cells) {
            let text = cell.textContent.trim();
            text = text.replace(/\s+/g, ' ');
            text = text.replace(/"/g, '""');
            if (text.includes(',') || text.includes('"')) {
                text = `"${text}"`;
            }
            rowData.push(text);
        }
        csv.push(rowData.join(','));
    }
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
}

/**
 * Show loading overlay
 */
function showLoading(message = 'Loading...') {
    Swal.fire({
        title: message,
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

/**
 * Hide loading overlay
 */
function hideLoading() {
    Swal.close();
}

/**
 * Show confirmation dialog
 */
function confirmAction(message, callback) {
    Swal.fire({
        title: 'Are you sure?',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, proceed!'
    }).then((result) => {
        if (result.isConfirmed && typeof callback === 'function') {
            callback();
        }
    });
}

// Export for use in other files
window.loadNotifications = loadNotifications;
window.markNotificationRead = markNotificationRead;
window.validateISBN = validateISBN;
window.formatCurrency = formatCurrency;
window.generateBarcodeImage = generateBarcodeImage;
window.printBarcode = printBarcode;
window.exportTableToCSV = exportTableToCSV;
window.showLoading = showLoading;
window.hideLoading = hideLoading;
window.confirmAction = confirmAction;