import { cache as turboCache } from '@hotwired/turbo';

function hideBrokenFavicons(root = document) {
    root.querySelectorAll('img[data-hide-on-error]').forEach((image) => {
        if (image.complete && image.naturalWidth === 0) {
            image.hidden = true;
        }
    });
}

document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement && event.target.hasAttribute('data-hide-on-error')) {
        event.target.hidden = true;
    }
}, true);

hideBrokenFavicons();
document.addEventListener('turbo:load', () => hideBrokenFavicons());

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
const activeCheckBatchStorageKey = 'activeWebsiteCheckBatch';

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

function showCheckProgressError(error, form = null) {
    getCheckProgressElements();
    checkProgress.container.hidden = false;
    checkProgress.container.dataset.state = 'error';
    checkProgress.message.textContent = 'Pengecekan gagal.';
    checkProgress.detail.textContent = error.message;
    checkProgress.closeButton.hidden = false;
    checkProgress.running = false;
    const submitButton = form?.querySelector('button[type="submit"]');
    if (submitButton) submitButton.disabled = false;
}

async function pollCheckBatch(batch, statusUrl, form = null) {
    if (checkProgress.running && !form) return;

    getCheckProgressElements();
    checkProgress.running = true;
    checkProgress.container.hidden = false;
    checkProgress.closeButton.hidden = true;
    checkProgress.container.dataset.state = 'running';
    const submitButton = form?.querySelector('button[type="submit"]');
    if (submitButton) submitButton.disabled = true;
    while (batch.status !== 'complete' && batch.status !== 'cancelled') {
        updateCheckProgress(
            batch.processed_jobs,
            batch.total_jobs,
            'Pengecekan sedang berjalan...',
            `${batch.processed_jobs} dari ${batch.total_jobs} website selesai`
        );
        await new Promise((resolve) => window.setTimeout(resolve, 1000));

        const statusResponse = await fetch(statusUrl, {
            headers: { 'Accept': 'application/json' }
        });
        if (!statusResponse.ok) {
            throw new Error(`Status pengecekan gagal dimuat (HTTP ${statusResponse.status}).`);
        }
        batch = await statusResponse.json();
    }

    const completed = batch.processed_jobs;
    const failed = batch.failed_jobs;
    const finished = batch.status === 'complete';
    const message = finished
        ? failed === 0
            ? 'Pengecekan semua website selesai.'
            : `Pengecekan selesai dengan ${failed} website gagal diproses.`
        : 'Pengecekan dibatalkan.';
    updateCheckProgress(
        completed,
        batch.total_jobs,
        message,
        `${completed} dari ${batch.total_jobs} website selesai`
    );
    checkProgress.container.dataset.state = failed > 0 || !finished ? 'error' : 'complete';
    checkProgress.closeButton.hidden = false;
    checkProgress.running = false;
    sessionStorage.removeItem(activeCheckBatchStorageKey);
    if (submitButton) submitButton.disabled = false;
    turboCache.clear();
}

async function checkAllWebsites(form) {
    if (checkProgress.running) return;

    getCheckProgressElements();
    checkProgress.running = true;
    checkProgress.container.hidden = false;
    checkProgress.closeButton.hidden = true;
    checkProgress.container.dataset.state = 'running';
    const submitButton = form.querySelector('button[type="submit"]');
    submitButton.disabled = true;

    let websites;
    try {
        websites = JSON.parse(form.dataset.websites);
    } catch (error) {
        submitButton.disabled = false;
        throw new Error('Daftar website untuk pengecekan tidak valid.', { cause: error });
    }

    if (websites.length === 0) {
        updateCheckProgress(0, 0, 'Tidak ada website aktif untuk diperiksa.');
        checkProgress.container.dataset.state = 'error';
        checkProgress.closeButton.hidden = false;
        checkProgress.running = false;
        submitButton.disabled = false;
        return;
    }

    updateCheckProgress(0, websites.length, 'Memulai pengecekan website...');
    const response = await fetch(form.action, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': form.dataset.csrfToken
        },
        body: new FormData(form)
    });

    if (response.redirected) {
        throw new Error('Sesi login berakhir. Silakan masuk kembali.');
    }
    if (!response.ok) {
        throw new Error(`Pengecekan gagal dimulai (HTTP ${response.status}).`);
    }

    const batch = await response.json();
    if (!batch.batch_id) {
        updateCheckProgress(0, 0, 'Tidak ada website aktif untuk diperiksa.');
        checkProgress.container.dataset.state = 'error';
        checkProgress.closeButton.hidden = false;
        checkProgress.running = false;
        submitButton.disabled = false;
        return;
    }

    sessionStorage.setItem(activeCheckBatchStorageKey, JSON.stringify({
        batchId: batch.batch_id,
        totalJobs: batch.total_jobs
    }));
    const statusUrl = form.dataset.checkStatusUrlTemplate.replace(
        '__BATCH_ID__',
        encodeURIComponent(batch.batch_id)
    );
    await pollCheckBatch(batch, statusUrl, form);
}

function resumeActiveCheckBatch() {
    if (checkProgress.running) return;

    const storedBatch = sessionStorage.getItem(activeCheckBatchStorageKey);
    if (!storedBatch) return;

    try {
        const { batchId, totalJobs } = JSON.parse(storedBatch);
        if (typeof batchId !== 'string' || !batchId) {
            throw new Error('Data batch pengecekan tidak valid.');
        }

        getCheckProgressElements();
        const statusUrl = checkProgress.container.dataset.statusUrlTemplate.replace(
            '__BATCH_ID__',
            encodeURIComponent(batchId)
        );
        pollCheckBatch({
            status: 'running',
            processed_jobs: 0,
            total_jobs: Number(totalJobs) || 0
        }, statusUrl).catch(showCheckProgressError);
    } catch (error) {
        showCheckProgressError(error);
    }
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.id !== 'checkAllForm') return;

    event.preventDefault();
    checkAllWebsites(form).catch((error) => {
        showCheckProgressError(error, form);
    });
}, true);

document.addEventListener('DOMContentLoaded', resumeActiveCheckBatch, { once: true });
document.addEventListener('turbo:load', resumeActiveCheckBatch);

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const target = event.target;
    const openPopup = (popup) => {
        document.querySelectorAll('.pop-up').forEach((item) => {
            item.classList.remove('is-open');
            item.setAttribute('aria-hidden', 'true');
        });
        if (!popup) return;
        popup.classList.add('is-open');
        popup.setAttribute('aria-hidden', 'false');
    };

    if (target.closest('[data-open-add-website]')) {
        openPopup(document.getElementById('tambah'));
    } else if (target.closest('#buat-akun-btn')) {
        openPopup(document.getElementById('buat-akun'));
    } else if (target.closest('[data-edit-website]')) {
        const row = target.closest('[data-website-row]');
        const form = document.querySelector('#edit form');
        if (!row || !form) return;

        const agency = form.querySelector('[name="instansi"]');
        const agencyValue = row.dataset.websiteInstansi || '';
        const websiteId = row.dataset.websiteId;
        if (agencyValue && !Array.from(agency.options).some((option) => option.value === agencyValue)) {
            agency.add(new Option(`${agencyValue} (data lama)`, agencyValue));
        }
        form.querySelector('[name="website_id"]').value = websiteId;
        form.querySelector('[name="nama_website"]').value = row.dataset.websiteName || '';
        agency.value = agencyValue;
        form.querySelector('[name="url"]').value = row.dataset.websiteUrl || '';
        form.action = form.dataset.updateUrlTemplate.replace('__WEBSITE_ID__', encodeURIComponent(websiteId));
        openPopup(document.getElementById('edit'));
    } else if (target.closest('[data-edit-account]')) {
        const button = target.closest('[data-edit-account]');
        const popup = document.getElementById('edit-akun');
        const form = popup?.querySelector('form');
        if (!form) return;

        form.action = form.dataset.updateUrlTemplate.replace('__USER_ID__', encodeURIComponent(button.dataset.id));
        form.querySelector('[name="user_id"]').value = button.dataset.id;
        form.querySelector('[name="nama"]').value = button.dataset.name;
        form.querySelector('[name="email"]').value = button.dataset.email;
        form.querySelector('[name="role"]').value = button.dataset.role;
        form.querySelector('[name="password"]').value = '';
        openPopup(popup);
    } else if (
        target.closest('[data-close-popup]') ||
        target.closest('[data-close-create-account]') ||
        target.closest('[data-close-edit-account]')
    ) {
        target.closest('.pop-up')?.classList.remove('is-open');
        target.closest('.pop-up')?.setAttribute('aria-hidden', 'true');
    }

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

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-confirm-account-delete]')) return;
    if (!window.confirm('Yakin ingin menghapus akun ini?')) event.preventDefault();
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
