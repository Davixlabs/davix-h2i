/* The live PDF button on the site: asks the site for the PDF when pressed, then downloads it. Nothing is asked before the press. */
(function () {
    'use strict';
    if (!window.DavixPdf) { return; }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-davix-pdf]') : null;
        if (!btn || btn.getAttribute('aria-busy') === 'true') { return; }
        var status = btn.parentNode.querySelector('.davix-pdf__status');
        var say = function (t) { if (status) { status.textContent = t || ''; } };
        btn.setAttribute('aria-busy', 'true');
        say(DavixPdf.making);
        fetch(DavixPdf.rest, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ post: Number(btn.getAttribute('data-post')), payload: btn.getAttribute('data-payload'), sig: btn.getAttribute('data-sig'), keep: btn.getAttribute('data-keep') })
        }).then(function (res) {
            return res.json().then(function (data) { return { ok: res.ok, data: data }; });
        }).then(function (r) {
            if (!r.ok || !r.data || !r.data.url) { throw new Error((r.data && r.data.message) || DavixPdf.error); }
            var a = document.createElement('a');
            a.href = r.data.url;
            a.download = btn.getAttribute('data-name') || 'page.pdf';
            a.rel = 'noopener';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            say('');
        }).catch(function (err) {
            say(err && err.message ? err.message : DavixPdf.error);
        }).then(function () { btn.removeAttribute('aria-busy'); });
    });
})();
