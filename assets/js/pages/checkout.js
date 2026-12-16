/* ============================================================
   PAGE CONTROLLER: CHECKOUT (checkout.php) — NAFA iSTORE
   PBL SMT3 SIB Polinema
   ============================================================ */

const params = new URLSearchParams(location.search);
const paramId = (params.get("id") || "").trim();
const hasExplicitInvalidId = Boolean(typeof window !== "undefined" && window.__CHECKOUT_INVALID_ID__);

let product = hasExplicitInvalidId
  ? null
  : ((typeof window !== "undefined" && window.INITIAL_PRODUCT)
      ? window.INITIAL_PRODUCT
      : (typeof findProduct === "function" ? findProduct(paramId) : null));

// Default ke produk pertama hanya jika dibuka tanpa parameter ?id=...
if (!hasExplicitInvalidId && !product && (!paramId || paramId === "undefined")) {
  if (typeof window !== "undefined" && Array.isArray(window.INITIAL_PRODUCTS) && window.INITIAL_PRODUCTS.length > 0) {
    product = window.INITIAL_PRODUCTS[0];
  } else if (typeof PRODUCTS !== "undefined" && Array.isArray(PRODUCTS) && PRODUCTS.length > 0) {
    product = PRODUCTS[0];
  }
}

// Fallback fetch dari endpoint database jika INITIAL_PRODUCT belum tersedia
if (!hasExplicitInvalidId && !product && typeof getAppUrl === "function") {
  fetch(getAppUrl(`controllers/ProductController.php?action=get_product&id=${encodeURIComponent(paramId || "")}`))
    .then(r => r.json())
    .then(d => {
      if (d && d.success && d.data) {
        product = d.data;
        initCheckout();
      }
    })
    .catch(console.error);
}

let method = "pickup";
let storageLabel = params.get("storage") || null;
let colorParam = params.get("color") || null;
let qtyParam = Math.max(1, parseInt(params.get("qty") || "1", 10) || 1);
let activePrice = product ? product.price : 0;
let lastConfirmedOrder = null;

/* ------------------------------------------------------------
   1. Helpers & Availability Checks
   ------------------------------------------------------------ */

function syncMethodRadioDots() {
  document.querySelectorAll('input[name="method"]').forEach((radio) => {
    const label = radio.closest("label");
    const card = label ? label.querySelector(".method-radio-dot") : null;
    if (!card) return;
    const svg = card.querySelector("svg");
    if (radio.checked) {
      card.style.backgroundColor = "#121212";
      card.style.borderColor = "#121212";
      if (svg) {
        svg.style.opacity = "1";
        svg.style.transform = "scale(1)";
      }
    } else {
      card.style.backgroundColor = "#ffffff";
      card.style.borderColor = "#d1d5db";
      if (svg) {
        svg.style.opacity = "0";
        svg.style.transform = "scale(0.5)";
      }
    }
  });
}

function syncMethodUI() {
  const pickupSchedule = document.getElementById("pickupSchedule");
  const submitBtn = document.getElementById("submitBtn");

  if (pickupSchedule) pickupSchedule.classList.toggle("hidden", method !== "pickup");
  if (submitBtn) {
    submitBtn.textContent = "Konfirmasi Pesanan Pickup";
  }
  syncMethodRadioDots();
}

function escapeHTML(str) {
  if (str === null || str === undefined) return "";
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function showError(input, show) {
  if (!input) return;
  const err = input.closest("div")?.querySelector(".err");
  if (err) err.classList.toggle("hidden", !show);
  input.classList.toggle("border-red-400", show);
}

function toLocalDateISO(d) {
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, "0");
  const dd = String(d.getDate()).padStart(2, "0");
  return `${yyyy}-${mm}-${dd}`;
}

function getCurrentTime() {
  return (typeof window !== "undefined" && window.__MOCK_NOW__)
    ? new Date(window.__MOCK_NOW__)
    : new Date();
}

/**
 * Menghitung batas waktu pengambilan paling cepat:
 * Jam solid saat ini (menit & detik dinolkan, misal 11:25 -> 11:00) + 6 jam.
 */
function getMinPickupDateTime() {
  const dt = getCurrentTime();
  dt.setMinutes(0, 0, 0);
  dt.setHours(dt.getHours() + 6);
  return dt;
}

function parseSlotStartHour(slotStr) {
  if (!slotStr) return null;
  const match = String(slotStr).trim().match(/^(\d{1,2}):/);
  return match ? parseInt(match[1], 10) : null;
}

function getEarliestValidPickupDateStr() {
  const minDt = getMinPickupDateTime();
  const fTime = document.getElementById("fTime");
  const slotHours = fTime
    ? Array.from(fTime.options)
        .map((opt) => parseSlotStartHour(opt.value || opt.textContent))
        .filter((h) => h !== null)
    : [10, 11, 13, 14, 15, 16, 19];

  const maxSlotHour = slotHours.length ? Math.max(...slotHours) : 19;
  const candidate = new Date(minDt.getFullYear(), minDt.getMonth(), minDt.getDate());
  if (minDt.getHours() > maxSlotHour) {
    candidate.setDate(candidate.getDate() + 1);
  }
  return toLocalDateISO(candidate);
}

function isPickupScheduleValid(dateStr, timeStr) {
  if (!dateStr || !timeStr) return false;
  const startHour = parseSlotStartHour(timeStr);
  if (startHour === null) return false;
  const parts = dateStr.split("-").map(Number);
  if (parts.length !== 3) return false;
  const chosen = new Date(parts[0], parts[1] - 1, parts[2], startHour, 0, 0, 0);
  return chosen.getTime() >= getMinPickupDateTime().getTime();
}

function syncPickupTimeOptions() {
  const fDate = document.getElementById("fDate");
  const fTime = document.getElementById("fTime");
  const fDateErr = document.getElementById("fDateErr");
  if (!fTime) return;

  const minDt = getMinPickupDateTime();
  const earliestStr = getEarliestValidPickupDateStr();
  const selectedDate = fDate ? fDate.value : "";

  if (fDate && selectedDate && selectedDate < earliestStr) {
    if (fDateErr) fDateErr.textContent = "Tanggal terlalu awal (minimal 6 jam dari sekarang).";
    showError(fDate, true);
  } else if (fDate) {
    if (fDateErr) fDateErr.textContent = "Pilih tanggal pengambilan.";
    showError(fDate, false);
  }

  let resetSelection = false;
  Array.from(fTime.options).forEach((opt) => {
    const startHour = parseSlotStartHour(opt.value || opt.textContent);
    if (startHour === null) return; // Abaikan placeholder "Pilih jam..."

    let isAllowed = true;
    if (selectedDate) {
      if (selectedDate < earliestStr) {
        isAllowed = false;
      } else {
        const parts = selectedDate.split("-").map(Number);
        if (parts.length === 3) {
          const slotDt = new Date(parts[0], parts[1] - 1, parts[2], startHour, 0, 0, 0);
          isAllowed = slotDt.getTime() >= minDt.getTime();
        }
      }
    }

    opt.disabled = !isAllowed;
    if (!isAllowed && opt.selected) {
      resetSelection = true;
    }
  });

  if (resetSelection) {
    fTime.value = "";
  }
  fTime.dispatchEvent(new Event("sync", { bubbles: true }));
}

function setMinDate() {
  const fDate = document.getElementById("fDate");
  const pickupMinHint = document.getElementById("pickupMinHint");
  if (!fDate) return;

  const earliestStr = getEarliestValidPickupDateStr();
  const minDt = getMinPickupDateTime();
  fDate.min = earliestStr;

  if (pickupMinHint) {
    const fTime = document.getElementById("fTime");
    const slotHours = fTime
      ? Array.from(fTime.options)
          .map((opt) => parseSlotStartHour(opt.value || opt.textContent))
          .filter((h) => h !== null)
      : [10, 11, 13, 14, 15, 16, 19];
    const maxSlot = slotHours.length ? Math.max(...slotHours) : 19;
    const firstValidSlotHour = minDt.getHours() > maxSlot
      ? (slotHours[0] ?? 10)
      : (slotHours.find((h) => h >= minDt.getHours()) ?? (slotHours[0] ?? 10));
    const displayHour = String(firstValidSlotHour).padStart(2, "0") + ":00";
    const dateLabel = new Date(earliestStr + "T00:00:00").toLocaleDateString("id-ID", {
      day: "numeric",
      month: "short",
      year: "numeric",
    });
    pickupMinHint.textContent = `Min. 6 jam (paling cepat ${dateLabel}, ${displayHour} WIB)`;
  }

  if (!fDate.dataset.scheduleListener) {
    fDate.addEventListener("change", syncPickupTimeOptions);
    fDate.addEventListener("input", syncPickupTimeOptions);
    fDate.dataset.scheduleListener = "true";
  }

  syncPickupTimeOptions();
}

function formatDate(iso) {
  return new Date(iso + "T00:00:00").toLocaleDateString("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  });
}

/* ------------------------------------------------------------
   2. Initialization & Rendering
   ------------------------------------------------------------ */

function initCheckout() {
  const schedEl = document.getElementById("storeScheduleText");
  const addrEl = document.getElementById("storePickupAddress");
  const checkoutWrap = document.getElementById("checkoutWrap");
  const noProduct = document.getElementById("noProduct");

  const storeData = (typeof window !== "undefined" && window.STORE) || (typeof STORE !== "undefined" ? STORE : null);
  if (storeData) {
    if (schedEl && storeData.address && storeData.hours) {
      schedEl.textContent = `${storeData.address} — ${storeData.hours}`;
    }
    if (addrEl && storeData.address) {
      addrEl.textContent = storeData.address;
    }
  }

  if (!product) {
    if (checkoutWrap) checkoutWrap.classList.add("hidden");
    if (noProduct) noProduct.classList.remove("hidden");
    return;
  }

  if (checkoutWrap) checkoutWrap.classList.remove("hidden");
  if (noProduct) noProduct.classList.add("hidden");

  // Hitung harga unit sesuai kapasitas & warna terpilih
  const storages = Array.isArray(product.storages) ? product.storages : [];
  const colors = Array.isArray(product.colors) ? product.colors : [];
  const resolvedStorage = storageLabel || (storages[0] ? storages[0].label : "");
  const resolvedColor = colorParam || (colors[0] || "");
  const vKey = `${resolvedStorage}_${resolvedColor}`;

  if (product.variantPrices && typeof product.variantPrices[vKey] !== "undefined" && Number(product.variantPrices[vKey]) > 0) {
    activePrice = Number(product.variantPrices[vKey]);
  } else if (storageLabel && storages.length) {
    const found = storages.find((s) => s.label === storageLabel);
    if (found) activePrice = found.price;
  } else if (product.price) {
    activePrice = product.price;
  }

  renderSummary();
  setMinDate();
  syncMethodUI();
}

function renderSummary() {
  if (!product) return;
  const summaryCard = document.getElementById("summaryCard");
  if (!summaryCard) return;

  const storages = Array.isArray(product.storages) && product.storages.length
    ? product.storages
    : [{ label: "128GB", price: product.price || 0 }];
  const colors = Array.isArray(product.colors) && product.colors.length ? product.colors : ["Default"];
  const storage = storageLabel || storages[0].label;
  const color = colorParam || colors[0];

  const rawImg = product.img || "assets/img/AsetProdukBaru/iphone-18-pro-max-deep-crimson.webp";
  const imgSrc = (rawImg.startsWith("http") || rawImg.startsWith("//"))
    ? rawImg
    : (typeof getAppUrl === "function" ? getAppUrl(rawImg) : rawImg);

  const totalAmount = activePrice * qtyParam;

  summaryCard.innerHTML = `
    <div class="flex gap-4">
      <img src="${imgSrc}" alt="${product.name}" class="h-24 w-24 shrink-0 rounded-2xl border border-silver-200 bg-cream object-contain p-2" />
      <div>
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-neutral-400">${product.cat || "Standard / Base Model"}</p>
        <h3 class="mt-1 font-semibold leading-snug">${product.name}</h3>
        <p class="mt-1 text-xs text-neutral-500">${storage} · ${color} · ${qtyParam} unit</p>
      </div>
    </div>
    <div class="mt-5 space-y-2 border-t border-silver-200 pt-5 text-sm">
      <div class="flex justify-between"><span class="text-neutral-500">Harga perangkat (${qtyParam}x)</span><span class="font-medium">${rupiah(activePrice)}</span></div>
      <div class="flex justify-between"><span class="text-neutral-500">Garansi resmi</span><span class="font-medium text-emerald-600">Termasuk</span></div>
      <div class="flex justify-between border-t border-silver-200 pt-3 text-base"><span class="font-semibold">Total</span><span class="font-semibold">${rupiah(totalAmount)}</span></div>
      <p class="text-xs text-neutral-400">atau ${rupiah(Math.round(totalAmount / 12))}/bln · cicilan 0% 12x</p>
    </div>`;
}

/* ------------------------------------------------------------
   3. Order Submission Handlers
   ------------------------------------------------------------ */

async function handlePickupOrder(customerData, checkoutForm, submitBtn) {
  const fNote = document.getElementById("fNote");
  const fDate = document.getElementById("fDate");
  const fTime = document.getElementById("fTime");
  const orderCode = document.getElementById("orderCode");
  const orderSummary = document.getElementById("orderSummary");
  const waConfirm = document.getElementById("waConfirm");
  const successPanel = document.getElementById("successPanel");

  const vDate = !fDate || !fDate.value;
  const vTime = !fTime || !fTime.value;
  const vSchedule = !vDate && !vTime && !isPickupScheduleValid(fDate.value, fTime.value);

  showError(fDate, vDate || (fDate && fDate.value < getEarliestValidPickupDateStr()));
  showError(fTime, vTime || vSchedule);

  if (vDate || vTime) {
    showToast("⚠️ Lengkapi jadwal pengambilan");
    return;
  }

  if (vSchedule) {
    showToast("⚠️ Jadwal pengambilan minimal 6 jam dari jam pemesanan");
    return;
  }

  const storages = Array.isArray(product.storages) && product.storages.length ? product.storages : [{ label: "128GB" }];
  const colors = Array.isArray(product.colors) && product.colors.length ? product.colors : ["Default"];
  const selectedStorage = storageLabel || storages[0].label;
  const selectedColor = colorParam || colors[0];
  const totalAmount = activePrice * qtyParam;

  const openPickupConfirm = () => {
    const confirmDetailsHtml = `
      <div class="space-y-1.5">
        <div class="flex justify-between gap-2">
          <span class="text-neutral-400">Unit</span>
          <span class="text-right font-semibold text-ink">${escapeHTML(product.name)} (${escapeHTML(selectedStorage)} · ${escapeHTML(selectedColor)} · ${qtyParam} unit)</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-neutral-400">Pemesan</span>
          <span class="text-right font-medium text-ink">${escapeHTML(customerData.name)} · ${escapeHTML(customerData.phone)}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-neutral-400">Jadwal Pickup</span>
          <span class="text-right font-medium text-ink">${formatDate(fDate.value)} · ${escapeHTML(fTime.value)} WIB</span>
        </div>
        <div class="flex justify-between gap-2 border-t border-silver-200 pt-2 mt-2">
          <span class="font-semibold text-neutral-500">Total Tagihan</span>
          <span class="font-bold text-ink">${rupiah(totalAmount)}</span>
        </div>
      </div>`;

    if (typeof window.showConfirmModal === "function") {
      window.showConfirmModal({
        title: "Konfirmasi Pesanan Pickup?",
        message: "Pastikan data pemesan dan jadwal pengambilan sudah benar sebelum pesanan dikirim.",
        detailsHtml: confirmDetailsHtml,
        cancelText: "Batal",
        confirmText: "Ya",
        onConfirm: () => {
          submitPickupOrderRequest({
            customerData,
            note: fNote ? fNote.value.trim() : "",
            date: fDate.value,
            time: fTime.value,
            selectedStorage,
            selectedColor,
            totalAmount,
            checkoutForm,
            submitBtn,
            orderCode,
            orderSummary,
            waConfirm,
            successPanel
          });
        }
      });
    } else {
      submitPickupOrderRequest({
        customerData,
        note: fNote ? fNote.value.trim() : "",
        date: fDate.value,
        time: fTime.value,
        selectedStorage,
        selectedColor,
        totalAmount,
        checkoutForm,
        submitBtn,
        orderCode,
        orderSummary,
        waConfirm,
        successPanel
      });
    }
  };

  // Cek apakah nomor telepon sudah tercatat sebelumnya di tabel customers
  try {
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = "Memeriksa Data...";
    }
    const checkEndpoint = window.__CHECK_CUSTOMER_ENDPOINT__ || "controllers/OrderController.php?action=check_customer";
    const checkRes = await fetch(checkEndpoint, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ phone: customerData.phone, email: customerData.email })
    });
    const checkData = await checkRes.json();

    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.textContent = "Konfirmasi Pesanan Pickup";
    }

    if (checkData && checkData.blacklisted) {
      const blMsg = checkData.message || "Nomor WhatsApp ini tercatat dalam daftar pembatasan toko.";
      showToast("⚠️ " + blMsg);
      if (typeof window.showConfirmModal === "function") {
        window.showConfirmModal({
          title: "Nomor WhatsApp Dibatasi",
          message: blMsg,
          cancelText: "Tutup",
          confirmText: "Ganti Nomor",
          onConfirm: () => {
            const fPhone = document.getElementById("fPhone");
            if (fPhone) {
              fPhone.focus();
              fPhone.select();
              fPhone.scrollIntoView({ behavior: "smooth", block: "center" });
            }
          }
        });
      }
      return;
    }

    if (checkData && checkData.exists && checkData.customer?.name) {
      const registeredName = checkData.customer.name;
      if (typeof window.showConfirmModal === "function") {
        window.showConfirmModal({
          title: "Nomor Telepon Terdaftar",
          message: `Nomor telepon ini tercatat dengan nama ${registeredName}, apakah Anda ingin menggunakan identitas ini atau ganti nomor?`,
          cancelText: "Ganti Nomor",
          confirmText: "Lanjutkan",
          onCancel: () => {
            const fPhone = document.getElementById("fPhone");
            if (fPhone) {
              fPhone.focus();
              fPhone.select();
              fPhone.scrollIntoView({ behavior: "smooth", block: "center" });
            }
          },
          onConfirm: () => {
            customerData.name = registeredName;
            const fName = document.getElementById("fName");
            if (fName) fName.value = registeredName;
            openPickupConfirm();
          }
        });
        return;
      }
    }
  } catch (err) {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.textContent = "Konfirmasi Pesanan Pickup";
    }
  }

  openPickupConfirm();
}

function submitPickupOrderRequest(ctx) {
  const {
    customerData,
    note,
    date,
    time,
    selectedStorage,
    selectedColor,
    totalAmount,
    checkoutForm,
    submitBtn,
    orderCode,
    orderSummary,
    waConfirm,
    successPanel
  } = ctx;

  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.textContent = "Memproses Pesanan...";
  }

  const matchedVariant = Array.isArray(product?.variants)
    ? product.variants.find(v =>
        String(v.storage || "").trim().toLowerCase() === String(selectedStorage || "").trim().toLowerCase() &&
        String(v.color || "").trim().toLowerCase() === String(selectedColor || "").trim().toLowerCase()
      )
    : null;

  const endpoint = window.__ORDER_ENDPOINT__ || "controllers/OrderController.php?action=create_order";
  fetch(endpoint, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-Token": window.__CSRF_TOKEN__ || ""
    },
    body: JSON.stringify({
      name: customerData.name,
      phone: customerData.phone,
      email: customerData.email,
      note,
      date,
      time,
      product_id: product.id || "",
      variant_id: matchedVariant ? Number(matchedVariant.id || 0) : 0,
      used_id: product.used_id || 0,
      condition: product.condition || "Baru",
      product_name: product.name,
      storage: selectedStorage,
      color: selectedColor,
      qty: qtyParam
    })
  })
    .then(async res => {
      const data = await res.json().catch(() => null);
      if (!res.ok || !data || !data.success) {
        throw new Error(data?.message || "Gagal menyimpan pesanan.");
      }
      return data;
    })
    .then(data => {

      const order = data.order;
      lastConfirmedOrder = order;
      if (orderCode) orderCode.textContent = order.code;

      if (orderSummary) {
        const unitQty = Number(order.qty || qtyParam || 1);
        orderSummary.innerHTML = `
          <!-- Data Pemesan & Jadwal Pengambilan -->
          <div class="grid grid-cols-1 gap-6 border-b border-silver-200 pb-6 sm:grid-cols-2">
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-neutral-400">Pemesan</p>
              <p class="mt-1.5 text-sm font-semibold text-ink">${escapeHTML(order.customer_name)}</p>
              <p class="mt-0.5 text-xs text-neutral-500">${escapeHTML(order.customer_phone)}</p>
              ${order.customer_email ? `<p class="mt-0.5 text-xs text-neutral-500">${escapeHTML(order.customer_email)}</p>` : ""}
            </div>
            <div class="sm:text-right">
              <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-neutral-400">Jadwal Pengambilan</p>
              <p class="mt-1.5 text-sm font-semibold text-ink">${formatDate(order.pickup_date)}</p>
              <p class="mt-0.5 text-xs text-neutral-500">Sesi: ${escapeHTML(order.pickup_time)} WIB</p>
            </div>
          </div>

          <!-- Rincian Perangkat -->
          <div class="pt-6">
            <div class="flex items-center justify-between border-b border-silver-200 pb-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-neutral-400">
              <span>Perangkat</span>
              <span>Subtotal</span>
            </div>
            <div class="flex items-center justify-between gap-4 border-b border-silver-200 py-4">
              <div>
                <p class="text-base font-semibold text-ink">${escapeHTML(order.product_name)}</p>
                <p class="mt-0.5 text-xs text-neutral-500">${escapeHTML(order.storage)} · ${escapeHTML(order.color)} · ${unitQty} unit</p>
              </div>
              <p class="text-base font-semibold text-ink">${rupiah(order.price)}</p>
            </div>
            <div class="flex items-center justify-between border-b border-silver-200 py-3 text-xs text-neutral-500">
              <span>Harga per Unit</span>
              <span class="font-medium text-ink">${rupiah(unitQty > 0 ? Math.round(Number(order.price || 0) / unitQty) : Number(order.price || 0))} / unit</span>
            </div>
            <div class="flex items-center justify-between pt-5">
              <span class="text-sm font-medium text-neutral-500">Total Tagihan (Bayar di Toko)</span>
              <span class="text-xl font-bold tracking-tight text-ink sm:text-2xl">${rupiah(order.price)}</span>
            </div>
          </div>`;
      }

      if (waConfirm) {
        waConfirm.href = data.wa_url;
      }

      // Simpan cache lokal pesanan
      try {
        const orders = JSON.parse(localStorage.getItem("nafa_orders") || "[]");
        orders.unshift(order);
        localStorage.setItem("nafa_orders", JSON.stringify(orders));
      } catch (e) {}

      const checkoutWrap = document.getElementById("checkoutWrap");
      if (checkoutWrap) checkoutWrap.classList.add("hidden");
      checkoutForm.classList.add("hidden");

      const alertEl = document.getElementById("orderSuccessAlert");
      if (alertEl) {
        alertEl.classList.remove("hidden", "opacity-0", "-translate-y-2");
      }

      if (successPanel) {
        successPanel.classList.remove("hidden");
        successPanel.scrollIntoView({ behavior: "smooth" });
      }
    })
    .catch(err => {
      console.error(err);
      showToast("⚠️ " + (err.message || "Gagal memproses pesanan. Coba lagi."));
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = "Konfirmasi Pesanan Pickup";
      }
    });
}

function downloadInvoice() {
  if (!lastConfirmedOrder) {
    showToast("⚠️ Data invoice belum tersedia");
    return;
  }

  const order = lastConfirmedOrder;
  const unitQty = Number(order.qty || qtyParam || 1);
  const storeAddress = (document.getElementById("storePickupAddress")?.textContent || "").trim();

  const canvas = document.createElement("canvas");
  const scale = 2;
  const width = 760;
  const height = 620;
  canvas.width = width * scale;
  canvas.height = height * scale;

  const ctx = canvas.getContext("2d");
  if (!ctx) return;
  ctx.scale(scale, scale);

  ctx.fillStyle = "#FFFFFF";
  ctx.fillRect(0, 0, width, height);

  ctx.fillStyle = "#0A0A0A";
  ctx.fillRect(0, 0, width, 6);

  const padX = 48;
  let y = 56;

  ctx.fillStyle = "#8C8C92";
  ctx.font = "600 12px Inter, system-ui, sans-serif";
  ctx.fillText("NAFA iSTORE · PICKUP IN STORE", padX, y);

  ctx.textAlign = "right";
  ctx.fillText("KODE PESANAN", width - padX, y);

  y += 34;
  ctx.textAlign = "left";
  ctx.fillStyle = "#0A0A0A";
  ctx.font = "700 28px Inter, system-ui, sans-serif";
  ctx.fillText("Bukti Pemesanan Pickup", padX, y);

  ctx.textAlign = "right";
  ctx.font = "700 24px monospace";
  ctx.fillText(String(order.code || "-"), width - padX, y);

  y += 28;
  ctx.strokeStyle = "#E5E5E7";
  ctx.lineWidth = 1;
  ctx.beginPath();
  ctx.moveTo(padX, y);
  ctx.lineTo(width - padX, y);
  ctx.stroke();

  y += 32;
  ctx.textAlign = "left";
  ctx.fillStyle = "#8C8C92";
  ctx.font = "600 11px Inter, system-ui, sans-serif";
  ctx.fillText("PEMESAN", padX, y);

  ctx.textAlign = "right";
  ctx.fillText("JADWAL PENGAMBILAN", width - padX, y);

  y += 22;
  ctx.textAlign = "left";
  ctx.fillStyle = "#0A0A0A";
  ctx.font = "600 15px Inter, system-ui, sans-serif";
  ctx.fillText(String(order.customer_name || "-"), padX, y);

  ctx.textAlign = "right";
  ctx.fillText(formatDate(order.pickup_date), width - padX, y);

  y += 20;
  ctx.textAlign = "left";
  ctx.fillStyle = "#6B7280";
  ctx.font = "400 13px Inter, system-ui, sans-serif";
  ctx.fillText(String(order.customer_phone || "-"), padX, y);

  ctx.textAlign = "right";
  ctx.fillText(`Sesi: ${order.pickup_time || "-"} WIB`, width - padX, y);

  y += 32;
  ctx.beginPath();
  ctx.moveTo(padX, y);
  ctx.lineTo(width - padX, y);
  ctx.stroke();

  y += 28;
  ctx.textAlign = "left";
  ctx.fillStyle = "#8C8C92";
  ctx.font = "600 11px Inter, system-ui, sans-serif";
  ctx.fillText("PERANGKAT", padX, y);
  ctx.textAlign = "right";
  ctx.fillText("SUBTOTAL", width - padX, y);

  y += 14;
  ctx.beginPath();
  ctx.moveTo(padX, y);
  ctx.lineTo(width - padX, y);
  ctx.stroke();

  y += 30;
  ctx.textAlign = "left";
  ctx.fillStyle = "#0A0A0A";
  ctx.font = "600 17px Inter, system-ui, sans-serif";
  ctx.fillText(String(order.product_name || "iPhone"), padX, y);

  ctx.textAlign = "right";
  ctx.font = "600 17px Inter, system-ui, sans-serif";
  ctx.fillText(rupiah(order.price), width - padX, y);

  y += 22;
  ctx.textAlign = "left";
  ctx.fillStyle = "#6B7280";
  ctx.font = "400 13px Inter, system-ui, sans-serif";
  const unitQtyCanvas = Number(order.quantity || 1);
  const unitPriceCanvas = unitQtyCanvas > 0 ? Math.round(Number(order.price || 0) / unitQtyCanvas) : Number(order.price || 0);
  ctx.fillText(`Harga per Unit: ${rupiah(unitPriceCanvas)} / unit`, padX, y);
  ctx.fillText(`${order.storage || "128GB"} · ${order.color || "Standard"} · ${unitQty} unit`, padX, y);

  y += 28;
  ctx.beginPath();
  ctx.moveTo(padX, y);
  ctx.lineTo(width - padX, y);
  ctx.stroke();

  y += 36;
  ctx.textAlign = "left";
  ctx.fillStyle = "#6B7280";
  ctx.font = "500 14px Inter, system-ui, sans-serif";
  ctx.fillText("Total Tagihan (Bayar di Toko)", padX, y);

  ctx.textAlign = "right";
  ctx.fillStyle = "#0A0A0A";
  ctx.font = "700 24px Inter, system-ui, sans-serif";
  ctx.fillText(rupiah(order.price), width - padX, y);

  y += 36;
  ctx.fillStyle = "#F5F5F7";
  ctx.beginPath();
  if (ctx.roundRect) {
    ctx.roundRect(padX, y, width - padX * 2, 92, 16);
  } else {
    ctx.rect(padX, y, width - padX * 2, 92);
  }
  ctx.fill();

  ctx.textAlign = "left";
  ctx.fillStyle = "#8C8C92";
  ctx.font = "600 11px Inter, system-ui, sans-serif";
  ctx.fillText("LOKASI PENGAMBILAN & PEMBAYARAN", padX + 20, y + 28);

  ctx.fillStyle = "#0A0A0A";
  ctx.font = "500 13px Inter, system-ui, sans-serif";
  const maxAddrWidth = width - padX * 2 - 40;
  ctx.fillText(storeAddress.slice(0, 75), padX + 20, y + 52, maxAddrWidth);

  ctx.fillStyle = "#6B7280";
  ctx.font = "400 12px Inter, system-ui, sans-serif";
  ctx.fillText("Tunjukkan kode pesanan ini saat kedatangan. Pembayaran dilakukan di tempat.", padX + 20, y + 74, maxAddrWidth);

  const link = document.createElement("a");
  link.download = `Invoice-NAFA-iSTORE-${order.code || "Pickup"}.png`;
  link.href = canvas.toDataURL("image/png");
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);

  showToast("✓ Invoice berhasil diunduh");
}
window.downloadInvoice = downloadInvoice;

function dismissOrderSuccessAlert() {
  const alertEl = document.getElementById("orderSuccessAlert");
  if (!alertEl) return;
  alertEl.classList.add("opacity-0", "-translate-y-2");
  setTimeout(() => {
    alertEl.classList.add("hidden");
  }, 200);
}
window.dismissOrderSuccessAlert = dismissOrderSuccessAlert;

/* ------------------------------------------------------------
   4. Event Listeners & Tooltip
   ------------------------------------------------------------ */

document.addEventListener("DOMContentLoaded", () => {
  initCheckout();

  const submitBtn = document.getElementById("submitBtn");
  const emailTooltipBtn = document.getElementById("emailTooltipBtn");

  if (emailTooltipBtn && !emailTooltipBtn.getAttribute("onclick")) {
    emailTooltipBtn.onclick = (e) => {
      if (typeof toggleEmailTooltip === "function") toggleEmailTooltip(e);
    };
  }

  document.querySelectorAll('input[name="method"]').forEach((radio) => {
    radio.addEventListener("change", () => {
      if (radio.disabled) return;
      method = radio.value;
      syncMethodUI();
    });
  });

  const fTerms = document.getElementById("fTerms");
  const termsBox = document.getElementById("termsBox");
  const fTermsErr = document.getElementById("fTermsErr");
  const syncTermsError = (invalid) => {
    if (termsBox) {
      termsBox.classList.toggle("border-red-400", invalid);
      termsBox.classList.toggle("border-silver-200", !invalid);
    }
    if (fTermsErr) fTermsErr.classList.toggle("hidden", !invalid);
  };
  if (fTerms) {
    fTerms.addEventListener("change", () => {
      if (fTerms.checked) syncTermsError(false);
    });
  }

  const checkoutForm = document.getElementById("checkoutForm");
  if (checkoutForm) {
    checkoutForm.addEventListener("submit", (e) => {
      e.preventDefault();
      if (!product) return;

      const fName = document.getElementById("fName");
      const fPhone = document.getElementById("fPhone");
      const fEmail = document.getElementById("fEmail");

      const name = fName ? fName.value.trim() : "";
      const phone = fPhone ? fPhone.value.trim() : "";
      const email = fEmail ? fEmail.value.trim() : "";

      const vName = name.length < 3;
      const vPhone = !/^[0-9]{9,15}$/.test(phone.replace(/[\s-]/g, ""));
      const vEmail = email.length > 0 && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
      const vTerms = fTerms ? !fTerms.checked : false;

      showError(fName, vName);
      showError(fPhone, vPhone);
      showError(fEmail, vEmail);
      syncTermsError(vTerms);

      if (vName || vPhone || vEmail) {
        showToast("⚠️ Cek lagi data yang ditandai merah");
        return;
      }

      if (vTerms) {
        showToast("⚠️ Centang syarat & ketentuan pickup terlebih dahulu");
        if (fTerms) fTerms.focus();
        return;
      }

      if (method === "pickup") {
        handlePickupOrder({ name, phone, email }, checkoutForm, submitBtn);
      } else {
        showToast("⚠️ Metode pembayaran ini belum tersedia.");
      }
    });
  }
});

window.addEventListener("productsLoaded", () => {
  if (hasExplicitInvalidId) {
    product = null;
    initCheckout();
    return;
  }
  const p = (typeof window !== "undefined" && window.INITIAL_PRODUCT)
    ? window.INITIAL_PRODUCT
    : (typeof findProduct === "function" ? findProduct(params.get("id")) : null);
  if (p) product = p;
  else if (!params.get("id") && typeof PRODUCTS !== "undefined" && PRODUCTS && PRODUCTS.length > 0) product = PRODUCTS[0];
  initCheckout();
});

window.toggleEmailTooltip = function(e) {
  if (e) {
    e.preventDefault();
    e.stopPropagation();
  }
  const tip = document.getElementById("emailTooltip");
  if (tip) tip.classList.toggle("hidden");
};

document.addEventListener("click", (e) => {
  const tip = document.getElementById("emailTooltip");
  const btn = document.getElementById("emailTooltipBtn");
  if (tip && !tip.classList.contains("hidden")) {
    if (btn && (btn === e.target || btn.contains(e.target))) return;
    if (tip === e.target || tip.contains(e.target)) return;
    tip.classList.add("hidden");
  }
});

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    const tip = document.getElementById("emailTooltip");
    if (tip) tip.classList.add("hidden");
  }
});
