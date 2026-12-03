"use strict";

const themeButton = document.querySelector("[data-theme-toggle]");
if (themeButton) {
    const preference = window.matchMedia("(prefers-color-scheme: dark)");
    let theme;
    try {
        theme = localStorage.getItem("thinkpress-theme");
    } catch {
    }
    function applyTheme(value) {
        document.documentElement.dataset.theme = value;
        themeButton.setAttribute("aria-pressed", String(value === "dark"));
    }
    function syncTheme() {
        applyTheme(theme === "light" || theme === "dark" ? theme : (preference.matches ? "dark" : "light"));
    }
    syncTheme();
    preference.addEventListener("change", syncTheme);
    themeButton.addEventListener("click", () => {
        theme = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
        applyTheme(theme);
        try {
            localStorage.setItem("thinkpress-theme", theme);
        } catch {
        }
    });
}

const search = document.querySelector("[data-search]");
if (search) {
    document.addEventListener("keydown", (event) => {
        if (event.key !== "/" || event.ctrlKey || event.metaKey || event.altKey || event.defaultPrevented) return;
        if (event.target.isContentEditable || event.target.closest("input, select, textarea")) return;
        event.preventDefault();
        search.focus();
    });
}

const selectAll = document.querySelector("[data-select-all]");
if (selectAll) {
    const rows = Array.from(document.querySelectorAll("[data-row-select]"));
    const count = document.querySelector("[data-selected-count]");
    const submit = document.querySelector("#bulk-form button[type=submit]");
    function updateSelection() {
        const selected = rows.filter((row) => row.checked).length;
        count.textContent = selected + " dipilih";
        selectAll.checked = selected > 0 && selected === rows.length;
        selectAll.indeterminate = selected > 0 && selected < rows.length;
        selectAll.disabled = rows.length === 0;
        submit.disabled = selected === 0;
    }
    selectAll.addEventListener("change", () => {
        rows.forEach((row) => { row.checked = selectAll.checked; });
        updateSelection();
    });
    rows.forEach((row) => row.addEventListener("change", updateSelection));
    window.addEventListener("pageshow", updateSelection);
    updateSelection();
}

document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

const editor = document.querySelector("[data-editor]");
if (editor) {
    const dialog = document.getElementById("preview-dialog");
    document.querySelector("[data-preview]").addEventListener("click", () => {
        document.getElementById("preview-title").textContent = editor.elements.title.value || "Tanpa judul";
        document.getElementById("preview-summary").textContent = editor.elements.summary.value;
        document.getElementById("preview-content").textContent = editor.elements.content.value;
        dialog.showModal();
    });
    dialog.querySelector("[data-close-preview]").addEventListener("click", () => dialog.close());

    editor.querySelectorAll("[data-counter]").forEach((field) => {
        const output = document.getElementById(field.dataset.counter);
        function updateCounter() {
            const length = Array.from(field.value).length;
            output.textContent = field.maxLength > 0
                ? length + " / " + field.maxLength + " karakter"
                : length + " karakter";
        }
        field.addEventListener("input", updateCounter);
        updateCounter();
    });

    function warnBeforeLeaving(event) {
        event.preventDefault();
        event.returnValue = "";
    }
    editor.addEventListener("input", () => window.addEventListener("beforeunload", warnBeforeLeaving));
    editor.addEventListener("submit", () => window.removeEventListener("beforeunload", warnBeforeLeaving));
}
const errors = document.querySelector("[data-errors]");
if (errors) errors.focus();
