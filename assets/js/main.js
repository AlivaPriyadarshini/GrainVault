// =====================================
// GRAINVAULT - DASHBOARD MAIN JS
// =====================================

document.addEventListener("DOMContentLoaded", () => {
    const chamberContainer = document.getElementById("liveChambers");

    // 1. Live Chamber Temperature Polling (Every 5 seconds)
    async function fetchTemperatures(spikeId = null) {
        if (!chamberContainer) return;

        try {
            const url = spikeId
                ? `../api/temperature.php?spike=${spikeId}`
                : "../api/temperature.php";

            const res = await fetch(url);
            const chambers = await res.json();

            chamberContainer.innerHTML = chambers.map((c) => {
                const isAlert = Boolean(c.alert);
                return `
                    <div class="chamber-card ${isAlert ? "alert" : ""}">
                        <div class="chamber-head">
                            <div>
                                <strong>${c.chamber_name}</strong>
                                <div style="font-size:11px; color:var(--muted);">${c.storage_type}</div>
                            </div>
                            <span class="badge ${isAlert ? "badge-danger" : "badge-safe"}">
                                <i class="fa-solid ${isAlert ? "fa-triangle-exclamation" : "fa-circle-check"}"></i>
                                ${isAlert ? "Temp Alert!" : "Optimal"}
                            </span>
                        </div>

                        <div class="chamber-temp">${Number(c.current_temp).toFixed(1)}°C</div>

                        <div style="display:flex; justify-content:space-between; font-size:12px; color:var(--muted); margin-top:8px;">
                            <span>Target: ${Number(c.target_temp).toFixed(1)}°C</span>
                            <span>Humidity: ${Number(c.current_humidity).toFixed(1)}%</span>
                        </div>
                    </div>
                `;
            }).join("");
        } catch (err) {
            console.error("Sensor polling error:", err);
        }
    }

    if (chamberContainer) {
        fetchTemperatures();
        setInterval(() => fetchTemperatures(), 5000);
    }

    // 2. Demo Temperature Spike Button (For Hackathon Presentation)
    const spikeBtn = document.getElementById("simulateSpikeBtn");
    if (spikeBtn) {
        spikeBtn.addEventListener("click", () => {
            const chamberId = spikeBtn.dataset.chamber || 1;
            fetchTemperatures(chamberId);
        });
    }
});

// 3. Print Specific Digital Warehouse Receipt
function printReceipt(receiptNo) {
    window.print();
}

function printReceipt(receiptNo) {
    const cards = document.querySelectorAll('.e-receipt');
    cards.forEach(card => {
        if (!card.innerText.includes(receiptNo)) {
            card.style.display = 'none';
        }
    });
    window.print();
    cards.forEach(card => {
        card.style.display = '';
    });
}