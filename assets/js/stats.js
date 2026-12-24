$(function () {
    var PALETTE = ['#4a6fa5', '#f0a500', '#388e3c', '#d32f2f', '#8e44ad', '#16a085', '#7f8c8d'];

    function summary(data) {
        return data.labels.map(function (l, i) { return l + ': ' + data.values[i]; }).join(', ') || 'No data';
    }

    function drawPie(id, data, type) {
        return new Chart(document.getElementById(id), {
            type: type,
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.values,
                    backgroundColor: PALETTE,
                    label: 'Tasks'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: type === 'doughnut', position: 'bottom' } },
                scales: type === 'bar' ? { y: { beginAtZero: true, ticks: { precision: 0 } } } : {}
            }
        });
    }

    $.getJSON('api/stats.php' + window.location.search).done(function (d) {
        // KPI
        $('#kpi-total').text(d.kpis.total);
        $('#kpi-completed').text(d.kpis.completed);
        $('#kpi-overdue').text(d.kpis.overdue);
        $('#kpi-avg').text(d.kpis.avg_completion + '%');
        $('#kpi-rate').text(d.kpis.rate + '%');
        $('#kpi-bar').attr('aria-valuenow', d.kpis.rate).find('span').css('width', d.kpis.rate + '%');

        // Графики
        drawPie('chartStatus', d.status, 'doughnut');
        drawPie('chartPriority', d.priority, 'bar');
        drawPie('chartCategory', d.category, 'bar');

        new Chart(document.getElementById('chartMonthly'), {
            type: 'bar',
            data: {
                labels: d.monthly.labels,
                datasets: [
                    { label: 'Created',   data: d.monthly.created,   backgroundColor: '#4a6fa5' },
                    { label: 'Completed', data: d.monthly.completed, backgroundColor: '#388e3c' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });

        // Текстовое описание для скринридеров
        $('#txtStatus').text(summary(d.status));
        $('#txtPriority').text(summary(d.priority));
        $('#txtCategory').text(summary(d.category));
        $('#txtMonthly').text(d.monthly.labels.map(function (l, i) {
            return l + ': created ' + d.monthly.created[i] + ', completed ' + d.monthly.completed[i];
        }).join('; ') || 'No data');
    }).fail(function () {
        $('#statsError').text('Could not load statistics.').prop('hidden', false);
    });

    $('#btnPrint').on('click', function () { window.print(); });
});

