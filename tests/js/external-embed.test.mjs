import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { JSDOM } from 'jsdom';

const source = readFileSync(new URL('../../resources/js/external-embed.js', import.meta.url), 'utf8');
const formHtml = `
  <style>.sea-newsletter__input { border: 1px solid currentColor; }</style>
  <div class="sea-newsletter">
    <form data-sea-newsletter-form action="https://audience.example/audience/embed/partner-footer/subscribe" data-error-message="Please retry">
      <input name="context" value="encrypted">
      <label for="external-email">Email</label>
      <input id="external-email" name="email" value="reader@example.org">
      <div data-error="email"></div>
      <button type="submit">Subscribe</button>
      <div data-sea-newsletter-status tabindex="-1" role="status"></div>
    </form>
  </div>`;

const settle = () => new Promise(resolve => setTimeout(resolve, 0));

function setup(fetch, markup = '<audience-newsletter embed="partner-footer"><a href="https://audience.example/audience/embed/partner-footer">Fallback</a></audience-newsletter>') {
  const dom = new JSDOM(`${markup}<script src="https://audience.example/audience/embed.js"></script>`, {
    url: 'https://partner.example/ratgeber?email=secret@example.org#private',
    runScripts: 'outside-only',
  });
  const script = dom.window.document.querySelector('script');
  Object.defineProperty(dom.window.document, 'currentScript', { configurable: true, value: script });
  dom.window.fetch = fetch;
  dom.window.eval(source);

  return { dom, element: dom.window.document.querySelector('audience-newsletter') };
}

test('renders the server form in open Shadow DOM and sends only origin plus pathname', async () => {
  let request;
  const { element } = setup(async (url, options) => {
    request = { url: String(url), options };
    return { ok: true, text: async () => formHtml };
  });
  await settle();

  assert.equal(element.shadowRoot.mode, 'open');
  assert.equal(element.shadowRoot.querySelector('form').matches('[data-sea-newsletter-form]'), true);
  assert.equal(request.url, 'https://audience.example/audience/embed/partner-footer/form?page=https%3A%2F%2Fpartner.example%2Fratgeber');
  assert.equal(request.options.credentials, 'omit');
  assert.equal(request.url.includes('secret'), false);
  assert.equal(element.querySelector('a').textContent, 'Fallback');
});

test('keeps the light DOM fallback visible when loading fails', async () => {
  const { element } = setup(async () => { throw new Error('offline'); });
  await settle();

  assert.ok(element.shadowRoot.querySelector('slot'));
  assert.equal(element.querySelector('a').getAttribute('href'), 'https://audience.example/audience/embed/partner-footer');
});

test('submits only the form in this shadow root without credentials and shows success', async () => {
  const requests = [];
  const { element, dom } = setup(async (url, options) => {
    requests.push({ url: String(url), options });
    if (requests.length === 1) return { ok: true, text: async () => formHtml };
    return { ok: true, status: 200, json: async () => ({ title: 'Check your inbox', message: 'A confirmation link is on its way.' }) };
  });
  await settle();

  const form = element.shadowRoot.querySelector('form');
  const event = new dom.window.Event('submit', { bubbles: true, cancelable: true });
  form.dispatchEvent(event);
  await settle();

  assert.equal(event.defaultPrevented, true);
  assert.equal(requests[1].url, 'https://audience.example/audience/embed/partner-footer/subscribe');
  assert.equal(requests[1].options.method, 'POST');
  assert.equal(requests[1].options.credentials, 'omit');
  assert.equal(requests[1].options.body.get('email'), 'reader@example.org');
  const notice = element.shadowRoot.querySelector('[data-sea-newsletter-success]');
  assert.equal(notice.querySelector('h2').textContent, 'Check your inbox');
  assert.equal(notice.querySelector('p').textContent, 'A confirmation link is on its way.');
  assert.equal(element.shadowRoot.activeElement, notice);
});

test('renders escaped validation errors and focuses the first invalid field', async () => {
  let calls = 0;
  const { element, dom } = setup(async () => {
    calls += 1;
    if (calls === 1) return { ok: true, text: async () => formHtml };
    return { ok: false, status: 422, json: async () => ({ message: 'Invalid', errors: { email: ['<invalid>'] } }) };
  });
  await settle();

  const form = element.shadowRoot.querySelector('form');
  form.dispatchEvent(new dom.window.Event('submit', { bubbles: true, cancelable: true }));
  await settle();

  const email = form.querySelector('[name="email"]');
  const error = form.querySelector('[data-error="email"]');
  assert.equal(email.getAttribute('aria-invalid'), 'true');
  assert.equal(error.textContent, '<invalid>');
  assert.equal(error.children.length, 0);
  assert.equal(element.shadowRoot.activeElement, email);
});

test('loading the package script twice does not redefine the custom element', async () => {
  const { dom } = setup(async () => ({ ok: true, text: async () => formHtml }), '<div></div>');
  const constructor = dom.window.customElements.get('audience-newsletter');

  assert.doesNotThrow(() => dom.window.eval(source));
  assert.equal(dom.window.customElements.get('audience-newsletter'), constructor);
});
