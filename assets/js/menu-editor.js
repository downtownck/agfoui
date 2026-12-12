/* AGFO UI Menu Editor — vanilla JS, native drag and drop. */
(function () {
  var D = window.AGFOUI_ME;
  if (!D) { return; }
  var T = D.t, groups = D.groups, cat = D.cat;
  var gWrap = document.getElementById('agfoui-me-groups');
  var pWrap = document.getElementById('agfoui-me-pool');
  var q = document.getElementById('agfoui-me-q');
  var drag = null;

  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (txt != null) { e.textContent = txt; } return e; }
  function btn(txt, title, fn, cls) { var b = el('button', 'agfoui-me__ib' + (cls ? ' ' + cls : ''), txt); b.type = 'button'; b.title = title; b.setAttribute('aria-label', title); b.addEventListener('click', fn); return b; }
  function used() { var u = {}; groups.forEach(function (g) { g.items.forEach(function (i) { u[i.id] = 1; }); }); return u; }
  function move(arr, i, d) { var j = i + d; if (j < 0 || j >= arr.length) { return; } var t = arr[i]; arr[i] = arr[j]; arr[j] = t; render(); }

  function dropZone(node, gi, ii) {
    node.addEventListener('dragover', function (e) { if (drag) { e.preventDefault(); node.classList.add('is-over'); } });
    node.addEventListener('dragleave', function () { node.classList.remove('is-over'); });
    node.addEventListener('drop', function (e) {
      e.preventDefault(); node.classList.remove('is-over'); if (!drag) { return; }
      var item;
      if (drag.from === 'pool') { item = { id: drag.id, label: '', hidden: false }; }
      else {
        item = groups[drag.g].items.splice(drag.i, 1)[0];
        if (drag.g === gi && drag.i < ii) { ii--; }
      }
      groups[gi].items.splice(ii, 0, item); drag = null; render();
    });
  }

  function renderGroup(g, gi) {
    var box = el('section', 'agfoui-me__group' + (g.hidden ? ' is-hidden' : ''));
    var head = el('div', 'agfoui-me__ghead');
    var name = el('input', 'agfoui-me__gname'); name.type = 'text'; name.value = g.label; name.placeholder = g.ph || T.group;
    name.addEventListener('input', function () { g.label = name.value; });
    head.appendChild(name);
    var hl = el('label', 'agfoui-me__chk'); var hc = el('input'); hc.type = 'checkbox'; hc.checked = !!g.hidden;
    hc.addEventListener('change', function () { g.hidden = hc.checked; render(); }); hl.appendChild(hc); hl.appendChild(document.createTextNode(' ' + T.hide));
    head.appendChild(hl);
    head.appendChild(btn('↑', T.up, function () { move(groups, gi, -1); }));
    head.appendChild(btn('↓', T.down, function () { move(groups, gi, 1); }));
    head.appendChild(btn('×', T.delg, function () { groups.splice(gi, 1); render(); }, 'is-danger'));
    box.appendChild(head);

    var list = el('ul', 'agfoui-me__items');
    g.items.forEach(function (it, ii) {
      var li = el('li', 'agfoui-me__item' + (it.hidden ? ' is-hidden' : ''));
      li.draggable = true;
      li.addEventListener('dragstart', function (e) { drag = { from: 'menu', g: gi, i: ii }; e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', it.id); } catch (x) {} li.classList.add('is-drag'); });
      li.addEventListener('dragend', function () { li.classList.remove('is-drag'); drag = null; });
      dropZone(li, gi, ii);
      li.appendChild(el('span', 'agfoui-me__grip', '⋮⋮'));
      var inp = el('input', 'agfoui-me__iname'); inp.type = 'text'; inp.value = it.label; inp.placeholder = (cat[it.id] || {}).label || it.id;
      inp.addEventListener('input', function () { it.label = inp.value; });
      li.appendChild(inp);
      var src = (cat[it.id] || {}).src; if (src && src !== 'Flow') { li.appendChild(el('span', 'agfoui-me__src', src)); }
      var cl = el('label', 'agfoui-me__chk'); var cc = el('input'); cc.type = 'checkbox'; cc.checked = !!it.hidden;
      cc.addEventListener('change', function () { it.hidden = cc.checked; li.classList.toggle('is-hidden', cc.checked); }); cl.appendChild(cc); cl.appendChild(document.createTextNode(' ' + T.hide));
      li.appendChild(cl);
      li.appendChild(btn('↑', T.up, function () { move(g.items, ii, -1); }));
      li.appendChild(btn('↓', T.down, function () { move(g.items, ii, 1); }));
      li.appendChild(btn('×', T.remove, function () { g.items.splice(ii, 1); render(); }, 'is-danger'));
      list.appendChild(li);
    });
    var end = el('li', 'agfoui-me__drop', T.empty); dropZone(end, gi, g.items.length); list.appendChild(end);
    box.appendChild(list);
    return box;
  }

  function renderPool() {
    pWrap.innerHTML = '';
    var u = used(), term = (q.value || '').toLocaleLowerCase('tr');
    Object.keys(cat).forEach(function (id) {
      var c = cat[id];
      if (term && (c.label + ' ' + c.src).toLocaleLowerCase('tr').indexOf(term) < 0) { return; }
      var row = el('div', 'agfoui-me__p' + (u[id] ? ' is-used' : ''));
      row.draggable = true;
      row.addEventListener('dragstart', function (e) { drag = { from: 'pool', id: id }; e.dataTransfer.effectAllowed = 'copy'; try { e.dataTransfer.setData('text/plain', id); } catch (x) {} });
      row.addEventListener('dragend', function () { drag = null; });
      var t = el('span', 'agfoui-me__pl', c.label); row.appendChild(t);
      row.appendChild(el('span', 'agfoui-me__src', u[id] ? T.inmenu : c.src));
      var sel = el('select', 'agfoui-me__psel');
      groups.forEach(function (g, gi) { var o = el('option', '', g.label || g.ph || (T.group + ' ' + (gi + 1))); o.value = gi; sel.appendChild(o); });
      row.appendChild(sel);
      row.appendChild(btn('+', T.add, function () { if (!groups.length) { groups.push({ id: '', label: T.newg, hidden: false, items: [] }); } groups[+sel.value || 0].items.push({ id: id, label: '', hidden: false }); render(); }));
      pWrap.appendChild(row);
    });
  }

  function render() {
    gWrap.innerHTML = '';
    groups.forEach(function (g, gi) { gWrap.appendChild(renderGroup(g, gi)); });
    renderPool();
  }

  document.getElementById('agfoui-me-newg').addEventListener('click', function () { groups.push({ id: '', label: T.newg, hidden: false, items: [] }); render(); });
  q.addEventListener('input', renderPool);
  document.getElementById('agfoui-me-form').addEventListener('submit', function (e) {
    var sub = e.submitter;
    if (sub && sub.id === 'agfoui-me-reset') { return; }
    document.getElementById('agfoui-me-layout').value = JSON.stringify({ groups: groups, known: D.known });
  });
  render();
})();
