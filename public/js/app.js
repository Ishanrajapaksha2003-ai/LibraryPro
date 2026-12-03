/* Progressive enhancement for the View layer. Every feature also works without JavaScript;
   business rules are enforced on the server (Models). */
(function () {
  var body = document.body;
  var csrf = function () { return body.dataset.csrf || ""; };
  var region = function () { return document.getElementById("page-region"); };

  function api(route, opts) {
    opts = opts || {};
    var headers = { Accept: "application/json", "X-CSRF-Token": csrf() };
    if (opts.body) headers["Content-Type"] = "application/json";
    return fetch("index.php?route=" + route + (opts.query || ""), {
      method: opts.method || "GET", credentials: "same-origin", headers: headers,
      body: opts.body ? JSON.stringify(opts.body) : undefined
    }).then(function (r) { return r.json(); });
  }

  /* ---------- 1. AJAX forms: submit in the background and swap #page-region ---------- */
  function swapRegion(response) {
    return response.text().then(function (html) {
      var doc = new DOMParser().parseFromString(html, "text/html");
      var fresh = doc.getElementById("page-region");
      if (!fresh) { window.location.href = response.url; return; }
      region().innerHTML = fresh.innerHTML;
      if (doc.title) document.title = doc.title;
      if (response.redirected) history.pushState({}, "", response.url);
      var token = doc.body.dataset.csrf; if (token) body.dataset.csrf = token;
      afterSwap();
    });
  }
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (e.defaultPrevented || !form.hasAttribute("data-ajax") || !window.fetch || !region()) return;
    e.preventDefault();
    region().classList.add("loading");
    fetch(form.action, { method: "POST", body: new FormData(form), credentials: "same-origin", headers: { "X-Requested-With": "fetch" } })
      .then(swapRegion)
      .then(function () {
        var f = form.dataset.focus && document.querySelector('[name="' + form.dataset.focus + '"]');
        if (f) f.focus();
        refreshBell();
      })
      .catch(function () { form.submit(); })
      .then(function () { region().classList.remove("loading"); });
  });
  window.addEventListener("popstate", function () { window.location.reload(); });

  /* ---------- 2. Live search on the catalogue, driven by the JSON API ---------- */
  function esc(s) { var d = document.createElement("div"); d.textContent = s == null ? "" : s; return d.innerHTML; }
  /* same djb2 hash over UTF-8 bytes as spine_class() in helpers.php, so live-search rows keep their spine colour */
  function spine(name) {
    var h = 5381, bytes = unescape(encodeURIComponent(name == null ? "" : String(name)));
    for (var i = 0; i < bytes.length; i++) h = ((Math.imul(h, 33)) ^ bytes.charCodeAt(i)) >>> 0;
    return "sp" + (h % 8);
  }
  function setupLiveSearch() {
    var form = document.getElementById("book-filters"), rows = document.getElementById("book-rows");
    if (!form || !rows || form.dataset.live) return;
    form.dataset.live = "1";
    var timer, seq = 0;
    var run = function () {
      var q = new URLSearchParams(new FormData(form)); q.delete("route");
      var my = ++seq;
      api("api/books", { query: "&" + q.toString() }).then(function (res) {
        if (my !== seq || !res.data) return;
        rows.innerHTML = res.data.map(function (b) {
          var badge = b.available_copies > 0
            ? '<span class="badge ok">' + b.available_copies + " of " + b.total_copies + " available</span>"
            : '<span class="badge danger">All on loan</span>';
          return '<tr><td><div class="titlecell">' + (b.cover_url ? '<img class="thumb" src="' + esc(b.cover_url) + '" alt="" width="40" height="54" loading="lazy">' : '<span class="spine ' + spine(b.category) + '"></span>') + '<div><a href="index.php?route=books/detail&id=' + b.id + '"><strong>' + esc(b.title) + "</strong></a>" +
            '<div class="small muted">ISBN ' + esc(b.isbn) + "</div></div></div></td><td>" + esc(b.author) + "</td><td>" + esc(b.category || "-") +
            "</td><td>" + badge + '</td><td class="actions"><a class="btn ghost small" href="index.php?route=books/detail&id=' + b.id + '">View</a></td></tr>';
        }).join("") || '<tr><td colspan="5" class="empty">No books match your search. Try a shorter title or author, or clear the filters.</td></tr>';
        var t = document.getElementById("book-total"); if (t) t.textContent = res.meta.total;
        var pg = document.getElementById("book-pager"); if (pg) pg.style.display = "none";
      });
    };
    form.addEventListener("input", function () { clearTimeout(timer); timer = setTimeout(run, 250); });
    form.addEventListener("change", run);
    form.addEventListener("submit", function (e) { e.preventDefault(); run(); });
  }

  /* ---------- 3. Notification bell ---------- */
  var bell = document.getElementById("bell"), panel = document.getElementById("bell-panel"), count = document.getElementById("bell-count");
  function setCount(n) { if (!count) return; count.textContent = n; count.hidden = !n; }
  function refreshBell() {
    if (!bell) return Promise.resolve();
    return api("api/notifications").then(function (res) {
      if (res.unread === undefined) return;
      setCount(res.unread);
      var list = document.getElementById("bell-list");
      list.innerHTML = res.data.map(function (n) {
        return '<div class="bell-item ' + (n.is_read ? "" : "unread") + '"><strong>' + esc(n.title) + '</strong> <span class="muted small">' +
          esc(n.ago) + "</span><div>" + esc(n.message) + "</div></div>";
      }).join("") || '<div class="empty small">No notifications yet.</div>';
    }).catch(function () {});
  }
  if (bell) {
    bell.addEventListener("click", function () {
      panel.hidden = !panel.hidden; bell.setAttribute("aria-expanded", String(!panel.hidden));
      if (!panel.hidden) refreshBell();
    });
    document.addEventListener("click", function (e) { if (!panel.hidden && !e.target.closest(".bell-wrap")) panel.hidden = true; });
    document.getElementById("bell-readall").addEventListener("click", function () {
      api("api/markRead", { method: "POST", body: {} }).then(refreshBell);
    });
    setInterval(refreshBell, 30000);
  }

  /* ---------- 4. Small UX helpers ---------- */
  function afterSwap() {
    document.querySelectorAll(".flash.success, .flash.info").forEach(function (el) { setTimeout(function () { el.classList.add("hide"); }, 6000); });
    setupLiveSearch();
    if (window.LibraryCharts) window.LibraryCharts.render(region());
  }
  document.addEventListener("DOMContentLoaded", function () {
    afterSwap();
    document.querySelectorAll("form:not([data-ajax])").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        if (form.dataset.submitted || e.defaultPrevented) { e.preventDefault(); return; }
        if (form.id === "book-filters") return;
        form.dataset.submitted = "1";
        setTimeout(function () { delete form.dataset.submitted; }, 4000);
      });
    });
    var pw = document.getElementById("password"), confirm = document.getElementById("confirm");
    if (pw && confirm && document.getElementById("full_name")) {
      var check = function () {
        confirm.setCustomValidity(confirm.value && confirm.value !== pw.value ? "Passwords do not match" : "");
        confirm.style.borderColor = confirm.value && confirm.value !== pw.value ? "#b83a3a" : "";
      };
      pw.addEventListener("input", check); confirm.addEventListener("input", check);
    }
  });

  /* ---------- 4. Theme toggle (dark / light) and mobile menu ---------- */
  var themeBtn = document.getElementById("theme-btn");
  if (themeBtn) themeBtn.addEventListener("click", function () {
    var root = document.documentElement;
    var dark = root.getAttribute("data-theme") === "dark" ||
      (!root.getAttribute("data-theme") && window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches);
    var next = dark ? "light" : "dark";
    root.setAttribute("data-theme", next);
    try { localStorage.setItem("theme", next); } catch (e) {}
  });
  var menuBtn = document.getElementById("menu-btn");
  if (menuBtn) menuBtn.addEventListener("click", function () {
    var sb = document.querySelector(".sidebar");
    var open = sb.classList.toggle("open");
    menuBtn.setAttribute("aria-expanded", String(open));
  });

  /* ---------- 5. ISBN lookup on the book form (uses api/isbn) ---------- */
  var lookupBtn = document.getElementById("isbn-lookup");
  if (lookupBtn) lookupBtn.addEventListener("click", function () {
    var isbn = document.getElementById("isbn").value, msg = document.getElementById("isbn-msg");
    msg.textContent = "Looking up..."; lookupBtn.disabled = true;
    api("api/isbn", { query: "&isbn=" + encodeURIComponent(isbn) }).then(function (res) {
      msg.textContent = res.message || (res.error && res.error.message) || "";
      msg.className = "small " + (res.ok ? "ok-text" : "err-text");
      if (res.ok && res.data) {
        [["title", "title"], ["author", "author"], ["publisher", "publisher"], ["year", "year"], ["description", "description"]].forEach(function (p) {
          var el = document.getElementById(p[0]), v = res.data[p[1]];
          if (el && v && !el.value) el.value = v;
        });
      }
    }).catch(function () { msg.textContent = "Lookup failed."; }).then(function () { lookupBtn.disabled = false; });
  });

  /* skip link: some browsers scroll to #main but leave focus on <body>; move focus so the next Tab starts in the content */
  var skip = document.querySelector("a.skip");
  if (skip) skip.addEventListener("click", function (ev) { var m = document.getElementById("main"); if (m) { ev.preventDefault(); m.focus(); m.scrollIntoView(); } });
  /* print buttons (inline onclick is blocked by the Content-Security-Policy) */
  document.addEventListener("click", function (ev) { var b = ev.target.closest && ev.target.closest("[data-print]"); if (b) window.print(); });
  /* confirmation before destructive actions (data-confirm; capture phase so AJAX handlers never see a cancelled submit) */
  document.addEventListener("submit", function (ev) {
    var f = ev.target, msg = f.getAttribute && f.getAttribute("data-confirm");
    if (msg && !window.confirm(msg)) { ev.preventDefault(); ev.stopPropagation(); }
  }, true);
  /* show / hide password */
  document.addEventListener("click", function (ev) {
    var b = ev.target.closest && ev.target.closest("[data-reveal]"); if (!b) return;
    var inp = document.getElementById(b.getAttribute("data-reveal")); if (!inp) return;
    var show = inp.type === "password"; inp.type = show ? "text" : "password";
    b.setAttribute("aria-pressed", show ? "true" : "false");
    b.setAttribute("aria-label", b.getAttribute(show ? "data-hide" : "data-show"));
  });
})();

/* live preview of a chosen cover picture on the book form */
(function () {
  var input = document.getElementById("cover"), box = document.getElementById("cover-preview");
  if (!input || !box || !window.URL) return;
  input.addEventListener("change", function () {
    var f = input.files && input.files[0];
    if (!f || !/^image\//.test(f.type)) return;
    var img = document.createElement("img"); img.alt = "Selected cover"; img.src = URL.createObjectURL(f);
    box.textContent = ""; box.appendChild(img);
  });
})();

/* live preview of a chosen profile photo */
(function () {
  var input = document.getElementById("photo"), box = document.getElementById("photo-preview");
  if (!input || !box || !window.URL) return;
  input.addEventListener("change", function () {
    var f = input.files && input.files[0];
    if (!f || !/^image\//.test(f.type)) return;
    var img = document.createElement("img"); img.alt = "Selected photo"; img.src = URL.createObjectURL(f);
    box.textContent = ""; box.appendChild(img);
  });
})();
