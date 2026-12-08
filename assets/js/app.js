/**
 * AI FreelanceHub — Shared UI Utilities & Interactive Controllers
 */

(function () {
  function hydrateAvatars() {
    if (!window.AIHubData) return;
    document.querySelectorAll("img[data-avatar]").forEach((img) => {
      const key = img.getAttribute("data-avatar");
      if (window.AIHubData.avatars[key]) {
        img.src = window.AIHubData.avatars[key];
      }
    });
  }

  function showToast(message) {
    let container = document.getElementById("toast-container");
    if (!container) {
      container = document.createElement("div");
      container.id = "toast-container";
      container.className = "toast-container";
      document.body.appendChild(container);
    }
    const toast = document.createElement("div");
    toast.className = "toast";
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = "0";
      toast.style.transition = "opacity 0.25s ease";
      setTimeout(() => toast.remove(), 260);
    }, 3000);
  }

  function initModals() {
    document.querySelectorAll("[data-modal-open]").forEach((trigger) => {
      trigger.addEventListener("click", (e) => {
        e.preventDefault();
        const id = trigger.getAttribute("data-modal-open");
        const modal = document.getElementById(id);
        if (modal) modal.classList.add("open");
      });
    });

    document.querySelectorAll("[data-modal-close]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const modal = btn.closest(".modal-backdrop");
        if (modal) modal.classList.remove("open");
      });
    });

    document.querySelectorAll(".modal-backdrop").forEach((backdrop) => {
      backdrop.addEventListener("click", (e) => {
        if (e.target === backdrop) backdrop.classList.remove("open");
      });
    });
  }

  function initNavigationAndSwitchers() {
    const navToggle = document.getElementById("nav-toggle");
    const navLinks = document.getElementById("nav-links");
    if (navToggle && navLinks) {
      navToggle.addEventListener("click", () => {
        navLinks.classList.toggle("open");
      });
    }

    const sidebarToggle = document.getElementById("sidebar-toggle");
    const sidebar = document.getElementById("workspace-sidebar");
    if (sidebarToggle && sidebar) {
      sidebarToggle.addEventListener("click", () => {
        sidebar.classList.toggle("open");
      });
    }

    document.querySelectorAll("[data-switcher-toggle]").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const menu = btn.parentElement.querySelector(".switcher-dropdown");
        if (menu) menu.classList.toggle("open");
      });
    });

    document.addEventListener("click", () => {
      document.querySelectorAll(".switcher-dropdown.open").forEach((m) => m.classList.remove("open"));
    });
  }

  function renderAreaChart(containerId, values, labels) {
    const el = document.getElementById(containerId);
    if (!el) return;

    const width = 620;
    const height = 190;
    const padL = 38;
    const padR = 16;
    const padT = 14;
    const padB = 28;
    const maxVal = 9;
    const plotW = width - padL - padR;
    const plotH = height - padT - padB;

    const coords = values.map((v, i) => {
      const x = padL + (i / (values.length - 1)) * plotW;
      const y = padT + (1 - v / maxVal) * plotH;
      return { x, y, v };
    });

    const linePath = coords.map((p, i) => `${i === 0 ? "M" : "L"} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join(" ");
    const areaPath = `${linePath} L ${coords[coords.length - 1].x.toFixed(1)} ${(padT + plotH).toFixed(1)} L ${coords[0].x.toFixed(1)} ${(padT + plotH).toFixed(1)} Z`;

    const yTicks = [0, 3, 6, 9];
    const gridLines = yTicks.map((tick) => {
      const y = padT + (1 - tick / maxVal) * plotH;
      return `
        <line x1="${padL}" y1="${y}" x2="${width - padR}" y2="${y}" stroke="#f1f5f9" stroke-width="1"/>
        <text x="4" y="${y + 4}" font-size="11" fill="#94a3b8" font-family="Inter, sans-serif">$${tick === 0 ? "0" : tick + "k"}</text>
      `;
    }).join("");

    const xLabels = labels.map((lbl, i) => {
      const x = padL + (i / (labels.length - 1)) * plotW;
      return `<text x="${x}" y="${height - 6}" text-anchor="middle" font-size="11" fill="#94a3b8" font-family="Inter, sans-serif">${lbl}</text>`;
    }).join("");

    const gradId = `areaGrad_${containerId}`;
    el.innerHTML = `
      <svg viewBox="0 0 ${width} ${height}" width="100%" height="100%" preserveAspectRatio="none">
        <defs>
          <linearGradient id="${gradId}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#2563eb" stop-opacity="0.22"/>
            <stop offset="100%" stop-color="#2563eb" stop-opacity="0.01"/>
          </linearGradient>
        </defs>
        ${gridLines}
        <path d="${areaPath}" fill="url(#${gradId})"/>
        <path d="${linePath}" fill="none" stroke="#2563eb" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        ${xLabels}
      </svg>
    `;
  }

  function getSavedProjects() {
    try {
      return JSON.parse(localStorage.getItem("aihub_saved_projects") || "[]");
    } catch {
      return [];
    }
  }

  function toggleSavedProject(projectId) {
    const saved = getSavedProjects();
    const idx = saved.indexOf(projectId);
    if (idx >= 0) {
      saved.splice(idx, 1);
      showToast("Removed from saved projects");
    } else {
      saved.push(projectId);
      showToast("Project saved to your bookmarks");
    }
    localStorage.setItem("aihub_saved_projects", JSON.stringify(saved));
    return saved.includes(projectId);
  }

  function getCurrentUser() {
    try {
      return JSON.parse(localStorage.getItem("aihub_user") || "null");
    } catch {
      return null;
    }
  }

  function makeUserAvatar(name) {
    const parts = (name || "U").trim().split(/\s+/);
    const initials = ((parts[0]?.[0] || "") + (parts[1]?.[0] || "")).toUpperCase() || "U";
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" rx="40" fill="#2563eb"/><text x="40" y="48" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-size="24" font-weight="700" fill="#ffffff">${initials}</text></svg>`;
    return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`;
  }

  function hydrateCurrentUser() {
    const user = getCurrentUser();
    if (!user || !user.name) return;

    const firstName = user.name.trim().split(/\s+/)[0];
    const avatarUrl = user.avatarDataUrl || makeUserAvatar(user.name);

    document.querySelectorAll(".sidebar-user strong, #ws-user").forEach((el) => {
      el.textContent = user.name;
    });
    document.querySelectorAll(".sidebar-user img, .topbar-right img").forEach((img) => {
      img.src = avatarUrl;
      img.alt = user.name;
    });

    const dashH1 = document.querySelector(".workspace-header h1");
    if (dashH1) {
      if (dashH1.textContent.startsWith("Good morning,")) {
        dashH1.textContent = `Good morning, ${firstName}`;
      } else if (dashH1.textContent.startsWith("Let's build something great,")) {
        dashH1.textContent = `Let's build something great, ${firstName}`;
      }
    }

    const isProfilePage = window.location.pathname.endsWith("freelancer-profile.html");
    const hasExplicitId = new URLSearchParams(window.location.search).has("id");
    if (isProfilePage && !hasExplicitId) {
      const profName = document.getElementById("prof-name");
      const crumbName = document.getElementById("crumb-name");
      const profAvatar = document.getElementById("prof-avatar");
      const profMeta = document.getElementById("prof-meta");
      if (profName) profName.textContent = user.name;
      if (crumbName) crumbName.textContent = user.name;
      if (profAvatar) {
        profAvatar.src = avatarUrl;
        profAvatar.alt = user.name;
      }
      if (profMeta && user.email) {
        profMeta.textContent = `${user.email} · English`;
      }
    }
  }

  window.AIHubUI = {
    hydrateAvatars,
    hydrateCurrentUser,
    getCurrentUser,
    showToast,
    renderAreaChart,
    getSavedProjects,
    toggleSavedProject
  };

  document.addEventListener("DOMContentLoaded", () => {
    hydrateAvatars();
    hydrateCurrentUser();
    initModals();
    initNavigationAndSwitchers();
  });
})();
