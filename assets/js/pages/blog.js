/* ============================================================
   PAGE CONTROLLER: BLOG (blog.php) — NAFA iSTORE
   Kartu artikel (postCardHTML) dibaca dari data-blog.js —
   klik kartu langsung membuka halaman detail artikel.
   ============================================================ */

let blogState = { cat: "semua" };

function renderBlog() {
  const blogGrid = document.getElementById("blogGrid");
  const emptyBlog = document.getElementById("emptyBlog");
  if (!blogGrid) return;

  const posts = typeof POSTS !== "undefined" && Array.isArray(POSTS) ? POSTS : [];
  const list = blogState.cat === "semua" ? posts : posts.filter((p) => p.cat === blogState.cat);

  blogGrid.innerHTML = list.map(postCardHTML).join("");
  if (emptyBlog) emptyBlog.classList.toggle("hidden", list.length > 0);
}

function styleCat() {
  document.querySelectorAll(".catBtn").forEach((b) => {
    const active = b.dataset.cat === blogState.cat;
    b.classList.toggle("bg-ink", active);
    b.classList.toggle("text-cream", active);
    b.classList.toggle("border-ink", active);
  });
}

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".catBtn").forEach((b) =>
    b.addEventListener("click", () => {
      blogState.cat = b.dataset.cat;
      styleCat();
      renderBlog();
    })
  );

  styleCat();
  renderBlog();
});
