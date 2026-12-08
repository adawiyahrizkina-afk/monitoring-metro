import { cache as turboCache } from '@hotwired/turbo';

function setPageLoading(isLoading) {
    const pageContent = document.getElementById('pageContent');
    if (!pageContent) return;

    pageContent.classList.toggle('is-loading', isLoading);
    pageContent.setAttribute('aria-busy', String(isLoading));
}

function startPageLoading() {
    setPageLoading(true);
}

function finishPageLoading() {
    setPageLoading(false);
}

if (document.readyState !== 'loading') {
    finishPageLoading();
} else {
    document.addEventListener('DOMContentLoaded', finishPageLoading, { once: true });
}

const checkProgress = {
    container: null,
    progress: null,
    message: null,
    detail: null,
    closeButton: null,
    running: false
};

function getCheckProgressElements() {
    checkProgress.container = document.getElementById('checkAllProgress');
    checkProgress.progress = document.getElementById('checkAllProgressBar');
    checkProgress.message = document.getElementById('checkAllProgressMessage');
    checkProgress.detail = document.getElementById('checkAllProgressDetail');
    checkProgress.closeButton = document.getElementById('checkAllProgressClose');
}

function updateCheckProgress(completed, total, message, detail = '') {
    const percentage = total === 0 ? 0 : Math.round((completed / total) * 100);
    checkProgress.progress.value = percentage;
    checkProgress.progress.textContent = `${percentage}%`;
    checkProgress.message.textContent = message;
    checkProgress.detail.textContent = detail;
    checkProgress.container.querySelector('[data-progress-percent]').textContent = `${percentage}%`;
}

async function checkAllWebsites(form) {
    if (checkProgress.running) return;

    getCheckProgressElements();
    checkProgress.running = true;
    checkProgress.container.hidden = false;
    checkProgress.closeButton.hidden = true;
    checkProgress.container.dataset.state = 'running';
    form.querySelector('button[type="submit"]').disabled = true;

    let websites;
    try {
        websites = JSON.parse(form.dataset.websites);
    } catch (error) {
        checkProgress.running = false;
        form.querySelector('button[type="submit"]').disabled = false;
        throw new Error('Daftar website untuk pengecekan tidak valid.', { cause: error });
    }

    if (websites.length === 0) {
        updateCheckProgress(0, 0, 'Tidak ada website aktif untuk diperiksa.');
        checkProgress.container.dataset.state = 'error';
        checkProgress.closeButton.hidden = false;
        checkProgress.running = false;
        form.querySelector('button[type="submit"]').disabled = false;
        return;
    }

    const errors = [];
    let completed = 0;
    updateCheckProgress(0, websites.length, 'Memulai pengecekan website...');

    for (const website of websites) {
        updateCheckProgress(
            completed,
            websites.length,
            `Memeriksa ${website.name}...`,
            `${completed} dari ${websites.length} website selesai`
        );

        try {
            const url = form.dataset.checkUrlTemplate.replace('__WEBSITE_ID__', encodeURIComponent(website.id));
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.dataset.csrfToken,
                    'X-Monitoring-Batch': 'true'
                },
                body: new FormData(form)
            });

            if (response.redirected) {
                throw Object.assign(new Error('Sesi login berakhir. Silakan masuk kembali.'), { fatal: true });
            }
            if (!response.ok) {
                throw Object.assign(
                    new Error(`Pengecekan ${website.name} gagal (HTTP ${response.status}).`),
                    { fatal: response.status === 401 || response.status === 403 || response.status === 419 || response.status >= 500 }
                );
            }

            const result = await response.json();
            if (!result || !result.id) {
                throw new Error(`Server mengirim hasil yang tidak valid untuk ${website.name}.`);
            }
        } catch (error) {
            errors.push(`${website.name}: ${error.message}`);
            completed += 1;
            updateCheckProgress(
                completed,
                websites.length,
                'Pengecekan sedang berjalan...',
                `${completed} dari ${websites.length} website selesai`
            );
            if (error.fatal) break;
            continue;
        }

        completed += 1;
        updateCheckProgress(
            completed,
            websites.length,
            'Pengecekan sedang berjalan...',
            `${completed} dari ${websites.length} website selesai`
        );
    }

    const finished = completed === websites.length;
    const message = finished
        ? errors.length === 0
            ? 'Pengecekan semua website selesai.'
            : `Pengecekan selesai dengan ${errors.length} website bermasalah.`
        : 'Pengecekan terhenti. Silakan masuk kembali lalu coba lagi.';
    updateCheckProgress(
        completed,
        websites.length,
        message,
        errors.length > 0 ? errors.join(' | ') : `${completed} dari ${websites.length} website selesai`
    );
    checkProgress.container.dataset.state = errors.length > 0 ? 'error' : 'complete';
    checkProgress.closeButton.hidden = false;
    checkProgress.running = false;
    form.querySelector('button[type="submit"]').disabled = false;
    turboCache.clear();
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.id !== 'checkAllForm') return;

    event.preventDefault();
    checkAllWebsites(form).catch((error) => {
        getCheckProgressElements();
        checkProgress.container.hidden = false;
        checkProgress.container.dataset.state = 'error';
        checkProgress.message.textContent = 'Pengecekan gagal.';
        checkProgress.detail.textContent = error.message;
        checkProgress.closeButton.hidden = false;
        checkProgress.running = false;
        form.querySelector('button[type="submit"]').disabled = false;
    });
}, true);

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const activeMenuLink = event.target.closest('.menu a.active');
    if (activeMenuLink) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
    }

    if (event.target.closest('#checkAllProgressClose')) {
        checkProgress.container.hidden = true;
    }
}, true);

document.addEventListener('turbo:before-visit', () => {
    startPageLoading();
    window.pageTasks?.stop();
});

document.addEventListener('turbo:submit-start', () => {
    startPageLoading();
    window.pageTasks?.stop();
});

document.addEventListener('turbo:before-render', () => {
    window.pageTasks?.resetForNavigation();
});

document.addEventListener('turbo:load', () => {
    finishPageLoading();
});

document.addEventListener('turbo:fetch-request-error', () => {
    setPageLoading(false);
    window.pageTasks?.resume();
});
