document.addEventListener("DOMContentLoaded", function () {
  "use strict";

  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.content : "";

  function showToast(message, type) {
    const box = document.getElementById("toasts");
    if (!box) return;
    const toast = document.createElement("div");
    toast.className = type ? "toast " + type : "toast";
    toast.setAttribute("role", type === "danger" ? "alert" : "status");
    toast.textContent = message;
    box.appendChild(toast);
    setTimeout(function () { toast.remove(); }, 3500);
  }

  function setButtonLoading(btn, isLoading) {
    if (!btn) return;
    if (isLoading) {
      btn.dataset.originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="spin" aria-hidden="true"></span>Please wait';
    } else {
      btn.disabled = false;
      if (btn.dataset.originalHtml) btn.innerHTML = btn.dataset.originalHtml;
    }
  }

  //theme
  const themeBtn = document.getElementById("theme");
  const savedTheme = localStorage.getItem("hh-theme");
  if (savedTheme === "light" || savedTheme === "dark") {
    document.documentElement.setAttribute("data-theme", savedTheme);
  }
  if (themeBtn) {
    themeBtn.addEventListener("click", function () {
      const root = document.documentElement;
      const attr = root.getAttribute("data-theme");
      const isDark = attr ? attr === "dark" : window.matchMedia("(prefers-color-scheme: dark)").matches;
      const next = isDark ? "light" : "dark";
      root.setAttribute("data-theme", next);
      localStorage.setItem("hh-theme", next);
      showToast("Theme switched to " + next + " mode.", "");
    });
  }

  document.querySelectorAll("[data-toggle-pass]").forEach(function (btn) {
    const input = document.getElementById(btn.getAttribute("data-toggle-pass") || "");
    if (!input) return;
    btn.addEventListener("click", function () {
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.textContent = show ? "Hide" : "Show";
      btn.setAttribute("aria-pressed", String(show));
    });
  });


  const searchForm = document.getElementById("sf");
  const servicesContainer = document.getElementById("services-container");
  const availCheckbox = document.getElementById("avail-only");
  const quickPills = document.querySelectorAll(".status-pill");

  function collectFilters(pageNumber) {
    const filters = {};
    if (searchForm) {
      new FormData(searchForm).forEach(function (val, key) {
        const clean = String(val).trim();
        if (clean !== "") filters[key] = clean;
      });
    }
    if (availCheckbox && availCheckbox.checked) filters.status = "available";
    if (pageNumber > 1) filters.page = String(pageNumber);
    return filters;
  }

  async function loadServices(filters, triggerBtn) {
    if (!servicesContainer) return;
    const params = new URLSearchParams(filters);
    setButtonLoading(triggerBtn, true);
    servicesContainer.style.opacity = "0.6";
    try {
      const res = await fetch("api/services_search.php?" + params.toString(), { headers: { Accept: "application/json" } });
      const data = await res.json();
      if (res.ok && data.ok) {
        servicesContainer.innerHTML = data.html;
        window.history.replaceState(null, "", params.toString() ? "index.php?" + params.toString() : "index.php");
        quickPills.forEach(function (pill) {
          pill.classList.toggle("active", (filters.status || "") === (pill.dataset.status || ""));
        });
        if (availCheckbox) availCheckbox.checked = filters.status === "available";
        bindPagination();
      } else {
        showToast(data.error || "Unable to filter services.", "danger");
      }
    } catch (err) {
      showToast("Network error while loading services.", "danger");
    } finally {
      servicesContainer.style.opacity = "1";
      setButtonLoading(triggerBtn, false);
    }
  }

  function bindPagination() {
    if (!servicesContainer) return;
    servicesContainer.querySelectorAll(".pagination a[data-page]").forEach(function (link) {
      link.addEventListener("click", function (e) {
        e.preventDefault();
        loadServices(collectFilters(Number(link.dataset.page || 1)), link);
      });
    });
  }

  if (searchForm && servicesContainer) {
    const searchBtn = searchForm.querySelector('button[type="submit"]');
    const catSelect = searchForm.querySelector('select[name="category"]');

    searchForm.addEventListener("submit", function (e) {
      e.preventDefault();
      loadServices(collectFilters(1), searchBtn);
    });
    if (catSelect) catSelect.addEventListener("change", function () { loadServices(collectFilters(1), searchBtn); });
    if (availCheckbox) availCheckbox.addEventListener("change", function () { loadServices(collectFilters(1), searchBtn); });
    quickPills.forEach(function (pill) {
      pill.addEventListener("click", function (e) {
        e.preventDefault();
        if (availCheckbox) availCheckbox.checked = pill.dataset.status === "available";
        loadServices(collectFilters(1), searchBtn);
      });
    });
    bindPagination();
  }

  const dateInput = document.getElementById("booking_date");
  const slotSelect = document.getElementById("time_slot");
  const slotHint = document.getElementById("slot-status");
  const serviceIdInput = document.getElementById("booking_service_id");

  async function refreshSlots() {
    if (!dateInput || !slotSelect || !serviceIdInput || !dateInput.value) return;
    if (slotHint) slotHint.textContent = "Checking available slots...";
    try {
      const url = "api/booked_slots.php?service_id=" + encodeURIComponent(serviceIdInput.value) + "&date=" + encodeURIComponent(dateInput.value);
      const res = await fetch(url, { headers: { Accept: "application/json" } });
      const data = await res.json();
      if (!res.ok || !data.ok) return;

      const booked = new Set(data.booked || []);
      let openCount = 0;
      for (let i = 0; i < slotSelect.options.length; i++) {
        const opt = slotSelect.options[i];
        if (!opt.dataset.baseLabel) opt.dataset.baseLabel = opt.textContent.replace(" (Booked)", "").trim();
        const taken = booked.has(opt.value);
        opt.disabled = taken;
        opt.textContent = taken ? opt.dataset.baseLabel + " (Booked)" : opt.dataset.baseLabel;
        if (!taken) openCount++;
      }
      if (slotSelect.selectedOptions[0] && slotSelect.selectedOptions[0].disabled) {
        for (let i = 0; i < slotSelect.options.length; i++) {
          if (!slotSelect.options[i].disabled) { slotSelect.value = slotSelect.options[i].value; break; }
        }
      }
      if (slotHint) {
        slotHint.textContent = openCount === 0
          ? "All slots are booked on this date. Pick another date."
          : openCount + " of " + slotSelect.options.length + " slots open on " + dateInput.value + ".";
      }
    } catch (err) {
      if (slotHint) slotHint.textContent = "";
    }
  }
  if (dateInput && slotSelect && serviceIdInput) {
    dateInput.addEventListener("change", refreshSlots);
    refreshSlots();
  }

  document.querySelectorAll(".ajax-urgent-reply-form").forEach(function (form) {
    form.addEventListener("submit", async function (e) {
      e.preventDefault();
      const msgInput = form.querySelector('input[name="message"]');
      const errBox = form.querySelector(".err");
      const btn = form.querySelector('button[type="submit"]');
      if (msgInput.value.trim().length < 3) {
        errBox.textContent = "Please write at least 3 characters.";
        msgInput.setAttribute("aria-invalid", "true");
        msgInput.focus();
        return;
      }
      errBox.textContent = "";
      msgInput.setAttribute("aria-invalid", "false");
      setButtonLoading(btn, true);

      try {
        const res = await fetch("api/urgent_reply.php", {
          method: "POST",
          headers: { "X-CSRF-Token": csrfToken, Accept: "application/json" },
          body: new FormData(form),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data.error || "Could not send offer.", "danger");
          if (data.redirect) setTimeout(function () { window.location.href = data.redirect; }, 900);
          return;
        }
        const cardBody = form.closest("article > div:last-child");
        const list = cardBody.querySelector(".reply-list");
        const item = document.createElement("div");
        item.className = "reply";
        const quoteBadge = data.offer_price ? ' <span class="price">৳' + data.offer_price + "</span>" : "";
        item.innerHTML = "<b>" + data.author + "</b>" + quoteBadge + " — " + data.message;
        list.appendChild(item);

        const pill = cardBody.querySelector(".reply-count");
        if (pill) pill.textContent = data.count + (data.count === 1 ? " offer" : " offers");
        form.reset();
        showToast("Urgent offer sent!", "success");
      } catch (err) {
        showToast("Network error while sending offer.", "danger");
      } finally {
        setButtonLoading(btn, false);
      }
    });
  });

  document.querySelectorAll(".ajax-toggle-status").forEach(function (btn) {
    btn.addEventListener("click", async function () {
      const serviceId = btn.dataset.serviceId;
      if (!serviceId) return;
      setButtonLoading(btn, true);
      try {
        const fd = new FormData();
        fd.append("service_id", serviceId);
        const res = await fetch("api/toggle_service_status.php", {
          method: "POST",
          headers: { "X-CSRF-Token": csrfToken, Accept: "application/json" },
          body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data.error || "Unable to update status.", "danger");
          return;
        }
        const badge = btn.closest("tr")?.querySelector(".status-badge");
        if (badge) {
          badge.className = "badge status-badge b-" + data.status;
          badge.textContent = data.status;
        }
        btn.dataset.originalHtml = data.status === "available" ? "Set Busy" : "Set Available";
        showToast("Service marked as " + data.status + ".", "success");
      } catch (err) {
        showToast("Network error while updating status.", "danger");
      } finally {
        setButtonLoading(btn, false);
      }
    });
  });

  document.querySelectorAll("form[data-validate]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      let firstInvalid = null;
      form.querySelectorAll("[required]").forEach(function (field) {
        const err = field.closest(".field")?.querySelector(".err");
        const val = field.value.trim();
        let msg = "";
        if (val === "") msg = "This field is required.";
        else if (field.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) msg = "Enter a valid email address.";
        else if (field.minLength > 0 && val.length < field.minLength) msg = "Must be at least " + field.minLength + " characters.";

        field.setAttribute("aria-invalid", msg ? "true" : "false");
        if (err) err.textContent = msg;
        if (msg && !firstInvalid) firstInvalid = field;
      });
      if (firstInvalid) { e.preventDefault(); firstInvalid.focus(); }
    });
  });
});
