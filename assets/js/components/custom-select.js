/**
 * NAFA iSTORE — Custom Select Component (Clean Modern Apple Style)
 * Automatically converts native <select> elements into sleek custom dropdowns.
 */
(function () {
  'use strict';

  function initCustomSelect(select) {
    if (!select || select.dataset.customized === 'true' || select.hasAttribute('data-no-custom')) {
      return;
    }

    // Check if already nested in custom-select-wrapper
    if (select.closest('.custom-select-wrapper')) {
      return;
    }

    // Mark as initialized
    select.dataset.customized = 'true';

    // Detect classes from original select
    const isPill = select.classList.contains('rounded-full');
    const isRoundedXl = select.classList.contains('rounded-xl');
    const isSmall = select.classList.contains('text-xs');
    const isInline = select.classList.contains('inline-block') || select.classList.contains('w-auto') || select.id === 'sortSelect';

    // Detect margin classes (e.g. mt-1.5, mt-2)
    const marginClasses = Array.from(select.classList).filter(c => /^m[trblxy]?-\S+/.test(c)).join(' ');

    // Create wrapper
    const defaultMargin = isInline ? '' : 'mt-1.5';
    const wrapper = document.createElement('div');
    wrapper.className = `custom-select-wrapper relative ${marginClasses || defaultMargin} ${isInline ? 'inline-block' : 'w-full'}`.trim();
    if (select.id) {
      wrapper.setAttribute('data-for-id', select.id);
    }

    // Completely hide native select so ONLY the clean modern one displays
    select.style.cssText = 'position: absolute !important; opacity: 0 !important; width: 0 !important; height: 0 !important; min-height: 0 !important; max-height: 0 !important; padding: 0 !important; margin: 0 !important; border: 0 !important; outline: none !important; pointer-events: none !important; clip: rect(0,0,0,0) !important; overflow: hidden !important; z-index: -9999 !important; box-shadow: none !important;';
    select.setAttribute('aria-hidden', 'true');
    select.tabIndex = -1;
    select.classList.add('custom-select-native', 'sr-only');

    // Remove margin from native select so wrapper takes care of spacing
    if (marginClasses) {
      marginClasses.split(' ').forEach(c => {
        if (c) select.classList.remove(c);
      });
    }

    // Create custom trigger button — ALWAYS CLEAN PURE WHITE
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    const triggerRadius = isPill ? 'rounded-full' : (isRoundedXl ? 'rounded-xl' : 'rounded-2xl');
    const triggerHeight = select.classList.contains('h-10') ? 'h-10' : '';
    const triggerPadding = isPill ? 'px-4 py-2.5' : (isSmall ? 'px-3 py-2' : 'px-4 py-3');
    const triggerTextSize = isSmall ? 'text-xs' : 'text-sm';

    trigger.className = `custom-select-trigger flex items-center justify-between text-left select-none ${triggerRadius} ${triggerHeight} ${triggerPadding} bg-white hover:bg-neutral-50/90 ${triggerTextSize} border border-silver-200 text-ink font-medium shadow-sm transition hover:border-silver-300 focus:outline-none focus:ring-2 focus:ring-ink/10 w-full`;

    const labelSpan = document.createElement('span');
    labelSpan.className = 'custom-select-label truncate mr-2 flex-1 text-ink';

    const chevronIcon = document.createElement('span');
    chevronIcon.className = 'custom-select-chevron text-neutral-400 shrink-0 transition-transform duration-200';
    chevronIcon.innerHTML = `<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>`;

    trigger.appendChild(labelSpan);
    trigger.appendChild(chevronIcon);

    // Create dropdown floating menu
    const menu = document.createElement('div');
    menu.className = 'custom-select-menu absolute left-0 right-0 top-full mt-2 hidden max-h-60 overflow-y-auto rounded-2xl border border-silver-200 bg-white p-1.5 shadow-2xl ring-1 ring-black/5 z-50 transition-all duration-150 ease-out origin-top';
    menu.setAttribute('role', 'listbox');

    // If inline or small select (like sortSelect in katalog), ensure a comfortable min-width
    if (isInline || select.id === 'sortSelect') {
      menu.style.minWidth = '190px';
      menu.style.right = '0';
      menu.style.left = 'auto';
    }

    function renderOptions() {
      menu.innerHTML = '';
      const options = Array.from(select.options);

      options.forEach((opt, idx) => {
        if (opt.hidden || opt.hasAttribute('hidden')) {
          return;
        }

        const item = document.createElement('div');
        const isSelected = opt.selected;
        const isDisabled = opt.disabled;

        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', isSelected ? 'true' : 'false');
        item.setAttribute('data-value', opt.value);

        const itemTextSize = isSmall ? 'text-xs' : 'text-sm';
        item.className = `custom-select-option flex items-center justify-between rounded-xl px-3.5 py-2.5 ${itemTextSize} transition select-none ${
          isDisabled
            ? 'is-disabled text-neutral-300 cursor-not-allowed'
            : isSelected
              ? 'is-selected bg-silver-100 text-ink font-semibold'
              : 'text-neutral-700 hover:bg-silver-100/80 hover:text-ink font-medium cursor-pointer'
        }`;

        const textSpan = document.createElement('span');
        textSpan.className = 'truncate';
        textSpan.textContent = opt.textContent;
        item.appendChild(textSpan);

        if (isSelected && !isDisabled) {
          const checkIcon = document.createElement('span');
          checkIcon.className = 'text-ink shrink-0 ml-2';
          checkIcon.innerHTML = `<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`;
          item.appendChild(checkIcon);
        }

        if (!isDisabled) {
          item.addEventListener('click', (e) => {
            e.stopPropagation();
            if (select.selectedIndex !== idx) {
              select.selectedIndex = idx;
              updateTriggerLabel();
              renderOptions();

              // Clear error styling on change
              select.classList.remove('border-red-400');
              trigger.classList.remove('border-red-400', 'bg-red-50/20');
              const err = wrapper.closest('div')?.querySelector('.err');
              if (err) err.classList.add('hidden');

              // Trigger native change and input events with bubbles
              select.dispatchEvent(new Event('change', { bubbles: true }));
              select.dispatchEvent(new Event('input', { bubbles: true }));
            } else if (select.dataset.allowDeselect === 'true' || options.some(o => o.hidden)) {
              const defaultIdx = options.findIndex(o => o.hidden || o.value === '');
              select.selectedIndex = defaultIdx !== -1 ? defaultIdx : 0;
              updateTriggerLabel();
              renderOptions();

              select.dispatchEvent(new Event('change', { bubbles: true }));
              select.dispatchEvent(new Event('input', { bubbles: true }));
            }
            closeDropdown();
          });
        }

        menu.appendChild(item);
      });
    }

    function updateTriggerLabel() {
      const selectedOpt = select.options[select.selectedIndex];
      if (select.dataset.title && (selectedOpt?.value === (select.dataset.defaultVal || 'newest') || select.selectedIndex === 0 || !selectedOpt?.value)) {
        labelSpan.textContent = select.dataset.title;
      } else {
        labelSpan.textContent = selectedOpt ? selectedOpt.textContent : (select.dataset.title || 'Pilih...');
      }
    }

    function openDropdown() {
      // Close other open custom selects
      document.querySelectorAll('.custom-select-menu:not(.hidden)').forEach((m) => {
        if (m !== menu) {
          m.classList.add('hidden');
          const wrap = m.closest('.custom-select-wrapper');
          if (wrap) {
            const trg = wrap.querySelector('.custom-select-trigger');
            const chv = wrap.querySelector('.custom-select-chevron');
            if (trg) trg.setAttribute('aria-expanded', 'false');
            if (chv) chv.classList.remove('rotate-180');
          }
        }
      });

      // Close period picker popover if open
      if (typeof window.closePeriodPicker === 'function') {
        window.closePeriodPicker();
      } else {
        const pop = document.getElementById('periodPickerPopover');
        if (pop && !pop.classList.contains('hidden')) {
          pop.classList.add('hidden');
          const chv = document.getElementById('periodPickerChevron');
          const btn = document.getElementById('periodPickerBtn');
          if (chv) chv.classList.remove('rotate-180');
          if (btn) btn.setAttribute('aria-expanded', 'false');
        }
      }

      // Selalu sinkronkan opsi terbaru (disabled/selected) sebelum membuka menu
      renderOptions();
      menu.classList.remove('hidden');
      chevronIcon.classList.add('rotate-180');
      trigger.setAttribute('aria-expanded', 'true');
    }

    function closeDropdown() {
      menu.classList.add('hidden');
      chevronIcon.classList.remove('rotate-180');
      trigger.setAttribute('aria-expanded', 'false');
    }

    function toggleDropdown() {
      if (menu.classList.contains('hidden')) {
        openDropdown();
      } else {
        closeDropdown();
      }
    }

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      toggleDropdown();
    });

    // Close on outside click
    document.addEventListener('click', (e) => {
      if (!wrapper.contains(e.target)) {
        closeDropdown();
      }
    });

    // Close on Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !menu.classList.contains('hidden')) {
        closeDropdown();
      }
    });

    // Listen to changes or sync triggered externally on the native select
    select.addEventListener('change', () => {
      updateTriggerLabel();
      renderOptions();
    });
    select.addEventListener('sync', () => {
      updateTriggerLabel();
      renderOptions();
    });

    // Listen to form reset
    const form = select.closest('form');
    if (form) {
      form.addEventListener('reset', () => {
        setTimeout(() => {
          updateTriggerLabel();
          renderOptions();
        }, 10);
      });

      // Handle required validation when form submits
      if (!form.dataset.csValidationBound) {
        form.dataset.csValidationBound = 'true';
        form.addEventListener('submit', (e) => {
          const nativeSelects = form.querySelectorAll('select.custom-select-native[required]');
          let firstEmpty = null;
          nativeSelects.forEach((s) => {
            if (!s.value) {
              const wrap = s.closest('.custom-select-wrapper');
              const trg = wrap?.querySelector('.custom-select-trigger');
              if (trg) {
                trg.classList.add('border-red-400', 'bg-red-50/20');
                if (!firstEmpty) firstEmpty = trg;
              }
            }
          });
          if (firstEmpty) {
            e.preventDefault();
            firstEmpty.focus();
          }
        });
      }
    }

    // Mirror error validation classes from native select to custom trigger
    if (window.MutationObserver) {
      const classObserver = new MutationObserver(() => {
        if (select.classList.contains('border-red-400')) {
          trigger.classList.add('border-red-400', 'bg-red-50/20');
        } else {
          trigger.classList.remove('border-red-400', 'bg-red-50/20');
        }
      });
      classObserver.observe(select, { attributes: true, attributeFilter: ['class'] });
    }

    // Insert wrapper into DOM and nest elements
    if (select.parentNode) {
      select.parentNode.insertBefore(wrapper, select);
      wrapper.appendChild(select);
      wrapper.appendChild(trigger);
      wrapper.appendChild(menu);
    }

    updateTriggerLabel();
    renderOptions();
  }

  function initAll() {
    document.querySelectorAll('select').forEach((sel) => {
      initCustomSelect(sel);
    });
  }

  // Auto initialize on DOM ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }

  // Watch for newly added <select> elements dynamically (e.g. modals)
  if (window.MutationObserver) {
    const observer = new MutationObserver((mutations) => {
      mutations.forEach((mutation) => {
        mutation.addedNodes.forEach((node) => {
          if (node.nodeType === 1) {
            if (node.tagName === 'SELECT') {
              initCustomSelect(node);
            } else if (node.querySelectorAll) {
              node.querySelectorAll('select').forEach(initCustomSelect);
            }
          }
        });
      });
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });
  }

  // Expose global helpers
  window.initCustomSelects = initAll;
  window.initSingleCustomSelect = initCustomSelect;
})();
