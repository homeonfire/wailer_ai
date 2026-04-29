<?php

//Дашборд на базе ECharts с отображением базовых показателей бота

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Дашборд статистики</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- ECharts -->
    <script src="https://cdn.jsdelivr.net/npm/echarts/dist/echarts.min.js"></script>

    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        body {
            background-color: #f7f9fc;
            padding: 30px;
            font-family: 'Segoe UI', sans-serif;
        }

        .card {
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.05);
        }

        .chart-box {
            width: 100%;
            height: 350px;
        }

        .table thead {
            background-color: #f1f3f5;
        }

        h1 {
            font-size: 2rem;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>

<div class="container">
    <h1 class="text-center">Дашборд статистики</h1>

    <div class="row mb-4">
        <div class="col-md-6">
            <label class="form-label">Диапазон дат</label>
            <input type="text" id="dateRange" class="form-control" placeholder="Выберите даты">
        </div>
    </div>

    <div class="row g-4">

        <div class="col-md-6">
            <div class="card p-3">
                <!--                <h5>Линейный график</h5>-->
                <div id="lineChart" class="chart-box"></div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card p-3">
                <!--                <h5>Гистограмма</h5>-->
                <div id="barChart" class="chart-box"></div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card p-3">
                <!--                <h5>Гистограмма</h5>-->
                <div id="usageChart" class="chart-box"></div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card p-3">
                <!--                <h5>Гистограмма</h5>-->
                <div id="stageChart" class="chart-box"></div>
            </div>
        </div>

        <div class="col-md-3">
            <div id="card_total_users"></div>
        </div>

        <div class="col-md-3">
            <div id="card_total_users1"></div>
        </div>

        <div class="col-md-3">
            <div id="card_total_users2"></div>
        </div>

    </div>
</div>

<script>
    // Универсальные функции визуализации

    function draw_line_chart(id, title, labels, values) {
        const chart = echarts.init(document.getElementById(id));
        chart.setOption({
            title: {text: title, left: 'center'},
            tooltip: {trigger: 'axis'},
            xAxis: {type: 'category', data: labels},
            yAxis: {type: 'value'},
            series: [{
                name: title,
                data: values,
                type: 'line',
                smooth: true,
                areaStyle: {}
            }]
        });
    }

    function draw_bar_chart(id, title, labels, values) {
        const chart = echarts.init(document.getElementById(id));
        chart.setOption({
            title: {text: title, left: 'center'},
            tooltip: {trigger: 'axis'},
            xAxis: {type: 'category', data: labels},
            yAxis: {type: 'value'},
            series: [{
                name: title,
                data: values,
                type: 'bar',
                itemStyle: {borderRadius: 5}
            }]
        });
    }

    function draw_pie_chart(id, title, labels, values) {
        const chart = echarts.init(document.getElementById(id));
        chart.setOption({
            title: {text: title, left: 'center'},
            tooltip: {trigger: 'item'},
            legend: {bottom: 'bottom'},
            series: [{
                name: title,
                type: 'pie',
                radius: '60%',
                data: labels.map((label, i) => ({name: label, value: values[i]})),
                emphasis: {
                    itemStyle: {shadowBlur: 10, shadowOffsetX: 0, shadowColor: 'rgba(0, 0, 0, 0.3)'}
                }
            }]
        });
    }

    function draw_table(id, labels, values) {
        const tbody = document.getElementById(id).querySelector('tbody');
        tbody.innerHTML = '';
        for (let i = 0; i < labels.length; i++) {
            const row = document.createElement('tr');
            row.innerHTML = `<td>${labels[i]}</td><td>${values[i]}</td>`;
            tbody.appendChild(row);
        }
    }

    // Глобальные переменные

    function fetchAndRender(start, end) {
        fetch(`get_data.php?start=${start}&end=${end}`)
            .then(res => res.json())
            .then(data => {
                draw_line_chart('lineChart', 'Уникальные диалоги', data.unique_user_messages.labels, data
                    .unique_user_messages.values);
                draw_bar_chart('barChart', 'Количество сообщений', data.messages.labels, data.messages.values);
                draw_bar_chart('usageChart', 'Затраты в $', data.costs.labels, data.costs.values);
                draw_bar_chart('stageChart', 'Этапы', data.stages.labels, data.stages.values);

            });
    }

    function format_number(num) {
        return num.toLocaleString('ru-RU'); // Используем пробел как разделитель разрядов
    }

    function draw_number_card(id, title, value) {
        const container = document.getElementById(id);
        if (!container) return;

        container.innerHTML = `
      <div class="p-4 bg-white rounded shadow-sm text-center">
        <div class="text-muted mb-2" style="font-size: 1rem;">${title}</div>
        <div class="fw-bold" style="font-size: 2.4rem;">${format_number(value)}</div>
      </div>
    `;
    }

    flatpickr("#dateRange", {
        mode: "range",
        dateFormat: "Y-m-d",
        defaultDate: [new Date(new Date().setDate(new Date().getDate() - 7)), new Date()],
        onClose: function (selectedDates) {
            if (selectedDates.length === 2) {
                const start = selectedDates[0].toISOString().slice(0, 10);
                const end = selectedDates[1].toISOString().slice(0, 10);
                fetchAndRender(start, end);
            }
        }
    });

    // Первая загрузка при старте
    const today = new Date().toISOString().slice(0, 10);
    const weekAgo = new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);
    fetchAndRender(weekAgo, today);
</script>

</body>
</html>