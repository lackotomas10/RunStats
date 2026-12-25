"use strict";

(() => {
    const months = [
        "Leden", "Únor", "Březen", "Duben", "Květen", "Červen",
        "Červenec", "Srpen", "Září", "Říjen", "Listopad", "Prosinec"
    ];
    const charts = window.wrappedGrafy;
    const typeCanvas = document.getElementById("GrafTypu");
    const shoeCanvas = document.getElementById("GrafBot");

    function showChartError(canvas) {
        if (!canvas) {
            return;
        }
        const message = document.createElement("p");
        message.setAttribute("role", "alert");
        message.textContent = "Graf se nepodařilo načíst.";
        canvas.replaceWith(message);
    }

    if (!typeCanvas && !shoeCanvas) {
        return;
    }
    if (typeof Chart === "undefined" || !charts) {
        showChartError(typeCanvas);
        showChartError(shoeCanvas);
        return;
    }

    const colors = [
        "rgb(252, 82, 0)", "rgb(130, 19, 235)", "rgb(10, 180, 200)",
        "rgb(241, 207, 10)", "rgb(214, 92, 51)", "rgb(90, 190, 110)",
        "rgb(223, 176, 250)", "rgb(240, 90, 150)"
    ];

    if (typeCanvas) {
        const metricSelect = document.getElementById("MetrikaTypu");
        const metricLabels = {
            vzdalenost: { title: "Měsíční vzdálenost podle typu aktivity", unit: "km" },
            aktivity: { title: "Počet aktivit podle typu a měsíce", unit: "aktivit" },
            cas: { title: "Aktivní čas podle typu aktivity a měsíce", unit: "h" }
        };
        const typeChart = new Chart(typeCanvas, {
            type: "bar",
            data: { labels: months, datasets: [] },
            options: {
                responsive: true,
                aspectRatio: 16 / 9,
                interaction: { mode: "index", intersect: false },
                scales: {
                    x: { stacked: true },
                    y: { stacked: true, beginAtZero: true }
                },
                plugins: {
                    title: { display: true, text: metricLabels[metricSelect.value].title }
                }
            }
        });

        function updateTypeChart() {
            const metric = metricSelect.value;
            const selectedMetric = metricLabels[metric];
            typeChart.data.datasets = charts.typy.map((activity, index) => ({
                label: activity.nazev,
                data: activity[metric],
                backgroundColor: colors[index % colors.length],
                borderColor: colors[index % colors.length],
                borderWidth: 1
            }));
            typeChart.options.plugins.title.text = selectedMetric.title;
            typeChart.options.scales.y.title = {
                display: true,
                text: selectedMetric.unit
            };
            typeChart.update();
        }

        metricSelect.addEventListener("change", updateTypeChart);
        updateTypeChart();
    }

    if (shoeCanvas) {
        new Chart(shoeCanvas, {
            type: "line",
            data: {
                labels: months,
                datasets: charts.boty.map((shoe, index) => ({
                    label: shoe.nazev,
                    data: shoe.vzdalenost,
                    borderColor: colors[index % colors.length],
                    backgroundColor: colors[index % colors.length],
                    pointRadius: 3,
                    tension: 0.25
                }))
            },
            options: {
                responsive: true,
                aspectRatio: 16 / 9,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: "Vzdálenost (km)" }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.label + ": "
                                + Number(context.parsed.y).toLocaleString("cs-CZ", {
                                    maximumFractionDigits: 1
                                }) + " km"
                        }
                    }
                }
            }
        });
    }
})();
