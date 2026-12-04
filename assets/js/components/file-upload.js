/**
 * NAFA iSTORE — Theme File Upload & Choose File Component (Apple Modern Minimalist)
 * Features "Choose File" button, file name label, and automatic live image preview card.
 */
document.addEventListener("DOMContentLoaded", () => {
  function initFileUpload(wrapper) {
    if (!wrapper || wrapper.dataset.initialized === "true") return;
    wrapper.dataset.initialized = "true";

    const input = wrapper.querySelector('input[type="file"]');
    if (!input) return;

    const chooseBtn = wrapper.querySelector(".btn-choose-file") || wrapper.querySelector("button");
    const previewBox = wrapper.querySelector(".file-preview-box");
    const previewImg = previewBox ? previewBox.querySelector("img") : (input.dataset.previewTarget ? document.getElementById(input.dataset.previewTarget) : wrapper.querySelector("img"));
    const labelText = wrapper.querySelector(".file-upload-label") || (input.dataset.labelTarget ? document.getElementById(input.dataset.labelTarget) : null);
    const previewName = wrapper.querySelector(".file-preview-name");
    const inputBar = wrapper.querySelector(".file-input-bar") || wrapper;

    // Prevent direct click on input from double bubbling
    input.addEventListener("click", (e) => {
      e.stopPropagation();
    });

    // Clicking the "Choose File" button triggers the file input
    if (chooseBtn) {
      chooseBtn.addEventListener("click", (e) => {
        e.preventDefault();
        e.stopPropagation();
        input.click();
      });
    }

    // Clicking the bar (outside the button) also triggers the file input
    inputBar.addEventListener("click", (e) => {
      if (e.target !== input && (!chooseBtn || !chooseBtn.contains(e.target))) {
        input.click();
      }
    });

    // Drag and drop onto the input bar
    inputBar.addEventListener("dragover", (e) => {
      e.preventDefault();
      inputBar.classList.add("border-ink", "bg-cream/40");
    });
    inputBar.addEventListener("dragleave", (e) => {
      e.preventDefault();
      inputBar.classList.remove("border-ink", "bg-cream/40");
    });
    inputBar.addEventListener("drop", (e) => {
      e.preventDefault();
      inputBar.classList.remove("border-ink", "bg-cream/40");
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        input.files = e.dataTransfer.files;
        handleFileChange();
        input.dispatchEvent(new Event("change", { bubbles: true }));
      }
    });

    function handleFileChange() {
      const file = input.files && input.files[0];
      if (!file) return;

      // Update text label in bar
      if (labelText) {
        labelText.textContent = file.name;
        labelText.classList.remove("text-neutral-400", "text-neutral-500");
        labelText.classList.add("text-ink", "font-semibold");
      }

      // Update preview name
      if (previewName) {
        previewName.textContent = file.name;
      }

      // Live image preview
      if (file.type.startsWith("image/")) {
        const reader = new FileReader();
        reader.onload = (e) => {
          if (previewImg) {
            previewImg.src = e.target.result;
          }
          if (previewBox) {
            previewBox.classList.remove("hidden");
          }
        };
        reader.readAsDataURL(file);
      }
    }

    input.addEventListener("change", handleFileChange);
  }

  document.querySelectorAll(".theme-file-upload").forEach(initFileUpload);

  // Global init for dynamically added rows
  window.initThemeFileUpload = function (container) {
    const targets = container ? container.querySelectorAll(".theme-file-upload") : document.querySelectorAll(".theme-file-upload");
    targets.forEach(initFileUpload);
  };
});
