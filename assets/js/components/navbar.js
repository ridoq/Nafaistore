/* ============================================================
   NAVBAR COMPONENT (MOLECULE) — NAFA iSTORE
   Menangani interaksi menu mobile (drawer/toggle) & dropdown produk
   ============================================================ */

document.addEventListener("DOMContentLoaded", () => {
  const menuBtn = document.getElementById("menuBtn");
  const mobileMenu = document.getElementById("mobileMenu");

  if (menuBtn && mobileMenu) {
    menuBtn.addEventListener("click", () => {
      const isHidden = mobileMenu.classList.toggle("hidden");
      menuBtn.setAttribute("aria-expanded", isHidden ? "false" : "true");
    });

    mobileMenu.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => {
        mobileMenu.classList.add("hidden");
        menuBtn.setAttribute("aria-expanded", "false");
      });
    });
  }

  // Desktop Dropdown Produk: Click, Hover & Keyboard Accessibility
  const navDropdown = document.getElementById("navProductDropdown");
  const navProductBtn = document.getElementById("navProductBtn");
  const navProductMenu = document.getElementById("navProductMenu");
  const navProductChevron = document.getElementById("navProductChevron");

  if (navProductBtn && navProductMenu) {
    const menuItems = Array.from(navProductMenu.querySelectorAll("a[role='menuitem'], a"));

    const setDropdownState = (open) => {
      if (open) {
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
    };

    navProductBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      const isClosed = navProductMenu.classList.contains("invisible");
      setDropdownState(isClosed);
    });

    let suppressFocusOpen = false;
    navProductBtn.addEventListener("keydown", (e) => {
      if (e.key === "ArrowDown" || e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        setDropdownState(true);
        if (menuItems[0]) menuItems[0].focus();
      } else if (e.key === "Escape") {
        setDropdownState(false);
      }
    });

    menuItems.forEach((item, idx) => {
      item.addEventListener("keydown", (e) => {
        if (e.key === "ArrowDown") {
          e.preventDefault();
          menuItems[(idx + 1) % menuItems.length]?.focus();
        } else if (e.key === "ArrowUp") {
          e.preventDefault();
          menuItems[(idx - 1 + menuItems.length) % menuItems.length]?.focus();
        } else if (e.key === "Escape") {
          e.preventDefault();
          suppressFocusOpen = true;
          setDropdownState(false);
          navProductBtn.focus();
          setTimeout(() => { suppressFocusOpen = false; }, 0);
        }
      });
    });

    if (navDropdown) {
      navDropdown.addEventListener("focusin", () => {
        if (!suppressFocusOpen) {
          setDropdownState(true);
        }
      });
      navDropdown.addEventListener("focusout", (e) => {
        if (!navDropdown.contains(e.relatedTarget)) {
          setDropdownState(false);
        }
      });
    }

    document.addEventListener("click", (e) => {
      if (!navProductBtn.contains(e.target) && !navProductMenu.contains(e.target)) {
        setDropdownState(false);
      }
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        setDropdownState(false);
      }
    });
  }
});
