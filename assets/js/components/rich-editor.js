/**
 * NAFA iSTORE — Rich Text Editor Component (Apple Minimalism)
 * Clean, compact toolbar: Font Size, Bold, Italic, Underline, Color, List, Link, Quote.
 * Zero arbitrary badges / zero status bars / zero explanations.
 */

(function () {
  'use strict';

  const SVGS = {
    chevron: `<svg class="w-3 h-3 text-neutral-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>`,
    bulletList: `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4" cy="6" r="1.5" fill="currentColor"/><circle cx="4" cy="12" r="1.5" fill="currentColor"/><circle cx="4" cy="18" r="1.5" fill="currentColor"/></svg>`,
    link: `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>`
  };

  class NafaRichEditor {
    constructor(textareaEl, options = {}) {
      this.textarea = typeof textareaEl === 'string' ? document.querySelector(textareaEl) : textareaEl;
      if (!this.textarea || this.textarea._nafaEditor) return;
      this.textarea._nafaEditor = this;

      this.options = Object.assign({
        placeholder: 'Tulis isi artikel edukasi di sini...',
        minHeight: '240px'
      }, options);

      this.savedRange = null;
      this.init();
    }

    init() {
      // 1. Remove native required so hidden textarea doesn't block HTML5 validation
      this.isRequired = this.textarea.hasAttribute('required') || this.textarea.required;
      this.textarea.removeAttribute('required');
      this.textarea.required = false;
      this.textarea.style.display = 'none';

      // 2. Outer wrapper
      this.wrapper = document.createElement('div');
      this.wrapper.className = 'nafa-editor-wrapper';

      // 3. Toolbar Row
      this.toolbar = document.createElement('div');
      this.toolbar.className = 'nafa-editor-toolbar';
      this.buildToolbar();

      // 4. Editor Card Box
      this.box = document.createElement('div');
      this.box.className = 'nafa-editor-box';

      this.contentArea = document.createElement('div');
      this.contentArea.className = 'nafa-editor-content';
      this.contentArea.contentEditable = 'true';
      this.contentArea.setAttribute('data-placeholder', this.options.placeholder);
      this.contentArea.style.minHeight = this.options.minHeight;

      this.box.appendChild(this.contentArea);

      this.wrapper.appendChild(this.toolbar);
      this.wrapper.appendChild(this.box);

      // Insert wrapper after textarea
      this.textarea.parentNode.insertBefore(this.wrapper, this.textarea.nextSibling);

      // Load initial content
      this.loadInitialContent();

      // Event Listeners
      this.bindEvents();
      this.checkEmpty();
    }

    saveSelection() {
      const sel = window.getSelection();
      if (sel && sel.rangeCount > 0) {
        this.savedRange = sel.getRangeAt(0).cloneRange();
      }
    }

    restoreSelection() {
      if (this.savedRange) {
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(this.savedRange);
      }
    }

    buildToolbar() {
      // --- 1. Font Size Dropdown (Tanpa teks penjelasan) ---
      const sizeWrap = document.createElement('div');
      sizeWrap.className = 'relative inline-block';
      sizeWrap.innerHTML = `
        <button type="button" class="nafa-pill-btn nafa-size-btn">
          <span class="nafa-size-label">16px</span>
          ${SVGS.chevron}
        </button>
        <div class="nafa-dropdown-menu nafa-size-menu" style="min-width: 4.75rem;">
          <button type="button" class="nafa-dropdown-item" data-size="14px">14px</button>
          <button type="button" class="nafa-dropdown-item" data-size="16px">16px</button>
          <button type="button" class="nafa-dropdown-item" data-size="18px">18px</button>
          <button type="button" class="nafa-dropdown-item" data-size="22px">22px</button>
          <button type="button" class="nafa-dropdown-item" data-size="28px">28px</button>
        </div>
      `;
      this.toolbar.appendChild(sizeWrap);

      // --- Divider ---
      this.addDivider();

      // --- 2. Bold, Italic, Underline ---
      this.addBtn('bold', `<span class="font-bold text-sm">B</span>`, 'Bold ⌘B', () => document.execCommand('bold'));
      this.addBtn('italic', `<span class="italic font-semibold text-sm">I</span>`, 'Italic ⌘I', () => document.execCommand('italic'));
      this.addBtn('underline', `<span class="underline text-sm font-medium">U</span>`, 'Underline ⌘U', () => document.execCommand('underline'));

      // --- Divider ---
      this.addDivider();

      // --- 3. Color Dropdown ---
      const colorWrap = document.createElement('div');
      colorWrap.className = 'relative inline-block';
      colorWrap.innerHTML = `
        <div class="nafa-tooltip-wrap">
          <button type="button" class="nafa-toolbar-btn nafa-color-trigger" style="padding: 0;">
            <span class="nafa-color-dot-indicator"></span>
          </button>
          <div class="nafa-tooltip-box">Warna Teks</div>
        </div>
        <div class="nafa-dropdown-menu nafa-color-menu" style="min-width: 7.5rem;">
          <div class="nafa-color-grid">
            <span class="nafa-color-swatch" data-color="#0a0a0a" style="background: #0a0a0a;" title="Hitam Apple"></span>
            <span class="nafa-color-swatch" data-color="#525252" style="background: #525252;" title="Abu Netral"></span>
            <span class="nafa-color-swatch" data-color="#0071e3" style="background: #0071e3;" title="Biru Apple"></span>
            <span class="nafa-color-swatch" data-color="#059669" style="background: #059669;" title="Hijau Emerald"></span>
            <span class="nafa-color-swatch" data-color="#dc2626" style="background: #dc2626;" title="Merah Aksen"></span>
          </div>
        </div>
      `;
      this.toolbar.appendChild(colorWrap);

      // --- Divider ---
      this.addDivider();

      // --- 4. Bullet List ---
      this.addBtn('insertUnorderedList', SVGS.bulletList, 'Daftar Poin (List)', () => document.execCommand('insertUnorderedList'));

      // --- Divider ---
      this.addDivider();

      // --- 5. Link ---
      this.addBtn('createLink', SVGS.link, 'Sisipkan Tautan ⌘K', () => {
        this.restoreSelection();
        const url = prompt('Masukkan tautan URL (contoh: https://apple.com):');
        if (url && url.trim()) {
          this.restoreSelection();
          document.execCommand('createLink', false, url.trim());
        }
      });

      this.sizeWrap = sizeWrap;
      this.colorWrap = colorWrap;
    }

    addDivider() {
      const div = document.createElement('div');
      div.className = 'nafa-toolbar-divider';
      this.toolbar.appendChild(div);
    }

    addBtn(cmd, innerHtml, tooltipText, onClick) {
      const wrap = document.createElement('div');
      wrap.className = 'nafa-tooltip-wrap';

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'nafa-toolbar-btn';
      btn.dataset.cmd = cmd;
      btn.innerHTML = innerHtml;

      const tip = document.createElement('div');
      tip.className = 'nafa-tooltip-box';
      tip.textContent = tooltipText;

      btn.addEventListener('mousedown', (e) => {
        e.preventDefault();
        this.restoreSelection();
        onClick();
        this.saveSelection();
        this.syncContent();
        this.updateToolbarState();
      });

      wrap.appendChild(btn);
      wrap.appendChild(tip);
      this.toolbar.appendChild(wrap);
    }

    loadInitialContent() {
      const raw = this.textarea.value.trim();
      if (!raw) return;

      if (!/<[a-z][\s\S]*>/i.test(raw)) {
        const pars = raw
          .split(/\n\s*\n/)
          .map((p) => p.trim())
          .filter(Boolean)
          .map((p) => `<p>${p.replace(/\n/g, '<br>')}</p>`);
        this.contentArea.innerHTML = pars.join('');
      } else {
        this.contentArea.innerHTML = raw;
      }
      this.syncContent();
    }

    checkEmpty() {
      const text = (this.contentArea.innerText || '').trim();
      if (!text) {
        this.contentArea.setAttribute('data-empty', 'true');
      } else {
        this.contentArea.removeAttribute('data-empty');
      }
    }

    syncContent() {
      const html = this.contentArea.innerHTML.trim();
      const isEmpty = html === '' || html === '<p><br></p>' || html === '<br>';
      this.textarea.value = isEmpty ? '' : html;
      this.checkEmpty();
    }

    updateToolbarState() {
      this.toolbar.querySelectorAll('[data-cmd]').forEach((btn) => {
        const cmd = btn.dataset.cmd;
        try {
          if (['bold', 'italic', 'underline', 'insertUnorderedList'].includes(cmd)) {
            if (document.queryCommandState(cmd)) {
              btn.classList.add('is-active');
            } else {
              btn.classList.remove('is-active');
            }
          }
        } catch (e) {}
      });
    }

    bindEvents() {
      this.contentArea.addEventListener('input', () => {
        this.saveSelection();
        this.syncContent();
        this.updateToolbarState();
      });

      this.contentArea.addEventListener('keyup', () => {
        this.saveSelection();
        this.updateToolbarState();
      });

      this.contentArea.addEventListener('mouseup', () => {
        this.saveSelection();
        this.updateToolbarState();
      });

      document.addEventListener('selectionchange', () => {
        if (document.activeElement === this.contentArea) {
          this.saveSelection();
          this.updateToolbarState();
        }
      });

      // Keyboard Shortcuts (Cmd/Ctrl + B, I, U, K)
      this.contentArea.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
          e.preventDefault();
          document.execCommand('bold');
          this.syncContent();
          this.updateToolbarState();
        } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'i') {
          e.preventDefault();
          document.execCommand('italic');
          this.syncContent();
          this.updateToolbarState();
        } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'u') {
          e.preventDefault();
          document.execCommand('underline');
          this.syncContent();
          this.updateToolbarState();
        } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
          e.preventDefault();
          const url = prompt('Masukkan tautan URL:');
          if (url && url.trim()) document.execCommand('createLink', false, url.trim());
          this.syncContent();
        }
      });

      // Clean Plain Text Paste
      this.contentArea.addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text/plain');
        document.execCommand('insertText', false, text);
        this.syncContent();
      });

      // 1. Font Size Dropdown (Hanya ukuran font murni, tanpa format bold)
      const sizeBtn = this.sizeWrap.querySelector('.nafa-size-btn');
      const sizeMenu = this.sizeWrap.querySelector('.nafa-size-menu');
      sizeBtn.addEventListener('mousedown', () => this.saveSelection());
      sizeBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        this.closeAllDropdowns(sizeMenu);
        sizeMenu.classList.toggle('is-open');
      });

      sizeMenu.querySelectorAll('[data-size]').forEach((item) => {
        item.addEventListener('mousedown', (e) => e.preventDefault());
        item.addEventListener('click', (e) => {
          e.stopPropagation();
          const size = item.dataset.size;
          this.restoreSelection();
          this.contentArea.focus();

          const sel = window.getSelection();
          if (sel && sel.rangeCount > 0 && !sel.getRangeAt(0).collapsed) {
            document.execCommand('fontSize', false, '7');
            const fontElements = this.contentArea.querySelectorAll('font[size="7"]');
            fontElements.forEach((font) => {
              const span = document.createElement('span');
              span.style.fontSize = size;
              span.innerHTML = font.innerHTML;
              font.parentNode.replaceChild(span, font);
            });
          } else {
            const node = sel ? sel.anchorNode : null;
            const targetEl = node ? (node.nodeType === 3 ? node.parentElement : node) : null;
            if (targetEl && targetEl !== this.contentArea && this.contentArea.contains(targetEl)) {
              targetEl.style.fontSize = size;
            }
          }

          this.sizeWrap.querySelector('.nafa-size-label').textContent = size;
          sizeMenu.classList.remove('is-open');
          this.syncContent();
        });
      });

      // 2. Color Dropdown
      const colorBtn = this.colorWrap.querySelector('.nafa-color-trigger');
      const colorMenu = this.colorWrap.querySelector('.nafa-color-menu');
      colorBtn.addEventListener('mousedown', () => this.saveSelection());
      colorBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        this.closeAllDropdowns(colorMenu);
        colorMenu.classList.toggle('is-open');
      });

      colorMenu.querySelectorAll('[data-color]').forEach((dot) => {
        dot.addEventListener('mousedown', (e) => e.preventDefault());
        dot.addEventListener('click', (e) => {
          e.stopPropagation();
          const color = dot.dataset.color;
          this.restoreSelection();
          this.contentArea.focus();
          document.execCommand('foreColor', false, color);
          this.colorWrap.querySelector('.nafa-color-dot-indicator').style.backgroundColor = color;
          colorMenu.classList.remove('is-open');
          this.syncContent();
        });
      });

      // Close all dropdowns when clicking outside
      document.addEventListener('click', () => {
        this.closeAllDropdowns();
      });

      // Form validation hook
      if (this.textarea.form) {
        this.textarea.form.addEventListener('submit', (e) => {
          this.syncContent();
          if (this.isRequired && !this.textarea.value.trim()) {
            e.preventDefault();
            this.contentArea.focus();
            this.box.classList.add('border-red-400', 'ring-2', 'ring-red-100');
            alert('Konten artikel wajib diisi!');
            setTimeout(() => {
              this.box.classList.remove('border-red-400', 'ring-2', 'ring-red-100');
            }, 3000);
          }
        });
      }
    }

    closeAllDropdowns(except = null) {
      if (this.sizeWrap) {
        const menu = this.sizeWrap.querySelector('.nafa-dropdown-menu');
        if (menu && menu !== except) menu.classList.remove('is-open');
      }
      if (this.colorWrap) {
        const menu = this.colorWrap.querySelector('.nafa-dropdown-menu');
        if (menu && menu !== except) menu.classList.remove('is-open');
      }
    }
  }

  // Global helper & auto init
  window.NafaRichEditor = NafaRichEditor;

  function initNafaEditors() {
    document.querySelectorAll('[data-rich-editor]').forEach((el) => {
      if (!el._nafaEditor) {
        new NafaRichEditor(el);
      }
    });
  }

  window.initNafaRichEditor = initNafaEditors;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNafaEditors);
  } else {
    initNafaEditors();
  }
})();
