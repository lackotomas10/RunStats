const hodnotyGrafu = window.hodnotyGrafu;
const nazevGrafu = window.nazevGrafu;
const dulezitaBarva = getComputedStyle(document.documentElement)
    .getPropertyValue("--Dulezite")
    .trim();

const rgbKanaly = dulezitaBarva.match(/\d+/g);
const pruhlednaDulezitaBarva =`rgba(${rgbKanaly[0]}, ${rgbKanaly[1]}, ${rgbKanaly[2]}, 0.3)`;
const menepruhlednaDulezitaBarva =`rgba(${rgbKanaly[0]}, ${rgbKanaly[1]}, ${rgbKanaly[2]}, 0.6)`;

new Chart(document.getElementById("Graf"), {
    type: "line",
    data: {
        labels: [
            "Leden", "Únor", "Březen", "Duben", "Květen", "Červen",
            "Červenec", "Srpen", "Září", "Říjen", "Listopad", "Prosinec"
        ],
        datasets: [{
            backgroundColor: dulezitaBarva,
            borderColor: pruhlednaDulezitaBarva,
            label: nazevGrafu,
            pointRadius: 4,
            data: hodnotyGrafu
        }]
    },
    options: {
        responsive: true,
        aspectRatio: 16 / 9,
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
            backgroundColor: menepruhlednaDulezitaBarva,
            borderColor: menepruhlednaDulezitaBarva,
            pointRadius: 5,
            pointHoverRadius: 8
        }]
    },
    options: {
        aspectRatio: 16 / 9,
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
            borderColor: dulezitaBarva,
            backgroundColor: pruhlednaDulezitaBarva,
            pointRadius: 3,
            tension: 0.25,
            fill: true
        }]
    },
    options: {
        aspectRatio: 16 / 9,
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

new Chart(document.getElementById("KumulativniGraf"), {
    type: "line",
    data: {
        datasets: [{
            label: window.kumulativniPopisek,
            data: window.kumulativniBodyGrafu,
            borderColor: dulezitaBarva,
            backgroundColor: pruhlednaDulezitaBarva,
            pointRadius: 2,
            tension: 0,
            fill: false
        }]
    },
    options: {
        responsive: true,
        aspectRatio: 16 / 9,
        scales: {
            x: {
                type: "linear",
                min: Date.UTC(window.rokKumulativnihoGrafu, 0, 1),
                max: Date.UTC(window.rokKumulativnihoGrafu, 11, 31),
                title: {
                    display: true,
                    text: "Datum aktivity (" + window.rokKumulativnihoGrafu + ")"
                },
                ticks: {
                    callback: function (value) {
                        return formatScatterValue(value, "datum");
                    }
                }
            },
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: window.kumulativniHodnotaPopisek
                }
            }
        },
        plugins: {
            legend: { display: false },
            title: {
                display: true,
                text: window.kumulativniPopisek + " (" + window.rokKumulativnihoGrafu + ")"
            },
            tooltip: {
                callbacks: {
                    title: function (items) {
                        return formatScatterValue(items[0].parsed.x, "datum");
                    },
                    label: function (context) {
                        return window.kumulativniHodnotaPopisek + ": "
                            + formatScatterValue(context.parsed.y, "cislo");
                    }
                }
            }
        }
    }
});