/* global pcpkStats */
(() => {
    let sent = false;
    const count = () => {
        if (sent || document.visibilityState !== 'visible') return;
        sent = true;
        document.removeEventListener('visibilitychange', count);
        fetch(pcpkStats.url, {
            method: 'POST', credentials: 'same-origin', cache: 'no-store', keepalive: true,
            body: new URLSearchParams({ action: 'pcpk_record_view', id: pcpkStats.id, token: pcpkStats.token })
        }).catch(() => {});
    };
    document.addEventListener('visibilitychange', count);
    count();
})();
