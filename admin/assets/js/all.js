function kembali() {
    if (document.referrer) {
        window.location.href = document.referrer;
    } else {
        window.location.href = 'dashboard.php';
    }
}