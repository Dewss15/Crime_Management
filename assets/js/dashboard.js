// Dashboard Charts using Chart.js

// Chart.js default configuration
Chart.defaults.font.family = "'Poppins', sans-serif";
Chart.defaults.color = '#6b7280';
Chart.defaults.plugins.legend.display = true;
Chart.defaults.plugins.legend.position = 'bottom';

// Color schemes
const colorSchemes = {
    primary: ['#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#3b82f6'],
    gradient: [
        'rgba(99, 102, 241, 0.8)',
        'rgba(139, 92, 246, 0.8)',
        'rgba(236, 72, 153, 0.8)',
        'rgba(245, 158, 11, 0.8)',
        'rgba(16, 185, 129, 0.8)',
        'rgba(59, 130, 246, 0.8)'
    ],
    status: {
        reported: '#3b82f6',
        investigating: '#f59e0b',
        solved: '#10b981',
        closed: '#6b7280',
        cold_case: '#8b5cf6'
    },
    severity: {
        low: '#10b981',
        medium: '#f59e0b',
        high: '#f97316',
        critical: '#ef4444'
    }
};

// Crime Type Pie Chart
if (typeof crimeTypeData !== 'undefined' && document.getElementById('crimeTypeChart')) {
    const ctx = document.getElementById('crimeTypeChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: crimeTypeData.labels,
            datasets: [{
                data: crimeTypeData.values,
                backgroundColor: colorSchemes.gradient,
                borderColor: '#ffffff',
                borderWidth: 2,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 15,
                        usePointStyle: true,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    cornerRadius: 8,
                    titleFont: {
                        size: 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: 13
                    },
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

// Crime Status Bar Chart
if (typeof crimeStatusData !== 'undefined' && document.getElementById('crimeStatusChart')) {
    const ctx = document.getElementById('crimeStatusChart').getContext('2d');
    
    // Map colors based on status
    const statusColors = crimeStatusData.labels.map(label => {
        const status = label.toLowerCase().replace(' ', '_');
        return colorSchemes.status[status] || colorSchemes.primary[0];
    });
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: crimeStatusData.labels,
            datasets: [{
                label: 'Number of Cases',
                data: crimeStatusData.values,
                backgroundColor: statusColors.map(c => c + 'CC'),
                borderColor: statusColors,
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    cornerRadius: 8,
                    titleFont: {
                        size: 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: 13
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    ticks: {
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Monthly Trend Line Chart
if (typeof monthlyTrendData !== 'undefined' && document.getElementById('monthlyTrendChart')) {
    const ctx = document.getElementById('monthlyTrendChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: monthlyTrendData.labels,
            datasets: [{
                label: 'Crimes Reported',
                data: monthlyTrendData.values,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointBackgroundColor: '#6366f1',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointHoverBackgroundColor: '#ffffff',
                pointHoverBorderColor: '#6366f1',
                pointHoverBorderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    cornerRadius: 8,
                    titleFont: {
                        size: 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: 13
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    ticks: {
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        display: false
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
}

// Crime Severity Polar Area Chart
if (typeof severityData !== 'undefined' && document.getElementById('severityChart')) {
    const ctx = document.getElementById('severityChart').getContext('2d');
    
    // Map colors based on severity
    const severityColors = severityData.labels.map(label => {
        const severity = label.toLowerCase();
        return colorSchemes.severity[severity] || colorSchemes.primary[0];
    });
    
    new Chart(ctx, {
        type: 'polarArea',
        data: {
            labels: severityData.labels,
            datasets: [{
                data: severityData.values,
                backgroundColor: severityColors.map(c => c + 'CC'),
                borderColor: severityColors,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 15,
                        usePointStyle: true,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    cornerRadius: 8,
                    titleFont: {
                        size: 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: 13
                    },
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed.r || 0;
                            return `${label}: ${value} cases`;
                        }
                    }
                }
            },
            scales: {
                r: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        font: {
                            size: 11
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                }
            }
        }
    });
}

// Animate stat numbers on page load
document.addEventListener('DOMContentLoaded', () => {
    const statNumbers = document.querySelectorAll('.stat-content h3');
    
    statNumbers.forEach(stat => {
        const target = parseInt(stat.textContent);
        if (isNaN(target)) return;
        
        let current = 0;
        const increment = target / 50;
        const duration = 1000;
        const stepTime = duration / 50;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                stat.textContent = target;
                clearInterval(timer);
            } else {
                stat.textContent = Math.floor(current);
            }
        }, stepTime);
    });
});

// Refresh dashboard data (if implementing real-time updates)
function refreshDashboard() {
    // This would typically make an AJAX call to fetch updated data
    console.log('Dashboard refresh triggered');
    // location.reload(); // Simple refresh - replace with AJAX in production
}

// Auto-refresh every 5 minutes (optional)
// setInterval(refreshDashboard, 300000);

// Export chart as image
function exportChartAsImage(chartId) {
    const canvas = document.getElementById(chartId);
    if (canvas) {
        const url = canvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.download = `${chartId}_${Date.now()}.png`;
        link.href = url;
        link.click();
    }
}

// Print dashboard
function printDashboard() {
    window.print();
}

console.log('Dashboard charts initialized');
