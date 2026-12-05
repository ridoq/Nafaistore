/* ============================================================
   PAGE CONTROLLER: KATALOG IPHONE SECOND — NAFA iSTORE
   ============================================================ */

/* ============ Konfigurasi ============ */
const PER_PAGE = 12;

/* Halaman katalog: gambar produk tanpa chip info warna (grid lebih bersih) */
window.NAFA_HIDE_CARD_COLOR_CHIP = true;

/* ============ Pemetaan Kategori Model (SE / Pro / Pro Max / Plus / Standard) ============ */
const ALL_CATS = [
  "Pro Max Model",
  "Pro Model",
  "Plus Model",
  "Standard / Base Model",
  "SE Series",
];

function getProductModelType(p) {
  if (!p) return "Standard / Base Model";
  const rawCat = String(p.cat || "").trim();
  if (rawCat === "Pro Max Model" || rawCat === "Pro Max") return "Pro Max Model";
  if (rawCat === "Pro Model" || rawCat === "Pro") return "Pro Model";
  if (rawCat === "Plus Model" || rawCat === "Plus") return "Plus Model";
  if (rawCat === "SE Series" || rawCat === "SE") return "SE Series";
  if (rawCat === "Standard / Base Model" || rawCat === "Standard" || rawCat === "Standar") return "Standard / Base Model";

  // Deteksi cerdas dari nama produk jika database menyimpan format series
  const name = String(p.name || "").toLowerCase();
  if (name.includes("pro max") || name.includes("xs max")) return "Pro Max Model";
  if (name.includes("pro")) return "Pro Model";
  if (name.includes("plus")) return "Plus Model";
  if (name.includes("se")) return "SE Series";
  return "Standard / Base Model";
}

/* ============ State Filter ============ */
let state = {
  search: "",
  cats: new Set(),
  min: null,
  max: null,
  sort: "default",
  page: 1,
};

/* ============ Pipeline Filter ============ */
function getFiltered() {
  // Ambil langsung dari data produk second yang di-fetch dari database
  const source = (typeof window !== 'undefined' && Array.isArray(window.INITIAL_PRODUCTS) && window.INITIAL_PRODUCTS.length > 0)
    ? window.INITIAL_PRODUCTS
    : (Array.isArray(PRODUCTS) ? PRODUCTS : []);

  let list = source.filter(Boolean);

  // Pastikan hanya unit second yang diproses
  list = list.filter((p) => (p.condition || 'Second') === 'Second');

  // Filter Kategori Model (SE / Pro / Pro Max / Plus / Standard) jika dicentang
  if (state.cats.size > 0) {
    list = list.filter((p) => state.cats.has(getProductModelType(p)));
  }

  if (state.search) {
    const q = state.search.toLowerCase();
    list = list.filter(
      (p) =>
        String(p.name || "").toLowerCase().includes(q) ||
        String(p.spec || "").toLowerCase().includes(q) ||
        String(p.cat || "").toLowerCase().includes(q) ||
        getProductModelType(p).toLowerCase().includes(q) ||
        String(p.desc || "").toLowerCase().includes(q)
    );
  }

  if (state.min !== null) list = list.filter((p) => (p.price || 0) >= state.min);
  if (state.max !== null) list = list.filter((p) => (p.price || 0) <= state.max);

  if (state.sort === "murah") list.sort((a, b) => (a.price || 0) - (b.price || 0));
  if (state.sort === "mahal") list.sort((a, b) => (b.price || 0) - (a.price || 0));
  if (state.sort === "populer") list.sort((a, b) => (b.sold || 0) - (a.sold || 0));

  return list;
}

/* ============ Render ============ */
function renderCatalog() {
  const list = getFiltered();
  const total = list.length;
  const totalPages = Math.ceil(total / PER_PAGE);
  if (state.page > totalPages && totalPages > 0) state.page = totalPages;
  if (state.page < 1) state.page = 1;

  const start = (state.page - 1) * PER_PAGE;
  const shown = list.slice(start, start + PER_PAGE);

  const grid = document.getElementById("catalogGrid");
  if (grid) grid.innerHTML = shown.map(productCardHTML).join("");

  const emptyEl = document.getElementById("emptyState");
  if (emptyEl) emptyEl.classList.toggle("hidden", list.length > 0);

  // Render centered pagination disesuaikan dengan jumlah data
  renderPagination(totalPages);
}

function renderPagination(totalPages) {
  const paginationWrap = document.getElementById("paginationWrap");
  if (!paginationWrap) return;

  // Jika data kurang dari atau sama dengan 1 halaman, sembunyikan pagination
  if (totalPages <= 1) {
    paginationWrap.innerHTML = "";
    return;
  }

  let visiblePages = [];
  if (totalPages <= 3) {
    // 2 atau 3 halaman: tampilkan sesuai jumlah halaman sebenarnya ([1, 2] atau [1, 2, 3])
    visiblePages = [];
    for (let i = 1; i <= totalPages; i++) {
      visiblePages.push(i);
    }
  } else {
    // Jika jumlah data melebihi 3 halaman, hanya tampilkan 3 nomor halaman visual:
    if (state.page <= 1) {
      visiblePages = [1, 2, 3];
    } else if (state.page >= totalPages) {
      visiblePages = [totalPages - 2, totalPages - 1, totalPages];
    } else {
      visiblePages = [state.page - 1, state.page, state.page + 1];
    }
  }

  const prevDisabled = state.page <= 1;
  const nextDisabled = state.page >= totalPages;

  const pagesHtml = visiblePages.map(p => {
    if (p === state.page) {
      return `<span class="grid h-10 w-10 place-items-center rounded-full bg-ink text-xs font-semibold text-white shadow-2xs" aria-current="page">${p}</span>`;
    }
    return `<button type="button" onclick="goToPage(${p})" class="grid h-10 w-10 place-items-center rounded-full border border-silver-200 bg-white text-xs font-medium text-neutral-600 transition hover:border-ink hover:text-ink hover:bg-silver-50 cursor-pointer">${p}</button>`;
  }).join('');

  paginationWrap.innerHTML = `
    <div class="mt-14 flex items-center justify-center">
      <nav class="inline-flex items-center gap-2" aria-label="Navigasi Halaman">
        <button
          type="button"
          onclick="goToPage(${state.page - 1})"
          class="grid h-10 w-10 place-items-center rounded-full border border-silver-200 bg-white text-neutral-600 transition hover:border-ink hover:text-ink cursor-pointer ${prevDisabled ? 'pointer-events-none opacity-30 border-silver-100 text-neutral-300' : ''}"
          aria-label="Halaman Sebelumnya"
          title="Halaman Sebelumnya"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
          </svg>
        </button>

        <div class="flex items-center gap-1.5">${pagesHtml}</div>

        <button
          type="button"
          onclick="goToPage(${state.page + 1})"
          class="grid h-10 w-10 place-items-center rounded-full border border-silver-200 bg-white text-neutral-600 transition hover:border-ink hover:text-ink cursor-pointer ${nextDisabled ? 'pointer-events-none opacity-30 border-silver-100 text-neutral-300' : ''}"
          aria-label="Halaman Berikutnya"
          title="Halaman Berikutnya"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
          </svg>
        </button>
      </nav>
    </div>
  `;
}

function goToPage(p) {
  state.page = p;
  renderCatalog();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function applyFilters() {
  state.page = 1;
  renderCatalog();
}

/* Pre-set filter dari URL query param q jika ada */
(function initFiltersFromUrl() {
  try {
    const params = new URLSearchParams(window.location.search);
    const q = params.get("q");
    if (q) {
      state.search = q;
      const searchInput = document.getElementById("searchInput");
      if (searchInput) searchInput.value = q;
    }
  } catch {}
})();

/* ============ Parse & Format Harga ============ */
const parseNum = (str) => {
  const n = parseInt(str.replace(/[^\d]/g, ""), 10);
  return isNaN(n) ? null : n;
};
const formatNum = (n) => (n ? n.toLocaleString("id-ID") : "");

/* ============ Reset ============ */
function resetFilters() {
  state.search = "";
  state.cats = new Set();
  state.min = null;
  state.max = null;
  state.sort = "default";

  document
    .querySelectorAll(".catCheck")
    .forEach((cb) => (cb.checked = false));

  document
    .querySelectorAll(".priceChip")
    .forEach((c) => c.classList.remove("bg-ink", "text-white", "border-ink"));

  const minPrice = document.getElementById("minPrice");
  const maxPrice = document.getElementById("maxPrice");
  const searchInput = document.getElementById("searchInput");
  const sortSelect = document.getElementById("sortSelect");

  if (minPrice) minPrice.value = "";
  if (maxPrice) maxPrice.value = "";
  if (searchInput) searchInput.value = "";
  if (sortSelect) {
    sortSelect.value = "default";
  }

  applyFilters();
}

/* ============ Event Listeners Setup ============ */
document.addEventListener("DOMContentLoaded", () => {
  // Checkbox kategori/tipe model (SE / Pro / Pro Max / Plus / Standard)
  document.querySelectorAll(".catCheck").forEach((cb) => {
    cb.addEventListener("change", () => {
      if (cb.checked) {
        state.cats.add(cb.value);
      } else {
        state.cats.delete(cb.value);
      }
      applyFilters();
    });
  });

  // Price chips
  const minPrice = document.getElementById("minPrice");
  const maxPrice = document.getElementById("maxPrice");

  document.querySelectorAll(".priceChip").forEach((chip) => {
    chip.addEventListener("click", () => {
      const active = chip.classList.contains("bg-ink");
      document
        .querySelectorAll(".priceChip")
        .forEach((c) => c.classList.remove("bg-ink", "text-white", "border-ink"));
      if (minPrice) minPrice.value = "";
      if (maxPrice) maxPrice.value = "";
      state.min = null;
      state.max = null;

      if (!active) {
        chip.classList.add("bg-ink", "text-white", "border-ink");
        state.min = chip.dataset.min ? +chip.dataset.min : null;
        state.max = chip.dataset.max ? +chip.dataset.max : null;
      }
      applyFilters();
    });
  });

  // Input harga manual
  function onPriceInput() {
    state.min = minPrice ? parseNum(minPrice.value) : null;
    state.max = maxPrice ? parseNum(maxPrice.value) : null;
    if (minPrice) minPrice.value = formatNum(state.min);
    if (maxPrice) maxPrice.value = formatNum(state.max);
    document
      .querySelectorAll(".priceChip")
      .forEach((c) => c.classList.remove("bg-ink", "text-white", "border-ink"));
    applyFilters();
  }

  if (minPrice) minPrice.addEventListener("input", onPriceInput);
  if (maxPrice) maxPrice.addEventListener("input", onPriceInput);

  // Search & sort
  const searchInput = document.getElementById("searchInput");
  if (searchInput) {
    searchInput.addEventListener("input", (e) => {
      state.search = e.target.value;
      applyFilters();
    });
  }

  const sortSelect = document.getElementById("sortSelect");
  if (sortSelect) {
    sortSelect.addEventListener("change", (e) => {
      state.sort = e.target.value;
      applyFilters();
    });
  }

  // Reset button
  const resetBtn = document.getElementById("resetBtn");
  if (resetBtn) resetBtn.addEventListener("click", resetFilters);

  // Toggle filter panel mobile
  const filterPanel = document.getElementById("filterPanel");
  const filterChevron = document.getElementById("filterChevron");
  const filterToggle = document.getElementById("filterToggle");
  if (filterToggle && filterPanel) {
    filterToggle.addEventListener("click", () => {
      filterPanel.classList.toggle("hidden");
      if (filterChevron) filterChevron.classList.toggle("rotate-180");
    });
  }

  renderCatalog();
});

window.addEventListener("productsLoaded", () => {
  renderCatalog();
});
