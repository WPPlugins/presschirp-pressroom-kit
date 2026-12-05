/* Settings screen: lock the slug field and warn before switching the overview page. */
(() => {
    const page = document.getElementById('pcpk-overview-page');
    const slug = document.getElementById('pcpk-overview-slug');
    const warning = document.getElementById('pcpk-overview-change-warning');
    if (!page || !slug) { return; }
    const original = page.value;
    const update = () => {
        slug.disabled = page.value !== '0';
        if (warning) warning.hidden = page.value === original;
    };
    page.addEventListener('change', update);
    update();
})();
