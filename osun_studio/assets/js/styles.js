document.addEventListener('DOMContentLoaded', () => {
    const copyUrlBtn = document.getElementById('copy-url-btn');
    const styleUrlInput = document.getElementById('style_url');

    if (copyUrlBtn) {
        copyUrlBtn.addEventListener('click', () => {
            // Focus the input field to make it easy for the user to paste the URL
            styleUrlInput.focus();
            // Optionally, you can prompt the user to paste the URL
            alert("Please paste the copied Pinterest URL into the input field.");
        });
    }
});