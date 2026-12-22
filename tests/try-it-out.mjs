// Browser API stubs. Never send a real request.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = readFileSync(new URL('../views/script.blade.php', import.meta.url), 'utf8')
    .replace(/<\/?script>/g, '');
const calls = [];
let confirmed = false;
const fields = {
    methodName: {value:'POST'}, query:{value:'page=1'}, bearer:{value:'example'},
    headersJson:{value:'{"X-Locale":"ar"}'}, payload:{value:'{"qty":1}'}
};
const nodes = {pre:{}, button:{}, fieldset:{}, '.payload':{}, '[data-param="id"]':{value:'one two'}};
const form = {
    dataset:{path:'/api/orders/{id}'}, elements:fields,
    querySelector: selector => nodes[selector]
};
const controls = {'#search': {value:''}, '#group': {value:''}, '#empty': {}};
const chip = filter => ({dataset:{filter}, setAttribute(name, value){this[name] = value;}});
const chips = [chip(''), chip('Updated'), chip('bugs')];
const entry = {
    dataset: {status:'Updated', bugs:'0'}, textContent:'Get order',
    closest: () => ({dataset:{group:'Orders'}})
};
const lists = {'form[data-path]':[form], '[data-filter]':chips, 'details[data-status]':[entry]};
const document = {
    addEventListener: () => {},
    querySelector: selector => controls[selector], getElementById: () => null,
    querySelectorAll: selector => lists[selector] || []
};
const fetch = async (url, options) => {
    calls.push({url,options});
    return new Response('{"ok":true}');
};
new Function('document','fetch','location','confirm',source)(
    document, fetch, {hash:'', origin:'https://example.test'}, () => confirmed
);
assert.equal(entry.hidden, false);
chips[2].onclick();
assert.equal(entry.hidden, true);
chips[1].onclick();
assert.equal(entry.hidden, false);
controls['#group'].value = 'Authentication';
controls['#group'].onchange();
assert.equal(entry.hidden, true);
controls['#group'].value = 'Orders';
controls['#search'].value = ' ORDER ';
controls['#search'].oninput();
assert.equal(entry.hidden, false);
console.log('OK status, group and search filters');
const submit = () => form.onsubmit({preventDefault() {}});
await submit();
assert.equal(calls.length,0);
confirmed = true;
await submit();
assert.equal(calls.length,1);
const {url,options} = calls[0];
assert.equal(url.href,'https://example.test/api/orders/one%20two?page=1');
assert.equal(options.headers.get('Authorization'),'Bearer example');
assert.equal(options.headers.get('X-Locale'),'ar');
assert.equal(options.credentials,'omit');
assert.equal(options.redirect,'error');
assert.equal(options.body,fields.payload.value);
assert.match(nodes.pre.textContent, /"ok": true/);
fields.methodName.value = 'GET';
await submit();
assert.equal(calls.length,2);
assert.equal(calls[1].options.body, undefined);
form.dataset.path = '//elsewhere.test/api';
await submit();
assert.equal(calls.length,2);
assert.match(nodes.pre.textContent,/same-origin/);
console.log('OK Try it out request, confirmation, JSON response and origin checks');
