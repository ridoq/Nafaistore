/* ============================================================
   NAFA iSTORE — HTML Escaping & Safe Rich-Text DOM Sanitizer
   ============================================================ */
(function (global) {
  function escapeHTML(val) {
    return String(val == null ? "" : val)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function sanitizeUrl(rawUrl, fallback) {
    var trimmed = String(rawUrl == null ? "" : rawUrl).trim();
    if (!trimmed) return fallback || "";
    var normalized = trimmed.replace(/[\u0000-\u0020\u007F]/g, "");
    if (/^(?:javascript|vbscript|data):/i.test(normalized)) {
      return fallback || "#";
    }
    if (/^(?:https?:|mailto:)/i.test(normalized) || normalized.startsWith("/") || normalized.startsWith("#") || !normalized.includes(":")) {
      return trimmed;
    }
    return fallback || "#";
  }

  var ALLOWED_TAGS = new Set([
    "P", "BR", "B", "STRONG", "I", "EM", "U", "S", "STRIKE", "DEL",
    "H1", "H2", "H3", "H4", "H5", "H6", "UL", "OL", "LI",
    "BLOCKQUOTE", "PRE", "CODE", "HR", "DIV", "SPAN", "A",
    "SUB", "SUP", "TABLE", "THEAD", "TBODY", "TR", "TH", "TD"
  ]);

  var DROP_WITH_CONTENT_TAGS = new Set([
    "SCRIPT", "STYLE", "IFRAME", "FRAME", "FRAMESET", "OBJECT",
    "EMBED", "APPLET", "SVG", "MATH", "FORM", "INPUT", "BUTTON",
    "TEXTAREA", "SELECT", "OPTION", "LINK", "META", "BASE",
    "TEMPLATE", "NOSCRIPT", "IMG", "VIDEO", "AUDIO", "SOURCE"
  ]);

  var SAFE_STYLE_PROPS = new Set([
    "color", "background-color", "font-size", "font-weight",
    "font-style", "text-decoration", "text-align",
    "margin", "margin-top", "margin-bottom", "padding-left"
  ]);

  function sanitizeStyle(rawStyle) {
    if (!rawStyle) return "";
    var out = [];
    String(rawStyle).split(";").forEach(function (decl) {
      var idx = decl.indexOf(":");
      if (idx === -1) return;
      var prop = decl.slice(0, idx).trim().toLowerCase();
      var val = decl.slice(idx + 1).trim();
      if (!SAFE_STYLE_PROPS.has(prop) || !val) return;
      if (/(?:url\s*\(|expression\s*\(|-moz-binding|behavior|@import|\\)/i.test(val)) return;
      out.push(prop + ": " + val);
    });
    return out.join("; ");
  }

  function sanitizeNode(node, doc) {
    if (!node) return null;
    if (node.nodeType === Node.TEXT_NODE) {
      return doc.createTextNode(node.nodeValue || "");
    }
    if (node.nodeType !== Node.ELEMENT_NODE) {
      return null;
    }

    var tag = node.tagName.toUpperCase();
    if (DROP_WITH_CONTENT_TAGS.has(tag)) {
      return null;
    }

    if (!ALLOWED_TAGS.has(tag)) {
      var frag = doc.createDocumentFragment();
      Array.from(node.childNodes).forEach(function (child) {
        var cleanChild = sanitizeNode(child, doc);
        if (cleanChild) frag.appendChild(cleanChild);
      });
      return frag;
    }

    var cleanEl = doc.createElement(tag.toLowerCase());
    if (node.hasAttribute("class")) {
      var cls = String(node.getAttribute("class") || "").replace(/[^a-zA-Z0-9_\-\s:!\/\[\]\.]/g, "").trim();
      if (cls) cleanEl.setAttribute("class", cls);
    }
    if (node.hasAttribute("style")) {
      var safeStyle = sanitizeStyle(node.getAttribute("style"));
      if (safeStyle) cleanEl.setAttribute("style", safeStyle);
    }
    if (tag === "A" && node.hasAttribute("href")) {
      var safeHref = sanitizeUrl(node.getAttribute("href"), "#");
      if (safeHref) {
        cleanEl.setAttribute("href", safeHref);
        if (/^https?:/i.test(safeHref)) {
          cleanEl.setAttribute("target", "_blank");
          cleanEl.setAttribute("rel", "noopener noreferrer");
        }
      }
    }

    Array.from(node.childNodes).forEach(function (child) {
      var cleanChild = sanitizeNode(child, doc);
      if (cleanChild) cleanEl.appendChild(cleanChild);
    });

    return cleanEl;
  }

  function sanitizeHTML(dirtyHtml) {
    var raw = String(dirtyHtml == null ? "" : dirtyHtml);
    if (!raw) return "";
    if (typeof DOMParser === "undefined") {
      return escapeHTML(raw);
    }
    var parser = new DOMParser();
    var parsed = parser.parseFromString(raw, "text/html");
    var container = document.createElement("div");
    Array.from(parsed.body ? parsed.body.childNodes : []).forEach(function (child) {
      var cleanChild = sanitizeNode(child, document);
      if (cleanChild) container.appendChild(cleanChild);
    });
    return container.innerHTML;
  }

  global.escapeHTML = global.escapeHTML || escapeHTML;
  global.sanitizeHTML = sanitizeHTML;
  global.sanitizeUrl = sanitizeUrl;
})(typeof window !== "undefined" ? window : globalThis);
