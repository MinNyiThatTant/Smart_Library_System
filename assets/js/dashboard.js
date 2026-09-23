/**
 * Dashboard JavaScript
 */

$(document).ready(function() {
    // Initialize dashboard charts
    initDashboardCharts();
    
    // Refresh statistics every 60 seconds
    setInterval(refreshStatistics, 60000);
});

/**
 * Initialize all dashboard charts
 */
function initDashboardCharts() {
    // Borrowing trend chart
    const borrowCtx = document.getElementById('borrowChart');
    if (borrowCtx) {
        // Chart data should be passed from PHP
        if (typeof chartData !== 'undefined') {
            new Chart(borrowCtx, {
                type: 'line',
                data: {
                    labels: chartData.dates || [],
                    datasets: [
                        {
                            label: 'Borrowed',
                            data: chartData.borrows || [],
                            borderColor: '#4e73df',
                            backgroundColor: 'rgba(78, 115, 223, 0.1)',
                            tension: 0.3,
                            fill: true
                        },
                        {
                            label: 'Returned',
                            data: chartData.returns || [],
                            borderColor: '#1cc88a',
                            backgroundColor: 'rgba(28, 200, 138, 0.1)',
                            tension: 0.3,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }
    }

    // Category distribution chart (if exists)
    const categoryCtx = document.getElementById('categoryChart');
    if (categoryCtx && typeof categoryData !== 'undefined') {
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: categoryData.labels || [],
                datasets: [{
                    data: categoryData.values || [],
                    backgroundColor: [
                        '#4e73df', '#1cc88a', '#36b9cc', 
                        '#f6c23e', '#e74a3b', '#858796'
                    ],
                    hoverBackgroundColor: [
                        '#2e59d9', '#17a673', '#2c9faf',
                        '#dda20a', '#be2617', '#6b6d7a'
                    ],
                    hoverBorderColor: 'rgba(234, 236, 244, 1)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Fine trend chart (if exists)
    const fineCtx = document.getElementById('fineChart');
    if (fineCtx && typeof fineData !== 'undefined') {
        new Chart(fineCtx, {
            type: 'bar',
            data: {
                labels: fineData.months || [],
                datasets: [
                    {
                        label: 'Fines Collected',
                        data: fineData.collected || [],
                        backgroundColor: '#1cc88a',
                        borderColor: '#17a673',
                        borderWidth: 1
                    },
                    {
                        label: 'Pending Fines',
                        data: fineData.pending || [],
                        backgroundColor: '#f6c23e',
                        borderColor: '#dda20a',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

/**
 * Refresh dashboard statistics via AJAX
 */
function refreshStatistics() {
    $.ajax({
        url: APP_URL + '/api/dashboard/stats.php',
        method: 'GET',
        success: function(response) {
            if (response.success && response.data) {
                updateStats(response.data);
            }
        },
        error: function() {
            console.error('Failed to refresh statistics');
        }
    });
}

/**
 * Update statistics cards
 */
function updateStats(data) {
    // Update numbers with animation
    animateNumber('totalBooks', data.total_books || 0);
    animateNumber('availableBooks', data.available_books || 0);
    animateNumber('totalMembers', data.total_members || 0);
    animateNumber('activeBorrowings', data.active_borrowings || 0);
    animateNumber('overdueBorrowings', data.overdue_borrowings || 0);
    animateNumber('pendingFines', data.pending_fines || 0);
}

/**
 * Animate number counting up
 */
function animateNumber(elementId, targetValue) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const currentValue = parseInt(element.textContent.replace(/,/g, '')) || 0;
    const duration = 500;
    const startTime = performance.now();
    const startValue = currentValue;

    function updateNumber(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = startValue + (targetValue - startValue) * eased;
        
        element.textContent = Math.round(current).toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(updateNumber);
        } else {
            element.textContent = targetValue.toLocaleString();
        }
    }

    requestAnimationFrame(updateNumber);
}

/**
 * Load recent activities
 */
function loadRecentActivities() {
    $.ajax({
        url: APP_URL + '/api/activities/recent',
        method: 'GET',
        data: { limit: 10 },
        success: function(response) {
            if (response.success && response.data) {
                updateActivities(response.data);
            }
        },
        error: function() {
            console.error('Failed to load recent activities');
        }
    });
}

/**
 * Update activities timeline
 */
function updateActivities(activities) {
    const container = $('#recentActivities');
    if (!container.length) return;

    if (activities.length === 0) {
        container.html('<p class="text-center text-muted">No recent activities</p>');
        return;
    }

    let html = '';
    activities.forEach(function(activity) {
        const severityClass = activity.severity === 'error' ? 'danger' : 
                             activity.severity === 'warning' ? 'warning' : 'info';
        
        html += `
            <div class="timeline-item fade-in">
                <div class="d-flex">
                    <div class="flex-shrink-0">
                        <span class="badge bg-${severityClass}">
                            <i class="fas fa-circle"></i>
                        </span>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <div class="small">
                            <strong>${escapeHtml(activity.full_name || 'System')}</strong>
                            <span class="text-muted">${timeAgo(activity.created_at)}</span>
                        </div>
                        <div>${escapeHtml(activity.action)}</div>
                        <div class="text-muted small">${escapeHtml(activity.description || '')}</div>
                    </div>
                </div>
            </div>
        `;
    });

    container.html(html);
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Load overdue books list
 */
function loadOverdueBooks() {
    $.ajax({
        url: APP_URL + '/api/borrow/overdue',
        method: 'GET',
        data: { limit: 5 },
        success: function(response) {
            if (response.success && response.data) {
                updateOverdueList(response.data);
            }
        },
        error: function() {
            console.error('Failed to load overdue books');
        }
    });
}

/**
 * Update overdue books list
 */
function updateOverdueList(books) {
    const container = $('#overdueBooks');
    if (!container.length) return;

    if (books.length === 0) {
        container.html('<p class="text-center text-success"><i class="fas fa-check-circle"></i> No overdue books</p>');
        return;
    }

    let html = '';
    books.forEach(function(book) {
        html += `
            <div class="list-group-item list-group-item-action">
                <div class="d-flex w-100 justify-content-between">
                    <h6 class="mb-1">${escapeHtml(book.book_title)}</h6>
                    <small class="text-danger">${book.days_overdue} days overdue</small>
                </div>
                <p class="mb-1 small">${escapeHtml(book.member_name)}</p>
                <small>Due: ${formatDate(book.due_date)}</small>
            </div>
        `;
    });

    container.html(html);
}

/**
 * Format date helper
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    });
}

// Export functions for use in other files
window.refreshStatistics = refreshStatistics;
window.loadRecentActivities = loadRecentActivities;
window.loadOverdueBooks = loadOverdueBooks;