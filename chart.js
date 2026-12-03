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