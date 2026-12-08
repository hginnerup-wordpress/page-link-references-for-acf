/* Tools → Page links (ACF): "Update all references" runs the update in AJAX batches. */
(function () {
    var button = document.getElementById('page-link-references-for-acf-migrate');
    var progress = document.getElementById('page-link-references-for-acf-progress');
    if (!button) return;
    var updated = 0;
    function batch() {
        var body = new URLSearchParams({action: 'plrefs_migrate', _ajax_nonce: plrefsAdmin.nonce});
        fetch(ajaxurl, {method: 'POST', credentials: 'same-origin', body: body}).then(function (r) { return r.json(); }).then(function (json) {
            if (!json.success) throw new Error();
            updated += json.data.updated;
            progress.textContent = plrefsAdmin.progress.replace('%1$d', updated).replace('%2$d', json.data.remaining);
            if (json.data.remaining > 0 && json.data.updated > 0) return batch();
            location.reload();
        }).catch(function () {
            progress.textContent = plrefsAdmin.stopped;
            button.disabled = false;
        });
    }
    button.addEventListener('click', function () { button.disabled = true; batch(); });
})();
