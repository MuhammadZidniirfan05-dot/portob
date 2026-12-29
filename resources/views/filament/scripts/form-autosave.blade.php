<script>
(() => {
    const EXCLUDED_PATHS = ['/admin/login', '/admin/profile'];
    const TTL_MS = 24 * 60 * 60 * 1000;

    function getDraftKey() {
        const path = window.location.pathname.replace(/\/+$/, '');
        if (!path.startsWith('/admin')) return null;
        if (EXCLUDED_PATHS.some((p) => path === p || path.startsWith(p + '/'))) return null;
        const isFormPage = path.endsWith('/create') || path.endsWith('/edit') || path.endsWith('/manage-profile');
        return isFormPage ? `portob_admin_draft:${path}` : null;
    }

    function getFieldId(el) {
        return el.id || el.getAttribute('name') || el.getAttribute('wire:model') || el.getAttribute('wire:model.live') || el.getAttribute('wire:model.blur') || null;
    }

    function isTrackable(el) {
        if (!el || !el.closest('form')) return false;
        if (el.closest('.fi-ta')) return false; // skip table filters/search
        if (el.disabled || el.readOnly) return false;
        const tag = el.tagName;
        if (tag === 'INPUT') {
            const type = (el.type || 'text').toLowerCase();
            if (['hidden', 'password', 'file', 'submit', 'button', 'reset'].includes(type)) return false;
        }
        return ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || el.isContentEditable;
    }

    function collectFormDraft() {
        const data = {};
        const fields = document.querySelectorAll('form input, form textarea, form select, form [contenteditable="true"]');
        let richIndex = 0;

        fields.forEach((el) => {
            if (!isTrackable(el)) return;
            if (el.isContentEditable) {
                const key = `__rich_${richIndex++}`;
                const html = (el.innerHTML || '').trim();
                if (html && html !== '<p></p>' && html !== '<p><br></p>') {
                    data[key] = { type: 'rich', value: html };
                }
                return;
            }
            const id = getFieldId(el);
            if (!id) return;
            if (el.type === 'checkbox' || el.type === 'radio') {
                data[id] = { type: 'check', value: el.checked };
            } else {
                data[id] = { type: 'value', value: el.value };
            }
        });

        return data;
    }

    function showDraftBanner(key) {
        if (document.getElementById('portob-draft-banner')) return;
        const bar = document.createElement('div');
        bar.id = 'portob-draft-banner';
        bar.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;align-items:center;gap:12px;padding:10px 16px;border-radius:12px;background:#0a2558;color:#fff;font-size:13px;font-weight:500;box-shadow:0 12px 28px rgba(10,37,88,.32);border:1px solid rgba(223,190,132,.4);';
        bar.innerHTML = '<span>Draf isian sebelumnya dipulihkan otomatis.</span><button type="button" id="portob-draft-clear" style="padding:4px 10px;border-radius:8px;background:#b59461;color:#fff;border:0;font-weight:600;cursor:pointer;font-size:12px;">Reset Form</button><button type="button" id="portob-draft-close" style="background:transparent;color:#cfe0f6;border:0;cursor:pointer;font-size:16px;line-height:1;">&times;</button>';
        document.body.appendChild(bar);

        bar.querySelector('#portob-draft-clear')?.addEventListener('click', () => {
            localStorage.removeItem(key);
            window.location.reload();
        });
        bar.querySelector('#portob-draft-close')?.addEventListener('click', () => bar.remove());
        setTimeout(() => bar.remove(), 9000);
    }

    function restoreDraft(key) {
        const raw = localStorage.getItem(key);
        if (!raw) return;

        let parsed;
        try {
            parsed = JSON.parse(raw);
        } catch {
            localStorage.removeItem(key);
            return;
        }

        if (!parsed?.data || (parsed.savedAt && Date.now() - parsed.savedAt > TTL_MS)) {
            localStorage.removeItem(key);
            return;
        }

        let restoredAny = false;
        const fields = document.querySelectorAll('form input, form textarea, form select, form [contenteditable="true"]');
        let richIndex = 0;

        fields.forEach((el) => {
            if (!isTrackable(el)) return;
            if (el.isContentEditable) {
                const entry = parsed.data[`__rich_${richIndex++}`];
                if (entry?.type === 'rich' && entry.value && el.innerHTML !== entry.value) {
                    el.innerHTML = entry.value;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    restoredAny = true;
                }
                return;
            }
            const id = getFieldId(el);
            if (!id || !(id in parsed.data)) return;
            const entry = parsed.data[id];
            if (entry.type === 'check' && el.checked !== Boolean(entry.value)) {
                el.checked = Boolean(entry.value);
                el.dispatchEvent(new Event('change', { bubbles: true }));
                restoredAny = true;
            } else if (entry.type === 'value' && typeof entry.value === 'string' && el.value !== entry.value) {
                el.value = entry.value;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
                restoredAny = true;
            }
        });

        if (restoredAny) {
            showDraftBanner(key);
        }
    }

    let saveTimer = null;

    function initAutosave() {
        const key = getDraftKey();
        if (!key) return;

        setTimeout(() => restoreDraft(key), 350);

        const scheduleSave = (event) => {
            if (!isTrackable(event.target)) return;
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => {
                const currentKey = getDraftKey();
                if (!currentKey) return;
                const data = collectFormDraft();
                if (Object.keys(data).length > 0) {
                    localStorage.setItem(currentKey, JSON.stringify({ savedAt: Date.now(), data }));
                }
            }, 300);
        };

        document.addEventListener('input', scheduleSave, true);
        document.addEventListener('change', scheduleSave, true);

        document.addEventListener('submit', (event) => {
            const currentKey = getDraftKey();
            if (currentKey && event.target?.tagName === 'FORM') {
                clearTimeout(saveTimer);
                localStorage.removeItem(currentKey);
            }
        }, true);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAutosave, { once: true });
    } else {
        initAutosave();
    }
})();
</script>
