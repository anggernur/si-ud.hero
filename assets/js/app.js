document.addEventListener('DOMContentLoaded', function () {
    window.formatCurrencyID = function (value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(value || 0);
    };
});
