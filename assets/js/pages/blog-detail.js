/* ============================================================
   PAGE CONTROLLER: DETAIL ARTIKEL BLOG (blog-detail.php)
   Data artikel dibaca dari POSTS (data-blog.js) via ?id= —
   sumber yang sama dengan blog.php & teaser beranda, jadi
   artikel hasil edit admin otomatis ikut tampil di sini.
   ============================================================ */

function renderArticle() {
  const posts = typeof POSTS !== "undefined" && Array.isArray(POSTS) ? POSTS : [];
  const id = new URLSearchParams(window.location.search).get("id");
  let p = (typeof window !== "undefined" && window.INITIAL_BLOG_POST) ? window.INITIAL_BLOG_POST : null;
  if (!p && id) {
    p = posts.find((x) => String(x.id) === String(id) || (x.numeric_id && String(x.numeric_id) === String(id)) || x.slug === id);
  }

  const notFound = document.getElementById("notFound");
  const wrap = document.getElementById("articleWrap");
  const relatedWrap = document.getElementById("relatedWrap");

  if (!p) {
    if (notFound) notFound.classList.remove("hidden");
    if (wrap) wrap.classList.add("hidden");
    if (relatedWrap) relatedWrap.classList.add("hidden");
    document.title = "Artikel tidak ditemukan — NAFA iSTORE";
    return;
  }

  document.title = `${p.title} — NAFA iSTORE`;

  const bcTitle = document.getElementById("bcTitle");
  const aCat = document.getElementById("aCat");
  const aDate = document.getElementById("aDate");
  const aTitle = document.getElementById("aTitle");
  const aExcerpt = document.getElementById("aExcerpt");
  const aImg = document.getElementById("aImg");
  const aBody = document.getElementById("aBody");

  if (bcTitle) bcTitle.textContent = p.title;
  if (aCat) aCat.textContent = p.cat || p.category || "Panduan";
  if (aDate) aDate.textContent = p.date || p.created_at || "";
  if (aTitle) aTitle.textContent = p.title;
  if (aExcerpt) aExcerpt.textContent = p.excerpt || "";
  if (aImg) {
    const imgSrc = p.img || p.cover_image || "";
    aImg.src = typeof resolveAssetUrl === "function" ? resolveAssetUrl(imgSrc) : imgSrc;
    aImg.alt = p.title;
  }

  /* Render isi konten artikel */
  const esc = typeof window.escapeHTML === "function"
    ? window.escapeHTML
    : (s) => String(s == null ? "" : s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  const safeHtml = typeof window.sanitizeHTML === "function" ? window.sanitizeHTML : esc;

  if (aBody) {
    if (Array.isArray(p.body) && p.body.length > 0) {
      aBody.innerHTML = p.body
        .map((par) => {
          const txt = String(par || "");
          return txt.startsWith("## ")
            ? `<h2 class="!mt-8 text-xl font-semibold text-ink">${esc(txt.replace("## ", ""))}</h2>`
            : `<p>${esc(txt)}</p>`;
        })
        .join("");
    } else if (p.content) {
      const rawContent = String(p.content);
      if (/<(?:p|h[1-6]|ul|ol|li|div|blockquote)[\s>]/i.test(rawContent)) {
        aBody.innerHTML = safeHtml(rawContent);
      } else {
        const paragraphs = rawContent.split(/\n\n+/);
        aBody.innerHTML = paragraphs
          .map((par) =>
            par.startsWith("## ")
              ? `<h2 class="!mt-8 text-xl font-semibold text-ink">${esc(par.replace("## ", ""))}</h2>`
              : `<p>${esc(par).replace(/\n/g, "<br>")}</p>`
          )
          .join("");
      }
    }
  }

  /* Artikel terkait: prioritaskan satu kategori, lalu sisanya. Maks 3. */
  const pCat = p.cat || p.category;
  const pId = p.id;
  const others = posts.filter((x) => String(x.id) !== String(pId));
  const related = [
    ...others.filter((x) => (x.cat || x.category) === pCat),
    ...others.filter((x) => (x.cat || x.category) !== pCat),
  ].slice(0, 3);

  const relatedGrid = document.getElementById("relatedGrid");
  if (relatedGrid) relatedGrid.innerHTML = related.map(postCardHTML).join("");
  if (relatedWrap) relatedWrap.classList.toggle("hidden", related.length === 0);
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", renderArticle);
} else {
  renderArticle();
}
