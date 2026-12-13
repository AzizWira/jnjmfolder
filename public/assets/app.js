const csrf = document.querySelector('meta[name="csrf-token"]').content;
const statusLabels = {
    have: "Have",
    want: "Want",
    otw: "On the Way",
    wont_collect: "Won’t Collect",
};
const statusIcons = {
    have: "owned",
    want: "wishlist",
    otw: "truck",
    wont_collect: "skip",
};
const detailDialog = document.getElementById("detail-dialog");
let detailState = null;
let detailItem = null;
let detailSignedIn = false;
let navigationController;
let detailController;
let toastTimer;
let signoutForm = null;
let deleteForm = null;
let archiveForm = null;
let draftForm = null;
let detailIds = [];
let detailId = null;

function closeDialog(dialog) {
    if (!dialog.open || dialog.classList.contains("is-closing")) return;
    if (dialog === detailDialog) detailController?.abort();
    if (matchMedia("(prefers-reduced-motion: reduce)").matches) {
        dialog.close();
        return;
    }
    dialog.classList.add("is-closing");
    const animation = dialog.animate(
        [
            { opacity: 1, transform: "translateY(0) scale(1)" },
            { opacity: 0, transform: "translateY(12px) scale(0.98)" },
        ],
        { duration: 160, easing: "ease-in", fill: "forwards" },
    );
    animation.finished.finally(() => {
        dialog.close();
        animation.cancel();
        dialog.classList.remove("is-closing");
    });
}

function stepDetail(direction) {
    if (detailIds.length < 2) return;
    const index = detailIds.indexOf(detailId);
    const nextIndex = (index + direction + detailIds.length) % detailIds.length;
    openDetail(detailIds[nextIndex], true);
}

function escapeHtml(value) {
    const node = document.createElement("span");
    node.textContent = value ?? "";
    return node.innerHTML.replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}

function icon(name) {
    return `<span class="illustrated-icon icon-${name}" aria-hidden="true"></span>`;
}

function toast(message) {
    const node = document.getElementById("toast");
    node.textContent = message;
    node.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        node.hidden = true;
    }, 4500);
}

function syncThemeSwitches() {
    document.querySelectorAll(".theme-switch").forEach((button) => {
        button.setAttribute(
            "aria-checked",
            String(document.documentElement.dataset.theme === "dark"),
        );
    });
    document.querySelector('meta[name="theme-color"]').content =
        document.documentElement.dataset.theme === "dark"
            ? "#202731"
            : "#F5F5F3";
}

async function navigate(url, push = true) {
    navigationController?.abort();
    navigationController = new AbortController();
    document.getElementById("main").setAttribute("aria-busy", "true");
    try {
        const response = await fetch(url, {
            signal: navigationController.signal,
            headers: { "X-Requested-With": "XMLHttpRequest" },
        });
        if (!response.ok) throw new Error("Page unavailable");
        const html = new DOMParser().parseFromString(
            await response.text(),
            "text/html",
        );
        const main = html.getElementById("main");
        if (!main) throw new Error("Missing page");
        document.getElementById("main").replaceWith(main);
        document.title = html.title;
        const destination = new URL(response.url);
        if (push)
            history.pushState(
                {},
                "",
                destination.pathname + destination.search,
            );
        document
            .querySelectorAll("[data-route]")
            .forEach((link) =>
                link.classList.toggle(
                    "active",
                    link.dataset.route === destination.pathname,
                ),
            );
        window.scrollTo({ top: 0, behavior: "instant" });
        main.focus({ preventScroll: true });
        syncThemeSwitches();
        document.dispatchEvent(new Event('jnjm:navigated'));
    } catch (error) {
        if (error.name !== "AbortError")
            toast(
                "This page could not be opened. Try again or check your connection.",
            );
    } finally {
        document.getElementById("main").removeAttribute("aria-busy");
    }
}

async function saveState(id, values) {
    const response = await fetch(`/items/${id}/state`, {
        method: "PATCH",
        headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-TOKEN": csrf,
        },
        body: JSON.stringify(values),
    });
    if (response.status === 401 || response.status === 419) {
        location.href = "/login";
        return null;
    }
    if (!response.ok)
        throw new Error("Your collection status could not be saved. Please try again.");
    const state = await response.json();
    syncCard(id, state);
    return state;
}

function syncCard(id, state) {
    const card = document.querySelector(`[data-card="${id}"]`);
    if (!card) return;
    const badge = card.querySelector(".card-status");
    badge.textContent = statusLabels[state.status] || "";
    badge.hidden = !state.status;
    const favorite = card.querySelector("[data-favorite]");
    favorite.classList.toggle("is-favorite", state.favorite);
    favorite.setAttribute("aria-pressed", String(state.favorite));
}

function renderDetail() {
    const item = detailItem;
    const state = detailState || { status: null, favorite: false };
    const fields = [
        ["Member", item.member],
        ["Era / Album / Event", item.era],
        ["Item category", item.category],
        ["Benefit type", item.benefit],
    ];
    document.getElementById("detail-content").innerHTML =
        `<div class="detail-body"><div><img class="detail-image" src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}"></div><div class="detail-info"><p class="eyebrow">A LITTLE KEEPSAKE</p><h2 id="detail-title">${escapeHtml(item.title)}</h2><dl class="detail-meta">${fields.map(([label, value]) => `<div><dt>${label}</dt><dd>${escapeHtml(value)}</dd></div>`).join("")}</dl><p class="detail-description">${escapeHtml(item.description)}</p><p class="collection-label">COLLECTION STATUS</p>${
            detailSignedIn
                ? `<div class="state-options"><button class="state-option" data-set-status="" aria-pressed="${!state.status}">Untracked</button>${Object.entries(
                      statusLabels,
                  )
                      .map(
                          ([value, label]) =>
                              `<button class="state-option" data-set-status="${value}" aria-pressed="${state.status === value}">${icon(statusIcons[value])}${label}</button>`,
                      )
                      .join(
                          "",
                      )}<button class="state-option favorite-state" data-detail-favorite aria-pressed="${state.favorite}">${icon("heart")}Favorite</button></div>`
                : '<p class="small-copy">Sign in to mark your collection and keep your favorites.</p><a class="button" href="/login">Sign in to start your folder</a>'
        }</div></div>`;
}

async function openDetail(id, keepSequence = false) {
    detailController?.abort();
    detailController = new AbortController();
    detailId = Number(id);
    if (!keepSequence) {
        const catalog = document.querySelector("[data-detail-ids]");
        detailIds = catalog
            ? JSON.parse(catalog.dataset.detailIds)
            : [detailId];
        if (!detailIds.includes(detailId)) detailIds = [detailId];
    }
    const content = document.getElementById("detail-content");
    if (!detailDialog.open) {
        content.innerHTML =
            '<p class="detail-placeholder" role="status">Opening your little keepsake…</p>';
        detailDialog.showModal();
    }
    content.setAttribute("aria-busy", "true");
    document.getElementById("detail-counter").textContent =
        `${detailIds.indexOf(detailId) + 1} / ${detailIds.length}`;
    document.querySelectorAll("[data-detail-step]").forEach((button) => {
        button.disabled = detailIds.length < 2;
    });
    try {
        const response = await fetch(`/items/${id}`, {
            signal: detailController.signal,
            headers: { Accept: "application/json" },
        });
        if (!response.ok)
            throw new Error("This item could not be opened. Please try again shortly.");
        const data = await response.json();
        detailItem = data.item;
        detailState = data.state;
        detailSignedIn = data.signedIn;
        renderDetail();
        content.removeAttribute("aria-busy");
    } catch (error) {
        if (error.name === "AbortError") return;
        content.removeAttribute("aria-busy");
        content.innerHTML =
            '<p class="detail-placeholder">This item is unavailable. You can continue to the next one.</p>';
        toast(error.message);
    }
}

document.addEventListener("click", async (event) => {
    const target = event.target.closest("button,a");
    if (!target) return;
    if (
        target.matches("[data-nav]") &&
        !event.metaKey &&
        !event.ctrlKey &&
        !event.shiftKey &&
        event.button === 0
    ) {
        event.preventDefault();
        await navigate(target.href);
    }
    if (target.matches(".theme-switch")) {
        const theme =
            document.documentElement.dataset.theme === "dark"
                ? "light"
                : "dark";
        document.documentElement.dataset.theme = theme;
        try {
            localStorage.setItem("jnjm-theme", theme);
        } catch (_) {
            /* Browser storage can be disabled. */
        }
        syncThemeSwitches();
    }
    if (target.matches("[data-item]")) await openDetail(target.dataset.item);
    if (target.matches("[data-close]")) closeDialog(target.closest("dialog"));
    if (target.matches("[data-detail-step]"))
        stepDetail(Number(target.dataset.detailStep));
    if (target.matches(".filter-toggle")) {
        const options = document.getElementById("filter-options");
        options.hidden = !options.hidden;
        target.setAttribute("aria-expanded", String(!options.hidden));
    }
    if (target.matches("[data-favorite]")) {
        target.disabled = true;
        try {
            await saveState(target.dataset.favorite, {
                favorite: target.getAttribute("aria-pressed") !== "true",
            });
            if (location.pathname === "/my-folder") {
                const scrollPosition = window.scrollY;
                await navigate(location.href, false);
                window.scrollTo({ top: scrollPosition, behavior: "instant" });
            }
        } catch (error) {
            toast(error.message);
        } finally {
            target.disabled = false;
        }
    }
    if (target.matches("[data-set-status],[data-detail-favorite]")) {
        if (
            document
                .getElementById("detail-content")
                .getAttribute("aria-busy") === "true"
        )
            return;
        const itemId = detailItem.id;
        const buttons = [...document.querySelectorAll(".state-option")];
        buttons.forEach((button) => {
            button.disabled = true;
        });
        try {
            const values = target.matches("[data-detail-favorite]")
                ? { favorite: !detailState?.favorite }
                : { status: target.dataset.setStatus || null };
            const state = await saveState(itemId, values);
            if (state && detailId === itemId && detailDialog.open) {
                detailState = state;
                renderDetail();
                toast("Saved to your little folder.");
            }
        } catch (error) {
            toast(error.message);
        } finally {
            buttons.forEach((button) => {
                button.disabled = false;
            });
        }
    }
    if (target.id === "open-reset")
        document.getElementById("confirm-dialog").showModal();
    if (target.id === "confirm-reset")
        document.getElementById("reset-folder-form").requestSubmit();
    if (target.id === "confirm-signout" && signoutForm?.isConnected) {
        target.disabled = true;
        signoutForm.submit();
    }
    if (target.id === "confirm-delete" && deleteForm?.isConnected) {
        target.disabled = true;
        deleteForm.submit();
    }
    if (target.id === "confirm-archive" && archiveForm?.isConnected) {
        target.disabled = true;
        archiveForm.submit();
    }
    if (target.id === "confirm-draft-delete" && draftForm?.isConnected) {
        target.disabled = true;
        draftForm.submit();
    }
    if (target.matches("[data-install]")) await installApp();
});

document.addEventListener("submit", (event) => {
    const form = event.target;
    if (form.matches("[data-confirm-draft]")) {
        event.preventDefault();
        draftForm = form;
        document.getElementById("draft-delete-name").textContent = form.dataset.itemTitle;
        document.getElementById("confirm-draft-delete").disabled = false;
        document.getElementById("draft-delete-dialog").showModal();
    }
    if (form.matches("[data-confirm-signout]")) {
        event.preventDefault();
        signoutForm = form;
        document.getElementById("signout-dialog").showModal();
    }
    if (form.matches("[data-confirm-delete]")) {
        event.preventDefault();
        deleteForm = form;
        document.getElementById("delete-item-name").textContent = form.dataset.itemTitle || "This item";
        document.getElementById("confirm-delete").disabled = false;
        document.getElementById("delete-dialog").showModal();
    }
    if (form.matches("[data-confirm-archive]")) {
        event.preventDefault();
        archiveForm = form;
        document.getElementById("archive-item-name").textContent = form.dataset.itemTitle || "This item";
        document.getElementById("confirm-archive").disabled = false;
        document.getElementById("archive-dialog").showModal();
    }
    if (form.matches("[data-filter-form]")) {
        event.preventDefault();
        const params = new URLSearchParams(new FormData(form));
        for (const [key, value] of [...params]) if (!value) params.delete(key);
        navigate(form.action + "?" + params.toString());
    }
});

document.addEventListener("change", (event) => {
    if (event.target.id === "photo-upload" && event.target.files[0]) {
        const preview = document.getElementById("upload-preview");
        if (preview.dataset.objectUrl)
            URL.revokeObjectURL(preview.dataset.objectUrl);
        preview.src = URL.createObjectURL(event.target.files[0]);
        preview.dataset.objectUrl = preview.src;
        preview.closest('[data-owner-preview]')?.setAttribute('data-owner-preview', preview.src);
    }
});

window.addEventListener("popstate", () => navigate(location.href, false));
document.getElementById("signout-dialog").addEventListener("close", () => {
    signoutForm = null;
});
document.getElementById("delete-dialog").addEventListener("close", () => {
    deleteForm = null;
});
document.getElementById("archive-dialog").addEventListener("close", () => {
    archiveForm = null;
});
document.getElementById("draft-delete-dialog").addEventListener("close", () => {
    draftForm = null;
});
document.addEventListener("keydown", (event) => {
    if (
        !detailDialog.open ||
        event.target.matches("input,textarea,select") ||
        event.altKey ||
        event.ctrlKey ||
        event.metaKey
    )
        return;
    if (event.key === "ArrowLeft" || event.key === "ArrowRight") {
        event.preventDefault();
        stepDetail(event.key === "ArrowLeft" ? -1 : 1);
    }
});
detailDialog.addEventListener("close", () => {
    detailController?.abort();
    if (location.pathname === "/my-folder") navigate(location.href, false);
});
document.querySelectorAll("dialog").forEach((dialog) => {
    dialog.addEventListener("cancel", (event) => {
        event.preventDefault();
        closeDialog(dialog);
    });
    dialog.addEventListener("click", (event) => {
        const rect = dialog.getBoundingClientRect();
        if (
            event.clientX < rect.left ||
            event.clientX > rect.right ||
            event.clientY < rect.top ||
            event.clientY > rect.bottom
        )
            closeDialog(dialog);
    });
});
syncThemeSwitches();

const audio = document.getElementById("background-audio");
const musicToggle = document.getElementById("music-toggle");
if (audio) {
    audio.volume = 0.35;
    musicToggle.addEventListener("click", async () => {
        try {
            if (audio.paused) await audio.play();
            else audio.pause();
        } catch (_) {
            toast(
                "The music could not be played. Check your connection and try again.",
            );
        }
    });
    const syncAudio = () => {
        musicToggle.innerHTML = icon(audio.paused ? "play" : "pause");
        musicToggle.setAttribute(
            "aria-label",
            audio.paused ? "Play music" : "Pause music",
        );
    };
    audio.addEventListener("play", syncAudio);
    audio.addEventListener("pause", syncAudio);
    audio.addEventListener("error", () =>
        toast("The music file is unavailable. Please try again later."),
    );
    document
        .getElementById("music-volume")
        .addEventListener("input", (event) => {
            audio.volume = Number(event.target.value);
        });
}

let deferredInstall;
const offer = document.getElementById("install-offer");
function isStandalone() {
    return (
        matchMedia("(display-mode: standalone)").matches || navigator.standalone
    );
}
window.addEventListener("beforeinstallprompt", (event) => {
    event.preventDefault();
    deferredInstall = event;
    let dismissed = 0;
    try {
        dismissed = Number(localStorage.getItem("jnjm-install-dismissed") || 0);
    } catch (_) {}
    if (!isStandalone() && Date.now() - dismissed > 7 * 86400000)
        offer.hidden = false;
});
async function installApp() {
    if (isStandalone()) {
        toast("JNJM Folder is already running as an installed app.");
        return;
    }
    if (!deferredInstall) {
        document.getElementById("install-guide").showModal();
        return;
    }
    try {
        await deferredInstall.prompt();
        const result = await deferredInstall.userChoice;
        if (result.outcome === "accepted") offer.hidden = true;
        deferredInstall = null;
    } catch (_) {
        document.getElementById("install-guide").showModal();
    }
}
document.getElementById("dismiss-install").addEventListener("click", () => {
    offer.hidden = true;
    try {
        localStorage.setItem("jnjm-install-dismissed", Date.now());
    } catch (_) {}
});
window.addEventListener("appinstalled", () => {
    offer.hidden = true;
    deferredInstall = null;
});
if ("serviceWorker" in navigator)
    navigator.serviceWorker.register("/sw.js").catch(() => {});
