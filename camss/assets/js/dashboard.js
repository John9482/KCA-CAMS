/**
 * Dashboard JavaScript File
 * Contains dashboard-specific functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard components
    initDashboardStats();
    initDashboardCharts();
    initDashboardCards();
    initDashboardFilters();
    initDashboardActions();
    initDashboardRefresh();
    initDashboardExport();
    initDashboardPrint();
    initDashboardFullscreen();
});

/**
 * Initialize dashboard statistics
 */
function initDashboardStats() {
    // Animate stats counters
    document.querySelectorAll('.stat-card .stat-number').forEach(stat => {
        const target = parseInt(stat.textContent.replace(/[^0-9]/g, ''));
        const duration = 1500;
        const increment = target / (duration / 16);
        let current = 0;
        
        const updateStat = () => {
            current += increment;
            if (current < target) {
                stat.textContent = Math.floor(current).toLocaleString();
                requestAnimationFrame(updateStat);
            } else {
                stat.textContent = target.toLocaleString();
            }
        };
        
        // Start animation when in viewport
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    updateStat();
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        observer.observe(stat);
    });
    
    // Update stats periodically
    setInterval(() => {
        updateDashboardStats();
    }, 300000); // Every 5 minutes
}

/**
 * Update dashboard statistics via AJAX
 */
function updateDashboardStats() {
    fetch('../api/dashboard.php?action=get_stats')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update each stat card
                Object.keys(data.stats).forEach(key => {
                    const element = document.querySelector(`[data-stat="${key}"]`);
                    if (element) {
                        const current = parseInt(element.textContent.replace(/[^0-9]/g, ''));
                        const target = data.stats[key];
                        
                        if (current !== target) {
                            animateNumberChange(element, current, target);
                        }
                    }
                });
                
                // Update last updated time
                const lastUpdated = document.querySelector('.last-updated');
                if (lastUpdated) {
                    const now = new Date();
                    lastUpdated.textContent = `Updated: ${now.toLocaleTimeString()}`;
                }
            }
        })
        .catch(error => console.error('Error updating stats:', error));
}

/**
 * Animate number change
 */
function animateNumberChange(element, from, to) {
    const duration = 1000;
    const start = performance.now();
    
    const animate = (timestamp) => {
        const elapsed = timestamp - start;
        const progress = Math.min(elapsed / duration, 1);
        
        // Ease out
        const easeProgress = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(from + (to - from) * easeProgress);
        
        element.textContent = current.toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(animate);
        } else {
            element.textContent = to.toLocaleString();
        }
    };
    
    requestAnimationFrame(animate);
}

/**
 * Initialize dashboard charts
 */
function initDashboardCharts() {
    // Initialize all Chart.js charts
    document.querySelectorAll('.chart-container').forEach(container => {
        const canvas = container.querySelector('canvas');
        if (!canvas) return;
        
        const chartType = container.getAttribute('data-chart-type') || 'line';
        const chartData = JSON.parse(container.getAttribute('data-chart-data') || '{}');
        
        if (Object.keys(chartData).length > 0) {
            createChart(canvas, chartType, chartData);
        }
    });
    
    // Initialize chart toggles
    document.querySelectorAll('.chart-toggle').forEach(toggle => {
        toggle.addEventListener('click', function() {
            const chartId = this.getAttribute('data-chart-id');
            const chartType = this.getAttribute('data-chart-type');
            
            if (chartId && chartType) {
                toggleChartType(chartId, chartType);
            }
        });
    });
}

/**
 * Create Chart.js chart
 */
function createChart(canvas, type, data) {
    const ctx = canvas.getContext('2d');
    
    // Default options
    const options = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
            },
            tooltip: {
                mode: 'index',
                intersect: false,
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    drawBorder: false,
                }
            },
            x: {
                grid: {
                    display: false,
                }
            }
        }
    };
    
    // Type-specific options
    if (type === 'line' || type === 'bar') {
        options.interaction = {
            intersect: false,
            mode: 'nearest'
        };
    }
    
    if (type === 'pie' || type === 'doughnut') {
        options.cutout = type === 'doughnut' ? '50%' : 0;
    }
    
    // Create chart
    return new Chart(ctx, {
        type: type,
        data: data,
        options: options
    });
}

/**
 * Toggle chart type
 */
function toggleChartType(chartId, newType) {
    const canvas = document.getElementById(chartId);
    if (!canvas) return;
    
    const chart = Chart.getChart(canvas);
    if (!chart) return;
    
    // Update chart type
    chart.config.type = newType;
    chart.update();
    
    // Update toggle buttons
    document.querySelectorAll(`[data-chart-id="${chartId}"]`).forEach(button => {
        button.classList.toggle('active', button.getAttribute('data-chart-type') === newType);
    });
}

/**
 * Initialize dashboard cards
 */
function initDashboardCards() {
    // Card sorting
    const dashboardGrid = document.querySelector('.dashboard-grid');
    if (dashboardGrid && typeof Sortable !== 'undefined') {
        new Sortable(dashboardGrid, {
            animation: 150,
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            dragClass: 'sortable-drag',
            handle: '.card-header',
            onEnd: function() {
                saveDashboardLayout();
            }
        });
    }
    
    // Card minimization
    document.querySelectorAll('.card-minimize').forEach(button => {
        button.addEventListener('click', function() {
            const card = this.closest('.card');
            if (card) {
                card.classList.toggle('minimized');
                this.innerHTML = card.classList.contains('minimized') ? 
                    '<i class="fas fa-expand"></i>' : 
                    '<i class="fas fa-minus"></i>';
                
                saveCardState(card.id, 'minimized', card.classList.contains('minimized'));
            }
        });
    });
    
    // Card refresh
    document.querySelectorAll('.card-refresh').forEach(button => {
        button.addEventListener('click', function() {
            const card = this.closest('.card');
            if (card) {
                refreshCard(card);
            }
        });
    });
    
    // Card close
    document.querySelectorAll('.card-close').forEach(button => {
        button.addEventListener('click', function() {
            const card = this.closest('.card');
            if (card) {
                card.style.display = 'none';
                saveCardState(card.id, 'hidden', true);
            }
        });
    });
}

/**
 * Save dashboard layout
 */
function saveDashboardLayout() {
    const cardOrder = [];
    document.querySelectorAll('.dashboard-grid .card').forEach(card => {
        cardOrder.push(card.id);
    });
    
    localStorage.setItem('dashboard_layout', JSON.stringify(cardOrder));
}

/**
 * Save card state
 */
function saveCardState(cardId, state, value) {
    const cardStates = JSON.parse(localStorage.getItem('card_states') || '{}');
    cardStates[cardId] = cardStates[cardId] || {};
    cardStates[cardId][state] = value;
    localStorage.setItem('card_states', JSON.stringify(cardStates));
}

/**
 * Refresh card content
 */
function refreshCard(card) {
    const refreshBtn = card.querySelector('.card-refresh');
    const originalHtml = refreshBtn.innerHTML;
    
    // Show loading
    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    refreshBtn.disabled = true;
    
    // Simulate refresh
    setTimeout(() => {
        // In real implementation, this would fetch new data
        
        // Restore button
        refreshBtn.innerHTML = originalHtml;
        refreshBtn.disabled = false;
        
        // Show success indicator
        const success = document.createElement('div');
        success.className = 'refresh-success';
        success.innerHTML = '<i class="fas fa-check"></i> Updated';
        card.appendChild(success);
        
        setTimeout(() => success.remove(), 2000);
    }, 1500);
}

/**
 * Initialize dashboard filters
 */
function initDashboardFilters() {
    // Date range filter
    const dateRangeFilter = document.querySelector('.date-range-filter');
    if (dateRangeFilter) {
        const startDate = dateRangeFilter.querySelector('.start-date');
        const endDate = dateRangeFilter.querySelector('.end-date');
        const applyBtn = dateRangeFilter.querySelector('.apply-filter');
        
        // Set default dates (last 30 days)
        if (startDate && !startDate.value) {
            const thirtyDaysAgo = new Date();
            thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
            startDate.value = thirtyDaysAgo.toISOString().split('T')[0];
        }
        
        if (endDate && !endDate.value) {
            endDate.value = new Date().toISOString().split('T')[0];
        }
        
        // Apply filter
        if (applyBtn) {
            applyBtn.addEventListener('click', () => {
                applyDateFilter(startDate.value, endDate.value);
            });
        }
    }
    
    // Quick filters
    document.querySelectorAll('.quick-filter').forEach(filter => {
        filter.addEventListener('click', function() {
            const filterValue = this.getAttribute('data-filter');
            applyQuickFilter(filterValue);
        });
    });
    
    // Clear filters
    const clearFiltersBtn = document.querySelector('.clear-filters');
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', clearAllFilters);
    }
}

/**
 * Apply date filter
 */
function applyDateFilter(startDate, endDate) {
    // Update dashboard with filtered data
    const params = new URLSearchParams({
        start_date: startDate,
        end_date: endDate
    });
    
    fetch(`../api/dashboard.php?action=filter&${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDashboardData(data.data);
                showToast('Filter applied successfully', 'success');
            }
        })
        .catch(error => {
            console.error('Error applying filter:', error);
            showToast('Error applying filter', 'error');
        });
}

/**
 * Apply quick filter
 */
function applyQuickFilter(filterValue) {
    const filters = {
        'today': {
            start_date: new Date().toISOString().split('T')[0],
            end_date: new Date().toISOString().split('T')[0]
        },
        'week': {
            start_date: new Date(new Date().setDate(new Date().getDate() - 7)).toISOString().split('T')[0],
            end_date: new Date().toISOString().split('T')[0]
        },
        'month': {
            start_date: new Date(new Date().setMonth(new Date().getMonth() - 1)).toISOString().split('T')[0],
            end_date: new Date().toISOString().split('T')[0]
        },
        'year': {
            start_date: new Date(new Date().setFullYear(new Date().getFullYear() - 1)).toISOString().split('T')[0],
            end_date: new Date().toISOString().split('T')[0]
        }
    };
    
    if (filters[filterValue]) {
        applyDateFilter(filters[filterValue].start_date, filters[filterValue].end_date);
        
        // Update active state
        document.querySelectorAll('.quick-filter').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-filter') === filterValue);
        });
    }
}

/**
 * Clear all filters
 */
function clearAllFilters() {
    // Reset date inputs
    document.querySelectorAll('.date-range-filter input').forEach(input => {
        if (input.type === 'date') {
            input.value = '';
        }
    });
    
    // Reset quick filters
    document.querySelectorAll('.quick-filter').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Reload dashboard with default data
    fetch('../api/dashboard.php?action=clear_filters')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDashboardData(data.data);
                showToast('Filters cleared', 'success');
            }
        });
}

/**
 * Update dashboard data
 */
function updateDashboardData(data) {
    // Update stats
    if (data.stats) {
        Object.keys(data.stats).forEach(statId => {
            const element = document.querySelector(`[data-stat-id="${statId}"]`);
            if (element) {
                element.textContent = data.stats[statId].toLocaleString();
            }
        });
    }
    
    // Update charts
    if (data.charts) {
        Object.keys(data.charts).forEach(chartId => {
            const canvas = document.getElementById(chartId);
            if (canvas) {
                const chart = Chart.getChart(canvas);
                if (chart) {
                    chart.data = data.charts[chartId];
                    chart.update();
                }
            }
        });
    }
    
    // Update tables
    if (data.tables) {
        Object.keys(data.tables).forEach(tableId => {
            const table = document.getElementById(tableId);
            if (table) {
                // Clear existing rows (except header)
                const tbody = table.querySelector('tbody');
                if (tbody) {
                    tbody.innerHTML = '';
                    
                    // Add new rows
                    data.tables[tableId].forEach(row => {
                        const tr = document.createElement('tr');
                        row.forEach(cell => {
                            const td = document.createElement('td');
                            td.innerHTML = cell;
                            tr.appendChild(td);
                        });
                        tbody.appendChild(tr);
                    });
                }
            }
        });
    }
}

/**
 * Initialize dashboard actions
 */
function initDashboardActions() {
    // Quick action buttons
    document.querySelectorAll('.quick-action').forEach(action => {
        action.addEventListener('click', function() {
            const actionType = this.getAttribute('data-action');
            performQuickAction(actionType);
        });
    });
    
    // Bulk actions
    const bulkActionSelect = document.querySelector('.bulk-actions');
    if (bulkActionSelect) {
        bulkActionSelect.addEventListener('change', function() {
            const action = this.value;
            if (action) {
                performBulkAction(action);
                this.value = ''; // Reset select
            }
        });
    }
}

/**
 * Perform quick action
 */
function performQuickAction(actionType) {
    switch(actionType) {
        case 'new_application':
            window.location.href = 'apply.php';
            break;
        case 'log_attendance':
            window.location.href = 'attendance.php';
            break;
        case 'submit_report':
            window.location.href = 'reports.php?action=new';
            break;
        case 'send_message':
            window.location.href = 'communication.php?action=new';
            break;
        case 'add_user':
            window.location.href = 'users.php?action=add';
            break;
        case 'generate_report':
            generateQuickReport();
            break;
        default:
            console.log('Unknown action:', actionType);
    }
}

/**
 * Perform bulk action
 */
function performBulkAction(action) {
    const selectedItems = getSelectedItems();
    
    if (selectedItems.length === 0) {
        showToast('Please select items first', 'warning');
        return;
    }
    
    confirmDialog(`Are you sure you want to ${action} ${selectedItems.length} item(s)?`, () => {
        showLoading('Processing...');
        
        fetch('../api/dashboard.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: action,
                items: selectedItems
            })
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                showToast(data.message || 'Action completed successfully', 'success');
                // Refresh the page or update data
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message || 'Action failed', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Error performing action', 'error');
            console.error('Error:', error);
        });
    });
}

/**
 * Get selected items
 */
function getSelectedItems() {
    const selected = [];
    document.querySelectorAll('.select-item:checked').forEach(checkbox => {
        selected.push(checkbox.value);
    });
    return selected;
}

/**
 * Generate quick report
 */
function generateQuickReport() {
    showLoading('Generating report...');
    
    fetch('../api/dashboard.php?action=generate_report')
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success && data.report_url) {
                // Open report in new tab
                window.open(data.report_url, '_blank');
                showToast('Report generated successfully', 'success');
            } else {
                showToast('Failed to generate report', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Error generating report', 'error');
        });
}

/**
 * Initialize dashboard refresh
 */
function initDashboardRefresh() {
    const refreshBtn = document.querySelector('.refresh-dashboard');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', refreshDashboard);
    }
    
    // Auto-refresh every 5 minutes
    setInterval(refreshDashboard, 300000);
}

/**
 * Refresh dashboard
 */
function refreshDashboard() {
    const refreshBtn = document.querySelector('.refresh-dashboard');
    if (refreshBtn) {
        const originalHtml = refreshBtn.innerHTML;
        refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        refreshBtn.disabled = true;
        
        fetch('../api/dashboard.php?action=refresh')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateDashboardData(data.data);
                    
                    // Update last refresh time
                    const lastRefresh = document.querySelector('.last-refresh');
                    if (lastRefresh) {
                        const now = new Date();
                        lastRefresh.textContent = `Last refresh: ${now.toLocaleTimeString()}`;
                    }
                }
                
                // Restore button
                setTimeout(() => {
                    refreshBtn.innerHTML = originalHtml;
                    refreshBtn.disabled = false;
                }, 1000);
            })
            .catch(error => {
                console.error('Error refreshing dashboard:', error);
                
                // Still restore button on error
                refreshBtn.innerHTML = originalHtml;
                refreshBtn.disabled = false;
            });
    }
}

/**
 * Initialize dashboard export
 */
function initDashboardExport() {
    document.querySelectorAll('.export-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const format = this.getAttribute('data-format') || 'pdf';
            const type = this.getAttribute('data-type') || 'all';
            
            exportDashboard(format, type);
        });
    });
}

/**
 * Export dashboard
 */
function exportDashboard(format, type) {
    showLoading(`Exporting ${type} as ${format.toUpperCase()}...`);
    
    const params = new URLSearchParams({
        format: format,
        type: type
    });
    
    fetch(`../api/dashboard.php?action=export&${params}`)
        .then(response => {
            if (response.ok) {
                return response.blob();
            }
            throw new Error('Export failed');
        })
        .then(blob => {
            hideLoading();
            
            // Create download link
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `dashboard_export_${type}_${new Date().toISOString().split('T')[0]}.${format}`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
            showToast('Export completed successfully', 'success');
        })
        .catch(error => {
            hideLoading();
            showToast('Export failed: ' + error.message, 'error');
        });
}

/**
 * Initialize dashboard print
 */
function initDashboardPrint() {
    const printBtn = document.querySelector('.print-dashboard');
    if (printBtn) {
        printBtn.addEventListener('click', printDashboard);
    }
}

/**
 * Print dashboard
 */
function printDashboard() {
    // Store original styles
    const originalStyles = {};
    const elementsToHide = document.querySelectorAll('.no-print');
    
    // Hide elements with no-print class
    elementsToHide.forEach(el => {
        originalStyles[el] = el.style.display;
        el.style.display = 'none';
    });
    
    // Print
    window.print();
    
    // Restore original styles
    elementsToHide.forEach(el => {
        el.style.display = originalStyles[el];
    });
}

/**
 * Initialize dashboard fullscreen
 */
function initDashboardFullscreen() {
    const fullscreenBtn = document.querySelector('.fullscreen-toggle');
    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', toggleFullscreen);
    }
    
    // Listen for fullscreen change
    document.addEventListener('fullscreenchange', updateFullscreenButton);
    document.addEventListener('webkitfullscreenchange', updateFullscreenButton);
    document.addEventListener('mozfullscreenchange', updateFullscreenButton);
    document.addEventListener('MSFullscreenChange', updateFullscreenButton);
}

/**
 * Toggle fullscreen
 */
function toggleFullscreen() {
    const elem = document.documentElement;
    
    if (!document.fullscreenElement && !document.webkitFullscreenElement &&
        !document.mozFullScreenElement && !document.msFullscreenElement) {
        // Enter fullscreen
        if (elem.requestFullscreen) {
            elem.requestFullscreen();
        } else if (elem.webkitRequestFullscreen) {
            elem.webkitRequestFullscreen();
        } else if (elem.mozRequestFullScreen) {
            elem.mozRequestFullScreen();
        } else if (elem.msRequestFullscreen) {
            elem.msRequestFullscreen();
        }
    } else {
        // Exit fullscreen
        if (document.exitFullscreen) {
            document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.mozCancelFullScreen) {
            document.mozCancelFullScreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
    }
}

/**
 * Update fullscreen button
 */
function updateFullscreenButton() {
    const fullscreenBtn = document.querySelector('.fullscreen-toggle');
    if (fullscreenBtn) {
        const isFullscreen = document.fullscreenElement || document.webkitFullscreenElement ||
                            document.mozFullScreenElement || document.msFullscreenElement;
        
        fullscreenBtn.innerHTML = isFullscreen ? 
            '<i class="fas fa-compress"></i>' : 
            '<i class="fas fa-expand"></i>';
    }
}

/**
 * Show loading overlay
 */
function showLoading(message = 'Loading...') {
    let overlay = document.getElementById('loading-overlay');
    
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'loading-overlay';
        overlay.innerHTML = `
            <div class="loading-content">
                <div class="spinner"></div>
                <p>${message}</p>
            </div>
        `;
        document.body.appendChild(overlay);
        
        // Add styles
        overlay.style.position = 'fixed';
        overlay.style.top = '0';
        overlay.style.left = '0';
        overlay.style.width = '100%';
        overlay.style.height = '100%';
        overlay.style.background = 'rgba(255, 255, 255, 0.9)';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.zIndex = '99999';
        
        const content = overlay.querySelector('.loading-content');
        content.style.textAlign = 'center';
        
        const spinner = overlay.querySelector('.spinner');
        spinner.style.width = '40px';
        spinner.style.height = '40px';
        spinner.style.border = '4px solid #f3f3f3';
        spinner.style.borderTop = '4px solid var(--secondary-color)';
        spinner.style.borderRadius = '50%';
        spinner.style.animation = 'spin 1s linear infinite';
        spinner.style.margin = '0 auto 15px';
    }
    
    overlay.style.display = 'flex';
}

/**
 * Hide loading overlay
 */
function hideLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.style.display = 'none';
    }
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    .sortable-ghost {
        opacity: 0.4;
    }
    
    .sortable-chosen {
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .card.minimized .card-body {
        display: none;
    }
    
    .refresh-success {
        position: absolute;
        top: 10px;
        right: 10px;
        background: var(--success-color);
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 0.8rem;
        animation: fadeInOut 2s ease;
    }
    
    @keyframes fadeInOut {
        0%, 100% { opacity: 0; }
        10%, 90% { opacity: 1; }
    }
    
    .quick-filter.active {
        background-color: var(--secondary-color);
        color: white;
    }
`;
document.head.appendChild(style);