{{-- Roomify UI Polish: hapus bar jam sistem, rapikan navbar, perbaiki glyph & tipografi peta. --}}
{{-- Aman & reversibel: tidak mengubah markup sumber, hanya menyembunyikan + memperbaiki runtime. --}}
@verbatim
<style id="roomify-polish-css">
:root{
  --rp-jade:#10b981; --rp-jade2:#34d399; --rp-deep:#065f46;
  --rp-gold:#f5b841; --rp-gold2:#ffd479; --rp-cyan:#22d3ee; --rp-rose:#f43f5e;
  --rp-ink:#0b1512; --rp-surf:#122a22; --rp-line:#1f4034; --rp-line2:#2c5a49;
  --rp-txt:#e9f6ef; --rp-dim:#a3c8ba; --rp-dim2:#6f9a8a;
  --rp-paper:#ffffff; --rp-paper2:#f4f7f5; --rp-paperline:#e2e8e5; --rp-paperink:#12241c;
}
html[data-rp="1"] [data-rp-clock]{
  display:none !important; visibility:hidden !important;
  height:0 !important; min-height:0 !important; max-height:0 !important;
  margin:0 !important; padding:0 !important; border:0 !important; overflow:hidden !important;
}
html[data-rp="1"] body{ padding-top:0 !important; }

/* ---------- navbar ---------- */
html[data-rp="1"] [data-rp-nav]{
  backdrop-filter:blur(16px) saturate(140%);
  -webkit-backdrop-filter:blur(16px) saturate(140%);
  transition:box-shadow .28s ease, background-color .28s ease, border-color .28s ease;
}
html[data-rp="1"][data-rp-scrolled="1"] [data-rp-nav]{
  box-shadow:0 14px 34px -22px rgba(0,0,0,.75);
  border-bottom-color:var(--rp-line2) !important;
}
html[data-rp="1"] [data-rp-nav] a,
html[data-rp="1"] [data-rp-nav] button{ transition:color .16s ease, background-color .16s ease, transform .16s ease, border-color .16s ease; }

/* tema yang dipindah ke navbar (bila diperlukan) */
.rp-theme{display:inline-flex;align-items:center;gap:2px;padding:3px;border-radius:999px;
  border:1px solid var(--rp-line2);background:rgba(18,42,34,.72)}
.rp-theme button{border:0;background:transparent;color:var(--rp-dim);cursor:pointer;
  font:700 11.5px/1 "Inter",system-ui,sans-serif;padding:7px 11px;border-radius:999px;
  display:inline-flex;align-items:center;gap:6px}
.rp-theme button:hover{color:var(--rp-txt)}
.rp-theme button[data-rp-active="1"],
.rp-theme button.rp-on{background:linear-gradient(135deg,var(--rp-jade),var(--rp-deep));color:#fff}
.rp-theme svg{width:14px;height:14px}

/* ---------- scrollbar berbahasa visual sendiri ---------- */
html[data-rp="1"] *{scrollbar-width:thin;scrollbar-color:var(--rp-jade) rgba(10,21,18,.9)}
html[data-rp="1"] ::-webkit-scrollbar{width:10px;height:10px}
html[data-rp="1"] ::-webkit-scrollbar-track{background:rgba(10,21,18,.9);border-radius:9px}
html[data-rp="1"] ::-webkit-scrollbar-thumb{border-radius:9px;border:2px solid rgba(10,21,18,.9);
  background:linear-gradient(180deg,var(--rp-jade),var(--rp-deep))}
html[data-rp="1"] ::-webkit-scrollbar-thumb:hover{background:linear-gradient(180deg,var(--rp-jade2),var(--rp-jade))}
html[data-rp="1"] ::-webkit-scrollbar-corner{background:transparent}

/* ---------- Google Maps: tipografi & kartu info ---------- */
html[data-rp="1"] .gm-style,
html[data-rp="1"] .gm-style *{
  font-family:"Inter",system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif !important;
  font-feature-settings:"kern" 1;
  text-rendering:optimizeLegibility;
}
html[data-rp="1"] .gm-style-iw-c{
  padding:0 !important; border-radius:16px !important; max-width:320px !important;
  background:var(--rp-paper) !important;
  box-shadow:0 26px 56px -24px rgba(6,20,14,.55), 0 0 0 1px var(--rp-paperline) !important;
  overflow:hidden !important;
}
html[data-rp="1"] .gm-style-iw-d{ overflow:auto !important; max-height:none !important; padding:0 !important; }
html[data-rp="1"] .gm-style-iw-d::-webkit-scrollbar{width:8px}
html[data-rp="1"] .gm-style-iw-d::-webkit-scrollbar-track{background:var(--rp-paper2)}
html[data-rp="1"] .gm-style-iw-d::-webkit-scrollbar-thumb{background:#cbd8d2;border:2px solid var(--rp-paper2);border-radius:8px}
html[data-rp="1"] .gm-style-iw-tc::after{ background:var(--rp-paper) !important; }
html[data-rp="1"] .gm-style-iw button.gm-ui-hover-effect{
  top:8px !important; right:8px !important; width:30px !important; height:30px !important;
  border-radius:50% !important; background:var(--rp-paper2) !important; opacity:1 !important;
  display:grid !important; place-items:center !important; margin:0 !important;
  box-shadow:0 0 0 1px var(--rp-paperline) !important; transition:background-color .15s ease !important;
}
html[data-rp="1"] .gm-style-iw button.gm-ui-hover-effect:hover{ background:#e7efeb !important; }
html[data-rp="1"] .gm-style-iw button.gm-ui-hover-effect img,
html[data-rp="1"] .gm-style-iw button.gm-ui-hover-effect span{ display:none !important; }
html[data-rp="1"] .gm-style-iw button.gm-ui-hover-effect::after{
  content:"\00d7"; font:400 20px/1 "Inter",system-ui,sans-serif; color:#4a5c53;
  display:block; margin-top:-2px;
}
.rp-iw{ padding:14px 16px 15px; color:var(--rp-paperink); min-width:210px; }
.rp-iw .rp-kicker{
  display:inline-flex; align-items:center; gap:6px; margin:0 0 8px;
  font:800 9.5px/1 "Inter",system-ui,sans-serif; letter-spacing:1.5px; text-transform:uppercase;
  color:#8a6410; background:linear-gradient(135deg,#fff3d4,#ffe6a8);
  border:1px solid #f0d79a; border-radius:999px; padding:5px 10px;
}
.rp-iw .rp-kicker svg{width:11px;height:11px;flex:none}
.rp-iw .rp-kicker.rp-hotel{ color:#0a5c43; background:linear-gradient(135deg,#dff7ec,#c6f0de); border-color:#a9e2cb; }
.rp-iw h3{ margin:0 0 4px; font:700 16px/1.28 "Inter",system-ui,sans-serif; letter-spacing:-.15px; color:#0f2019; }
.rp-iw p{ margin:0; font:500 12.5px/1.5 "Inter",system-ui,sans-serif; color:#5a6f65; }
.rp-iw .rp-meta{ display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; }
.rp-iw .rp-chip{
  font:700 11px/1 "Inter",system-ui,sans-serif; color:#0a5c43;
  background:#eaf7f1; border:1px solid #cbe9dc; border-radius:7px; padding:5px 8px;
}
.rp-iw .rp-chip.rp-gold{ color:#8a6410; background:#fdf4e0; border-color:#f0dcae; }
.rp-iw a.rp-cta{
  display:inline-flex; align-items:center; gap:6px; margin-top:12px;
  font:800 12px/1 "Inter",system-ui,sans-serif; color:#fff; text-decoration:none;
  background:linear-gradient(135deg,var(--rp-jade),var(--rp-deep));
  padding:9px 13px; border-radius:9px; box-shadow:0 10px 22px -12px rgba(16,185,129,.9);
}
.rp-iw a.rp-cta:hover{ filter:brightness(1.07); }
html[data-rp="1"] .gm-style .gm-style-mtc label,
html[data-rp="1"] .gm-style .gm-style-mtc div{ font-weight:600 !important; }
html[data-rp="1"] .gm-style a[href^="https://maps.google.com/maps"]{ opacity:.75; }

/* transisi masuk halus untuk kartu info */
@keyframes rpIwIn{ from{opacity:0; transform:translateY(6px)} to{opacity:1; transform:none} }
html[data-rp="1"] .gm-style-iw-c{ animation:rpIwIn .22s cubic-bezier(.2,.8,.2,1) both; }
@media (prefers-reduced-motion:reduce){
  html[data-rp="1"] .gm-style-iw-c{ animation:none; }
}
</style>

<script id="roomify-polish-js">
(function () {
  "use strict";
  if (window.__roomifyPolish) return;
  window.__roomifyPolish = true;

  var root = document.documentElement;
  root.setAttribute("data-rp", "1");

  /* ============ ikon SVG (pengganti emoji rawan mojibake) ============ */
  function svgUri(inner, bg, ring) {
    var s = '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="52" viewBox="0 0 40 52">' +
      '<defs><filter id="s" x="-40%" y="-30%" width="180%" height="170%">' +
      '<feDropShadow dx="0" dy="3" stdDeviation="2.6" flood-color="#04120c" flood-opacity="0.45"/></filter></defs>' +
      '<path filter="url(#s)" d="M20 51C20 51 37 30.5 37 19.5C37 9.8 29.4 2 20 2C10.6 2 3 9.8 3 19.5C3 30.5 20 51 20 51Z" fill="' + bg + '" stroke="' + ring + '" stroke-width="2.2"/>' +
      '<g transform="translate(20,19.5)" fill="none" stroke="#ffffff" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">' + inner + '</g></svg>';
    return "data:image/svg+xml;charset=UTF-8," + encodeURIComponent(s);
  }
  var ICONS = {
    hotel: svgUri('<path d="M-8 7V-4l8-5 8 5V7"/><path d="M-3 7V1h6v6"/><path d="M-8 7h16"/>', "#10b981", "#04352a"),
    landmark: svgUri('<path d="M-8 7h16"/><path d="M-6 7V-1M-2 7V-1M2 7V-1M6 7V-1"/><path d="M-9-1h18L0-9Z"/>', "#f5b841", "#5a3f06"),
    user: svgUri('<circle cx="0" cy="-3" r="3.4"/><path d="M-6.5 8a6.5 6.5 0 0 1 13 0"/>', "#22d3ee", "#053642"),
    pick: svgUri('<circle cx="0" cy="0" r="3.2"/>', "#f43f5e", "#4a0713")
  };
  window.RoomifyIcons = ICONS;

  /* ============ pembersih teks: buang emoji & sisa mojibake ============ */
  var EMOJI = /[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{2B00}-\u{2BFF}\u{FE00}-\u{FE0F}\u{200D}\u{20E3}]/gu;
  var MOJIBAKE = /[\u0080-\u00FF\u0100-\u017F\u0180-\u024F\u0300-\u036F\u1E00-\u1EFF\u2000-\u206F\uFFFD]/g;

  function cleanText(v) {
    if (v == null) return "";
    var s = String(v);
    s = s.replace(EMOJI, "");
    s = s.replace(/&#x?[0-9A-Fa-f]+;/g, function (m) {
      try {
        var n = m[2] === "x" || m[2] === "X" ? parseInt(m.slice(3, -1), 16) : parseInt(m.slice(2, -1), 10);
        return n >= 32 && n <= 126 ? String.fromCharCode(n) : "";
      } catch (e) { return ""; }
    });
    s = s.replace(MOJIBAKE, "");
    s = s.replace(/[^\x20-\x7E]/g, "");
    return s.replace(/\s+/g, " ").trim();
  }
  window.RoomifyCleanText = cleanText;

  function looksBroken(s) {
    return typeof s === "string" && (EMOJI.test(s) || /[\u0100-\u024F\u1E00-\u1EFF\u0300-\u036F\uFFFD]/.test(s));
  }

  /* ============ 1. bar jam sistem: hilang tanpa merusak timer ============ */
  function findClockBar() {
    var all = document.querySelectorAll("body *");
    var leaf = null;
    for (var i = 0; i < all.length; i++) {
      var el = all[i];
      if (el.children.length === 0 && /WAKTU\s*SISTEM/i.test(el.textContent || "")) { leaf = el; break; }
    }
    if (!leaf) {
      for (var j = 0; j < all.length; j++) {
        var e2 = all[j];
        if (/WAKTU\s*SISTEM/i.test(e2.textContent || "") && e2.getBoundingClientRect().height <= 170) { leaf = e2; break; }
      }
    }
    if (!leaf) return null;
    var bar = leaf, guard = 0;
    while (bar.parentElement && bar.parentElement !== document.body && guard++ < 8) {
      var p = bar.parentElement;
      var h = p.getBoundingClientRect().height;
      if (h > 170) break;
      if (p.querySelector("nav,main,[data-rp-nav]")) break;
      if (p.tagName === "NAV" || p.tagName === "HEADER") break;
      bar = p;
    }
    return bar;
  }

  function navEl() {
    return document.querySelector("[data-rp-nav]") ||
           document.querySelector("nav") ||
           document.querySelector("header");
  }

  function rescueTheme(bar, nav) {
    if (!nav) return;
    var navHasTheme = /otomatis|terang|gelap/i.test(nav.textContent || "") ||
                      nav.querySelector('[class*="theme"],[id*="theme"],[data-theme-toggle],[aria-label*="tema" i],[title*="tema" i]');
    if (navHasTheme) return;
    var btns = Array.prototype.filter.call(bar.querySelectorAll("button,a,[role='button']"), function (b) {
      return /otomatis|terang|gelap/i.test(b.textContent || "");
    });
    if (!btns.length) return;
    var group = document.createElement("div");
    group.className = "rp-theme";
    group.setAttribute("role", "group");
    group.setAttribute("aria-label", "Tema tampilan");
    btns.forEach(function (b) { group.appendChild(b); });
    var anchor = nav.querySelector("a[href*='login'],a[href*='masuk'],button");
    if (anchor && anchor.parentElement) anchor.parentElement.insertBefore(group, anchor);
    else nav.appendChild(group);
  }

  function killClock() {
    var bar = findClockBar();
    if (!bar || bar.hasAttribute("data-rp-clock")) return;
    rescueTheme(bar, navEl());
    bar.setAttribute("data-rp-clock", "1");
    bar.setAttribute("aria-hidden", "true");
    bar.setAttribute("hidden", "hidden");
  }

  /* ============ 2. navbar:状态 scroll ============ */
  function polishNav() {
    var nav = navEl();
    if (!nav) return;
    nav.setAttribute("data-rp-nav", "1");
    var onScroll = function () {
      root.setAttribute("data-rp-scrolled", window.scrollY > 8 ? "1" : "0");
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
  }

  /* ============ 3. peta: marker & info window ============ */
  function markerKind(o) {
    var hay = [
      o && o.title, o && o.label && (o.label.text || o.label),
      o && o.__kind, o && o.optimized === false ? "" : ""
    ].join(" ").toLowerCase();
    if (/landmark|vihara|museum|istana|masjid|monumen|tjong|merdeka|usu|stasiun/.test(hay)) return "landmark";
    if (/lokasi saya|posisi anda|my location|anda di sini/.test(hay)) return "user";
    return "hotel";
  }

  function normalizeMarker(o) {
    if (!o || typeof o !== "object") return o;
    var out = {};
    for (var k in o) if (Object.prototype.hasOwnProperty.call(o, k)) out[k] = o[k];

    if (typeof out.title === "string") out.title = cleanText(out.title) || out.title;

    var lbl = out.label;
    var lblText = lbl && typeof lbl === "object" ? lbl.text : lbl;
    if (typeof lblText === "string") {
      var cleaned = cleanText(lblText);
      var kind = markerKind(out);
      if (!cleaned || looksBroken(lblText)) {
        delete out.label;
        out.icon = { url: ICONS[kind], scaledSize: new google.maps.Size(34, 44), anchor: new google.maps.Point(17, 44) };
      } else if (lbl && typeof lbl === "object") {
        out.label = Object.assign({}, lbl, {
          text: cleaned,
          color: lbl.color || "#ffffff",
          fontFamily: 'Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
          fontWeight: lbl.fontWeight || "700",
          fontSize: lbl.fontSize || "11px"
        });
      } else {
        out.label = cleaned;
      }
    } else if (!out.icon) {
      out.icon = { url: ICONS[markerKind(out)], scaledSize: new google.maps.Size(34, 44), anchor: new google.maps.Point(17, 44) };
    }
    return out;
  }

  function infoHtml(raw) {
    if (raw && typeof raw === "object" && raw.nodeType === 1) {
      var t = raw.textContent || "";
      if (looksBroken(t)) {
        var walker = document.createTreeWalker(raw, NodeFilter.SHOW_TEXT, null);
        var n;
        while ((n = walker.nextNode())) {
          if (looksBroken(n.nodeValue) || EMOJI.test(n.nodeValue)) n.nodeValue = cleanText(n.nodeValue);
        }
      }
      if (!raw.querySelector(".rp-iw")) {
        var wrap = document.createElement("div");
        wrap.className = "rp-iw";
        while (raw.firstChild) wrap.appendChild(raw.firstChild);
        raw.appendChild(wrap);
      }
      return raw;
    }

    var s = String(raw == null ? "" : raw);
    var probe = document.createElement("div");
    probe.innerHTML = s;
    var plain = probe.textContent || "";
    var isLandmark = /landmark|vihara|istana|masjid|museum|monumen|tjong|merdeka|usu|stasiun/i.test(plain);

    var kickerEl = null, titleEl = null;
    var cand = probe.querySelectorAll("*");
    for (var i = 0; i < cand.length; i++) {
      var el = cand[i];
      var tx = (el.textContent || "").trim();
      if (!kickerEl && /landmark pencarian|landmark acuan|titik acuan/i.test(tx) && tx.length < 60) kickerEl = el;
      if (!titleEl && el.children.length === 0 && tx.length > 2 && tx.length < 90 && !/landmark pencarian/i.test(tx)) titleEl = el;
    }

    var title = cleanText(titleEl ? titleEl.textContent : (plain.split("\n")[0] || "Lokasi"));
    var body = cleanText(probe.querySelector("p") ? probe.querySelector("p").textContent : "");
    if (!body) {
      var rest = cleanText(plain).replace(title, "").trim();
      body = rest.slice(0, 140);
    }

    var links = probe.querySelectorAll("a[href]");
    var href = links.length ? links[links.length - 1].getAttribute("href") : null;

    var box = document.createElement("div");
    box.className = "rp-iw";

    var kick = document.createElement("span");
    kick.className = "rp-kicker" + (isLandmark ? "" : " rp-hotel");
    kick.innerHTML = (isLandmark
      ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V10M9 21V10M15 21V10M19 21V10M2 10h20L12 3Z"/></svg>'
      : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V8l7-5 7 5v13M10 21v-5h4v5"/></svg>')
      + "<span>" + (isLandmark ? "Landmark Pencarian" : "Hotel") + "</span>";
    box.appendChild(kick);

    var h = document.createElement("h3");
    h.textContent = title || "Lokasi";
    box.appendChild(h);

    if (body) {
      var p = document.createElement("p");
      p.textContent = body;
      box.appendChild(p);
    }

    var meta = document.createElement("div");
    meta.className = "rp-meta";
    var chip1 = document.createElement("span");
    chip1.className = "rp-chip" + (isLandmark ? " rp-gold" : "");
    chip1.textContent = isLandmark ? "Titik acuan jarak" : "Tarif & fasilitas tersedia";
    meta.appendChild(chip1);
    var chip2 = document.createElement("span");
    chip2.className = "rp-chip";
    chip2.textContent = "Kota Medan";
    meta.appendChild(chip2);
    box.appendChild(meta);

    if (href) {
      var a = document.createElement("a");
      a.className = "rp-cta";
      a.href = href;
      a.textContent = isLandmark ? "Lihat hotel terdekat" : "Lihat detail hotel";
      box.appendChild(a);
    }
    return box;
  }

  function patchMaps() {
    var g = window.google && window.google.maps;
    if (!g) return false;

    if (g.Marker && !g.Marker.__rpPatched) {
      var Orig = g.Marker;
      var Patched = function (opts) { return new Orig(normalizeMarker(opts || {})); };
      Patched.prototype = Orig.prototype;
      Object.setPrototypeOf(Patched, Orig);
      Patched.__rpPatched = true;
      try { g.Marker = Patched; } catch (e) {}
    }

    if (g.InfoWindow && !g.InfoWindow.prototype.__rpSet) {
      var origSet = g.InfoWindow.prototype.setContent;
      g.InfoWindow.prototype.setContent = function (c) {
        var v;
        try { v = infoHtml(c); } catch (e) { v = c; }
        return origSet.call(this, v);
      };
      g.InfoWindow.prototype.__rpSet = true;

      var origOpen = g.InfoWindow.prototype.open;
      g.InfoWindow.prototype.open = function () {
        var r = origOpen.apply(this, arguments);
        setTimeout(sweepInfoWindows, 60);
        setTimeout(sweepInfoWindows, 260);
        return r;
      };
    }

    if (g.marker && g.marker.AdvancedMarkerElement && !g.marker.AdvancedMarkerElement.__rpPatched) {
      var OA = g.marker.AdvancedMarkerElement;
      var PA = function (opts) {
        var o = opts || {};
        if (typeof o.title === "string") o.title = cleanText(o.title) || o.title;
        return new OA(o);
      };
      PA.prototype = OA.prototype;
      Object.setPrototypeOf(PA, OA);
      PA.__rpPatched = true;
      try { g.marker.AdvancedMarkerElement = PA; } catch (e) {}
    }
    return true;
  }

  function sweepInfoWindows() {
    var nodes = document.querySelectorAll(".gm-style-iw-d, .gm-style-iw-c");
    for (var i = 0; i < nodes.length; i++) {
      var host = nodes[i];
      if (host.querySelector(".rp-iw")) continue;
      var walker = document.createTreeWalker(host, NodeFilter.SHOW_TEXT, null);
      var n, dirty = false;
      while ((n = walker.nextNode())) {
        if (looksBroken(n.nodeValue) || EMOJI.test(n.nodeValue)) {
          var c = cleanText(n.nodeValue);
          if (c !== n.nodeValue) { n.nodeValue = c; dirty = true; }
        }
      }
      if (dirty) host.setAttribute("data-rp-clean", "1");
    }
    var labels = document.querySelectorAll(".gm-style div[style*='font-weight'], .gm-style span");
    for (var k = 0; k < labels.length; k++) {
      var el = labels[k];
      if (el.children.length) continue;
      var t = el.textContent || "";
      if (looksBroken(t) || EMOJI.test(t)) {
        var cc = cleanText(t);
        el.textContent = cc;
        if (!cc) el.style.display = "none";
      }
    }
  }

  /* ============ boot ============ */
  function boot() {
    killClock();
    polishNav();
    sweepInfoWindows();
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();

  var tries = 0;
  (function waitMaps() {
    if (patchMaps()) { sweepInfoWindows(); return; }
    if (tries++ < 80) setTimeout(waitMaps, 250);
  })();

  var mo = new MutationObserver(function (muts) {
    var needClock = false, needMap = false;
    for (var i = 0; i < muts.length; i++) {
      var added = muts[i].addedNodes;
      for (var j = 0; j < added.length; j++) {
        var nd = added[j];
        if (nd.nodeType !== 1) continue;
        var txt = nd.textContent || "";
        if (/WAKTU\s*SISTEM/i.test(txt)) needClock = true;
        if (nd.classList && (nd.classList.contains("gm-style-iw-c") || nd.classList.contains("gm-style-iw-d"))) needMap = true;
        if (nd.querySelector && nd.querySelector(".gm-style-iw-c,.gm-style-iw-d")) needMap = true;
      }
    }
    if (needClock) killClock();
    if (needMap) sweepInfoWindows();
  });
  mo.observe(document.documentElement, { childList: true, subtree: true });

  window.addEventListener("load", function () { killClock(); sweepInfoWindows(); });
})();
</script>
@endverbatim
