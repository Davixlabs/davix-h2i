#!/usr/bin/env node
'use strict';
// Installs what the plugin takes from Davix H2I Studio's own files:
//   1. the error explanation: the same card (what happened, why, what to do, buttons, technical details), the same
// words for every error code, the same stylesheet. They are copied from the app (assets/js/errors, assets/css/davix-h2i-errors.css); the only change is that a few
// sentences that send a reader to "Studio" say what the WordPress plugin has instead. The script stops if one of those sentences has changed in the app.
//
//   2. the example Studio shows in an empty box for a setting of that name (x, width, opacity, page ...): assets/js/shared/field-placeholders.js, byte for byte.
//
//   node bin/update-studio.js [path-to-the-app]     (default: ../../Davix H2I App/Davix-h2i-app)
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const APP = path.resolve(process.argv[2] || path.join(ROOT, '..', '..', 'Davix H2I App', 'Davix-h2i-app'));
const FROM = path.join(APP, 'assets', 'js', 'errors');
const TO = path.join(ROOT, 'assets', 'js', 'shared', 'errors');
if (!fs.existsSync(path.join(FROM, 'davix-h2i-error-card.js'))) { console.error('Not the app folder (assets/js/errors missing): ' + APP); process.exit(1); }

const WORDS = [
  ['If you are in Studio or the dashboard, sign in again.', 'Open Account, paste the API key again and test the connection.'],
  ['so your plan, your keys, Studio and the dashboard tools do not work', 'so your plan, your keys, this plugin and the dashboard tools do not work'],
  ['Open Studio directly and start the demo there, or sign in to your account.', 'Sign in to your Davix H2I account.'],
  ['Use the tools in Studio directly.', 'Use the tools in the Media Library sidebar instead.'],
  ['In Studio, drop the file on the upload area of the tool.', 'In the Media Library sidebar, choose the file again.'],
  ['You can still run the tools yourself in Studio.', 'You can still run the tools yourself from the Media Library sidebar.'],
  ['In Studio, reload the page and try again.', 'Reload the page and try again.'],
];

fs.rmSync(TO, { recursive: true, force: true });
fs.mkdirSync(TO, { recursive: true });
const left = new Set(WORDS.map((w) => w[0]));
for (const f of fs.readdirSync(FROM).filter((x) => x.endsWith('.js'))) {
  let text = fs.readFileSync(path.join(FROM, f), 'utf8');
  for (const [a, b] of WORDS) {
    if (text.includes(a)) { text = text.split(a).join(b); left.delete(a); }
  }
  fs.writeFileSync(path.join(TO, f), text);
}
if (left.size) { console.error('These sentences are no longer in the app, update bin/update-studio.js:\n - ' + Array.from(left).join('\n - ')); process.exit(1); }
fs.copyFileSync(path.join(APP, 'assets', 'css', 'davix-h2i-errors.css'), path.join(ROOT, 'assets', 'css', 'shared', 'davix-h2i-errors.css'));
fs.copyFileSync(path.join(APP, 'apps', 'studio', 'web', 'js', 'field-placeholders.js'), path.join(ROOT, 'assets', 'js', 'shared', 'field-placeholders.js'));
const left2 = fs.readdirSync(TO).filter((f) => /Studio/.test(fs.readFileSync(path.join(TO, f), 'utf8')));
console.log('Installed ' + fs.readdirSync(TO).length + ' error files into assets/js/shared/errors and the stylesheet into assets/css/shared, and field-placeholders.js into assets/js/shared.' + (left2.length ? ' Still naming Studio: ' + left2.join(', ') : ''));
