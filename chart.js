const hodnotyGrafu = window.hodnotyGrafu;
const nazevGrafu = window.nazevGrafu;

new Chart(document.getElementById("Graf"), {
    type: "line",
    data: {
        labels: [
            "Leden", "Únor", "Březen", "Duben", "Květen", "Červen",
            "Červenec", "Srpen", "Září", "Říjen", "Listopad", "Prosinec"
        ],
        datasets: [{
            label: nazevGrafu,
            data: hodnotyGrafu
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        },
        plugins: {
            legend: { display: false },
            title: {
                display: true,
                text: nazevGrafu
            }
        }
    }
});

function formatScatterValue(value, axisType) {
    if (axisType === "datum") {
        return new Intl.DateTimeFormat("cs-CZ", {
            day: "numeric",
            month: "short",
            year: "numeric"
        }).format(new Date(Number(value)));
    }

    return Number(value).toLocaleString("cs-CZ", {
        maximumFractionDigits: 2
    });
}

new Chart(document.getElementById("BodovyGraf"), {
    type: "scatter",
    data: {
        datasets: [{
            label: "Aktivity",
            data: window.bodyGrafu,
            backgroundColor: "rgba(23, 59, 99, 0.7)",
            pointRadius: 5,
            pointHoverRadius: 8
        }]
    },
    options: {
        responsive: true,
        scales: {
            x: {
                type: "linear",
                title: {
                    display: true,
                    text: window.popisekOsyX
                },
                ticks: {
                    callback: function (value) {
                        return formatScatterValue(value, window.typOsyX);
                    }
                }
            },
            y: {
                type: "linear",
                title: {
                    display: true,
                    text: window.popisekOsyY
                },
                ticks: {
                    callback: function (value) {
                        return formatScatterValue(value, window.typOsyY);
                    }
                }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    title: function (items) {
                        const activity = items[0].raw;
                        return activity.typ
                            ? activity.nazev + " (" + activity.typ + ")"
                            : activity.nazev;
                    },
                    label: function (context) {
                        const point = context.raw;
                        return window.popisekOsyX + ": "
                            + formatScatterValue(point.x, window.typOsyX)
                            + " | "
                            + window.popisekOsyY + ": "
                            + formatScatterValue(point.y, window.typOsyY);
                    }
                }
            }
        }
    }
});

new Chart(document.getElementById("TydnovyGraf"), {
    type: "line",
    data: {
        labels: window.popiskyTydnu,
        datasets: [{
            label: "Vnímané relativní úsilí",
            data: window.relativniUsiliPoTydnech,
            borderColor: "#b54708",
            backgroundColor: "rgba(181, 71, 8, 0.15)",
            pointRadius: 3,
            tension: 0.25,
            fill: true
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        },
        plugins: {
            legend: { display: false },
            title: {
                display: true,
                text: "Vnímané relativní úsilí po týdnech (" + window.rokRelativnihoUsili + ")"
            }
        }
    }
});