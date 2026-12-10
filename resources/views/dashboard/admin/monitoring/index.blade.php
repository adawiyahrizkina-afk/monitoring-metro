@extends('layouts.admin')

@section('title', 'Monitoring Website')

@section('content')

<div class="page-header monitoring-page-header">
    <div class="monitoring-page-heading">
        <div>
            <h1>Monitoring Website</h1>
            <p>Pantau kondisi website Pemerintah Kota Metro.</p>
        </div>
        @if (auth()->user()->canManageWebsites())
        <form
            action="{{ route('monitoring.realtime') }}"
            method="POST"
            id="realtimeCheckForm"
            data-turbo="false"
            data-status-url-template="{{ route('monitoring.realtime.status', ['batchId' => '__BATCH_ID__']) }}">
            @csrf
            <button type="submit" class="btn" id="realtimeCheckButton">Cek sekarang</button>
        </form>
        @endif
    </div>

    <p class="realtime-status" id="realtimeStatus" aria-live="polite">
        {{ auth()->user()->canManageWebsites() ? 'Pengecekan otomatis aktif. Memeriksa website...' : 'Status berdasarkan pemeriksaan terakhir.' }}
    </p>
</div>


<section class="monitoring-panel monitoring-chart-panel" aria-labelledby="historyTitle">
    <div class="monitoring-panel-heading">
        <div>
            <h2 id="historyTitle">Riwayat performa</h2>
            <p id="chartWebsiteInfo">Pilih website untuk melihat riwayatnya.</p>
        </div>
        <div class="chart-website-controls">
            <label class="chart-select-label" for="chartWebsiteSearch">
                <div class="monitoring-search-label-content">
                    Cari website
                    <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="gray">
                        <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
                    </svg>
                </div>

                <input
                    type="search"
                    id="chartWebsiteSearch"
                    class="search"
                    placeholder="Ketik nama website">
            </label>
            <label class="chart-select-label" for="chartWebsiteSelect">Website
                <select id="chartWebsiteSelect">
                    @foreach($websites ?? [] as $website)
                    <option value="{{ $website->id }}" data-search="{{ strtolower($website->nama_website . ' ' . $website->instansi) }}">{{ $website->nama_website }} · {{ $website->instansi }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </div>
    <div class="chart-legend" aria-label="Keterangan grafik">
        <span><i class="legend-online"></i>Normal</span>
        <span><i class="legend-warning"></i>Lambat</span>
        <span><i class="legend-offline"></i>Down</span>
    </div>
    <div class="monitoring-chart-canvas-wrap">
        <canvas id="websitePerformanceChart" role="img" aria-label="Grafik perubahan skor performa berdasarkan waktu"></canvas>
    </div>
    <div class="chart-events" id="chartEvents" aria-live="polite"></div>
</section>

<section class="monitoring-panel" aria-labelledby="websiteListTitle">
    <div class="monitoring-panel-heading">
        <div>
            <h2 id="websiteListTitle">Daftar website</h2>
            <p id="websiteResultCount">Memuat daftar...</p>
        </div>
        <div class="monitoring-filters">
            <label class="monitoring-search-label" for="searchWebsite">Cari</label>
            <input type="search" id="searchWebsite" placeholder="Nama, instansi, atau URL">
            <label class="monitoring-search-label" for="statusFilter">Status</label>
            <select id="statusFilter">
                <option value="">Semua status</option>
                <option value="Offline">Down</option>
                <option value="Warning">Lambat</option>
                <option value="Online">Online</option>
                <option value="Belum Dicek">Belum dicek</option>
            </select>
        </div>
    </div>

    <div class="monitoring-table-wrap">
        <table class="monitoring-table">
            <thead>
                <tr>
                    <th scope="col">Website / instansi</th>
                    <th scope="col">Status</th>
                    <th scope="col">Respons</th>
                    <th scope="col">Terakhir dicek</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody id="websiteTable">
                @forelse($websites ?? [] as $website)
                <tr
                    data-website-id="{{ $website->id }}"
                    data-website-name="{{ $website->nama_website }}"
                    data-instansi="{{ $website->instansi }}"
                    data-website-url="{{ $website->url }}"
                    data-check-url="{{ route('website.check', $website) }}"
                    tabindex="0"
                    aria-label="Pilih {{ $website->nama_website }} untuk melihat riwayat{{ auth()->user()->canManageWebsites() ? ' dan memeriksa status' : '' }}">
                    <td>
                        <strong>{{ $website->nama_website }}</strong>
                        <span>{{ $website->instansi }}</span>
                    </td>
                    <td data-field="status" data-status="{{ $website->status ?: 'Belum Dicek' }}">{{ $website->status ?: 'Belum Dicek' }}</td>
                    <td data-field="response">
                        {{ $website->response_time === null ? '-' : number_format($website->response_time / 1000, 2, ',', '.') . ' detik' }}
                    </td>
                    <td data-field="checked-at">{{ $website->last_checked_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                    <td>
                        @if (auth()->user()->canManageWebsites())
                        <button type="button" class="btn btn-sm btn-primary" data-check-website>Periksa</button>
                        @endif
                        <a href="{{ route('riwayat.website', $website) }}" class="detail monitoring-detail-link">Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5">Belum ada website yang terdaftar.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <p class="monitoring-empty" id="websiteEmptyState" hidden>Tidak ada website yang cocok dengan pencarian ini.</p>
    </div>

    <div class="monitoring-pagination">
        <label for="pageSize">Baris per halaman</label>
        <select id="pageSize">
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
        </select>
        <span id="pageStatus">Halaman 1 dari 1</span>
        <button type="button" id="previousPage" aria-label="Halaman sebelumnya">Sebelumnya</button>
        <button type="button" id="nextPage" aria-label="Halaman berikutnya">Berikutnya</button>
    </div>
</section>

@vite('resources/js/chart.js')

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    (() => {
        let initialized = false;

        function initializeMonitoringPage() {
            if (initialized) return;
            initialized = true;

            const historyByWebsite = @json($chartHistory ?? []);
            const chartSelect = document.getElementById('chartWebsiteSelect');
            const chartSearch = document.getElementById('chartWebsiteSearch');
            const chartInfo = document.getElementById('chartWebsiteInfo');
            const chartEvents = document.getElementById('chartEvents');
            const websiteRows = document.getElementById('websiteTable');
            const websiteRowElements = Array.from(websiteRows.querySelectorAll('tr[data-website-id]'));
            const websiteSearch = document.getElementById('searchWebsite');
            const statusFilter = document.getElementById('statusFilter');
            const websiteResultCount = document.getElementById('websiteResultCount');
            const websiteEmptyState = document.getElementById('websiteEmptyState');
            const pageSizeSelect = document.getElementById('pageSize');
            const pageStatus = document.getElementById('pageStatus');
            const previousPageButton = document.getElementById('previousPage');
            const nextPageButton = document.getElementById('nextPage');
            const realtimeForm = document.getElementById('realtimeCheckForm');
            const realtimeButton = document.getElementById('realtimeCheckButton');
            const realtimeStatus = document.getElementById('realtimeStatus');
            const canManageWebsites = @json(auth() -> user() -> canManageWebsites());
            const originalOptions = Array.from(chartSelect.options).map((option) => option.cloneNode(true));
            const chartHistoryLimit = 16;
            const monitoringIntervalSeconds = @json($monitoringIntervalSeconds);
            const monitoringIntervalMilliseconds = monitoringIntervalSeconds * 1000;
            const pageTasks = window.pageTasks;
            let isChecking = false;
            let refreshTimer = null;
            let statusPollTimer = null;
            let activeBatchId = sessionStorage.getItem('monitoringBatchId');
            let pollingBatch = false;
            let currentPage = 1;

            Object.keys(historyByWebsite).forEach((websiteId) => {
                historyByWebsite[websiteId] = historyByWebsite[websiteId].slice(-chartHistoryLimit);
            });
            const statusColors = {
                Online: '#168c68',
                Warning: '#d47b16',
                Offline: '#c83b3b',
                'Belum Dicek': '#83918a'
            };

            const performanceChart = new Chart(document.getElementById('websitePerformanceChart'), {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Skor performa',
                        data: [],
                        borderColor: '#168c68',
                        pointBackgroundColor: [],
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        borderWidth: 2,
                        tension: 0.25
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Waktu pemeriksaan'
                            }
                        },
                        y: {
                            beginAtZero: true,
                            min: 0,
                            max: 100,
                            title: {
                                display: true,
                                text: 'Skor performa'
                            }
                        }
                    }
                }
            });

            function formatCheckTime(value) {
                if (!value) return '--:--';
                const date = new Date(value);
                return Number.isNaN(date.getTime()) ? '--:--' : date.toLocaleTimeString('en-GB', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });
            }

            function formatMonitoringInterval() {
                return monitoringIntervalSeconds % 60 === 0 ?
                    `${monitoringIntervalSeconds / 60} menit` :
                    `${monitoringIntervalSeconds} detik`;
            }

            function renderWebsiteRows() {
                const query = websiteSearch.value.trim().toLocaleLowerCase('id-ID');
                const selectedStatus = statusFilter.value;
                const matchingRows = websiteRowElements.filter((row) => {
                    const searchText = [
                        row.dataset.websiteName,
                        row.dataset.instansi,
                        row.dataset.websiteUrl
                    ].join(' ').toLocaleLowerCase('id-ID');
                    const status = row.querySelector('[data-field="status"]').dataset.status || 'Belum Dicek';

                    return searchText.includes(query) && (!selectedStatus || status === selectedStatus);
                });
                const pageSize = Number(pageSizeSelect.value);
                const pageCount = Math.max(1, Math.ceil(matchingRows.length / pageSize));
                currentPage = Math.min(currentPage, pageCount);

                const startIndex = (currentPage - 1) * pageSize;
                const visibleRows = new Set(matchingRows.slice(startIndex, startIndex + pageSize));
                websiteRowElements.forEach((row) => {
                    row.hidden = !visibleRows.has(row);
                });

                websiteResultCount.textContent = matchingRows.length === 0 ?
                    'Tidak ada website yang cocok.' :
                    `Menampilkan ${startIndex + 1}-${Math.min(startIndex + pageSize, matchingRows.length)} dari ${matchingRows.length} website`;
                websiteEmptyState.hidden = matchingRows.length > 0 || websiteRowElements.length === 0;
                pageStatus.textContent = `Halaman ${currentPage} dari ${pageCount}`;
                previousPageButton.disabled = currentPage === 1;
                nextPageButton.disabled = currentPage === pageCount;
            }

            function renderEvents(history) {
                const events = history.filter((entry) => entry.status === 'Warning' || entry.status === 'Offline').slice().reverse();
                chartEvents.replaceChildren();
                if (!events.length) {
                    chartEvents.textContent = 'Tidak ada gangguan pada riwayat yang ditampilkan.';
                    return;
                }

                events.forEach((entry) => {
                    const event = document.createElement('span');
                    event.className = entry.status === 'Offline' ? 'chart-event is-offline' : 'chart-event is-warning';
                    event.textContent = `${entry.status === 'Offline' ? 'DOWN' : 'LAMBAT'} ${formatCheckTime(entry.checked_at)}`;
                    chartEvents.appendChild(event);
                });
            }

            function updateChart(websiteId) {
                const selectedOption = Array.from(chartSelect.options).find((option) => option.value === String(websiteId));
                const row = websiteRows.querySelector(`[data-website-id="${websiteId}"]`);
                const history = historyByWebsite[websiteId] || [];
                const websiteName = row?.dataset.websiteName || selectedOption?.textContent || 'Website';
                const institution = row?.dataset.instansi;

                chartInfo.textContent = institution ? `${websiteName} · ${institution}` : websiteName;
                performanceChart.data.labels = history.map((entry) => formatCheckTime(entry.checked_at));
                performanceChart.data.datasets[0].label = `Skor performa · ${websiteName}`;
                performanceChart.data.datasets[0].data = history.map((entry) => entry.score);
                performanceChart.data.datasets[0].pointBackgroundColor = history.map((entry) => statusColors[entry.status] || statusColors['Belum Dicek']);
                performanceChart.update();
                if (history.length === 0) {
                    chartEvents.textContent = 'Belum ada data pemeriksaan untuk website ini.';
                } else {
                    renderEvents(history);
                }
            }

            function filterChartOptions() {
                const query = chartSearch.value.trim().toLocaleLowerCase('id-ID');
                const matches = originalOptions.filter((option) => (option.dataset.search || option.textContent.toLocaleLowerCase('id-ID')).includes(query));
                const previousValue = chartSelect.value;
                chartSelect.replaceChildren(...matches);

                if (!matches.length) {
                    const emptyOption = new Option('Tidak ada website yang cocok', '');
                    emptyOption.disabled = true;
                    chartSelect.add(emptyOption);
                    chartInfo.textContent = 'Tidak ada website yang cocok dengan pencarian.';
                    return;
                }

                chartSelect.value = matches.some((option) => option.value === previousValue) ? previousValue : matches[0].value;
                updateChart(chartSelect.value);
            }

            function selectWebsite(websiteId) {
                if (!originalOptions.some((option) => option.value === String(websiteId))) return;
                if (!Array.from(chartSelect.options).some((option) => option.value === String(websiteId))) {
                    chartSearch.value = '';
                    filterChartOptions();
                }
                chartSelect.value = String(websiteId);
                updateChart(websiteId);
            }

            async function checkWebsite(row) {
                if (isChecking || row.dataset.checking === 'true') return;
                isChecking = true;
                row.dataset.checking = 'true';
                const statusCell = row.querySelector('[data-field="status"]');
                const responseCell = row.querySelector('[data-field="response"]');
                const checkedAtCell = row.querySelector('[data-field="checked-at"]');
                statusCell.textContent = 'Memeriksa...';

                try {
                    const response = await fetch(row.dataset.checkUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token())
                        },
                        signal: pageTasks.signal
                    });
                    const result = await readCheckResponse(response);
                    statusCell.textContent = result.status;
                    statusCell.dataset.status = result.status;
                    responseCell.textContent = result.response_time === null ? '-' : `${(result.response_time / 1000).toFixed(2).replace('.', ',')} detik`;
                    checkedAtCell.textContent = result.last_checked_at ? new Date(result.last_checked_at).toLocaleString('id-ID') : '-';

                    const history = historyByWebsite[result.id] || (historyByWebsite[result.id] = []);
                    history.push({
                        score: result.score,
                        status: result.status,
                        checked_at: result.last_checked_at
                    });
                    historyByWebsite[result.id] = history.slice(-chartHistoryLimit);
                    if (chartSelect.value === String(result.id)) updateChart(result.id);
                    renderWebsiteRows();
                    realtimeStatus.textContent = `${result.nama_website} diperiksa pada ${formatCheckTime(result.last_checked_at)}.`;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    statusCell.textContent = 'Gagal diperiksa';
                    realtimeStatus.textContent = error.message;
                } finally {
                    delete row.dataset.checking;
                    isChecking = false;
                }
            }

            function updateWebsiteResult(result) {
                const row = websiteRows.querySelector(`[data-website-id="${result.id}"]`);
                if (!row) return;

                const statusCell = row.querySelector('[data-field="status"]');
                statusCell.textContent = result.status;
                statusCell.dataset.status = result.status;
                row.querySelector('[data-field="response"]').textContent = result.response_time === null ?
                    '-' :
                    `${(result.response_time / 1000).toFixed(2).replace('.', ',')} detik`;
                row.querySelector('[data-field="checked-at"]').textContent = result.last_checked_at ?
                    new Date(result.last_checked_at).toLocaleString('id-ID') :
                    '-';

                const history = historyByWebsite[result.id] || (historyByWebsite[result.id] = []);
                history.push({
                    score: result.score,
                    status: result.status,
                    checked_at: result.last_checked_at
                });
                historyByWebsite[result.id] = history.slice(-chartHistoryLimit);
            }

            async function refreshMonitoring() {
                if (isChecking || document.hidden) return;
                isChecking = true;
                realtimeButton.disabled = true;
                realtimeStatus.textContent = 'Menyiapkan pengecekan website aktif...';

                try {
                    const response = await fetch(realtimeForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token())
                        },
                        signal: pageTasks.signal
                    });
                    const data = await readCheckResponse(response);
                    if (!data.batch_id) {
                        realtimeStatus.textContent = 'Tidak ada website aktif untuk diperiksa.';
                        isChecking = false;
                        realtimeButton.disabled = false;
                        return;
                    }

                    activeBatchId = data.batch_id;
                    sessionStorage.setItem('monitoringBatchId', activeBatchId);
                    realtimeStatus.textContent = `Pengecekan dimulai. Pengecekan otomatis setiap ${formatMonitoringInterval()}.`;
                    startBatchPolling();
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    realtimeStatus.textContent = error.message;
                    isChecking = false;
                    realtimeButton.disabled = false;
                }
            }

            function startBatchPolling() {
                pageTasks.clearInterval(statusPollTimer);
                statusPollTimer = pageTasks.setInterval(pollMonitoringBatch, 1000);
                pollMonitoringBatch();
            }

            async function pollMonitoringBatch() {
                if (!activeBatchId || pollingBatch || document.hidden) return;
                pollingBatch = true;

                try {
                    const statusUrl = realtimeForm.dataset.statusUrlTemplate.replace(
                        '__BATCH_ID__',
                        encodeURIComponent(activeBatchId)
                    );
                    const response = await fetch(statusUrl, {
                        headers: { 'Accept': 'application/json' },
                        signal: pageTasks.signal
                    });
                    if (response.status === 404) {
                        activeBatchId = null;
                        sessionStorage.removeItem('monitoringBatchId');
                        pageTasks.clearInterval(statusPollTimer);
                        isChecking = false;
                        realtimeButton.disabled = false;
                        refreshMonitoring();
                        return;
                    }

                    const data = await readCheckResponse(response);
                    realtimeStatus.textContent = data.status === 'complete'
                        ? `Pengecekan selesai: ${data.processed_jobs} dari ${data.total_jobs} website.`
                        : `Pengecekan berjalan: ${data.processed_jobs} dari ${data.total_jobs} website selesai.`;

                    if (data.status !== 'complete' && data.status !== 'cancelled') return;

                    if (data.websites) {
                        data.websites.forEach(updateWebsiteResult);
                        renderWebsiteRows();
                        if (chartSelect.value) updateChart(chartSelect.value);
                    }
                    activeBatchId = null;
                    sessionStorage.removeItem('monitoringBatchId');
                    pageTasks.clearInterval(statusPollTimer);
                    isChecking = false;
                    realtimeButton.disabled = false;
                    realtimeStatus.textContent = data.status === 'cancelled'
                        ? 'Pengecekan dibatalkan.'
                        : data.failed_jobs > 0
                            ? `Pengecekan selesai; ${data.failed_jobs} tugas gagal diproses.`
                            : `Pembaruan terakhir ${formatCheckTime(data.checked_at)}. Pengecekan otomatis setiap ${formatMonitoringInterval()}.`;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    realtimeStatus.textContent = error.message;
                } finally {
                    pollingBatch = false;
                }
            }

            async function readCheckResponse(response) {
                let data;

                try {
                    data = await response.json();
                } catch {
                    if (response.redirected) {
                        throw new Error('Sesi login berakhir. Silakan masuk kembali.');
                    }

                    throw new Error(`Server mengirim respons yang tidak valid (HTTP ${response.status}).`);
                }

                if (!response.ok) {
                    throw new Error(data.message || `Pemeriksaan gagal (HTTP ${response.status}).`);
                }

                return data;
            }

            function scheduleNextRefresh() {
                pageTasks.clearInterval(refreshTimer);
                if (!document.hidden) refreshTimer = pageTasks.setInterval(refreshMonitoring, monitoringIntervalMilliseconds);
            }

            if (canManageWebsites) {
                realtimeForm.addEventListener('submit', (event) => {
                    event.preventDefault();
                    refreshMonitoring();
                });

                document.addEventListener('visibilitychange', () => {
                    pageTasks.clearInterval(refreshTimer);
                    if (document.hidden) return;
                    if (activeBatchId) {
                        startBatchPolling();
                    } else {
                        refreshMonitoring();
                    }
                    scheduleNextRefresh();
                }, {
                    signal: pageTasks.signal
                });
            }

            chartSearch.addEventListener('input', filterChartOptions);
            chartSelect.addEventListener('change', () => updateChart(chartSelect.value));
            websiteSearch.addEventListener('input', () => {
                currentPage = 1;
                renderWebsiteRows();
            });
            statusFilter.addEventListener('change', () => {
                currentPage = 1;
                renderWebsiteRows();
            });
            pageSizeSelect.addEventListener('change', () => {
                currentPage = 1;
                renderWebsiteRows();
            });
            previousPageButton.addEventListener('click', () => {
                currentPage -= 1;
                renderWebsiteRows();
            });
            nextPageButton.addEventListener('click', () => {
                currentPage += 1;
                renderWebsiteRows();
            });
            websiteRows.addEventListener('click', (event) => {
                const row = event.target.closest('tr[data-website-id]');
                if (!row) return;
                selectWebsite(row.dataset.websiteId);

                if (event.target.closest('[data-check-website]')) {
                    checkWebsite(row);
                }
            });
            websiteRows.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                if (event.target.closest('button, a, input, select')) return;
                const row = event.target.closest('tr[data-website-id]');
                if (!row) return;
                event.preventDefault();
                selectWebsite(row.dataset.websiteId);
            });

            const requestedWebsiteId = new URLSearchParams(window.location.search).get('website');
            if (requestedWebsiteId && originalOptions.some((option) => option.value === requestedWebsiteId)) {
                chartSelect.value = requestedWebsiteId;
            }

            renderWebsiteRows();
            if (chartSelect.value) updateChart(chartSelect.value);
            if (canManageWebsites) {
                if (activeBatchId) {
                    isChecking = true;
                    realtimeButton.disabled = true;
                    startBatchPolling();
                } else {
                    refreshMonitoring();
                }
                scheduleNextRefresh();
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeMonitoringPage, {
                once: true
            });
        }
        document.addEventListener('turbo:load', initializeMonitoringPage, {
            once: true
        });
    })();
</script>

@endsection