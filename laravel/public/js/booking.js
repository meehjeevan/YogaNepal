/* Nepal Yoga — Booking */
/* Centralized WhatsApp enquiry modal, reusable across all pages. */
/* Auto-preselects program based on data-program attribute. */
/* Programme choices are rendered by Laravel from published content. */

NY.booking = function () {
  const cfg = window.NY.CONFIG || {};
  const WHATSAPP = cfg.WHATSAPP_NUMBER || null;
  const COMPANY = cfg.SITE_NAME || "Nepal Yoga";

  const m = document.getElementById("modal");
  const f = document.getElementById("bform");
  const p = document.getElementById("preview");
  const err = document.getElementById("err");
  const sel = document.getElementById("program");
  const dateInput = f.querySelector('input[name="date"]');
  let lastFocused = null;
  /* Set today as minimum date (no past dates) */
  function setDateMin() {
    if (!dateInput) return;
    const today = new Date();
    today.setMinutes(today.getMinutes() - today.getTimezoneOffset());
    dateInput.min = today.toISOString().split("T")[0];
  }

  NY.openBooking = function (pre) {
    lastFocused = document.activeElement;
    sel.value = Array.from(sel.options).some((option) => option.value === pre) ? pre : "General enquiry";
    err.textContent = "";
    p.hidden = true;
    p.value = "";
    m.hidden = false;
    m.setAttribute("aria-modal", "true");
    document.body.style.overflow = "hidden";
    f.elements.namedItem("name").focus();
  };

  function close() {
    m.hidden = true;
    m.removeAttribute("aria-modal");
    document.body.style.overflow = "";
    if (lastFocused && typeof lastFocused.focus === "function") {
      lastFocused.focus();
    }
    lastFocused = null;
  }

  /* Global click delegation for booking buttons and close */
  document.addEventListener("click", function (e) {
    const btn = e.target.closest("[data-book]");
    if (btn) {
      e.preventDefault();
      NY.openBooking(btn.dataset.program || null);
    }
    if ((m.contains(e.target) && e.target.closest("[data-close]")) || e.target === m) close();
  });

  /* Keyboard handling: Escape to close, Tab focus trap */
  addEventListener("keydown", function (e) {
    if (m.hidden) return;
    if (e.key === "Escape") {
      e.preventDefault();
      close();
      return;
    }
    if (e.key === "Tab") {
      const focusables = [
        ...m.querySelectorAll("button, input, select, textarea, a[href]")
      ].filter(function (v) { return !v.hidden && !v.disabled; });
      if (focusables.length === 0) return;
      const first = focusables[0];
      const last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  /* Build WhatsApp enquiry message */
  function buildMessage() {
    const v = Object.fromEntries(new FormData(f));
    const pageUrl = window.location.href;
    const pageTitle = document.title || COMPANY;
    return (
      "Hello " + COMPANY + ", I would like to enquire about a program.\n\n" +
      "Name: " + (v.name || "") +
      "\nCountry: " + (v.country || "") +
      "\nProgram: " + (v.program || "") +
      "\nPreferred arrival: " + (v.date || "") +
      "\nParticipants: " + (v.pax || "") +
      "\nRequirements: " + (v.notes || "None") +
      "\nPage: " + pageTitle + " (" + pageUrl + ")" +
      "\n\n(This is an enquiry, not a confirmed booking.)"
    );
  }

  /* Validation: required fields, participant count, past date */
  function validate() {
    err.textContent = "";
    const required = f.querySelectorAll("[required]");
    for (let i = 0; i < required.length; i++) {
      const x = required[i];
      if (!x.value || !x.value.trim()) {
        err.textContent = "Please complete all required fields.";
        x.focus();
        return false;
      }
      if (x.type === "number") {
        const n = Number(x.value);
        if (!Number.isInteger(n) || n < 1) {
          err.textContent = "Participants must be at least 1.";
          x.focus();
          return false;
        }
        if (n > 20) {
          err.textContent = "Participants cannot exceed 20 per enquiry.";
          x.focus();
          return false;
        }
      }
    }
    if (dateInput && dateInput.value < dateInput.min) {
      err.textContent = "Preferred arrival date cannot be in the past.";
      dateInput.focus();
      return false;
    }
    return true;
  }

  f.onsubmit = function (e) {
    e.preventDefault();
    if (!validate()) return;
    const t = buildMessage();
    p.value = t;
    if (!WHATSAPP) {
      p.hidden = false;
      err.textContent =
        "No WhatsApp number is configured yet. Preview and copy your message below.";
      return;
    }
    window.open(
      "https://wa.me/" + WHATSAPP + "?text=" + encodeURIComponent(t),
      "_blank",
      "noopener"
    );
  };

  document.getElementById("copy").onclick = async function () {
    if (!validate()) return;
    p.value = buildMessage();
    p.hidden = false;
    try {
      await navigator.clipboard.writeText(p.value);
      err.textContent = "Message copied.";
    } catch {
      p.select();
    }
  };

  /* Initialize on module load */
  setDateMin();
};
