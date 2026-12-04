/* ============================================================
   NAVBAR COMPONENT (MOLECULE) — NAFA iSTORE
   Menangani interaksi menu mobile (drawer/toggle) & dropdown produk
   ============================================================ */

document.addEventListener("DOMContentLoaded", () => {
  const menuBtn = document.getElementById("menuBtn");
  const mobileMenu = document.getElementById("mobileMenu");

  if (menuBtn && mobileMenu) {
    menuBtn.addEventListener("click", () => {
      mobileMenu.classList.toggle("hidden");
    });

    mobileMenu.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => {
        mobileMenu.classList.add("hidden");
      });
    });
  }

  // Desktop Dropdown Produk Click Toggle Support
  const navProductBtn = document.getElementById("navProductBtn");
  const navProductMenu = document.getElementById("navProductMenu");
  const navProductChevron = document.getElementById("navProductChevron");

  if (navProductBtn && navProductMenu) {
    navProductBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      const isClosed = navProductMenu.classList.contains("invisible");
      if (isClosed) {
        navProductMenu.classList.remove("invisible", "opacity-0", "pointer-events-none");
        navProductMenu.classList.add("pointer-events-auto");
        if (navProductChevron) navProductChevron.classList.add("rotate-180");
        navProductBtn.setAttribute("aria-expanded", "true");
      } else {
        navProductMenu.classList.add("invisible", "opacity-0", "pointer-events-none");
        navProductMenu.classList.remove("pointer-events-auto");
        if (navProductChevron) navProductChevron.classList.remove("rotate-180");
        navProductBtn.setAttribute("aria-expanded", "false");
      }
    });

    // Close when clicking outside
    document.addEventListener("click", (e) => {
      if (!navProductBtn.contains(e.target) && !navProductMenu.contains(e.target)) {
        navProductMenu.classList.add("invisible", "opacity-0", "pointer-events-none");
        navProductMenu.classList.remove("pointer-events-auto");
        if (navProductChevron) navProductChevron.classList.remove("rotate-180");
        navProductBtn.setAttribute("aria-expanded", "false");
      }
    });
  }
});
