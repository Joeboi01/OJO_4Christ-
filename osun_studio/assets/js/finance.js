document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('financeChart');

    // The financeData variable is created in a <script> tag in finance.php
    if (ctx && typeof financeData !== 'undefined') {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Total Earnings', 'Total Deposits', 'Total Balances'],
                datasets: [{
                    label: 'Amount ($)',
                    data: [
                        financeData.total_earnings,
                        financeData.total_deposits,
                        financeData.total_balances
                    ],
                    backgroundColor: [
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(54, 162, 235, 0.2)',
                        'rgba(255, 99, 132, 0.2)'
                    ],
                    borderColor: [
                        'rgba(75, 192, 192, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 99, 132, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Financial Overview'
                    }
                }
            }
        });
    }
});