/* Tiny dependency-free SVG chart library: bar, line and donut charts.
   <div class="chart" data-chart="bar|line|donut" data-src="loans_per_month" data-x="label" data-y="count"> */
(function () {
  var NS = "http://www.w3.org/2000/svg";
  function cssVar(n, fb) { return (getComputedStyle(document.documentElement).getPropertyValue(n) || "").trim() || fb; }
  var COLORS = []; for (var k = 1; k <= 8; k++) COLORS.push(cssVar("--ch" + k, "#274b8f"));
  var GRID = cssVar("--line", "#d9dde3");
  function el(name, attrs, text) {
    var n = document.createElementNS(NS, name);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function svg(w, h, label) { return el("svg", { viewBox: "0 0 " + w + " " + h, role: "img", "aria-label": label }); }

  function bar(box, rows, xk, yk) {
    var W = 460, H = 220, pad = { l: 34, r: 10, t: 16, b: 26 }, max = Math.max.apply(null, rows.map(function (r) { return +r[yk]; }).concat([1]));
    var s = svg(W, H, "Bar chart"), bw = (W - pad.l - pad.r) / rows.length;
    for (var i = 0; i <= 4; i++) {
      var y = pad.t + (H - pad.t - pad.b) * i / 4;
      s.appendChild(el("line", { x1: pad.l, x2: W - pad.r, y1: y, y2: y, stroke: GRID }));
      s.appendChild(el("text", { x: pad.l - 5, y: y + 4, "text-anchor": "end", "class": "ax" }, Math.round(max * (4 - i) / 4)));
    }
    rows.forEach(function (r, i) {
      var h = (H - pad.t - pad.b) * (+r[yk]) / max, x = pad.l + i * bw + bw * 0.18;
      var rect = el("rect", { x: x, y: H - pad.b - h, width: bw * 0.64, height: Math.max(h, 1), rx: 4, fill: COLORS[0] });
      rect.appendChild(el("title", {}, r[xk] + ": " + r[yk]));
      s.appendChild(rect);
      s.appendChild(el("text", { x: x + bw * 0.32, y: H - pad.b - h - 4, "text-anchor": "middle", "class": "val" }, r[yk]));
      s.appendChild(el("text", { x: x + bw * 0.32, y: H - 8, "text-anchor": "middle", "class": "ax" }, r[xk]));
    });
    box.appendChild(s);
  }

  function line(box, rows, xk, yk) {
    var W = 460, H = 220, pad = { l: 40, r: 14, t: 16, b: 26 }, max = Math.max.apply(null, rows.map(function (r) { return +r[yk]; }).concat([1]));
    var s = svg(W, H, "Line chart"), step = (W - pad.l - pad.r) / Math.max(rows.length - 1, 1), pts = [];
    for (var i = 0; i <= 4; i++) {
      var y = pad.t + (H - pad.t - pad.b) * i / 4;
      s.appendChild(el("line", { x1: pad.l, x2: W - pad.r, y1: y, y2: y, stroke: GRID }));
      s.appendChild(el("text", { x: pad.l - 5, y: y + 4, "text-anchor": "end", "class": "ax" }, Math.round(max * (4 - i) / 4)));
    }
    rows.forEach(function (r, i) {
      var x = pad.l + i * step, y = H - pad.b - (H - pad.t - pad.b) * (+r[yk]) / max;
      pts.push(x + "," + y);
      s.appendChild(el("text", { x: x, y: H - 8, "text-anchor": "middle", "class": "ax" }, r[xk]));
    });
    s.appendChild(el("polyline", { points: pts.join(" "), fill: "none", stroke: COLORS[1], "stroke-width": 3, "stroke-linejoin": "round" }));
    rows.forEach(function (r, i) {
      var p = pts[i].split(","), c = el("circle", { cx: p[0], cy: p[1], r: 4.5, fill: COLORS[1] });
      c.appendChild(el("title", {}, r[xk] + ": " + r[yk]));
      s.appendChild(c);
    });
    box.appendChild(s);
  }

  function donut(box, rows, xk, yk) {
    var total = rows.reduce(function (a, r) { return a + (+r[yk]); }, 0) || 1, R = 70, C = 2 * Math.PI * R, off = 0;
    var wrap = document.createElement("div"); wrap.className = "donut-wrap";
    var s = svg(200, 200, "Donut chart"); s.style.width = "170px";
    s.appendChild(el("circle", { cx: 100, cy: 100, r: R, fill: "none", stroke: "#eee", "stroke-width": 28 }));
    var ul = document.createElement("ul"); ul.className = "legend";
    rows.forEach(function (r, i) {
      var len = C * (+r[yk]) / total, col = COLORS[i % COLORS.length];
      var c = el("circle", { cx: 100, cy: 100, r: R, fill: "none", stroke: col, "stroke-width": 28,
        "stroke-dasharray": len + " " + (C - len), "stroke-dashoffset": -off, transform: "rotate(-90 100 100)" });
      c.appendChild(el("title", {}, r[xk] + ": " + r[yk]));
      s.appendChild(c); off += len;
      var li = document.createElement("li");
      li.innerHTML = '<i style="background:' + col + '"></i>';
      li.appendChild(document.createTextNode(r[xk] + " "));
      var m = document.createElement("span"); m.className = "muted"; m.textContent = "(" + r[yk] + ")"; li.appendChild(m);
      ul.appendChild(li);
    });
    wrap.appendChild(s); wrap.appendChild(ul); box.appendChild(wrap);
  }

  var DRAW = { bar: bar, line: line, donut: donut };
  window.LibraryCharts = {
    render: function (root) {
      var boxes = (root || document).querySelectorAll(".chart[data-chart]");
      if (!boxes.length) return;
      fetch("index.php?route=api/analytics", { credentials: "same-origin", headers: { Accept: "application/json" } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          boxes.forEach(function (box) {
            box.innerHTML = "";
            var rows = data[box.dataset.src] || [];
            if (!rows.length) { box.innerHTML = '<div class="empty">No data yet.</div>'; return; }
            DRAW[box.dataset.chart](box, rows, box.dataset.x, box.dataset.y);
          });
        })
        .catch(function () { boxes.forEach(function (b) { b.innerHTML = '<div class="empty">Chart data unavailable.</div>'; }); });
    }
  };
  document.addEventListener("DOMContentLoaded", function () { window.LibraryCharts.render(); });
})();
