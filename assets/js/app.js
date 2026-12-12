/* ============================================================
   CareerHub – shared front-end helpers (AJAX + SweetAlert2)
   ============================================================ */
const CP = {
  csrf() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.content : "";
  },
  toast(icon, title) {
    const map = {
      success: "success",
      error: "error",
      warning: "warning",
      info: "info",
    };
    Swal.fire({
      toast: true,
      position: "top-end",
      icon: map[icon] || "info",
      title: title,
      showConfirmButton: false,
      timer: 3200,
      timerProgressBar: true,
    });
  },
  alert(icon, title, text = "") {
    return Swal.fire({ icon, title, text, confirmButtonColor: "#4f46e5" });
  },
  async confirm(text, title = "Are you sure?", confirmText = "Yes, continue") {
    const r = await Swal.fire({
      title,
      text,
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#dc3545",
      cancelButtonColor: "#6c757d",
      confirmButtonText: confirmText,
      cancelButtonText: "Cancel",
      reverseButtons: true,
    });
    return r.isConfirmed;
  },
  loading(title = "Please wait...") {
    Swal.fire({
      title,
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading(),
    });
  },
  async request(url, formData) {
    formData.append("csrf", CP.csrf());
    const res = await fetch(url, {
      method: "POST",
      body: formData,
      headers: { "X-Requested-With": "XMLHttpRequest" },
    });
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (err) {
      throw new Error("Unexpected server response:\n" + text.substring(0, 400));
    }
  },
};

/* ---------- handle a JSON response ---------- */
function cpHandle(data, form) {
  if (data.status === "success") {
    Swal.fire({
      icon: "success",
      title: "Success",
      text: data.message,
      confirmButtonColor: "#4f46e5",
      timer: data.redirect || data.reload ? 1400 : undefined,
      timerProgressBar: true,
    }).then(() => {
      if (data.redirect) {
        window.location.href = data.redirect;
        return;
      }
      if (data.reload) {
        window.location.reload();
        return;
      }
      if (form && form.dataset.reset === "yes") form.reset();
      if (form) {
        const modalEl = form.closest(".modal");
        if (modalEl) bootstrap.Modal.getInstance(modalEl)?.hide();
      }
    });
  } else {
    Swal.fire({
      icon: "error",
      title: "Oops",
      text: data.message,
      confirmButtonColor: "#4f46e5",
    });
  }
}

/* ---------- any <form class="ajax-form"> ---------- */
document.addEventListener("submit", async function (ev) {
  const form = ev.target;
  if (!form.classList.contains("ajax-form")) return;
  ev.preventDefault();

  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    return;
  }
  if (form.dataset.confirm && !(await CP.confirm(form.dataset.confirm))) return;

  const btn = form.querySelector('[type="submit"]');
  const old = btn ? btn.innerHTML : "";
  if (btn) {
    btn.disabled = true;
    btn.innerHTML =
      '<i class="fa-solid fa-circle-notch fa-spin me-2"></i>Processing...';
  }

  try {
    const data = await CP.request(form.action, new FormData(form));
    cpHandle(data, form);
  } catch (err) {
    Swal.fire({
      icon: "error",
      title: "Request failed",
      text: err.message,
      confirmButtonColor: "#4f46e5",
    });
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = old;
    }
    form.classList.remove("was-validated");
  }
});

/* ---------- any element with data-action ----------
   <button data-action="URL" data-payload='{"id":3}' data-confirm="Delete?">      */
document.addEventListener("click", async function (ev) {
  const el = ev.target.closest("[data-action]");
  if (!el) return;
  ev.preventDefault();

  if (el.dataset.confirm && !(await CP.confirm(el.dataset.confirm))) return;

  const fd = new FormData();
  if (el.dataset.payload) {
    const obj = JSON.parse(el.dataset.payload);
    Object.keys(obj).forEach((k) => fd.append(k, obj[k]));
  }
  el.disabled = true;
  CP.loading();
  try {
    const data = await CP.request(el.dataset.action, fd);
    Swal.close();
    if (data.status === "success" && data.reload !== false) data.reload = true;
    cpHandle(data, null);
  } catch (err) {
    Swal.close();
    Swal.fire({
      icon: "error",
      title: "Request failed",
      text: err.message,
      confirmButtonColor: "#4f46e5",
    });
  } finally {
    el.disabled = false;
  }
});

/* ---------- logout confirmation ---------- */
document.addEventListener("click", async function (ev) {
  const link = ev.target.closest("[data-logout]");
  if (!link) return;
  ev.preventDefault();
  if (
    await CP.confirm(
      "You will be logged out of your account.",
      "Logout?",
      "Yes, logout",
    )
  ) {
    window.location.href = link.href;
  }
});

/* ---------- sidebar (mobile) ---------- */
document.addEventListener("DOMContentLoaded", function () {
  const sb = document.getElementById("appSidebar");
  const bd = document.getElementById("sidebarBackdrop");
  const open = () => {
    sb?.classList.add("open");
    bd?.classList.add("show");
  };
  const close = () => {
    sb?.classList.remove("open");
    bd?.classList.remove("show");
  };
  document.getElementById("sidebarToggle")?.addEventListener("click", open);
  document.getElementById("sidebarClose")?.addEventListener("click", close);
  bd?.addEventListener("click", close);

  /* live phone input – digits only, max 10 */
  document.querySelectorAll("input[data-phone]").forEach((inp) => {
    inp.addEventListener("input", () => {
      inp.value = inp.value.replace(/\D/g, "").slice(0, 10);
    });
  });

  /* image preview */
  document.querySelectorAll("input[data-preview]").forEach((inp) => {
    inp.addEventListener("change", () => {
      const target = document.querySelector(inp.dataset.preview);
      if (target && inp.files[0])
        target.src = URL.createObjectURL(inp.files[0]);
    });
  });

  /* live search & instant dropdown filter for all search/filter forms */
  const filterForms = Array.from(
    document.querySelectorAll('form.card[method="get"]'),
  );
  filterForms.forEach((form, idx) => {
    let timer = null;
    let controller = null;

    const getResultSiblings = (f) => {
      const nodes = [];
      let cur = f.nextSibling;
      while (cur) {
        if (
          !(cur.nodeType === Node.ELEMENT_NODE && cur.classList.contains("modal"))
        ) {
          nodes.push(cur);
        }
        cur = cur.nextSibling;
      }
      return nodes;
    };

    const runLiveSearch = async () => {
      const params = new URLSearchParams(new FormData(form));
      params.delete("page");
      const base = form.getAttribute("action") || window.location.pathname;
      const qs = params.toString();
      const url = qs ? base + "?" + qs : base;

      if (controller) controller.abort();
      controller = new AbortController();

      const currentNodes = getResultSiblings(form);
      currentNodes.forEach((n) => {
        if (n.nodeType === Node.ELEMENT_NODE) n.style.opacity = "0.6";
      });

      try {
        const res = await fetch(url, {
          signal: controller.signal,
          headers: { "X-Requested-With": "XMLHttpRequest" },
        });
        if (res.redirected) {
          window.location.href = res.url;
          return;
        }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, "text/html");
        const newForm = doc.querySelectorAll('form.card[method="get"]')[idx];
        if (!newForm) {
          window.location.href = url;
          return;
        }

        const parent = form.parentElement;
        const firstModal = Array.from(parent.children).find(
          (el) => el !== form && el.classList.contains("modal"),
        );
        getResultSiblings(form).forEach((n) => n.remove());
        getResultSiblings(newForm).forEach((n) => {
          parent.insertBefore(document.importNode(n, true), firstModal || null);
        });

        /* Keep any Export CSV href and top count label in sync */
        const newExport = newForm.querySelector('a[href*="export.php"]');
        const oldExport = form.querySelector('a[href*="export.php"]');
        if (newExport && oldExport) {
          oldExport.href = newExport.href;
        }
        if (
          form.previousElementSibling?.matches("p.meta") &&
          newForm.previousElementSibling?.matches("p.meta")
        ) {
          form.previousElementSibling.textContent =
            newForm.previousElementSibling.textContent;
        }

        window.history.replaceState(null, "", url);
      } catch (err) {
        if (err.name === "AbortError") return;
        currentNodes.forEach((n) => {
          if (n.nodeType === Node.ELEMENT_NODE) n.style.opacity = "";
        });
      }
    };

    form.addEventListener("submit", (ev) => {
      ev.preventDefault();
      clearTimeout(timer);
      runLiveSearch();
    });

    form.querySelectorAll("input, select").forEach((el) => {
      if (el.tagName === "SELECT" || el.type === "date") {
        el.addEventListener("change", () => {
          clearTimeout(timer);
          runLiveSearch();
        });
      } else {
        el.addEventListener("input", () => {
          clearTimeout(timer);
          timer = setTimeout(runLiveSearch, 220);
        });
      }
    });
  });

  /* auto-submit fallback for any selects outside live-search filter forms */
  document.querySelectorAll("[data-autosubmit]").forEach((el) => {
    if (!el.closest('form.card[method="get"]')) {
      el.addEventListener("change", () => el.form.submit());
    }
  });
});

/* ---------- load HTML into a modal via AJAX ---------- */
async function cpLoadModal(url, payload, modalId, bodyId) {
  const body = document.getElementById(bodyId);
  body.innerHTML =
    '<div class="text-center py-5"><i class="fa-solid fa-circle-notch fa-spin fa-2x text-brand"></i></div>';
  new bootstrap.Modal(document.getElementById(modalId)).show();
  const fd = new FormData();
  Object.keys(payload).forEach((k) => fd.append(k, payload[k]));
  try {
    const data = await CP.request(url, fd);
    body.innerHTML =
      data.status === "success"
        ? data.html
        : '<div class="alert alert-danger mb-0">' + data.message + "</div>";
  } catch (e) {
    body.innerHTML =
      '<div class="alert alert-danger mb-0">' + e.message + "</div>";
  }
}
