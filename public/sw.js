const CACHE = "jnjm-shell-v23";
const SHELL = [
    "/offline.html",
    "/assets/app.css?v=23",
    "/assets/app.js?v=22",
    "/assets/owner-upload.js?v=22",
    "/assets/local-drafts.js?v=22",
    "/assets/search-select.js?v=22",
    "/assets/illustrations/stationery-icons.png",
    "/assets/illustrations/memory-pattern-v3.png",
];
self.addEventListener("install", (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)));
    self.skipWaiting();
});
self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter(
                            (key) =>
                                key.startsWith("jnjm-shell-") && key !== CACHE,
                        )
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});
self.addEventListener("fetch", (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== "GET" || url.origin !== location.origin) return;
    if (request.mode === "navigate") {
        event.respondWith(
            fetch(request).catch(() => caches.match("/offline.html")),
        );
        return;
    }
    // Personal pages, authentication, collection JSON and uploaded audio never enter the cache.
    if (!url.pathname.startsWith("/assets/")) return;
    event.respondWith(
        caches.match(request).then(
            (cached) =>
                cached ||
                fetch(request).then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches
                            .open(CACHE)
                            .then((cache) => cache.put(request, copy));
                    }
                    return response;
                }),
        ),
    );
});
