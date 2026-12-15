/* ============================================================
   PAGE CONTROLLER: DETAIL PRODUK (detail-produk.html) — NAFA iSTORE
   ============================================================ */

const params = new URLSearchParams(location.search);
const paramId = params.get("id");
let product = (typeof window !== "undefined" && window.INITIAL_PRODUCT)
  ? window.INITIAL_PRODUCT
  : (typeof findProduct === "function" ? findProduct(paramId) : null);

// Jika dibuka tanpa ?id=... default ke produk pertama
if (!product && (!paramId || paramId === "undefined") && typeof PRODUCTS !== "undefined" && Array.isArray(PRODUCTS) && PRODUCTS.length > 0) {
  product = PRODUCTS[0];
}

let selStorage = null;
let selColor = null;
let selQty = 1;

function escHtmlSafe(val) {
  if (typeof window !== "undefined" && typeof window.escapeHTML === "function") {
    return window.escapeHTML(val);
  }
  return String(val == null ? "" : val)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function renderDetail() {
  const notFound = document.getElementById("notFound");
  const productWrap = document.getElementById("productWrap");
  const descWrap = document.getElementById("descWrap");
  const relatedWrap = document.getElementById("relatedWrap");
  const stickyOrderBar = document.getElementById("stickyOrderBar");

  if (!product) {
    if (notFound) notFound.classList.remove("hidden");
    if (productWrap) productWrap.classList.add("hidden");
    if (descWrap) descWrap.classList.add("hidden");
    if (relatedWrap) relatedWrap.classList.add("hidden");
    if (stickyOrderBar) stickyOrderBar.classList.add("hidden");
    document.body.classList.remove("pb-24");
    return;
  }

  if (notFound) notFound.classList.add("hidden");
  if (productWrap) productWrap.classList.remove("hidden");
  if (descWrap) descWrap.classList.remove("hidden");
  if (relatedWrap) relatedWrap.classList.remove("hidden");
  if (stickyOrderBar) stickyOrderBar.classList.remove("hidden");
  document.body.classList.add("pb-24");

  initPage();
}

function initPage() {
  if (!product) return;

  const bcName = document.getElementById("bcName");
  const pName = document.getElementById("pName");
  const pSubtitle = document.getElementById("pSubtitle");
  const pDesc = document.getElementById("pDesc");
  const pSpecs = document.getElementById("pSpecs");
  const mainImage = document.getElementById("mainImage");
  const relatedGrid = document.getElementById("relatedGrid");

  document.title = `${product.name} — NAFA iSTORE`;
  if (bcName) bcName.textContent = product.name;
  if (pName) pName.textContent = product.name;
  if (pSubtitle) {
    const isSecond = String(product.condition || "").toLowerCase() === "second";
    if (isSecond) {
      const bh = String(product.battery_health || (product.specs && product.specs["Battery Health"]) || "").trim();
      const grade = String(product.condition_grade || product.badge || "").trim();
      const parts = ["Unit Second Original", grade ? `Kondisi ${grade}` : "", bh ? `BH ${bh}` : ""].filter(Boolean);
      pSubtitle.textContent = parts.join(" · ");
    } else {
      pSubtitle.textContent = "Unit Baru · Garansi Resmi";
    }
  }
  if (pDesc) pDesc.textContent = product.desc || `${product.name} original bergaransi resmi di NAFA iSTORE.`;

  // Spesifikasi
  const specsObj = product.specs || {};
  if (pSpecs) {
    pSpecs.innerHTML = Object.entries(specsObj)
      .map(
        ([k, v]) => `
      <div class="flex justify-between gap-6 border-b border-silver-200 py-4 text-sm">
        <dt class="text-neutral-400">${escHtmlSafe(k)}</dt>
        <dd class="text-right font-medium">${escHtmlSafe(v)}</dd>
      </div>`
      )
      .join("");
  }

  // Kapasitas (inisialisasi lebih dulu agar cek stok warna akurat sejak awal)
  const storages = Array.isArray(product.storages) && product.storages.length
    ? product.storages
    : [{ label: "128GB", price: product.price || 0 }];
  selStorage = storages[0];
  renderStorages(storages);

  // Pilihan Warna
  const colors = Array.isArray(product.colors) && product.colors.length ? product.colors : ["Default"];
  selColor = colors[0];
  renderColors(colors);

  // Galeri: jika ada colorImages, prioritaskan foto varian warna
  let gallery = Array.isArray(product.gallery) && product.gallery.length ? product.gallery : [product.img];
  if (product.colorImages && typeof product.colorImages === "object") {
    const cImgs = Object.values(product.colorImages).filter(Boolean);
    if (cImgs.length > 0) gallery = cImgs;
  }

  // Main image awal berdasarkan warna terpilih
  const initialSrc = (product.colorImages && product.colorImages[selColor]) || gallery[0] || product.img;
  const resolvedInitialSrc = typeof resolveAssetUrl === "function" ? resolveAssetUrl(initialSrc) : initialSrc;
  if (mainImage) {
    mainImage.src = resolvedInitialSrc;
    mainImage.alt = product.name;
  }

  renderThumbs(gallery, initialSrc);

  // Inisialisasi input jumlah pesanan
  selQty = 1;
  const qtyInput = document.getElementById("qtyInput");
  if (qtyInput && !qtyInput.dataset.qtyListener) {
    qtyInput.addEventListener("input", () => {
      const val = parseInt(qtyInput.value, 10);
      const maxStock = getAvailableStock();
      if (isNaN(val)) return;
      selQty = maxStock > 0 ? Math.min(maxStock, Math.max(1, val)) : 0;
      syncQtyUI();
    });
    qtyInput.addEventListener("blur", () => {
      const val = parseInt(qtyInput.value, 10);
      const maxStock = getAvailableStock();
      if (isNaN(val) || val < 1) {
        selQty = maxStock > 0 ? 1 : 0;
      }
      syncQtyUI();
    });
    qtyInput.dataset.qtyListener = "true";
  }

  // Sinkronkan tombol Kunjungi Tokopedia dengan data DB
  syncTokpedButton();

  // Produk terkait (kategori sama, beda id)
  if (relatedGrid) {
    const related = (PRODUCTS || [])
      .filter((p) => p && p.id !== product.id && p.cat === product.cat)
      .concat((PRODUCTS || []).filter((p) => p && p.id !== product.id && p.cat !== product.cat))
      .slice(0, 4);
    relatedGrid.innerHTML = related.map(productCardHTML).join("");
  }

  updatePrice();
}

function renderThumbs(galleryList, activeSrc) {
  const thumbs = document.getElementById("thumbs");
  if (!thumbs) return;

  thumbs.innerHTML = galleryList
    .map((src) => {
      const isMatch = src === activeSrc || (activeSrc && (activeSrc.endsWith(src) || src.endsWith(activeSrc)));
      const thumbUrl = typeof resolveAssetUrl === "function" ? resolveAssetUrl(src) : src;
      return `
      <button type="button" data-src="${escHtmlSafe(src)}" class="thumb-pick-btn product-stage relative h-20 w-20 shrink-0 overflow-hidden rounded-2xl border-2 transition sm:h-22 sm:w-22 ${
        isMatch ? "border-ink ring-2 ring-ink/10" : "border-silver-200 hover:border-neutral-400"
      }">
        <img src="${escHtmlSafe(thumbUrl)}" alt="Foto unit" class="aspect-square h-full w-full object-contain p-1.5" />
      </button>`;
    })
    .join("");

  thumbs.querySelectorAll(".thumb-pick-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      switchImage(btn.dataset.src || "", btn);
    });
  });

  // Attach listener scroll jika belum ada
  if (!thumbs.dataset.arrowListenerAttached) {
    thumbs.addEventListener("scroll", updateThumbArrows, { passive: true });
    window.addEventListener("resize", updateThumbArrows);
    thumbs.dataset.arrowListenerAttached = "true";
  }

  // Update visibilitas tombol panah slider setelah gambar dirender
  setTimeout(updateThumbArrows, 80);
}

function scrollThumbs(direction) {
  const thumbs = document.getElementById("thumbs");
  if (!thumbs) return;
  const buttons = Array.from(thumbs.querySelectorAll("button"));
  if (buttons.length === 0) return;

  // Cari thumbnail yang saat ini sedang aktif
  const activeIdx = buttons.findIndex((b) => b.classList.contains("border-ink"));
  let targetIdx = (activeIdx >= 0 ? activeIdx : 0) + direction;

  if (targetIdx >= 0 && targetIdx < buttons.length) {
    buttons[targetIdx].click();
  } else {
    const scrollDistance = Math.round(thumbs.clientWidth * 0.6) || 120;
    thumbs.scrollBy({ left: direction * scrollDistance, behavior: "smooth" });
  }
  setTimeout(updateThumbArrows, 100);
}

function updateThumbArrows() {
  const thumbs = document.getElementById("thumbs");
  const prevBtn = document.getElementById("thumbPrevBtn");
  const nextBtn = document.getElementById("thumbNextBtn");
  if (!thumbs || !prevBtn || !nextBtn) return;

  const buttons = Array.from(thumbs.querySelectorAll("button"));
  // Sembunyikan panah jika gambar hanya 1
  if (buttons.length <= 1) {
    prevBtn.classList.add("hidden");
    prevBtn.classList.remove("flex");
    nextBtn.classList.add("hidden");
    nextBtn.classList.remove("flex");
    return;
  }

  // Tampilkan tombol panah jika ada multiple images
  prevBtn.classList.remove("hidden");
  prevBtn.classList.add("flex");
  nextBtn.classList.remove("hidden");
  nextBtn.classList.add("flex");

  // Status disabled/enabled berdasarkan posisi thumbnail aktif
  const activeIdx = buttons.findIndex((b) => b.classList.contains("border-ink"));
  prevBtn.disabled = activeIdx <= 0;
  nextBtn.disabled = activeIdx >= buttons.length - 1;
}

window.scrollThumbs = scrollThumbs;
window.updateThumbArrows = updateThumbArrows;

function renderStorages(storagesList) {
  const storageOpts = document.getElementById("storageOpts");
  if (!storageOpts) return;

  const list = storagesList || (product && product.storages) || [{ label: "128GB", price: product.price || 0 }];

  storageOpts.innerHTML = list
    .map(
      (s) => `
      <button type="button" data-storage="${escHtmlSafe(s.label)}"
        class="storage-pick-btn rounded-2xl border px-5 py-3 text-sm font-semibold transition ${
          s.label === (selStorage ? selStorage.label : "")
            ? "border-ink bg-ink text-white"
            : "border-silver-200 hover:border-creamdark"
        }">
        ${escHtmlSafe(s.label)}
      </button>`
    )
    .join("");

  storageOpts.querySelectorAll(".storage-pick-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      pickStorage(btn.dataset.storage || "", btn);
    });
  });
}

function renderColors(colorsList) {
  const colorLabel = document.getElementById("colorLabel");
  const colorOpts = document.getElementById("colorOpts");
  if (!colorOpts) return;

  const list = colorsList || (product && product.colors) || ["Default"];
  if (colorLabel) colorLabel.textContent = selColor || list[0];

  // Radio bulat warna: dot berwarna + border & garis putus-putus saat stok habis
  colorOpts.innerHTML = list
    .map((c) => {
      const active = c === selColor;
      const outOfStock = getStockForColor(c) <= 0;
      const hex = typeof colorHex === "function" ? colorHex(c) : "#DCD9D2";
      const ringClass = active
        ? "ring-2 ring-ink ring-offset-2"
        : (outOfStock ? "" : "ring-1 ring-black/10 group-hover/sw:scale-110 group-hover/sw:ring-ink/40");
      const dashedSvg = outOfStock
        ? `<svg class="pointer-events-none absolute inset-0 h-7 w-7" viewBox="0 0 28 28" aria-hidden="true">
             <circle cx="14" cy="14" r="12.75" fill="none" stroke="#FFFFFF" stroke-opacity="0.85" stroke-width="2.2" />
             <circle cx="14" cy="14" r="12.75" fill="none" stroke="#52525B" stroke-width="1.5" stroke-dasharray="2.5 2.5" stroke-linecap="round" />
             <line x1="5.5" y1="22.5" x2="22.5" y2="5.5" stroke="#FFFFFF" stroke-opacity="0.85" stroke-width="2.4" stroke-linecap="round" />
             <line x1="5.5" y1="22.5" x2="22.5" y2="5.5" stroke="#52525B" stroke-width="1.5" stroke-dasharray="2.5 2.5" stroke-linecap="round" />
           </svg>`
        : "";
      const tooltipText = outOfStock ? `${c} (Habis)` : c;

      return `
      <button type="button" data-color="${escHtmlSafe(c)}" aria-label="Warna ${escHtmlSafe(c)}${outOfStock ? ' (Habis)' : ''}"
        class="color-pick-btn group/sw relative grid h-10 w-10 place-items-center rounded-full transition">
        <span class="relative block h-7 w-7 rounded-full transition duration-200 ${ringClass} ${!active && outOfStock ? 'group-hover/sw:scale-105' : ''}">
          <span class="block h-full w-full rounded-full ${outOfStock ? 'opacity-40' : ''}" style="background:${escHtmlSafe(hex)}"></span>
          ${dashedSvg}
        </span>
        <span
          class="pointer-events-none absolute -top-9 left-1/2 z-20 -translate-x-1/2 whitespace-nowrap rounded-full bg-ink px-3 py-1.5 text-[11px] font-semibold text-white opacity-0 shadow-lg transition duration-150 group-hover/sw:opacity-100">${escHtmlSafe(tooltipText)}</span>
      </button>`;
    })
    .join("");
  colorOpts.querySelectorAll(".color-pick-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      pickColor(btn.dataset.color || "");
    });
  });
  updateMainColorChip();
}

/* Chip info warna di pojok kiri atas gambar utama dinonaktifkan sesuai preferensi tampilan */
function updateMainColorChip() {
  const holder = document.getElementById("mainColorChip");
  if (!holder) return;
  holder.innerHTML = "";
}

function pickStorage(label, btn) {
  const storages = (product && product.storages) || [{ label, price: product.price || 0 }];
  selStorage = storages.find((s) => s.label === label) || storages[0];
  renderStorages(storages);
  renderColors((product && product.colors) || ["Default"]);
  updatePrice();
}

function pickColor(color) {
  selColor = color;
  const colors = (product && product.colors) || ["Default"];
  renderColors(colors);

  const mainImage = document.getElementById("mainImage");
  const thumbs = document.getElementById("thumbs");

  // Untuk kondisi Baru (atau yang punya colorImages), ubah gambar ke warna tersebut
  if (product && product.colorImages && product.colorImages[color]) {
    const targetSrc = product.colorImages[color];
    const resolvedTargetSrc = typeof resolveAssetUrl === "function" ? resolveAssetUrl(targetSrc) : targetSrc;
    if (mainImage) mainImage.src = resolvedTargetSrc;

    // Sinkronkan thumbnail aktif
    if (thumbs) {
      thumbs.querySelectorAll("button").forEach((btn) => {
        const img = btn.querySelector("img");
        const src = img ? img.getAttribute("src") || "" : "";
        if (src === targetSrc || src === resolvedTargetSrc || (targetSrc && (targetSrc.endsWith(src) || src.endsWith(targetSrc)))) {
          btn.classList.add("border-ink", "ring-2", "ring-ink/10");
          btn.classList.remove("border-silver-200");
          btn.scrollIntoView({ behavior: "smooth", block: "nearest", inline: "nearest" });
        } else {
          btn.classList.remove("border-ink", "ring-2", "ring-ink/10");
          btn.classList.add("border-silver-200");
        }
      });
      setTimeout(updateThumbArrows, 200);
    }
  }
  updatePrice();
}

function switchImage(src, btn) {
  const mainImage = document.getElementById("mainImage");
  const thumbs = document.getElementById("thumbs");

  const resolvedSrc = typeof resolveAssetUrl === "function" ? resolveAssetUrl(src) : src;
  if (mainImage) mainImage.src = resolvedSrc;
  if (thumbs) {
    thumbs.querySelectorAll("button").forEach((b) => {
      b.classList.remove("border-ink", "ring-2", "ring-ink/10");
      b.classList.add("border-silver-200");
    });
  }
  if (btn) {
    btn.classList.add("border-ink", "ring-2", "ring-ink/10");
    btn.classList.remove("border-silver-200");
    btn.scrollIntoView({ behavior: "smooth", block: "nearest", inline: "nearest" });
  }
  setTimeout(updateThumbArrows, 200);

  // Jika thumbnail cocok dengan salah satu warna, ubah pilihan warna otomatis
  if (product && product.colorImages) {
    for (const [cName, cPath] of Object.entries(product.colorImages)) {
      if (cPath === src || src.endsWith(cPath) || cPath.endsWith(src)) {
        selColor = cName;
        renderColors(product.colors || []);
        updatePrice();
        break;
      }
    }
  }
}

function getProductTokpedUrl(prod) {
  if (!prod) return null;
  const raw = prod.tokopedia_url !== undefined ? prod.tokopedia_url : prod.tokopedia;
  if (raw === null || raw === undefined) return null;
  const trimmed = String(raw).trim();
  if (!trimmed || trimmed === "null" || trimmed === "#") return null;
  return trimmed;
}

function syncTokpedButton() {
  const btnTokped = document.getElementById("btnTokped");
  if (!btnTokped) return;
  const tokpedUrl = getProductTokpedUrl(product);
  if (tokpedUrl) {
    btnTokped.href = tokpedUrl;
    btnTokped.classList.remove("hidden");
    btnTokped.classList.add("inline-flex");
  } else {
    btnTokped.href = "#";
    btnTokped.classList.add("hidden");
    btnTokped.classList.remove("inline-flex");
  }
}

function getActiveUnitPrice() {
  if (!product) return 0;
  const sLabel = selStorage ? selStorage.label : "";
  const cLabel = selColor || "";
  if (product.variantPrices && sLabel && cLabel) {
    const key = `${sLabel}_${cLabel}`;
    if (typeof product.variantPrices[key] !== "undefined" && Number(product.variantPrices[key]) > 0) {
      return Number(product.variantPrices[key]);
    }
  }
  return selStorage ? selStorage.price : (product.price || 0);
}

function getStockForColor(colorName) {
  if (!product) return 0;
  if (product.condition === "Second") return 1;
  const sLabel = selStorage ? selStorage.label : "";
  const cLabel = colorName || "";
  if (product.variantStock && sLabel && cLabel) {
    const key = `${sLabel}_${cLabel}`;
    if (typeof product.variantStock[key] !== "undefined") {
      return Math.max(0, Number(product.variantStock[key]));
    }
  }
  if (product.colorStock && cLabel && typeof product.colorStock[cLabel] !== "undefined") {
    return Math.max(0, Number(product.colorStock[cLabel]));
  }
  return 10;
}

function getAvailableStock() {
  return getStockForColor(selColor);
}

function syncQtyUI() {
  const qtyInput = document.getElementById("qtyInput");
  const qtyMinusBtn = document.getElementById("qtyMinusBtn");
  const qtyPlusBtn = document.getElementById("qtyPlusBtn");
  const stockInfo = document.getElementById("stockInfo");
  const qtySubtotal = document.getElementById("qtySubtotal");
  const stickySummary = document.getElementById("stickySummary");
  const btnBuy = document.getElementById("btnBuy");
  const btnBuyText = document.getElementById("btnBuyText");
  const btnBuyArrow = document.getElementById("btnBuyArrow");

  const maxStock = getAvailableStock();
  const minQty = maxStock > 0 ? 1 : 0;

  if (maxStock === 0) {
    selQty = 0;
  } else {
    if (selQty < 1) selQty = 1;
    if (selQty > maxStock) selQty = maxStock;
  }

  if (qtyInput) {
    qtyInput.value = selQty;
    qtyInput.min = minQty;
    qtyInput.max = maxStock;
    qtyInput.disabled = maxStock === 0;
  }
  if (qtyMinusBtn) qtyMinusBtn.disabled = selQty <= minQty;
  if (qtyPlusBtn) qtyPlusBtn.disabled = selQty >= maxStock || maxStock === 0;

  if (stickySummary && product) {
    const sLabel = selStorage ? selStorage.label : "";
    const cLabel = selColor || "";
    stickySummary.textContent = [product.name, sLabel, cLabel].filter(Boolean).join(" · ");
  }

  if (stockInfo) {
    if (maxStock > 0) {
      stockInfo.textContent = `Stok tersedia: ${maxStock} unit`;
      stockInfo.className = "mt-0.5 text-[11px] font-medium text-neutral-500 sm:text-xs";
    } else {
      stockInfo.textContent = "Stok habis";
      stockInfo.className = "mt-0.5 text-[11px] font-medium text-red-500 sm:text-xs";
    }
  }

  const unitPrice = getActiveUnitPrice();
  if (qtySubtotal) {
    qtySubtotal.textContent = rupiah(unitPrice * selQty);
  }

  if (btnBuy && product) {
    const sLabel = selStorage ? selStorage.label : "";
    const cLabel = selColor || "";
    const checkoutPath = `index.php?page=checkout&id=${encodeURIComponent(product.id)}&storage=${encodeURIComponent(sLabel)}&color=${encodeURIComponent(cLabel)}&qty=${encodeURIComponent(selQty)}`;
    const checkoutLink = window.location.pathname.endsWith('.html')
      ? `checkout.html?id=${encodeURIComponent(product.id)}&storage=${encodeURIComponent(sLabel)}&color=${encodeURIComponent(cLabel)}&qty=${encodeURIComponent(selQty)}`
      : (typeof getAppUrl === 'function' ? getAppUrl(checkoutPath) : checkoutPath);
    btnBuy.href = maxStock > 0 ? checkoutLink : "#";
    if (maxStock <= 0) {
      btnBuy.setAttribute("aria-disabled", "true");
      btnBuy.classList.add("pointer-events-none", "opacity-40");
      if (btnBuyText) btnBuyText.textContent = "Habis";
      if (btnBuyArrow) {
        btnBuyArrow.classList.add("hidden");
        btnBuyArrow.classList.remove("sm:inline");
      }
    } else {
      btnBuy.removeAttribute("aria-disabled");
      btnBuy.classList.remove("pointer-events-none", "opacity-40");
      if (btnBuyText) btnBuyText.textContent = "Belanja Sekarang";
      if (btnBuyArrow) {
        btnBuyArrow.classList.remove("hidden");
        btnBuyArrow.classList.add("sm:inline");
      }
    }
  }
}

function changeQty(delta) {
  const maxStock = getAvailableStock();
  const nextQty = selQty + delta;
  if (maxStock <= 0) {
    selQty = 0;
  } else {
    selQty = Math.min(maxStock, Math.max(1, nextQty));
  }
  syncQtyUI();
}
window.changeQty = changeQty;

function updatePrice() {
  const pPrice = document.getElementById("pPrice");
  const price = getActiveUnitPrice();
  if (pPrice) pPrice.textContent = rupiah(price);
  syncQtyUI();
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", renderDetail);
} else {
  renderDetail();
}

window.addEventListener("productsLoaded", () => {
  const p = (typeof window !== "undefined" && window.INITIAL_PRODUCT)
    ? window.INITIAL_PRODUCT
    : (typeof findProduct === "function" ? findProduct(params.get("id")) : null);
  if (p) product = p;
  else if (!params.get("id") && typeof PRODUCTS !== "undefined" && PRODUCTS && PRODUCTS.length > 0) product = PRODUCTS[0];
  renderDetail();
});
