"use strict";

(() => {
    const data = window.wrappedGrafy;
    const typeChart = document.getElementById("GrafTypu");
    const metricSelect = document.getElementById("MetrikaTypu");
    const shoeCanvas = document.getElementById("GrafBot");
    const typeColors = [
        "#e5243b", "#f0c900", "#e56b00", "#20a6b0",
        "#226a82", "#752b91", "#92b62c", "#e0448b"
    ];
    const gap = 4;
    const metrics = {
        aktivity: { label: "aktivit", title: "Počet aktivit" },
        vzdalenost: { label: "km", title: "Vzdálenost" },
        cas: { label: "h", title: "Aktivní čas" }
    };

    function formatNumber(value, digits) {
        return Number(value).toLocaleString("cs-CZ", {
            maximumFractionDigits: digits
        });
    }

    function activityNoun(count) {
        const lastTwoDigits = count % 100;
        const lastDigit = count % 10;
        if (lastTwoDigits >= 12 && lastTwoDigits <= 14) {
            return "aktivit";
        }
        if (lastDigit === 1) {
            return "aktivita";
        }
        return lastDigit >= 2 && lastDigit <= 4 ? "aktivity" : "aktivit";
    }

    function metricValue(item, metric) {
        if (metric === "aktivity") {
            return 1;
        }
        return metric === "cas" ? item.cas / 3600 : item.vzdalenost;
    }

    function totalForType(type, metric) {
        return metric === "aktivity"
            ? type.pocet
            : type.aktivity.reduce((total, activity) => total + metricValue(activity, metric), 0);
    }

    function layoutTreemap(items, bounds, weightFor, drawTile) {
        if (items.length === 0 || bounds.width <= 0 || bounds.height <= 0) {
            return;
        }
        if (items.length === 1) {
            drawTile(items[0], bounds);
            return;
        }

        const weights = items.map((item) => Math.max(0, weightFor(item)));
        const positiveWeights = weights.filter((weight) => weight > 0);
        const minimumWeight = positiveWeights.length > 0
            ? positiveWeights.reduce((sum, weight) => sum + weight, 0) / positiveWeights.length * 0.02
            : 1;
        const adjustedWeights = weights.map((weight) => weight > 0 ? weight : minimumWeight);
        const totalWeight = adjustedWeights.reduce((sum, weight) => sum + weight, 0);
        let leftWeight = 0;
        let splitIndex = 1;
        let closestDifference = Infinity;
        for (let index = 1; index < items.length; index++) {
            leftWeight += adjustedWeights[index - 1];
            const difference = Math.abs(totalWeight / 2 - leftWeight);
            if (difference < closestDifference) {
                closestDifference = difference;
                splitIndex = index;
            }
        }

        const weightBeforeSplit = adjustedWeights
            .slice(0, splitIndex)
            .reduce((sum, weight) => sum + weight, 0);
        const ratio = weightBeforeSplit / totalWeight;
        if (bounds.width >= bounds.height) {
            const split = bounds.width * ratio;
            const inset = Math.min(gap / 2, split / 2, (bounds.width - split) / 2);
            layoutTreemap(
                items.slice(0, splitIndex),
                { x: bounds.x, y: bounds.y, width: Math.max(0, split - inset), height: bounds.height },
                weightFor,
                drawTile
            );
            layoutTreemap(
                items.slice(splitIndex),
                {
                    x: bounds.x + split + inset,
                    y: bounds.y,
                    width: Math.max(0, bounds.width - split - inset),
                    height: bounds.height
                },
                weightFor,
                drawTile
            );
        } else {
            const split = bounds.height * ratio;
            const inset = Math.min(gap / 2, split / 2, (bounds.height - split) / 2);
            layoutTreemap(
                items.slice(0, splitIndex),
                { x: bounds.x, y: bounds.y, width: bounds.width, height: Math.max(0, split - inset) },
                weightFor,
                drawTile
            );
            layoutTreemap(
                items.slice(splitIndex),
                {
                    x: bounds.x,
                    y: bounds.y + split + inset,
                    width: bounds.width,
                    height: Math.max(0, bounds.height - split - inset)
                },
                weightFor,
                drawTile
            );
        }
    }

    function svgElement(tag, attributes) {
        const element = document.createElementNS("http://www.w3.org/2000/svg", tag);
        Object.entries(attributes).forEach(([name, value]) => {
            element.setAttribute(name, String(value));
        });
        return element;
    }

    function blendWithWhite(hex, amount) {
        const channels = hex.match(/[a-f\d]{2}/gi).map((channel) => parseInt(channel, 16));
        const blended = channels.map((channel) => Math.round(channel + (255 - channel) * amount));
        return "#" + blended.map((channel) => channel.toString(16).padStart(2, "0")).join("");
    }

    function readableTextColor(hex) {
        const channels = hex.match(/[a-f\d]{2}/gi).map((channel) => parseInt(channel, 16));
        const brightness = (channels[0] * 299 + channels[1] * 587 + channels[2] * 114) / 1000;
        return brightness > 160 ? "#171717" : "#ffffff";
    }

    function addLabels(group, bounds, lines, color, minimumFontSize) {
        if (bounds.width < 28 || bounds.height < 18) {
            return;
        }
        const fontSize = Math.min(
            19,
            Math.max(minimumFontSize, Math.min(bounds.width / 13, bounds.height / 2.5))
        );
        const maxCharacters = Math.max(3, Math.floor((bounds.width - 14) / (fontSize * 0.58)));
        const visibleLines = bounds.height >= fontSize * 2.8 ? lines.slice(0, 2) : lines.slice(0, 1);
        const lineHeight = fontSize * 1.15;
        const firstY = bounds.y + (bounds.height - visibleLines.length * lineHeight) / 2 + fontSize;
        visibleLines.forEach((line, index) => {
            const text = svgElement("text", {
                x: bounds.x + 8,
                y: firstY + index * lineHeight,
                fill: color,
                "font-size": fontSize,
                "font-family": "sans-serif",
                "font-weight": index === 0 ? 600 : 400,
                "pointer-events": "none"
            });
            text.textContent = line.length > maxCharacters
                ? line.slice(0, Math.max(1, maxCharacters - 1)) + "…"
                : line;
            group.append(text);
        });
    }

    function addTile(parent, bounds, fill, title, labels, minimumFontSize) {
        const group = svgElement("g", {});
        group.append(svgElement("rect", {
            x: bounds.x,
            y: bounds.y,
            width: Math.max(0, bounds.width),
            height: Math.max(0, bounds.height),
            rx: "1",
            fill,
            stroke: "#ffffff",
            "stroke-width": "2"
        }));
        const titleElement = svgElement("title", {});
        titleElement.textContent = title;
        group.append(titleElement);
        addLabels(group, bounds, labels, readableTextColor(fill), minimumFontSize);
        parent.append(group);
        return group;
    }

    function createSvg() {
        const chartWidth = typeChart.clientWidth;
        const chartHeight = chartWidth * 560 / 1100;
        const svg = svgElement("svg", {
            viewBox: "0 0 " + chartWidth + " " + chartHeight,
            role: "img",
            "aria-label": "Interaktivní graf typů aktivit a jednotlivých aktivit",
            preserveAspectRatio: "xMidYMid meet"
        });
        svg.style.display = "block";
        svg.style.width = "100%";
        svg.style.maxWidth = "100%";
        svg.style.height = "auto";
        typeChart.replaceChildren(svg);
        return { svg, chartWidth, chartHeight };
    }

    function renderTypeChart(types, metric, selectedIndex) {
        const { svg, chartWidth, chartHeight } = createSvg();
        const metricLabel = metrics[metric].label;
        const originalTotals = types.map((type) => totalForType(type, metric));
        const total = originalTotals.reduce((sum, value) => sum + value, 0);

        const sortedTypes = types
            .map((type, index) => ({ type, index }))
            .sort((first, second) => originalTotals[second.index] - originalTotals[first.index]);

        layoutTreemap(
            sortedTypes,
            { x: 0, y: 0, width: chartWidth, height: chartHeight },
            ({ index }) => originalTotals[index],
            ({ type, index }, bounds) => {
                const color = typeColors[index % typeColors.length];
                const selected = index === selectedIndex;
                const typeGroup = svgElement("g", {
                    "data-type-index": index,
                    role: "button",
                    tabindex: "0",
                    "aria-pressed": String(selected),
                    "aria-label": type.nazev + ", " + type.pocet + " "
                        + activityNoun(type.pocet) + ". Najeďte nebo vyberte pro detail."
                });
                const share = total > 0 ? originalTotals[index] / total * 100 : 0;
                const metricAmount = metric === "aktivity"
                    ? type.pocet + " " + activityNoun(type.pocet)
                    : formatNumber(originalTotals[index], metric === "cas" ? 1 : 1)
                        + " " + metricLabel;
                const typeTitle = type.nazev + ": " + metricAmount + " ("
                    + formatNumber(share, 1) + " %)";
                typeGroup.append(svgElement("rect", {
                    x: bounds.x,
                    y: bounds.y,
                    width: Math.max(0, bounds.width),
                    height: Math.max(0, bounds.height),
                    fill: color,
                    stroke: selected ? "#111111" : "#ffffff",
                    "stroke-width": selected ? "5" : "3"
                }));
                const titleElement = svgElement("title", {});
                titleElement.textContent = typeTitle;
                typeGroup.append(titleElement);

                if (selected) {
                    const hasHeader = bounds.width > 90 && bounds.height > 70;
                    const headerHeight = hasHeader ? Math.min(42, bounds.height * 0.16) : 0;
                    if (hasHeader) {
                        const headerText = svgElement("text", {
                            x: bounds.x + 10,
                            y: bounds.y + headerHeight * 0.68,
                            fill: readableTextColor(color),
                            "font-size": Math.min(25, headerHeight * 0.52),
                            "font-family": "sans-serif",
                            "font-weight": "700",
                            "pointer-events": "none"
                        });
                        headerText.textContent = type.nazev + " · " + metricAmount;
                        typeGroup.append(headerText);
                    }
                    const activities = type.aktivity
                        .map((activity, activityIndex) => ({ activity, activityIndex }))
                        .sort((first, second) =>
                            metricValue(second.activity, metric) - metricValue(first.activity, metric));
                    layoutTreemap(
                        activities,
                        {
                            x: bounds.x + Math.min(4, bounds.width / 2),
                            y: bounds.y + headerHeight,
                            width: Math.max(0, bounds.width - Math.min(8, bounds.width)),
                            height: Math.max(0, bounds.height - headerHeight - Math.min(4, bounds.height / 2))
                        },
                        ({ activity }) => metricValue(activity, metric),
                        ({ activity, activityIndex }, activityBounds) => {
                            const fill = blendWithWhite(color, 0.08 + (activityIndex % 5) * 0.09);
                            const name = activity.nazev || "Aktivita bez názvu";
                            const activityMetric = metric === "aktivity"
                                ? "1 aktivita"
                                : formatNumber(metricValue(activity, metric), 1) + " " + metricLabel;
                            const activityTitle = name + " · " + activity.datum + " · "
                                + formatNumber(activity.vzdalenost, 1) + " km · "
                                + formatNumber(activity.cas / 60, 0) + " min";
                            addTile(
                                typeGroup,
                                activityBounds,
                                fill,
                                activityTitle,
                                [name, activity.datum + " · " + activityMetric],
                                9
                            );
                        }
                    );
                } else {
                    addLabels(
                        typeGroup,
                        bounds,
                        [type.nazev, metricAmount + " · " + formatNumber(share, 1) + " %"],
                        readableTextColor(color),
                        12
                    );
                }
                svg.append(typeGroup);
            }
        );
    }

    if (typeChart && metricSelect && data) {
        const types = data.typy;
        let selectedIndex = null;
        let pointerIsInside = false;

        function updateChart(focusIndex) {
            renderTypeChart(types, metricSelect.value, selectedIndex);
            if (focusIndex !== undefined) {
                const tile = typeChart.querySelector('[data-type-index="' + focusIndex + '"]');
                if (tile) {
                    tile.focus({ preventScroll: true });
                }
            }
        }
        function selectType(index, restoreFocus) {
            if (selectedIndex === index) {
                return;
            }
            selectedIndex = index;
            updateChart(restoreFocus ? index : undefined);
        }
        function clearSelection() {
            if (selectedIndex !== null) {
                selectedIndex = null;
                updateChart();
            }
        }

        updateChart();
        metricSelect.addEventListener("change", updateChart);
        if ("ResizeObserver" in window) {
            const resizeObserver = new ResizeObserver(updateChart);
            resizeObserver.observe(typeChart);
        } else {
            window.addEventListener("resize", updateChart);
        }
        typeChart.addEventListener("pointerenter", () => {
            pointerIsInside = true;
        });
        typeChart.addEventListener("pointerleave", () => {
            pointerIsInside = false;
            if (!typeChart.contains(document.activeElement)) {
                clearSelection();
            }
        });
        typeChart.addEventListener("pointerover", (event) => {
            const tile = event.target.closest("[data-type-index]");
            if (tile) {
                selectType(Number(tile.dataset.typeIndex));
            }
        });
        typeChart.addEventListener("focusin", (event) => {
            const tile = event.target.closest("[data-type-index]");
            if (tile) {
                selectType(Number(tile.dataset.typeIndex), true);
            }
        });
        typeChart.addEventListener("click", (event) => {
            const tile = event.target.closest("[data-type-index]");
            if (tile) {
                selectType(Number(tile.dataset.typeIndex));
            }
        });
        typeChart.addEventListener("keydown", (event) => {
            const tile = event.target.closest("[data-type-index]");
            if (tile && (event.key === "Enter" || event.key === " ")) {
                event.preventDefault();
                selectType(Number(tile.dataset.typeIndex), true);
            }
        });
        typeChart.addEventListener("focusout", () => {
            window.setTimeout(() => {
                if (!typeChart.contains(document.activeElement) && !pointerIsInside) {
                    clearSelection();
                }
            }, 0);
        });
    }

    if (!shoeCanvas) {
        return;
    }
    if (typeof Chart === "undefined" || !data) {
        const message = document.createElement("p");
        message.setAttribute("role", "alert");
        message.textContent = "Graf se nepodařilo načíst.";
        shoeCanvas.replaceWith(message);
        return;
    }

    const months = [
        "Leden", "Únor", "Březen", "Duben", "Květen", "Červen",
        "Červenec", "Srpen", "Září", "Říjen", "Listopad", "Prosinec"
    ];
    const shoeColors = [
        "rgb(252, 82, 0)", "rgb(130, 19, 235)", "rgb(10, 180, 200)",
        "rgb(241, 207, 10)", "rgb(214, 92, 51)", "rgb(90, 190, 110)",
        "rgb(223, 176, 250)", "rgb(240, 90, 150)"
    ];
    new Chart(shoeCanvas, {
        type: "line",
        data: {
            labels: months,
            datasets: data.boty.map((shoe, index) => ({
                label: shoe.nazev,
                data: shoe.vzdalenost,
                borderColor: shoeColors[index % shoeColors.length],
                backgroundColor: shoeColors[index % shoeColors.length],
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
                title: { display: true, text: "Měsíční vzdálenost v botách" },
                tooltip: {
                    callbacks: {
                        label: (context) => context.dataset.label + ": "
                            + formatNumber(context.parsed.y, 1) + " km"
                    }
                }
            }
        }
    });
})();
