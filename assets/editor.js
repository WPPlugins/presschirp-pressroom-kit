/* global wp, jQuery, pcpkEditor */
document.addEventListener('DOMContentLoaded', () => {
    const editor = document.getElementById('pcpk-editor');
    if (!editor) return;
    const list = document.getElementById('pcpk-downloads');
    const showPreview = (container, file) => {
        container.replaceChildren();
        const url = file.type === 'image'
            ? (file.sizes?.medium?.url || file.sizes?.thumbnail?.url || file.url)
            : file.icon;
        if (!url) return;
        const img = document.createElement('img');
        img.src = url;
        img.alt = file.alt || file.title || file.filename || '';
        container.appendChild(img);
    };
    
    document.getElementById('pcpk-select-preview').addEventListener('click', () => {
        const frame = wp.media({ library: { type: 'image' }, multiple: false });
        frame.on('select', () => {
            const file = frame.state().get('selection').first().toJSON();
            document.getElementById('pcpk-preview').value = file.id;
            document.getElementById('pcpk-preview-name').textContent = file.title || file.filename;
            showPreview(document.getElementById('pcpk-preview-image'), file);
        });
        frame.open();
    });
    document.getElementById('pcpk-clear-preview').addEventListener('click', () => {
        document.getElementById('pcpk-preview').value = '0';
        document.getElementById('pcpk-preview-name').textContent = '—';
        document.getElementById('pcpk-preview-image').replaceChildren();
    });
    
    const create = document.getElementById('pcpk-create-contact');
    if (create) create.addEventListener('click', async () => {
        const status = document.getElementById('pcpk-contact-status');
        create.disabled = true;
        status.textContent = '';
        try {
            const response = await fetch(pcpkEditor.ajaxUrl, {
                method: 'POST', credentials: 'same-origin',
                body: new URLSearchParams({ action: 'pcpk_create_contact', nonce: pcpkEditor.nonce, post_id: pcpkEditor.postId,
                    title: document.getElementById('pcpk-new-contact-title').value,
                    details: document.getElementById('pcpk-new-contact-details').value })
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.data?.message || pcpkEditor.error);
            const select = document.getElementById('pcpk-contact-id');
            const option = document.createElement('option');
            option.value = result.data.id;
            option.textContent = result.data.title;
            select.appendChild(option);
            select.value = String(result.data.id);
            select.dispatchEvent(new Event('change', { bubbles: true }));
            document.getElementById('pcpk-new-contact-title').value = '';
            document.getElementById('pcpk-new-contact-details').value = '';
            document.getElementById('pcpk-quick-contact').open = false;
            status.textContent = pcpkEditor.created;
        } catch (error) { status.textContent = error.message || pcpkEditor.error; }
        finally { create.disabled = false; }
    });
});
