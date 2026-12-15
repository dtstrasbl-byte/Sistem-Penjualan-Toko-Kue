<?php
require_once 'auth_check.php';
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan & Analitik - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .tab-btn.active { color: #2563eb; border-bottom: 2px solid #2563eb; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex">
        <?php include 'includes/sidebar.php'; ?>

        <main id="mainContent" class="ml-64 flex-1 transition-all duration-300">
            <div class="p-8">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-chart-pie text-indigo-500 mr-2"></i>Laporan & Analitik</h2>
                        <p class="text-sm text-gray-500">Analisis penjualan, produk, dan pendapatan</p>
                    </div>
                </div>

                <!-- Period Filter -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-sm font-semibold text-gray-600"><i class="fas fa-calendar-alt mr-1"></i> Periode:</span>
                        <div class="flex flex-wrap gap-2" id="periodBtns">
                            <button onclick="setPeriod('today')" data-period="today" class="period-btn px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-200 hover:bg-blue-50 hover:border-blue-300 transition-all">Hari Ini</button>
                            <button onclick="setPeriod('7d')" data-period="7d" class="period-btn px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-200 hover:bg-blue-50 hover:border-blue-300 transition-all">7 Hari</button>
                            <button onclick="setPeriod('30d')" data-period="30d" class="period-btn px-3 py-1.5 text-xs font-semibold rounded-lg bg-blue-600 text-white border border-blue-600">30 Hari</button>
                            <button onclick="setPeriod('month')" data-period="month" class="period-btn px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-200 hover:bg-blue-50 hover:border-blue-300 transition-all">Bulan Ini</button>
                            <button onclick="setPeriod('year')" data-period="year" class="period-btn px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-200 hover:bg-blue-50 hover:border-blue-300 transition-all">Tahun Ini</button>
                        </div>
                        <div class="flex items-center gap-2 ml-auto">
                            <input type="date" id="startDate" class="px-3 py-1.5 text-xs border border-gray-200 rounded-lg">
                            <span class="text-gray-400 text-xs">s/d</span>
                            <input type="date" id="endDate" class="px-3 py-1.5 text-xs border border-gray-200 rounded-lg">
                            <button onclick="setPeriod('custom')" class="px-3 py-1.5 text-xs font-semibold bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-all">Filter</button>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="flex border-b border-gray-100">
                        <button onclick="switchTab('penjualan')" class="tab-btn active flex-1 py-3 text-sm font-semibold text-gray-500 hover:text-blue-600 transition-colors" data-tab="penjualan">
                            <i class="fas fa-chart-line mr-1"></i> Penjualan
                        </button>
                        <button onclick="switchTab('produk')" class="tab-btn flex-1 py-3 text-sm font-semibold text-gray-500 hover:text-blue-600 transition-colors" data-tab="produk">
                            <i class="fas fa-trophy mr-1"></i> Produk Terlaris
                        </button>
                        <button onclick="switchTab('pendapatan')" class="tab-btn flex-1 py-3 text-sm font-semibold text-gray-500 hover:text-blue-600 transition-colors" data-tab="pendapatan">
                            <i class="fas fa-money-bill-wave mr-1"></i> Pendapatan
                        </button>
                        <button onclick="switchTab('export')" class="tab-btn flex-1 py-3 text-sm font-semibold text-gray-500 hover:text-blue-600 transition-colors" data-tab="export">
                            <i class="fas fa-download mr-1"></i> Export
                        </button>
                    </div>

                    <!-- Tab 1: Penjualan -->
                    <div class="tab-content active p-6" id="tab-penjualan">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6" id="salesSummary">
                            <div class="bg-gradient-to-br from-violet-500 to-purple-600 rounded-xl p-5 text-white">
                                <p class="text-violet-100 text-xs">Total Pesanan</p>
                                <h3 class="text-2xl font-bold" id="sumOrders">0</h3>
                            </div>
                            <div class="bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl p-5 text-white">
                                <p class="text-emerald-100 text-xs">Pendapatan (Pesanan Selesai)</p>
                                <h3 class="text-2xl font-bold" id="sumRevenue">Rp 0</h3>
                            </div>
                            <div class="bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl p-5 text-white">
                                <p class="text-blue-100 text-xs">Rata-rata / Pesanan</p>
                                <h3 class="text-2xl font-bold" id="sumAvg">Rp 0</h3>
                            </div>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 mb-6" style="height:320px">
                            <canvas id="salesChart"></canvas>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50"><tr>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Pelanggan</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                </tr></thead>
                                <tbody id="salesTable" class="divide-y divide-gray-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 2: Produk Terlaris -->
                    <div class="tab-content p-6" id="tab-produk">
                        <div class="bg-gray-50 rounded-xl p-4 mb-6" style="height:350px">
                            <canvas id="productChart"></canvas>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50"><tr>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Produk</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Terjual</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Pendapatan</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Pesanan</th>
                                </tr></thead>
                                <tbody id="productTable" class="divide-y divide-gray-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 3: Pendapatan -->
                    <div class="tab-content p-6" id="tab-pendapatan">
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                            <div class="lg:col-span-2 bg-gray-50 rounded-xl p-4" style="height:320px">
                                <canvas id="revenueChart"></canvas>
                            </div>
                            <div class="bg-gray-50 rounded-xl p-4" style="height:320px">
                                <canvas id="paymentChart"></canvas>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50"><tr>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Pesanan</th>
                                    <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 uppercase">Pendapatan</th>
                                </tr></thead>
                                <tbody id="revenueTable" class="divide-y divide-gray-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 4: Export -->
                    <div class="tab-content p-6" id="tab-export">
                        <div class="max-w-2xl mx-auto space-y-4">
                            <div class="text-center mb-8">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-indigo-100 flex items-center justify-center">
                                    <i class="fas fa-file-export text-2xl text-indigo-600"></i>
                                </div>
                                <h3 class="text-lg font-bold text-gray-800">Export Data Laporan</h3>
                                <p class="text-sm text-gray-500">Download laporan dalam format CSV (Excel)</p>
                            </div>
                            <a id="exportSales" href="#" class="flex items-center justify-between p-5 bg-white border-2 border-gray-100 rounded-xl hover:border-blue-300 hover:shadow-md transition-all group">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-xl bg-violet-100 flex items-center justify-center"><i class="fas fa-chart-line text-violet-600 text-lg"></i></div>
                                    <div><p class="font-semibold text-gray-800">Laporan Penjualan</p><p class="text-xs text-gray-500">Daftar semua pesanan beserta detail</p></div>
                                </div>
                                <i class="fas fa-download text-gray-300 group-hover:text-blue-500 transition-colors text-lg"></i>
                            </a>
                            <a id="exportProducts" href="#" class="flex items-center justify-between p-5 bg-white border-2 border-gray-100 rounded-xl hover:border-emerald-300 hover:shadow-md transition-all group">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-xl bg-emerald-100 flex items-center justify-center"><i class="fas fa-trophy text-emerald-600 text-lg"></i></div>
                                    <div><p class="font-semibold text-gray-800">Laporan Produk Terlaris</p><p class="text-xs text-gray-500">Ranking produk berdasarkan jumlah terjual</p></div>
                                </div>
                                <i class="fas fa-download text-gray-300 group-hover:text-emerald-500 transition-colors text-lg"></i>
                            </a>
                            <a id="exportRevenue" href="#" class="flex items-center justify-between p-5 bg-white border-2 border-gray-100 rounded-xl hover:border-amber-300 hover:shadow-md transition-all group">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-xl bg-amber-100 flex items-center justify-center"><i class="fas fa-money-bill-wave text-amber-600 text-lg"></i></div>
                                    <div><p class="font-semibold text-gray-800">Laporan Pendapatan</p><p class="text-xs text-gray-500">Total pendapatan per periode</p></div>
                                </div>
                                <i class="fas fa-download text-gray-300 group-hover:text-amber-500 transition-colors text-lg"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

<?php include 'includes/sidebar_js.php'; ?>
<script>
let currentPeriod = '30d';
let charts = {};
const fmt = v => 'Rp ' + Number(v).toLocaleString('id-ID');
const statusCfg = {pending:['Pending','bg-amber-100 text-amber-700'],diproses:['Diproses','bg-blue-100 text-blue-700'],siap_diambil:['Siap Diambil','bg-indigo-100 text-indigo-700'],selesai:['Selesai','bg-emerald-100 text-emerald-700'],dibatalkan:['Dibatalkan','bg-red-100 text-red-700']};

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => { b.classList.remove('active'); });
    document.querySelectorAll('.tab-content').forEach(c => { c.classList.remove('active'); });
    document.querySelector(`[data-tab="${tab}"]`).classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');
    loadData(tab);
}

function setPeriod(p) {
    currentPeriod = p;
    document.querySelectorAll('.period-btn').forEach(b => {
        b.classList.remove('bg-blue-600','text-white','border-blue-600');
        b.classList.add('border-gray-200');
    });
    if (p !== 'custom') {
        const btn = document.querySelector(`[data-period="${p}"]`);
        if(btn) { btn.classList.add('bg-blue-600','text-white','border-blue-600'); btn.classList.remove('border-gray-200'); }
    }
    updateExportLinks();
    const activeTab = document.querySelector('.tab-btn.active')?.dataset.tab || 'penjualan';
    loadData(activeTab);
}

function getParams() {
    let p = `period=${currentPeriod}`;
    if (currentPeriod === 'custom') {
        p += `&start=${document.getElementById('startDate').value}&end=${document.getElementById('endDate').value}`;
    }
    return p;
}

function updateExportLinks() {
    const p = getParams();
    document.getElementById('exportSales').href = `export_laporan.php?type=penjualan&${p}`;
    document.getElementById('exportProducts').href = `export_laporan.php?type=produk&${p}`;
    document.getElementById('exportRevenue').href = `export_laporan.php?type=pendapatan&${p}`;
}

function destroyChart(id) { if(charts[id]) { charts[id].destroy(); delete charts[id]; } }

async function loadData(tab) {
    updateExportLinks();
    try {
        const res = await fetch(`api_laporan.php?type=${tab}&${getParams()}`);
        const data = await res.json();
        if(tab === 'penjualan') renderSales(data);
        else if(tab === 'produk') renderProducts(data);
        else if(tab === 'pendapatan') renderRevenue(data);
    } catch(e) { console.error(e); }
}

function renderSales(data) {
    document.getElementById('sumOrders').textContent = data.summary.total_orders;
    document.getElementById('sumRevenue').textContent = fmt(data.summary.total_revenue);
    document.getElementById('sumAvg').textContent = fmt(Math.round(data.summary.avg_order));

    destroyChart('salesChart');
    const ctx = document.getElementById('salesChart').getContext('2d');
    charts.salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.chart.labels,
            datasets: [{
                label: 'Pendapatan', data: data.chart.revenue, borderColor: '#6366f1',
                backgroundColor: 'rgba(99,102,241,0.1)', fill: true, tension: 0.4, borderWidth: 2,
                pointBackgroundColor: '#6366f1', pointRadius: 3
            }, {
                label: 'Pesanan', data: data.chart.orders, borderColor: '#10b981',
                backgroundColor: 'rgba(16,185,129,0.1)', fill: true, tension: 0.4, borderWidth: 2,
                yAxisID: 'y1', pointBackgroundColor: '#10b981', pointRadius: 3
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'top', labels: { usePointStyle: true, pointStyle: 'circle', font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => fmt(v), font: { size: 10 } } },
                y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { font: { size: 10 } } },
                x: { ticks: { font: { size: 10 }, maxRotation: 45 } }
            }
        }
    });

    const tbody = document.getElementById('salesTable');
    tbody.innerHTML = data.orders.length === 0 ? '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Tidak ada data</td></tr>' :
        data.orders.map(o => {
            const s = statusCfg[o.status] || ['?','bg-gray-100 text-gray-600'];
            return `<tr class="hover:bg-gray-50"><td class="px-4 py-3 font-bold text-blue-600">${o.order_code}</td><td class="px-4 py-3">${o.customer_name}</td><td class="px-4 py-3 font-semibold">${fmt(o.total_amount)}</td><td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold ${s[1]}">${s[0]}</span></td><td class="px-4 py-3 text-xs text-gray-500">${new Date(o.created_at).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'})}</td></tr>`;
        }).join('');
}

function renderProducts(data) {
    destroyChart('productChart');
    const ctx = document.getElementById('productChart').getContext('2d');
    const colors = ['#6366f1','#8b5cf6','#a78bfa','#c4b5fd','#ddd6fe','#3b82f6','#60a5fa','#93c5fd','#bfdbfe','#dbeafe'];
    charts.productChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.chart.labels,
            datasets: [{ label: 'Jumlah Terjual', data: data.chart.data, backgroundColor: colors, borderRadius: 8, barThickness: 30 }]
        },
        options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { font: { size: 10 } } }, y: { ticks: { font: { size: 11 } } } }
        }
    });

    const tbody = document.getElementById('productTable');
    tbody.innerHTML = data.products.length === 0 ? '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Tidak ada data</td></tr>' :
        data.products.map((p, i) => {
            const medal = i < 3 ? ['🥇','🥈','🥉'][i] : (i+1);
            return `<tr class="hover:bg-gray-50"><td class="px-4 py-3 text-lg">${medal}</td><td class="px-4 py-3 font-semibold">${p.product_name}</td><td class="px-4 py-3"><span class="px-2 py-1 bg-indigo-100 text-indigo-700 rounded-full text-xs font-bold">${p.total_sold}</span></td><td class="px-4 py-3 font-semibold text-emerald-600">${fmt(p.total_revenue)}</td><td class="px-4 py-3 text-gray-500">${p.order_count}</td></tr>`;
        }).join('');
}

function renderRevenue(data) {
    destroyChart('revenueChart');
    destroyChart('paymentChart');

    const ctx1 = document.getElementById('revenueChart').getContext('2d');
    charts.revenueChart = new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: data.chart.labels,
            datasets: [{ label: 'Pendapatan', data: data.chart.revenue, backgroundColor: 'rgba(16,185,129,0.7)', borderRadius: 6, barThickness: 20 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, title: { display: true, text: 'Pendapatan per ' + data.group_label, font: { size: 13 } } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => fmt(v), font: { size: 10 } } }, x: { ticks: { font: { size: 10 }, maxRotation: 45 } } }
        }
    });

    const ctx2 = document.getElementById('paymentChart').getContext('2d');
    charts.paymentChart = new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: data.payment.labels,
            datasets: [{ data: data.payment.data, backgroundColor: ['#8b5cf6','#10b981','#3b82f6','#f59e0b'], hoverOffset: 8, borderWidth: 2 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { title: { display: true, text: 'Metode Pembayaran', font: { size: 13 } }, legend: { position: 'bottom', labels: { usePointStyle: true, font: { size: 11 } } } }
        }
    });

    const tbody = document.getElementById('revenueTable');
    tbody.innerHTML = data.details.length === 0 ? '<tr><td colspan="3" class="px-4 py-8 text-center text-gray-400">Tidak ada data</td></tr>' :
        data.details.map(r => `<tr class="hover:bg-gray-50"><td class="px-4 py-3">${r.label}</td><td class="px-4 py-3">${r.total_orders}</td><td class="px-4 py-3 font-semibold text-emerald-600">${fmt(r.total_revenue)}</td></tr>`).join('');
}

// Init
document.addEventListener('DOMContentLoaded', () => { loadData('penjualan'); updateExportLinks(); });
</script>
</body>
</html>
