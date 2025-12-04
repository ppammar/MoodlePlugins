/**
 * AMD module to render dimension bar charts in CSAT report.
 *
 * @module     local_csat_report/dimension_bar
 * @package    local_csat_report
 */
define(['core/chartjs'], function(Chart) {

    /**
     * Initialize all dimension bar chart placeholders.
     */
    function init() {
        const charts = document.querySelectorAll('.csat-dimension-bar .chart-area');

        charts.forEach(function(el) {
            try {
                const labels = JSON.parse(el.dataset.chartLabels || '[]');
                const values = JSON.parse(el.dataset.chartValues || '[]');
                const title = el.dataset.chartTitle || '';

                if (!labels.length || !values.length) {
                    return;
                }

                const canvas = document.createElement('canvas');
                el.appendChild(canvas);

                new Chart(canvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: title,
                            data: values,
                            backgroundColor: [
                                'rgba(75, 192, 192, 0.6)',
                                'rgba(54, 162, 235, 0.6)',
                                'rgba(255, 206, 86, 0.6)',
                                'rgba(255, 99, 132, 0.6)'
                            ],
                            borderColor: [
                                'rgba(75, 192, 192, 1)',
                                'rgba(54, 162, 235, 1)',
                                'rgba(255, 206, 86, 1)',
                                'rgba(255, 99, 132, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { display: false },
                            title: {
                                display: true,
                                text: title
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: { callback: value => value + '%' }
                            }
                        }
                    }
                });
            } catch (e) {
                // Fail silently if invalid JSON or other issues
                console.error('CSAT dimension_bar error:', e);
            }
        });
    }

    return { init: init };
});

