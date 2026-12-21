/* global dstLogin */
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // Insert "Powered by LeagueApps Design Shop" below the logo
    var h1 = document.querySelector('#login h1');
    if (h1 && !document.querySelector('.ag-login-powered-by')) {
        var powered = document.createElement('div');
        powered.className = 'ag-login-powered-by';
        powered.textContent = 'Powered by LeagueApps Design Shop';
        h1.parentNode.insertBefore(powered, h1.nextSibling);
    }

    var form = document.querySelector('#loginform');
    if (!form || document.querySelector('.ag-login-support, .ds-login-academy')) {
        return;
    }

    function link(href, text, cls) {
        var a = document.createElement('a');
        a.href = href;
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        a.textContent = text;
        if (cls) { a.className = cls; }
        return a;
    }

    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) { n.className = cls; }
        if (text) { n.textContent = text; }
        return n;
    }

    var card = window.dstLogin && dstLogin.card;
    if (!card) {
        // Card switched off: the one-line help link this page always had.
        var support = el('div', 'ag-login-support');
        support.appendChild(document.createTextNode('Need help?'));
        support.appendChild(document.createElement('br'));
        support.appendChild(document.createTextNode('Visit '));
        support.appendChild(link(dstLogin.academyUrl, 'Design Shop Academy'));
        support.appendChild(document.createTextNode(' to manage your site.'));
        form.parentNode.insertBefore(support, form.nextSibling);
        return;
    }

    // Design Academy card: newest tutorial, the pinned starter course, all tutorials.
    // Built with textContent only: titles come from the academy feed and are never parsed as HTML.
    var box = el('section', 'ds-login-academy');
    box.setAttribute('aria-label', 'Design Academy');
    box.appendChild(el('p', 'ds-login-academy__eyebrow', 'Design Academy'));

    if (card.latest && card.latest.link) {
        var item = el('div', 'ds-login-academy__latest');
        item.appendChild(el('span', 'ds-login-academy__label', 'New tutorial'));
        item.appendChild(link(card.latest.link, card.latest.title, 'ds-login-academy__title'));
        if (card.latest.date) {
            item.appendChild(el('span', 'ds-login-academy__date', card.latest.date));
        }
        box.appendChild(item);
    }

    var start = el('p', 'ds-login-academy__start');
    start.appendChild(el('span', 'ds-login-academy__label', 'New to your site? Start here'));
    start.appendChild(link(card.pinUrl, card.pinLabel));
    box.appendChild(start);

    var more = el('p', 'ds-login-academy__more');
    more.appendChild(link(card.allUrl, 'Browse all tutorials'));
    box.appendChild(more);

    form.parentNode.insertBefore(box, form.nextSibling);
});
