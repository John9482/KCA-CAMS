/**
 * Charts JavaScript File
 * Contains Chart.js configurations and chart creation functions
 */

class ChartManager {
    constructor() {
        this.charts = new Map();
        this.defaultColors = [
            '#3498db', '#2ecc71', '#e74c3c', '#f39c12', '#9b59b6',
            '#1abc9c', '#d35400', '#c0392b', '#16a085', '#8e44ad',
            '#2c3e50', '#f1c40f', '#e67e22', '#e74c3c', '#ecf0f1'
        ];
        this.chartConfigs = {
            line: this.getLineChartConfig(),
            bar: this.getBarChartConfig(),
            pie: this.getPieChartConfig(),
            doughnut: this.getDoughnutChartConfig(),
            radar: this.getRadarChartConfig(),
            polarArea: this.getPolarAreaChartConfig(),
            scatter: this.getScatterChartConfig(),
            bubble: this.getBubbleChartConfig()
        };
    }
    
    /**
     * Initialize all charts on page
     */
    init() {
        this.initChartContainers();
        this.initChartToggles();
        this.initChartExports();
        this.initChartFilters();
        this.initChartUpdates();
    }
    
    /**
     * Initialize chart containers
     */
    initChartContainers() {
        document.querySelectorAll('.chart-container').forEach(container => {
            const chartId = container.id || 'chart_' + Math.random().toString(36).substr(2, 9);
            const chartType = container.getAttribute('data-chart-type') || 'bar';
            const chartData = container.getAttribute('data-chart-data');
            const chartOptions = container.getAttribute('data-chart-options');
            
            if (!container.querySelector('canvas')) {
                const canvas = document.createElement('canvas');
                container.appendChild(canvas);
            }
            
            const canvas = container.querySelector('canvas');
            canvas.id = chartId;
            
            let data, options;
            
            try {
                data = chartData ? JSON.parse(chartData) : this.getSampleData(chartType);
                options = chartOptions ? JSON.parse(chartOptions) : this.chartConfigs[chartType];
            } catch (e) {
                console.error('Error parsing chart data:', e);
                data = this.getSampleData(chartType);
                options = this.chartConfigs[chartType];
            }
            
            this.createChart(chartId, chartType, data, options);
        });
    }
    
    /**
     * Create a chart
     */
    createChart(chartId, type, data, options) {
        const canvas = document.getElementById(chartId);
        if (!canvas) return null;
        
        // Destroy existing chart if it exists
        if (this.charts.has(chartId)) {
            this.charts.get(chartId).destroy();
        }
        
        const ctx = canvas.getContext('2d');
        
        // Apply default colors if not specified
        if (data.datasets && !data.datasets.some(ds => ds.backgroundColor || ds.borderColor)) {
            data.datasets.forEach((dataset, index) => {
                if (!dataset.backgroundColor) {
                    dataset.backgroundColor = this.getColor(index, 0.2);
                }
                if (!dataset.borderColor) {
                    dataset.borderColor = this.getColor(index, 1);
                }
                if (!dataset.pointBackgroundColor) {
                    dataset.pointBackgroundColor = this.getColor(index, 1);
                }
            });
        }
        
        // Merge with default options
        const mergedOptions = this.mergeOptions(this.chartConfigs[type], options);
        
        // Create chart
        const chart = new Chart(ctx, {
            type: type,
            data: data,
            options: mergedOptions
        });
        
        this.charts.set(chartId, chart);
        return chart;
    }
    
    /**
     * Get color from palette
     */
    getColor(index, alpha = 1) {
        const color = this.defaultColors[index % this.defaultColors.length];
        
        if (alpha < 1) {
            const r = parseInt(color.slice(1, 3), 16);
            const g = parseInt(color.slice(3, 5), 16);
            const b = parseInt(color.slice(5, 7), 16);
            return `rgba(${r}, ${g}, ${b}, ${alpha})`;
        }
        
        return color;
    }
    
    /**
     * Merge options
     */
    mergeOptions(defaultOptions, customOptions) {
        return {
            ...defaultOptions,
            ...customOptions,
            plugins: {
                ...defaultOptions.plugins,
                ...customOptions?.plugins
            },
            scales: {
                ...defaultOptions.scales,
                ...customOptions?.scales
            }
        };
    }
    
    /**
     * Get sample data for chart type
     */
    getSampleData(type) {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        
        switch(type) {
            case 'line':
            case 'bar':
                return {
                    labels: months.slice(0, 6),
                    datasets: [{
                        label: 'Dataset 1',
                        data: [65, 59, 80, 81, 56, 55],
                        backgroundColor: this.getColor(0, 0.2),
                        borderColor: this.getColor(0, 1),
                        borderWidth: 2
                    }, {
                        label: 'Dataset 2',
                        data: [28, 48, 40, 19, 86, 27],
                        backgroundColor: this.getColor(1, 0.2),
                        borderColor: this.getColor(1, 1),
                        borderWidth: 2
                    }]
                };
                
            case 'pie':
            case 'doughnut':
                return {
                    labels: ['Red', 'Blue', 'Yellow', 'Green', 'Purple'],
                    datasets: [{
                        data: [12, 19, 3, 5, 2],
                        backgroundColor: [
                            this.getColor(0, 0.7),
                            this.getColor(1, 0.7),
                            this.getColor(2, 0.7),
                            this.getColor(3, 0.7),
                            this.getColor(4, 0.7)
                        ],
                        borderWidth: 2
                    }]
                };
                
            case 'radar':
                return {
                    labels: ['Eating', 'Drinking', 'Sleeping', 'Designing', 'Coding', 'Cycling', 'Running'],
                    datasets: [{
                        label: 'My First Dataset',
                        data: [65, 59, 90, 81, 56, 55, 40],
                        backgroundColor: this.getColor(0, 0.2),
                        borderColor: this.getColor(0, 1),
                        pointBackgroundColor: this.getColor(0, 1)
                    }, {
                        label: 'My Second Dataset',
                        data: [28, 48, 40, 19, 96, 27, 100],
                        backgroundColor: this.getColor(1, 0.2),
                        borderColor: this.getColor(1, 1),
                        pointBackgroundColor: this.getColor(1, 1)
                    }]
                };
                
            case 'polarArea':
                return {
                    labels: ['Red', 'Green', 'Yellow', 'Grey', 'Blue'],
                    datasets: [{
                        data: [11, 16, 7, 3, 14],
                        backgroundColor: [
                            this.getColor(0, 0.7),
                            this.getColor(1, 0.7),
                            this.getColor(2, 0.7),
                            this.getColor(3, 0.7),
                            this.getColor(4, 0.7)
                        ]
                    }]
                };
                
            default:
                return {
                    labels: ['January', 'February', 'March', 'April', 'May'],
                    datasets: [{
                        label: 'Dataset 1',
                        data: [65, 59, 80, 81, 56]
                    }]
                };
        }
    }
    
    /**
     * Get line chart configuration
     */
    getLineChartConfig() {
        return {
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
                    },
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString();
                        }
                    }
                },
                x: {
                    grid: {
                        display: false,
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'nearest'
            },
            elements: {
                line: {
                    tension: 0.4
                },
                point: {
                    radius: 4,
                    hoverRadius: 6
                }
            }
        };
    }
    
    /**
     * Get bar chart configuration
     */
    getBarChartConfig() {
        return {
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
                    },
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString();
                        }
                    }
                },
                x: {
                    grid: {
                        display: false,
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            },
            barPercentage: 0.7,
            categoryPercentage: 0.8
        };
    }
    
    /**
     * Get pie chart configuration
     */
    getPieChartConfig() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: 0
        };
    }
    
    /**
     * Get doughnut chart configuration
     */
    getDoughnutChartConfig() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '50%'
        };
    }
    
    /**
     * Get radar chart configuration
     */
    getRadarChartConfig() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                r: {
                    beginAtZero: true,
                    ticks: {
                        display: false
                    }
                }
            },
            elements: {
                line: {
                    borderWidth: 3
                }
            }
        };
    }
    
    /**
     * Get polar area chart configuration
     */
    getPolarAreaChartConfig() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                }
            },
            scales: {
                r: {
                    ticks: {
                        display: false
                    }
                }
            }
        };
    }
    
    /**
     * Get scatter chart configuration
     */
    getScatterChartConfig() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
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
                    type: 'linear',
                    position: 'bottom',
                    grid: {
                        display: false,
                    }
                }
            },
            elements: {
                point: {
                    radius: 5,
                    hoverRadius: 7
                }
            }
        };
    }
    
    /**
     * Get bubble chart configuration
     */
    getBubbleChartConfig() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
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
                    type: 'linear',
                    position: 'bottom',
                    grid: {
                        display: false,
                    }
                }
            }
        };
    }
    
    /**
     * Initialize chart toggles
     */
    initChartToggles() {
        document.querySelectorAll('.chart-type-toggle').forEach(toggle => {
            toggle.addEventListener('click', () => {
                const chartId = toggle.getAttribute('data-chart-id');
                const chartType = toggle.getAttribute('data-chart-type');
                
                if (chartId && chartType) {
                    this.changeChartType(chartId, chartType);
                    
                    // Update active state
                    document.querySelectorAll(`[data-chart-id="${chartId}"]`).forEach(btn => {
                        btn.classList.toggle('active', btn.getAttribute('data-chart-type') === chartType);
                    });
                }
            });
        });
    }
    
    /**
     * Change chart type
     */
    changeChartType(chartId, newType) {
        const chart = this.charts.get(chartId);
        if (!chart) return;
        
        // Get current data
        const data = chart.data;
        
        // Update chart type
        chart.config.type = newType;
        
        // Update options if needed
        if (!chart.config.options || chart.config.options.responsive === undefined) {
            chart.config.options = this.chartConfigs[newType];
        }
        
        chart.update();
    }
    
    /**
     * Initialize chart exports
     */
    initChartExports() {
        document.querySelectorAll('.chart-export').forEach(btn => {
            btn.addEventListener('click', () => {
                const chartId = btn.getAttribute('data-chart-id');
                const format = btn.getAttribute('data-format') || 'png';
                
                if (chartId) {
                    this.exportChart(chartId, format);
                }
            });
        });
    }
    
    /**
     * Export chart
     */
    exportChart(chartId, format = 'png') {
        const chart = this.charts.get(chartId);
        if (!chart) return;
        
        const canvas = chart.canvas;
        const link = document.createElement('a');
        
        switch(format) {
            case 'png':
                link.href = canvas.toDataURL('image/png');
                link.download = `${chartId}.png`;
                break;
            case 'jpg':
                link.href = canvas.toDataURL('image/jpeg', 0.9);
                link.download = `${chartId}.jpg`;
                break;
            case 'pdf':
                // For PDF, we need jsPDF library
                if (typeof jsPDF !== 'undefined') {
                    const pdf = new jsPDF();
                    const imgData = canvas.toDataURL('image/png');
                    pdf.addImage(imgData, 'PNG', 10, 10, 180, 100);
                    pdf.save(`${chartId}.pdf`);
                    return;
                } else {
                    alert('PDF export requires jsPDF library');
                    return;
                }
            case 'svg':
                // SVG export requires special handling
                alert('SVG export not yet implemented');
                return;
        }
        
        link.click();
    }
    
    /**
     * Initialize chart filters
     */
    initChartFilters() {
        document.querySelectorAll('.chart-filter').forEach(filter => {
            filter.addEventListener('change', () => {
                const chartId = filter.getAttribute('data-chart-id');
                const filterType = filter.getAttribute('data-filter-type');
                const filterValue = filter.value;
                
                if (chartId) {
                    this.applyFilter(chartId, filterType, filterValue);
                }
            });
        });
    }
    
    /**
     * Apply filter to chart
     */
    applyFilter(chartId, filterType, filterValue) {
        const chart = this.charts.get(chartId);
        if (!chart) return;
        
        // Get updated data based on filter
        fetch(`../api/charts.php?action=filter&chart_id=${chartId}&filter_type=${filterType}&filter_value=${filterValue}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    chart.data = data.chartData;
                    chart.update();
                    
                    // Update chart info
                    const infoElement = document.querySelector(`[data-chart-info="${chartId}"]`);
                    if (infoElement && data.chartInfo) {
                        infoElement.textContent = data.chartInfo;
                    }
                }
            })
            .catch(error => {
                console.error('Error applying chart filter:', error);
            });
    }
    
    /**
     * Initialize chart updates
     */
    initChartUpdates() {
        // Auto-update charts every 5 minutes
        setInterval(() => {
            this.updateAllCharts();
        }, 300000);
    }
    
    /**
     * Update all charts
     */
    updateAllCharts() {
        this.charts.forEach((chart, chartId) => {
            this.updateChartData(chartId);
        });
    }
    
    /**
     * Update chart data
     */
    updateChartData(chartId) {
        fetch(`../api/charts.php?action=update&chart_id=${chartId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const chart = this.charts.get(chartId);
                    if (chart) {
                        // Animate update
                        this.animateChartUpdate(chart, data.chartData);
                        
                        // Update last updated time
                        const lastUpdated = document.querySelector(`[data-chart-updated="${chartId}"]`);
                        if (lastUpdated) {
                            const now = new Date();
                            lastUpdated.textContent = `Updated: ${now.toLocaleTimeString()}`;
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error updating chart:', error);
            });
    }
    
    /**
     * Animate chart update
     */
    animateChartUpdate(chart, newData) {
        const oldData = chart.data;
        
        // Create animation
        chart.data = newData;
        
        // Add animation
        chart.options.animation = {
            duration: 1000,
            easing: 'easeOutQuart'
        };
        
        chart.update();
        
        // Reset animation
        setTimeout(() => {
            chart.options.animation = {};
        }, 1000);
    }
    
    /**
     * Create attendance chart
     */
    createAttendanceChart(studentId, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch(`../api/charts.php?action=attendance&student_id=${studentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createChart(containerId, 'line', data.chartData, {
                        ...this.chartConfigs.line,
                        plugins: {
                            ...this.chartConfigs.line.plugins,
                            title: {
                                display: true,
                                text: 'Attendance Overview',
                                font: {
                                    size: 16
                                }
                            }
                        }
                    });
                }
            });
    }
    
    /**
     * Create evaluation chart
     */
    createEvaluationChart(studentId, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch(`../api/charts.php?action=evaluation&student_id=${studentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createChart(containerId, 'radar', data.chartData, {
                        ...this.chartConfigs.radar,
                        plugins: {
                            ...this.chartConfigs.radar.plugins,
                            title: {
                                display: true,
                                text: 'Evaluation Results',
                                font: {
                                    size: 16
                                }
                            }
                        }
                    });
                }
            });
    }
    
    /**
     * Create progress chart
     */
    createProgressChart(studentId, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch(`../api/charts.php?action=progress&student_id=${studentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createChart(containerId, 'doughnut', data.chartData, {
                        ...this.chartConfigs.doughnut,
                        plugins: {
                            ...this.chartConfigs.doughnut.plugins,
                            title: {
                                display: true,
                                text: 'Attachment Progress',
                                font: {
                                    size: 16
                                }
                            }
                        }
                    });
                }
            });
    }
    
    /**
     * Create supervisor workload chart
     */
    createSupervisorWorkloadChart(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch('../api/charts.php?action=supervisor_workload')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createChart(containerId, 'bar', data.chartData, {
                        ...this.chartConfigs.bar,
                        indexAxis: 'y', // Horizontal bar chart
                        plugins: {
                            ...this.chartConfigs.bar.plugins,
                            title: {
                                display: true,
                                text: 'Supervisor Workload',
                                font: {
                                    size: 16
                                }
                            }
                        }
                    });
                }
            });
    }
    
    /**
     * Create application status chart
     */
    createApplicationStatusChart(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch('../api/charts.php?action=application_status')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createChart(containerId, 'pie', data.chartData, {
                        ...this.chartConfigs.pie,
                        plugins: {
                            ...this.chartConfigs.pie.plugins,
                            title: {
                                display: true,
                                text: 'Application Status Distribution',
                                font: {
                                    size: 16
                                }
                            }
                        }
                    });
                }
            });
    }
    
    /**
     * Create monthly statistics chart
     */
    createMonthlyStatisticsChart(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch('../api/charts.php?action=monthly_stats')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createChart(containerId, 'line', data.chartData, {
                        ...this.chartConfigs.line,
                        plugins: {
                            ...this.chartConfigs.line.plugins,
                            title: {
                                display: true,
                                text: 'Monthly Statistics',
                                font: {
                                    size: 16
                                }
                            }
                        }
                    });
                }
            });
    }
    
    /**
     * Create department distribution chart
     */
    createDepartmentDistributionChart(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch('../api/charts.php?action=department_distribution')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.createChart(containerId, 'polarArea', data.chartData, {
                        ...this.chartConfigs.polarArea,
                        plugins: {
                            ...this.chartConfigs.polarArea.plugins,
                            title: {
                                display: true,
                                text: 'Department Distribution',
                                font: {
                                    size: 16
                                }
                            }
                        }
                    });
                }
            });
    }
    
    /**
     * Destroy all charts
     */
    destroyAllCharts() {
        this.charts.forEach((chart, chartId) => {
            chart.destroy();
        });
        this.charts.clear();
    }
    
    /**
     * Resize all charts
     */
    resizeAllCharts() {
        this.charts.forEach((chart, chartId) => {
            chart.resize();
        });
    }
}

// Initialize Chart Manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.chartManager = new ChartManager();
    window.chartManager.init();
    
    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            window.chartManager.resizeAllCharts();
        }, 250);
    });
    
    // Handle tab changes (for charts in hidden tabs)
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
        tab.addEventListener('shown.bs.tab', () => {
            setTimeout(() => {
                window.chartManager.resizeAllCharts();
            }, 100);
        });
    });
});

// Export for use in other files
window.ChartManager = ChartManager;

// Utility functions
window.CHART_UTILS = {
    /**
     * Format number with commas
     */
    formatNumber: (num) => {
        return num.toLocaleString();
    },
    
    /**
     * Format percentage
     */
    formatPercentage: (num) => {
        return num.toFixed(1) + '%';
    },
    
    /**
     * Generate random data
     */
    generateRandomData: (count, min, max) => {
        return Array.from({ length: count }, () => 
            Math.floor(Math.random() * (max - min + 1)) + min
        );
    },
    
    /**
     * Generate time series data
     */
    generateTimeSeriesData: (days, startValue, variance) => {
        const data = [startValue];
        for (let i = 1; i < days; i++) {
            const change = (Math.random() - 0.5) * variance * 2;
            const newValue = Math.max(0, data[i - 1] + change);
            data.push(Math.round(newValue * 10) / 10);
        }
        return data;
    },
    
    /**
     * Get month names
     */
    getMonthNames: (count = 12) => {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return months.slice(0, count);
    },
    
    /**
     * Get day names
     */
    getDayNames: () => {
        return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    },
    
    /**
     * Calculate average
     */
    calculateAverage: (data) => {
        const sum = data.reduce((a, b) => a + b, 0);
        return sum / data.length;
    },
    
    /**
     * Calculate total
     */
    calculateTotal: (data) => {
        return data.reduce((a, b) => a + b, 0);
    },
    
    /**
     * Calculate growth rate
     */
    calculateGrowthRate: (current, previous) => {
        if (previous === 0) return 0;
        return ((current - previous) / previous) * 100;
    }
};