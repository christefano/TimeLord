/* TimeLord 0.1.0: a dialog to find a task, log time on it, undo, and see recent entries. */
(function () {
    'use strict';

    var cfgNode = document.getElementById('timelord-config');
    var cfg = null;

    try { cfg = cfgNode ? JSON.parse(cfgNode.textContent) : null; } catch (e) { cfg = null; }

    var S = cfg ? cfg.strings : {};
    var root = null, searchInput, resultsEl, pickedEl, formEl, statusEl, recentEl, todayEl, spentInput, estInput, commentInput, updateEl;
    var opener = null, task = null, options = [], active = -1, timer = 0, searchSeq = 0, fieldsSeq = 0, chipMinutes = 0, confirmEl;

    function el(tag, attrs, kids) {
        var n = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) {
            if (k === 'text') { n.textContent = attrs[k]; }
            else if (k === 'className') { n.className = attrs[k]; }
            else { n.setAttribute(k, attrs[k]); }
        });
        (kids || []).forEach(function (c) { n.appendChild(c); });
        return n;
    }

    function icon(name) {
        return el('i', { className: 'fa fa-fw fa-' + name, 'aria-hidden': 'true' });
    }

    // "#12" as a link to the task. A click inside a pickable row opens the task and never picks the row.
    function taskRef(id, href) {
        var a = el('a', { className: 'tlord-num', href: href || '#', text: '#' + id });
        a.addEventListener('click', function (e) { e.stopPropagation(); });
        return a;
    }

    function url(base, params) {
        var q = Object.keys(params || {}).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
        return q ? base + (base.indexOf('?') === -1 ? '?' : '&') + q : base;
    }

    function request(method, base, params) {
        var opts = { method: method, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } };
        var target = base;

        if (method === 'POST') {
            var body = new URLSearchParams();
            Object.keys(params).forEach(function (k) { body.append(k, params[k]); });
            body.append('csrf_token', cfg.csrf);
            opts.body = body;
        } else {
            target = url(base, params);
        }

        return fetch(target, opts).then(function (r) {
            return r.json().catch(function () { return { ok: false, error: r.status === 403 ? S.reload : S.error }; })
                .then(function (data) {
                    if (r.status === 403 && !data.error) { data.error = S.reload; }
                    data.status = r.status;
                    return data;
                });
        }).catch(function () { return { ok: false, error: S.error }; });
    }

    function status(text, kind) {
        statusEl.textContent = text || '';
        statusEl.setAttribute('data-kind', kind || '');
    }

    function build() {
        searchInput = el('input', { type: 'text', 'aria-label': S.find, placeholder: S.find, autocomplete: 'off', role: 'combobox', 'aria-expanded': 'false', 'aria-controls': 'tlord-results' });
        resultsEl = el('ul', { id: 'tlord-results', className: '', role: 'listbox', 'aria-label': S.find });
        resultsEl.className = 'tlord-results';
        pickedEl = el('div', { className: 'tlord-picked' });
        spentInput = el('input', { type: 'text', id: 'tlord-spent', placeholder: S.spentHint, autocomplete: 'off', inputmode: 'text' });
        estInput = el('input', { type: 'text', id: 'tlord-est', autocomplete: 'off', inputmode: 'text' });

        var chips = el('div', { className: 'tlord-chips' });
        // Each bubble adds to the time already picked. Typing in the field starts over.
        spentInput.addEventListener('input', function () { chipMinutes = 0; });
        // The times come from the TimeLord settings page. The list below is only a fallback.
        (cfg.chips && cfg.chips.length ? cfg.chips : [['1m', 1], ['2m', 2], ['5m', 5], ['15m', 15], ['30m', 30], ['1h', 60], ['2h', 120]]).forEach(function (c) {
            var b = el('button', { type: 'button', className: 'tlord-chip', text: '+' + c[0] });
            b.addEventListener('click', function () {
                chipMinutes += c[1];
                var h = Math.floor(chipMinutes / 60), m = chipMinutes % 60;
                spentInput.value = (h ? h + 'h' : '') + (h && m ? ' ' : '') + (m ? m + 'm' : '');
                spentInput.focus();
            });
            chips.appendChild(b);
        });

        commentInput = el('input', { type: 'text', id: 'tlord-comment', placeholder: S.commentHint, autocomplete: 'off' });
        updateEl = el('div', { className: 'tlord-update' });

        var submit = el('button', { type: 'submit', className: 'tlord-btn tlord-btn-primary', text: S.submit });
        formEl = el('form', { className: 'tlord-form', novalidate: 'novalidate' }, [
            pickedEl,
            el('div', { className: 'tlord-fields' }, [
                el('div', {}, [el('label', { 'for': 'tlord-spent', text: S.spent }), spentInput, chips]),
                el('div', {}, [el('label', { 'for': 'tlord-est', text: S.estimated }), estInput])
            ]),
            el('div', { className: 'tlord-comment' }, [el('label', { 'for': 'tlord-comment', text: S.comment }), commentInput]),
            updateEl,
            el('div', { className: 'tlord-actions' }, [submit])
        ]);
        formEl.hidden = true;
        formEl.addEventListener('submit', function (e) { e.preventDefault(); submitLog(submit); });

        confirmEl = el('div', { className: 'tlord-confirm', role: 'alertdialog', 'aria-label': S.undoConfirm });
        confirmEl.hidden = true;
        statusEl = el('div', { className: 'tlord-status', role: 'status', 'aria-live': 'polite' });
        recentEl = el('div', { className: 'tlord-recent' });
        todayEl = el('span', { className: 'tlord-today' });

        var dialog = el('div', { className: 'tlord-dialog', role: 'dialog', 'aria-modal': 'true', 'aria-label': S.title }, [
            el('div', { className: 'tlord-bar' }, [icon('clock-o'), searchInput]),
            el('div', { className: 'tlord-body' }, [confirmEl, resultsEl, formEl, statusEl]),
            recentEl
        ]);
        var backdrop = el('div', { className: 'tlord-backdrop' });
        backdrop.addEventListener('click', closeDialog);
        root = el('div', { className: 'tlord-root' }, [backdrop, dialog]);
        root.hidden = true;
        document.body.appendChild(root);

        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(runSearch, 180);
        });
        root.addEventListener('keydown', onKey);
    }

    function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closeDialog(); return; }
        if (e.target === searchInput && options.length) {
            if (e.key === 'ArrowDown') { e.preventDefault(); setActive(Math.min(options.length - 1, active + 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(Math.max(0, active - 1)); }
            else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); pick(options[active].task); }
        }
        if (e.key === 'Tab') { trapFocus(e); }
    }

    function trapFocus(e) {
        var items = Array.prototype.filter.call(root.querySelectorAll('input, button, a[href]'), function (n) { return !n.disabled && n.offsetParent !== null; });
        if (!items.length) { return; }
        var first = items[0], last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }

    function setActive(i) {
        active = i;
        options.forEach(function (o, n) { o.node.setAttribute('aria-selected', n === i ? 'true' : 'false'); });
        if (options[i]) {
            searchInput.setAttribute('aria-activedescendant', options[i].node.id);
            options[i].node.scrollIntoView({ block: 'nearest' });
        } else {
            searchInput.removeAttribute('aria-activedescendant');
        }
    }

    function renderResults(tasks) {
        resultsEl.textContent = '';
        options = [];
        active = -1;
        searchInput.removeAttribute('aria-activedescendant');
        searchInput.setAttribute('aria-expanded', tasks.length ? 'true' : 'false');
        tasks.forEach(function (t, i) {
            var node = el('li', { className: 'tlord-option', role: 'option', id: 'tlord-opt-' + i, 'aria-selected': 'false' }, [
                icon('clock-o'),
                taskRef(t.id, t.url),
                el('span', { className: 'tlord-main', text: t.title }),
                el('span', { className: 'tlord-meta', text: t.project_name + (t.open ? '' : ' · ' + S.closedTask) })
            ]);
            node.addEventListener('click', function () { pick(t); });
            resultsEl.appendChild(node);
            options.push({ node: node, task: t });
        });
        if (tasks.length) { setActive(0); }
    }

    function runSearch() {
        var q = searchInput.value.trim();
        var seq = ++searchSeq;
        if (!q) { renderResults([]); status(''); return; }
        status(S.searching);
        request('GET', cfg.search, { q: q }).then(function (d) {
            if (seq !== searchSeq) { return; }
            renderResults(d.tasks || []);
            status(d.tasks && d.tasks.length ? '' : (d.error || S.none), d.error ? 'error' : '');
        });
    }

    function summary(t) {
        return S.spentSoFar + ' ' + t.spent_text + ' · ' + S.estimatedSoFar + ' ' + t.estimated_text;
    }

    function pick(t) {
        task = t;
        resultsEl.textContent = '';
        options = [];
        searchInput.hidden = true;
        pickedEl.textContent = '';
        var change = el('button', { type: 'button', className: 'tlord-link', text: S.change });
        change.addEventListener('click', unpick);
        pickedEl.appendChild(taskRef(t.id, t.url));
        pickedEl.appendChild(el('span', { className: 'tlord-main', text: t.title }));
        pickedEl.appendChild(el('span', { className: 'tlord-meta', text: t.project_name + ' · ' + summary(t) }));
        pickedEl.appendChild(change);
        estInput.placeholder = t.estimated > 0 ? t.estimated_text : S.estimatedHint;
        spentInput.value = '';
        chipMinutes = 0;
        estInput.value = '';
        commentInput.value = '';
        loadUpdateFields(t.id);
        formEl.hidden = false;
        status('');
        spentInput.focus();
    }

    // CommentTater's "Update task" block, when the plugin is on. Time fields stay out: the dialog logs time itself.
    function loadUpdateFields(id) {
        updateEl.textContent = '';
        var seq = ++fieldsSeq;
        request('GET', cfg.fields, { task_id: id }).then(function (d) {
            if (seq !== fieldsSeq || !d.html) { return; }
            var holder = document.createElement('div');
            holder.innerHTML = d.html;
            ['time_estimated', 'time_spent'].forEach(function (name) {
                var f = holder.querySelector('[name="' + name + '"]');
                var o = holder.querySelector('[name="ct_orig[' + name + ']"]');
                if (o) { o.remove(); }
                if (f) {
                    var box = f.closest('.commenttater-column > *') || f;
                    var prev = box.previousElementSibling;
                    if (box === f) { var lab = holder.querySelector('label[for="form-' + name + '"]'); if (lab) { lab.remove(); } }
                    box.remove();
                    if (prev && prev.tagName === 'LABEL' && prev.getAttribute('for') === f.id) { prev.remove(); }
                }
            });
            Array.prototype.forEach.call(holder.querySelectorAll('[tabindex]'), function (n) { n.removeAttribute('tabindex'); });
            updateEl.appendChild(holder);
        });
    }

    function unpick() {
        task = null;
        formEl.hidden = true;
        searchInput.hidden = false;
        status('');
        searchInput.focus();
        runSearch();
    }

    function submitLog(button) {
        if (!task) { return; }
        button.disabled = true;
        var params = { task_id: task.id, spent: spentInput.value, estimated: estInput.value, comment: commentInput.value };
        Array.prototype.forEach.call(updateEl.querySelectorAll('input[name], select[name], textarea[name]'), function (n) {
            if ((n.type === 'checkbox' || n.type === 'radio') && !n.checked) { return; }
            if (n.type === 'submit' || n.type === 'button' || n.name === 'csrf_token') { return; }
            params[n.name] = n.value;
        });
        request('POST', cfg.log, params).then(function (d) {
            button.disabled = false;
            if (!d.ok) { status(d.error || S.error, 'error'); return; }
            task.spent = d.task.spent; task.estimated = d.task.estimated;
            task.spent_text = d.task.spent_text; task.estimated_text = d.task.estimated_text;
            var meta = pickedEl.querySelector('.tlord-meta');
            if (meta) { meta.textContent = task.project_name + ' · ' + summary(task); }
            status(d.message + ' ' + summary(task));
            spentInput.value = '';
            chipMinutes = 0;
            estInput.value = '';
            commentInput.value = '';
            estInput.placeholder = task.estimated > 0 ? task.estimated_text : S.estimatedHint;
            loadUpdateFields(task.id);
            refreshRecent();
        });
    }

    function refreshRecent() {
        return request('GET', cfg.recent, {}).then(function (d) {
            recentEl.textContent = '';
            todayEl.textContent = d.today ? S.today + ' ' + d.today : '';
            recentEl.appendChild(el('div', { className: 'tlord-heading' }, [el('span', { text: S.recent }), todayEl]));
            var entries = d.entries || [];
            if (!entries.length) { recentEl.appendChild(el('p', { className: 'tlord-note', text: S.noRecent })); return d; }
            var list = el('ul');
            entries.forEach(function (en) {
                var li = el('li', { 'data-undone': en.undone ? 'true' : 'false' }, [
                    taskRef(en.task_id, en.url),
                    el('span', { className: 'tlord-main', text: en.title, title: en.project_name + ' · ' + en.when }),
                    el('span', { className: 'tlord-meta', text: [en.spent_text, en.estimate_text].filter(Boolean).join(' · ') })
                ]);
                var again = el('button', { type: 'button', className: 'tlord-link', text: S.again });
                again.addEventListener('click', function () { findAndPick(en.task_id); });
                li.appendChild(again);
                if (en.undone) {
                    li.appendChild(el('span', { className: 'tlord-meta', text: S.undone }));
                } else {
                    var undo = el('button', { type: 'button', className: 'tlord-link', text: S.undo });
                    undo.addEventListener('click', function () { undoEntry(en.id, undo); });
                    li.appendChild(undo);
                }
                list.appendChild(li);
            });
            recentEl.appendChild(list);
            return d;
        });
    }

    function undoEntry(id, button) {
        if (button) { button.disabled = true; }
        return request('POST', cfg.undo, { entry_id: id }).then(function (d) {
            var show = function () { status(d.ok ? d.message : (d.error || S.error), d.ok ? '' : 'error'); };
            var repick = d.ok && task && task.id === d.task_id ? findAndPick(task.id) : Promise.resolve();
            return repick.then(function () { show(); return refreshRecent(); }).then(function () { return d; });
        });
    }

    function findAndPick(id) {
        return request('GET', cfg.search, { q: String(id) }).then(function (d) {
            var hit = (d.tasks || []).filter(function (t) { return t.id === id; })[0];
            if (hit) { pick(hit); } else { status(d.error || S.none, 'error'); }
        });
    }

    function openDialog(opts) {
        if (!cfg) { return; }
        opts = opts || {};
        if (!root) { build(); }
        opener = document.activeElement;
        root.hidden = false;
        task = null;
        formEl.hidden = true;
        searchInput.hidden = false;
        searchInput.value = '';
        renderResults([]);
        status('');
        refreshRecent();
        if (opts.taskId > 0) { findAndPick(opts.taskId); } else { searchInput.focus(); }
    }

    function closeDialog() {
        if (!root || root.hidden) { return; }
        root.hidden = true;
        if (opener && opener.focus) { try { opener.focus(); } catch (e) { /* element gone */ } }
    }

    function pageTaskId() {
        var m = /[?&]task_id=(\d+)/.exec(location.search) || /\/task\/(\d+)/.exec(location.pathname);
        return m ? parseInt(m[1], 10) : 0;
    }

    function undoLast() {
        return request('GET', cfg.recent, {}).then(function (d) {
            var latest = (d.entries || []).filter(function (en) { return !en.undone; })[0];
            if (!latest) { return { ok: false, error: S.noRecent }; }
            return request('POST', cfg.undo, { entry_id: latest.id });
        });
    }

    if (!cfg) { return; }

    window.TimeLord = { open: openDialog, close: closeDialog, undoLast: undoLast, version: '0.1.0' };

    // Undo last logged time: the dialog opens and asks first, naming the entry.
    function undoLastDialog() {
        request('GET', cfg.recent, {}).then(function (d) {
            var latest = (d.entries || []).filter(function (en) { return !en.undone; })[0];
            openDialog();
            if (!latest) { status(S.noRecent, 'error'); return; }
            confirmEl.textContent = '';
            var yes = el('button', { type: 'button', className: 'tlord-btn tlord-btn-primary', text: S.undo });
            var no = el('button', { type: 'button', className: 'tlord-btn', text: S.cancel });
            var what = '#' + latest.task_id + ' ' + latest.title + (latest.spent_text ? ' (' + latest.spent_text + ')' : '');
            yes.addEventListener('click', function () {
                yes.disabled = true;
                confirmEl.hidden = true;
                undoEntry(latest.id, null).then(function () { searchInput.focus(); });
            });
            no.addEventListener('click', function () { confirmEl.hidden = true; searchInput.focus(); });
            confirmEl.appendChild(el('p', { className: 'tlord-confirm-text', text: S.undoConfirm }));
            confirmEl.appendChild(el('p', { className: 'tlord-confirm-what', text: what }));
            confirmEl.appendChild(el('div', { className: 'tlord-actions' }, [yes, no]));
            confirmEl.hidden = false;
            yes.focus();
        });
    }

    // Invoking KanDo while TimeLord is open closes TimeLord first. The shortcut is Cmd/Ctrl+K (KanDo's own check
    // skips text fields, so TimeLord opens KanDo itself). KanDo.open() called from anywhere does the same.
    function openKanDo() {
        closeDialog();
        if (window.KanDo && typeof window.KanDo.open === 'function') { window.KanDo.open(); }
    }

    document.addEventListener('keydown', function (e) {
        if (!root || root.hidden || e.altKey || (e.key || '').toLowerCase() !== 'k') { return; }
        if (!(e.metaKey || e.ctrlKey)) { return; }
        e.preventDefault();
        e.stopPropagation();
        openKanDo();
    }, true);

    function wrapKanDo() {
        var k = window.KanDo;
        if (!k || Array.isArray(k) || typeof k.open !== 'function' || k.open.tlWrapped) { return; }
        var original = k.open;
        k.open = function () {
            if (root && !root.hidden) { closeDialog(); }
            return original.apply(k, arguments);
        };
        k.open.tlWrapped = true;
    }
    wrapKanDo();
    document.addEventListener('kando:ready', wrapKanDo);

    document.addEventListener('click', function (e) {
        var link = e.target.closest ? e.target.closest('[data-timelord-task], [data-timelord-action]') : null;
        if (!link) { return; }
        e.preventDefault();
        var action = link.getAttribute('data-timelord-action');
        if (action === 'undo') { undoLastDialog(); }
        else if (action === 'recent' || action === 'log') { openDialog(); }
        else { openDialog({ taskId: parseInt(link.getAttribute('data-timelord-task'), 10) }); }
    });

    // KanDo actions. The push form works whether or not KanDo has loaded.
    (window.KanDo = window.KanDo || []);
    var commands = [
        {
            id: 'timelord.log-time', title: S.title, group: 'TimeLord', icon: 'clock-o',
            keywords: ['time', 'hours', 'spent', 'estimate', 'estimated', 'track', 'timesheet'],
            run: function (ctx) { openDialog({ taskId: ctx.taskId > 0 ? ctx.taskId : pageTaskId() }); }
        },
        {
            id: 'timelord.recent', title: S.recentCommand, group: 'TimeLord', icon: 'history',
            keywords: ['time', 'recent', 'logged', 'history'],
            run: function () { openDialog(); }
        },
        {
            id: 'timelord.undo-last', title: S.undoLast, group: 'TimeLord', icon: 'undo',
            keywords: ['time', 'undo', 'revert', 'logged'],
            run: undoLastDialog
        }
    ];
    // Admins only: the config carries the settings URL for them and an empty string for everyone else.
    if (cfg.settings) {
        commands.push({
            id: 'timelord.settings', title: S.settingsCommand, group: 'TimeLord', icon: 'cog',
            keywords: ['settings', 'options', 'preferences', 'configure', 'time', 'bubbles', 'quick add'],
            run: function () { window.location.href = cfg.settings; }
        });
    }
    if (typeof window.KanDo.push === 'function') {
        window.KanDo.push.apply(window.KanDo, commands);
    } else {
        Array.prototype.push.apply(window.KanDo, commands);
    }
})();
