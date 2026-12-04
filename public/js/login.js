document.addEventListener('DOMContentLoaded', function () {
    const refreshButton = document.getElementById('captcha-refresh');
    const captchaImage = document.getElementById('captcha-image');
    const captchaInput = document.getElementById('captcha');

    if (!refreshButton || !captchaImage) {
        return;
    }

    refreshButton.addEventListener('click', function () {
        const captchaUrl = captchaImage.dataset.refreshUrl || captchaImage.src.split('?')[0];
        captchaImage.src = captchaUrl + '?refresh=' + Date.now();
        if (captchaInput) {
            captchaInput.value = '';
            captchaInput.focus();
        }
    });
});