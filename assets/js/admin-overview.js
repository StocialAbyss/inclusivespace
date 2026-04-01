const stats = window.adminStats || {};

let trendChart = null;
let statusChart = null;
let popularChart = null;

function isHighContrastEnabled() {
    return document.documentElement.classList.contains("a11y-contrast");
}

function isDarkModeEnabled() {
    return document.documentElement.classList.contains("a11y-dark");
}

function palette() {
    if (isHighContrastEnabled()) {
        return {
            line: "#39ff14",
            fill: "rgba(57, 255, 20, 0.2)",
            grid: "rgba(255, 255, 255, 0.25)",
            ticks: "#ffffff",
            doughnut: ["#39ff14", "#00e5ff", "#ffffff"],
            bar: "#00e5ff"
        };
    }
    if (isDarkModeEnabled()) {
        return {
            line: "#8ab4ff",
            fill: "rgba(138, 180, 255, 0.2)",
            grid: "rgba(219, 231, 255, 0.25)",
            ticks: "#e6eeff",
            doughnut: ["#60d394", "#fbbf24", "#8ea2cc"],
            bar: "#7aa6ff"
        };
    }

    return {
        line: "#1d4ed8",
        fill: "rgba(29, 78, 216, 0.12)",
        grid: "rgba(17, 24, 39, 0.12)",
        ticks: "#111827",
        doughnut: ["#16a34a", "#f59e0b", "#6b7280"],
        bar: "#f4a261"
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

function buildPopularRoomsChart() {
    const popularCanvas = document.getElementById('popularRoomsChart');
    if (!popularCanvas || typeof Chart === "undefined" || !stats.popularRoomLabels || stats.popularRoomLabels.length === 0) {
        return;
    }

    if (popularChart) popularChart.destroy();

    const colors = palette();
    popularChart = new Chart(popularCanvas, {
        type: 'bar',
        data: {
            labels: stats.popularRoomLabels,
            datasets: [{
                label: 'Total Bookings',
                data: stats.popularRoomData,
                backgroundColor: colors.bar, 
                borderColor: isHighContrastEnabled() ? "#000" : "transparent",
                borderWidth: isHighContrastEnabled() ? 2 : 0,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false, // Disabled for accessibility consistency
            scales: {
                x: { grid: { color: colors.grid, display: false }, ticks: { color: colors.ticks } },
                y: {
                    beginAtZero: true,
                    grid: { color: colors.grid },
                    ticks: { precision: 0, color: colors.ticks }
                }
            },
            plugins: {
                legend: { display: false } 
            }
        }
    });
}

function buildCharts() {
    buildTrendChart();
    buildStatusChart();
    buildPopularRoomsChart()
}

window.addEventListener("a11yContrastChanged", buildCharts);
window.addEventListener("a11yModeChanged", buildCharts);

const overviewRoot = document.documentElement;
if (overviewRoot && typeof MutationObserver !== "undefined") {
    const observer = new MutationObserver(() => {
        buildCharts();
    });
    observer.observe(overviewRoot, { attributes: true, attributeFilter: ["class"] });
}

if (typeof Chart !== "undefined") {
    buildCharts();
}
