(() => {
    const elementName = 'audience-newsletter';
    if (window.customElements.get(elementName)) return;

    const script = document.currentScript;
    if (!(script instanceof HTMLScriptElement) || !script.src) return;
    const scriptUrl = new URL(script.src, document.baseURI);

    class AudienceNewsletter extends HTMLElement {
        constructor() {
            super();
            this.attachShadow({ mode: 'open' }).innerHTML = '<slot></slot>';
        }

        connectedCallback() {
            if (this.loading || this.loaded) return;
            const embed = this.getAttribute('embed');
            if (!embed) return;

            this.loading = true;
            const endpoint = new URL(`embed/${encodeURIComponent(embed)}/form`, scriptUrl);
            endpoint.searchParams.set('page', window.location.origin + window.location.pathname);

            fetch(endpoint, {
                method: 'GET',
                headers: { Accept: 'text/html' },
                credentials: 'omit',
                mode: 'cors',
            })
                .then(response => {
                    if (!response.ok) throw new Error('Unable to load Audience form');
                    return response.text();
                })
                .then(html => {
                    if (!html.trim()) throw new Error('Audience returned an empty form');
                    this.shadowRoot.innerHTML = html;
                    this.shadowRoot.addEventListener('submit', event => this.submit(event));
                    this.loaded = true;
                })
                .catch(() => {
                    this.shadowRoot.innerHTML = '<slot></slot>';
                })
                .finally(() => {
                    this.loading = false;
                });
        }

        async submit(event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.matches('[data-sea-newsletter-form]')) return;
            event.preventDefault();
            if (form.dataset.submitting) return;

            form.dataset.submitting = 'true';
            form.setAttribute('aria-busy', 'true');
            const buttons = [...form.querySelectorAll('[type="submit"]')];
            const disabled = buttons.map(button => button.disabled);
            buttons.forEach(button => { button.disabled = true; });
            form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
            form.querySelectorAll('[data-error]').forEach(error => { error.textContent = ''; });
            const status = form.querySelector('[data-sea-newsletter-status]');
            status.textContent = '';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                    credentials: 'omit',
                    mode: 'cors',
                });
                const result = await response.json();

                if (response.status === 422) {
                    let firstInvalid;
                    for (const [name, messages] of Object.entries(result.errors || {})) {
                        const field = form.elements.namedItem(name);
                        const error = [...form.querySelectorAll('[data-error]')].find(node => node.dataset.error === name);
                        if (error) error.textContent = messages.join(' ');
                        if (field && field.type !== 'hidden') {
                            field.setAttribute('aria-invalid', 'true');
                            firstInvalid ||= field;
                        }
                    }
                    status.textContent = result.message || form.dataset.errorMessage;
                    (firstInvalid || status).focus();
                    return;
                }
                if (!response.ok) throw new Error('Audience signup failed');

                const notice = document.createElement('div');
                notice.className = 'sea-newsletter__message';
                notice.setAttribute('role', 'status');
                notice.setAttribute('aria-live', 'polite');
                notice.setAttribute('tabindex', '-1');
                notice.setAttribute('data-sea-newsletter-success', '');

                const title = document.createElement('h2');
                title.className = 'sea-newsletter__title';
                title.textContent = result.title || '';
                const message = document.createElement('p');
                message.className = 'sea-newsletter__text';
                message.textContent = result.message || '';
                notice.append(title, message);
                form.replaceWith(notice);
                notice.focus();
            } catch (error) {
                status.textContent = form.dataset.errorMessage;
                status.focus();
            } finally {
                delete form.dataset.submitting;
                form.removeAttribute('aria-busy');
                buttons.forEach((button, index) => { button.disabled = disabled[index]; });
            }
        }
    }

    window.customElements.define(elementName, AudienceNewsletter);
})();
