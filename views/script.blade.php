<script>
(() => {
    const search = document.querySelector('#search'), group = document.querySelector('#group');
    const chips = [...document.querySelectorAll('[data-filter]')];
    let status = '';
    const entries = [...document.querySelectorAll('details[data-status]')].map(entry => ({
        entry, groupName: entry.closest('section').dataset.group,
        text: entry.textContent.toLowerCase()
    }));
    function filter() {
        let visible = 0;
        const query = search.value.trim().toLowerCase();
        for (const {entry, groupName, text} of entries) {
            const data = entry.dataset;
            const match = !status || status === data.status ||
                (status === 'breaking' && data.breaking === '1') ||
                (status === 'bugs' && Number(data.bugs) > 0);
            entry.hidden = !match || (group.value !== '' && group.value !== groupName) || !text.includes(query);
            if (!entry.hidden) visible++;
        }
        document.querySelectorAll('section').forEach(s => {
            const count = s.querySelectorAll('details[data-status]:not([hidden])').length;
            s.hidden = !count;
            s.querySelector('h2 small').textContent = count;
        });
        document.querySelector('#empty').hidden = visible > 0;
    }
    search.oninput = group.onchange = filter;
    for (const chip of chips) {
        chip.onclick = () => {
            status = chip.dataset.filter;
            for (const button of chips) button.setAttribute('aria-pressed', String(chip === button));
            filter();
        };
    }
    document.addEventListener('keydown', event => {
        if (event.key !== '/' || event.ctrlKey || event.altKey || event.metaKey ||
            event.target.matches('input,textarea,select,[contenteditable]')) return;
        event.preventDefault();
        search.focus();
    });
    for (const button of document.querySelectorAll('[data-copy-link]')) {
        button.onclick = async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copyLink);
                button.textContent = 'Copied';
                setTimeout(() => button.textContent = 'Copy link', 1500);
            } catch {
                prompt('Copy this endpoint link', button.dataset.copyLink);
            }
        };
    }
    filter();
    const focus = document.getElementById(location.hash.slice(1));
    if (focus?.matches('details[data-status]')) {
        focus.open = true;
        focus.scrollIntoView();
    }
    for (const form of document.querySelectorAll('form[data-path]')) {
        const fields = form.elements;
        const readOnly = () => ['GET','HEAD','OPTIONS'].includes(fields.methodName.value);
        fields.methodName.onchange = () => form.querySelector('.payload').hidden = readOnly();
        fields.methodName.onchange();
        form.onsubmit = async event => {
            event.preventDefault();
            const out = form.querySelector('pre'), button = form.querySelector('button');
            out.hidden = false;
            out.textContent = '';
            try {
                const path = form.dataset.path.replace(/\/\{(\w+)\??\}/g, (_, name) => {
                    const value = form.querySelector('[data-param="'+name+'"]').value.trim();
                    if (value === '.' || value === '..' || /[\/\\]/.test(value)) throw Error('Invalid path parameter');
                    return value ? '/' + encodeURIComponent(value) : '';
                });
                if (/[{}]/.test(path)) throw Error('Unsupported path template');
                const url = new URL(path, location.origin);
                if (url.origin !== location.origin) throw Error('Only same-origin requests are supported');
                url.search = fields.query.value;
                const input = JSON.parse(fields.headersJson.value || '{}');
                if (!input || Array.isArray(input) || typeof input !== 'object') throw Error('Expected a header object');
                const headers = new Headers(input);
                if (fields.bearer.value) headers.set('Authorization','Bearer '+fields.bearer.value);
                const options = {method:fields.methodName.value, headers, credentials:'omit', redirect:'error', mode:'same-origin', cache:'no-store', signal: AbortSignal.timeout(30000)};
                if (!readOnly()) {
                    if (fields.payload.value.trim()) {
                        JSON.parse(fields.payload.value);
                        options.body = fields.payload.value;
                        headers.set('Content-Type','application/json');
                    }
                    if (!confirm('Send a real '+options.method+' request to '+url.pathname+'? This can change data.')) return;
                }
                button.disabled = true;
                out.textContent = 'Sending…';
                const res = await fetch(url, options);
                const text = await res.text();
                let body = text;
                try { body = JSON.stringify(JSON.parse(text), null, 2); } catch {}
                out.textContent = res.status+' '+res.statusText+'\n'+body;
            } catch (e) {
                out.textContent = e.message;
            } finally {
                button.disabled = false;
            }
        };
        form.querySelector('fieldset').disabled = false;
    }
})();
</script>
