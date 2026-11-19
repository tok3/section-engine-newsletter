import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { JSDOM } from 'jsdom';
const source = readFileSync(new URL('../../resources/views/form/script.blade.php', import.meta.url), 'utf8').replace(/<\/?script[^>]*>/g, '');
let styles = '';
try {
  styles = readFileSync(new URL('../../resources/views/form/styles.blade.php', import.meta.url), 'utf8').replace(/<\/?style[^>]*>/g, '');
} catch {}
function setup(fetch) {
  const form = (id) => `<form data-sea-newsletter-form id="${id}" action="/audience/subscribe" data-error-message="Please retry"><input name="context" value="encrypted"><label for="${id}-email">Email</label><input id="${id}-email" name="email" value="a@example.org" aria-describedby="${id}-email-error"><div id="${id}-email-error" data-error="email"></div><input name="consent" type="checkbox"><button type="submit">Subscribe</button><div data-sea-newsletter-status aria-live="polite" tabindex="-1"></div></form>`;
  const dom = new JSDOM(form('first') + form('second') + '<form id="other"></form>', { url: 'http://localhost', runScripts: 'outside-only' });
  dom.window.fetch = fetch; dom.window.eval(source);
  const submit = (id = 'first') => { const node = dom.window.document.getElementById(id); const event = new dom.window.Event('submit', { bubbles: true, cancelable: true }); node.dispatchEvent(event); return { node, event }; };
  return { dom, submit, document: dom.window.document };
}
const settle = () => new Promise(resolve => setTimeout(resolve, 0));
test('success posts form data, replaces only that form and focuses the notice', async () => {
  let request;
  const { document, submit } = setup(async (url, options) => { request = { url, options }; return { ok: true, json: async () => ({ status: 'success', message: 'Check inbox' }) }; });
  const { node, event } = submit(); await settle();
  assert.equal(event.defaultPrevented, true); assert.equal(request.options.method, 'POST');
  assert.equal(request.options.headers.Accept, 'application/json'); assert.equal(request.options.body.get('context'), 'encrypted');
  const notice = document.querySelector('[data-sea-newsletter-success]');
  assert.equal(document.querySelector('form#first'), null);
  assert.equal(document.getElementById('second').matches('[data-sea-newsletter-form]'), true);
  assert.equal(notice.id, 'first');
  assert.equal(notice.textContent, 'Check inbox');
  assert.equal(notice.getAttribute('role'), 'status');
  assert.equal(notice.getAttribute('aria-live'), 'polite');
  assert.equal(document.activeElement, notice);
});
test('422 errors are linked, escaped and focus the first invalid field', async () => {
  const { document, submit } = setup(async () => ({ ok: false, status: 422, json: async () => ({ message: 'Invalid', errors: { email: ['<bad email>'] } }) }));
  const { node } = submit(); await settle();
  assert.equal(node.querySelector('[name=email]').getAttribute('aria-invalid'), 'true');
  assert.equal(document.activeElement, node.querySelector('[name=email]'));
  assert.equal(node.querySelector('[data-error=email]').textContent, '<bad email>');
  assert.equal(node.querySelector('[data-error=email]').children.length, 0);
});
test('network failure preserves input and announces a retry message', async () => {
  const { document, submit } = setup(async () => { throw Error('network'); });
  const { node } = submit(); await settle();
  assert.equal(node.querySelector('[name=email]').value, 'a@example.org');
  assert.equal(node.querySelector('[data-sea-newsletter-status]').textContent, 'Please retry');
  assert.equal(document.activeElement, node.querySelector('[data-sea-newsletter-status]'));
});
test('delegated enhancement handles later forms without touching another instance', async () => {
  const { document, submit } = setup(async () => ({ ok: true, json: async () => ({ message: 'Second only' }) }));
  submit('second'); await settle();
  assert.equal(document.querySelector('#first [data-sea-newsletter-status]').textContent, '');
  assert.equal(document.querySelector('form#second'), null);
  assert.equal(document.querySelector('[data-sea-newsletter-success]').textContent, 'Second only');
  assert.equal(submit('other').event.defaultPrevented, false);
});
test('inflight submit is not duplicated and old errors are cleared on retry', async () => {
  let resolve, calls = 0;
  const { submit } = setup(() => { calls++; return new Promise(r => { resolve = r; }); });
  const { node } = submit(); submit();
  assert.equal(calls, 1); assert.equal(node.getAttribute('aria-busy'), 'true');
  resolve({ ok: false, status: 422, json: async () => ({ errors: { email: ['Invalid'] } }) }); await settle();
  submit(); assert.equal(node.querySelector('[name=email]').hasAttribute('aria-invalid'), false);
  resolve({ ok: true, json: async () => ({ message: 'OK' }) }); await settle();
  assert.equal(node.hasAttribute('aria-busy'), false);
});
test('confirmed notice receives focus when the source page loads', () => {
  const dom = new JSDOM('<div data-sea-newsletter-confirmed role="status" tabindex="-1" autofocus>Confirmed</div>', { url: 'http://localhost', runScripts: 'outside-only' });
  dom.window.fetch = async () => {};
  dom.window.eval(source);
  assert.equal(dom.window.document.activeElement, dom.window.document.querySelector('[data-sea-newsletter-confirmed]'));
});
test('shipped CSS gives inputs a visible border and buttons a 44px minimum height', () => {
  const dom = new JSDOM(`<style>${styles}</style><div class="sea-newsletter"><form><label class="sea-newsletter__label" for="email">Email</label><input class="sea-newsletter__input" id="email"><button class="sea-newsletter__button">Subscribe</button></form></div>`, { pretendToBeVisual: true });
  const input = dom.window.getComputedStyle(dom.window.document.querySelector('input'));
  const button = dom.window.getComputedStyle(dom.window.document.querySelector('button'));
  assert.notEqual(input.borderStyle, 'none');
  assert.ok(Number.parseFloat(button.minHeight) >= 44);
});
test('success shows the title as a heading and the message as one sentence', async () => {
  const { document, submit } = setup(async () => ({ ok: true, json: async () => ({ status: 'success', title: 'Fast <b>geschafft</b>', message: 'Bitte bestätigen.' }) }));
  submit(); await settle();
  const notice = document.querySelector('[data-sea-newsletter-success]');
  const heading = notice.querySelector('h2.sea-newsletter__title');
  assert.equal(heading.textContent, 'Fast <b>geschafft</b>');
  assert.equal(heading.children.length, 0);
  assert.equal(notice.querySelector('p.sea-newsletter__text').textContent, 'Bitte bestätigen.');
  assert.equal(document.activeElement, notice);
});
test('standalone offer success replaces its form heading with one page heading', async () => {
  const dom = new JSDOM('<div class="sea-newsletter sea-newsletter--page"><form data-sea-newsletter-form data-sea-audience-page action="/audience/claim/test"><h1 class="sea-newsletter__title">Old offer title</h1><input name="email"><button type="submit">Send</button><div data-sea-newsletter-status></div></form></div>', { url: 'http://localhost', runScripts: 'outside-only' });
  dom.window.fetch = async () => ({ ok: true, json: async () => ({ title: 'Check your inbox', message: 'Please confirm the email.' }) });
  dom.window.eval(source);
  const form = dom.window.document.querySelector('form');
  form.dispatchEvent(new dom.window.Event('submit', { bubbles: true, cancelable: true }));
  await settle();
  assert.equal(dom.window.document.querySelector('form'), null);
  assert.equal(dom.window.document.querySelectorAll('h1').length, 1);
  assert.equal(dom.window.document.querySelector('h1').textContent, 'Check your inbox');
  assert.equal(dom.window.document.body.textContent.includes('Old offer title'), false);
});
test('success highlights the submitted address as text and the change link brings the form back', async () => {
  const { document, submit } = setup(async () => ({ ok: true, json: async () => ({ status: 'success', title: 'Fast geschafft', message: 'Mail an <b>x</b>@example.org ist unterwegs.', email: '<b>x</b>@example.org', change: 'Andere Adresse eingeben' }) }));
  const { node } = submit(); await settle();
  const notice = document.querySelector('[data-sea-newsletter-success]');
  const mark = notice.querySelector('p.sea-newsletter__text mark.sea-newsletter__email');
  assert.equal(mark.textContent, '<b>x</b>@example.org');
  assert.equal(mark.children.length, 0);
  assert.equal(notice.querySelector('p.sea-newsletter__text').textContent, 'Mail an <b>x</b>@example.org ist unterwegs.');
  const link = notice.querySelector('a[data-sea-newsletter-change]');
  assert.equal(link.textContent, 'Andere Adresse eingeben');
  assert.equal(link.getAttribute('href').includes('example.org'), false);
  const click = new document.defaultView.MouseEvent('click', { bubbles: true, cancelable: true });
  link.dispatchEvent(click);
  assert.equal(click.defaultPrevented, true);
  assert.equal(document.querySelector('[data-sea-newsletter-success]'), null);
  assert.equal(document.getElementById('first'), node);
  assert.equal(document.activeElement, node.querySelector('[name=email]'));
  assert.equal(node.querySelector('[name=email]').value, 'a@example.org');
});
