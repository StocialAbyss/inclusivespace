const stats = window.adminStats || {};

let trendChart = null;
let statusChart = null;

function isHighContrastEnabled() {
    return document.documentElement.classList.contains("a11y-contrast");
}

function palette() {
    if (isHighContrastEnabled()) {
        return {
            line: "#39ff14",
            fill: "rgba(57, 255, 20, 0.2)",
            grid: "rgba(255, 255, 255, 0.25)",
            ticks: "#ffffff",
            doughnut: ["#39ff14", "#00e5ff", "#ffffff"]
        };
    }

    return {
        line: "#1d4ed8",
        fill: "rgba(29, 78, 216, 0.12)",
        grid: "rgba(17, 24, 39, 0.12)",
        ticks: "#111827",
        doughnut: ["#16a34a", "#f59e0b", "#8b5cf6"]
    };
}

function buildTrendChart() {
    const trendCanvas = document.getElementById("bookingTrendChart");
    if (!trendCanvas || typeof Chart === "undefined") {
        return;
    }

    if (trendChart) {
        trendChart.destroy();
    }

    const colors = palette();
    trendChart = new Chart(trendCanvas, {
        type: "line",
        data: {
            labels: stats.bookingLabels || [],
            datasets: [{
                label: "Bookings",
                data: stats.bookingData || [],
                borderColor: colors.line,
                backgroundColor: colors.fill,
                fill: true,
                tension: 0.25
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            resizeDelay: 200,
            animation: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { color: colors.grid }, ticks: { color: colors.ticks } },
                y: { grid: { color: colors.grid }, ticks: { color: colors.ticks } }
            }
        }
    });
}

function buildStatusChart() {
    const statusCanvas = document.getElementById("roomStatusChart");
    if (!statusCanvas || typeof Chart === "undefined") {
        return;
    }

    if (statusChart) {
        statusChart.destroy();
    }

    const colors = palette();
    statusChart = new Chart(statusCanvas, {
        type: "doughnut",
        data: {
            labels: stats.roomStatusLabels || [],
            datasets: [{
                data: stats.roomStatusData || [],
                backgroundColor: colors.doughnut,
                borderColor: isHighContrastEnabled() ? "#000" : "#fff",
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            resizeDelay: 200,
            animation: false,
            plugins: {
                legend: {
                    labels: {
                        color: colors.ticks
                    }
                }
            }
        }
    });
}

function buildCharts() {
    buildTrendChart();
    buildStatusChart();
}

window.addEventListener("a11yContrastChanged", buildCharts);

if (typeof Chart !== "undefined") {
    buildCharts();
}