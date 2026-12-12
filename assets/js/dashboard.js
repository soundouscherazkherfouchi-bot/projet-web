'use strict';

document.addEventListener('DOMContentLoaded', function () {
  const canvas = document.getElementById('registrationChart');
  const fallback = document.getElementById('chartFallback');
  const data = window.registrationChartData;

  if (!canvas || !data) return;

  if (typeof Chart === 'undefined') {
    if (fallback) fallback.hidden = false;
    return;
  }

  new Chart(canvas, {
    type: 'doughnut',
    data: {
      labels: data.labels,
      datasets: [{
        data: data.values,
        backgroundColor: ['#218653', '#e4a12b', '#c94b4b', '#557da8'],
        borderColor: '#ffffff',
        borderWidth: 3,
        hoverOffset: 5
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '66%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: { usePointStyle: true, pointStyle: 'circle', padding: 18 }
        },
        tooltip: { enabled: true }
      }
    }
  });
});
