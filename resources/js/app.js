import Alpine from 'alpinejs';

window.Alpine = Alpine;

// រូបរាង (Appearance)៖ Theme (light / dark / system) + ទំហំអក្សរ — រក្សាទុកក្នុង browser (localStorage)
// យកតាមលំនាំ Sarona LMS (teams-lms)
const FONT_SIZES = { sm: '14px', base: '16px', lg: '18px' };

window.applyTheme = (theme) => {
    try { localStorage.setItem('theme', theme); } catch (e) {}
    const dark = theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
};

window.applyFontSize = (size) => {
    try { localStorage.setItem('fontSize', size); } catch (e) {}
    document.documentElement.style.fontSize = FONT_SIZES[size] || FONT_SIZES.base;
};

// "system" ធ្វើតាម OS ពេល OS ប្តូរ
matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    let theme = 'light';
    try { theme = localStorage.getItem('theme') || 'light'; } catch (e) {}
    if (theme === 'system') window.applyTheme('system');
});

/**
 * ច្រោះវគ្គដោយមិន reload ទំព័រ (កុំឱ្យទំព័រលោតពេលចុច category / ទំព័របន្ទាប់)
 * តំបន់ដែលមាន [data-ajax-region] + id៖ ចុច link ឬ submit form ខាងក្នុង → fetch ទំព័រ
 * ហើយប្តូរតែមាតិកាតំបន់នោះ។ បើ JS មិនដំណើរការ link នៅតែដំណើរការធម្មតា។
 */
async function swapRegion(region, url, push = true) {
    region.setAttribute('aria-busy', 'true');
    region.style.opacity = '.6';
    try {
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) throw new Error(res.status);
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const fresh = doc.getElementById(region.id);
        if (!fresh) throw new Error('region missing');
        // រក្សាកម្ពស់មួយភ្លែត កុំឱ្យទំព័រលោតពេលប្តូរមាតិកា
        region.style.minHeight = region.offsetHeight + 'px';
        region.innerHTML = fresh.innerHTML;
        // ធាតុផ្សេងក្រៅតំបន់ដែលត្រូវធ្វើបច្ចុប្បន្នភាពដែរ (ឧ. ចំនួនវគ្គក្នុង top bar)
        doc.querySelectorAll('[data-ajax-sync][id]').forEach((el) => {
            const cur = document.getElementById(el.id);
            if (cur) cur.innerHTML = el.innerHTML;
        });
        document.title = doc.title;
        requestAnimationFrame(() => { region.style.minHeight = ''; });
        if (push) history.pushState({ region: region.id }, '', url);
        // ទំព័របន្ទាប់ (pagination)៖ បើក្បាលតំបន់នៅខាងលើអេក្រង់ រំកិលទៅវាថ្នមៗ
        if (region.getBoundingClientRect().top < 0) region.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (e) {
        window.location.href = url; // បរាជ័យ → ទៅទំព័រធម្មតា
    } finally {
        region.style.opacity = '';
        region.removeAttribute('aria-busy');
    }
}

document.addEventListener('click', (e) => {
    const link = e.target.closest('[data-ajax-region] a[href]');
    if (!link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || link.target) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || url.pathname !== location.pathname) return; // link ទៅទំព័រផ្សេង (ឧ. វគ្គ)
    e.preventDefault();
    url.hash = '';
    swapRegion(link.closest('[data-ajax-region]'), url.toString());
});

document.addEventListener('submit', (e) => {
    const form = e.target.closest('[data-ajax-region] form[method="GET" i]');
    if (!form) return;
    const url = new URL(form.action || location.href, location.href);
    if (url.pathname !== location.pathname) return;
    e.preventDefault();
    url.search = new URLSearchParams(new FormData(form)).toString();
    swapRegion(form.closest('[data-ajax-region]'), url.toString());
});

/**
 * ផ្ទាំងបញ្ជាក់រួម (ជំនួស confirm() របស់ browser) — partials/confirm-dialog.blade.php
 * window.appConfirm({ title, text, ok, tone }) → Promise<boolean>
 */
Alpine.store('confirm', {
    open: false, title: '', text: '', ok: '', cancel: '', tone: 'danger',
    defaults: null, resolve: null,
    ask({ title, text = '', ok, tone = 'danger' } = {}) {
        const d = this.defaults || { title: 'Are you sure?', ok: 'OK', cancel: 'Cancel' };
        Object.assign(this, { title: title || d.title, text, ok: ok || d.ok, cancel: d.cancel, tone, open: true });
        return new Promise((resolve) => { this.resolve = resolve; });
    },
    answer(value) {
        if (!this.open) return;
        this.open = false;
        this.resolve?.(value);
        this.resolve = null;
    },
});

window.appConfirm = (opts) => {
    // ទំព័រដែលគ្មានផ្ទាំង → ប្រើ confirm() ធម្មតា
    if (!Alpine.store('confirm').defaults) return Promise.resolve(window.confirm(opts.text || opts.title));
    return Alpine.store('confirm').ask(opts);
};

const confirmOptions = (el) => ({
    text: el.dataset.confirm,
    title: el.dataset.confirmTitle,
    ok: el.dataset.confirmOk,
    tone: el.dataset.confirmTone || 'danger',
});

// <form data-confirm="..."> — សួរមុន submit; ពេលយល់ព្រម submit ម្តងទៀត (requestSubmit រក្សា handler ផ្សេងៗ)
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
    if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
    e.preventDefault();
    e.stopPropagation();
    const submitter = e.submitter;
    window.appConfirm(confirmOptions(form)).then((ok) => {
        if (!ok) return;
        form.dataset.confirmed = '1';
        submitter ? form.requestSubmit(submitter) : form.requestSubmit();
    });
}, true);

// <a data-confirm> / <button data-confirm> — សួរមុនចុច
document.addEventListener('click', (e) => {
    const el = e.target.closest('a[data-confirm], button[data-confirm]');
    if (!el || e.button !== 0) return;
    if (el.dataset.confirmed === '1') { delete el.dataset.confirmed; return; }
    e.preventDefault();
    e.stopPropagation();
    window.appConfirm(confirmOptions(el)).then((ok) => {
        if (!ok) return;
        el.dataset.confirmed = '1';
        el.click();
    });
}, true);

/**
 * Toast — partials/toast.blade.php;  window.toast('សារ', 'success' | 'error')
 */
Alpine.store('toast', {
    items: [], seq: 0,
    push(message, type = 'success', ms = 4000) {
        const id = ++this.seq;
        this.items.push({ id, message, type, show: true });
        setTimeout(() => this.dismiss(id), ms);
    },
    dismiss(id) {
        const t = this.items.find((i) => i.id === id);
        if (!t) return;
        t.show = false;
        setTimeout(() => { this.items = this.items.filter((i) => i.id !== id); }, 200);
    },
});
window.toast = (message, type) => Alpine.store('toast').push(message, type);

// ប៊ូតុង Back / Forward
window.addEventListener('popstate', () => {
    const region = document.querySelector('[data-ajax-region]');
    if (region) swapRegion(region, location.href, false);
});

Alpine.start();

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
