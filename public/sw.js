/* /pwa_consultant/sw.js */
const VERSION = "v1.4.0";
const STATIC_CACHE = `static-${VERSION}`;

self.addEventListener("install", (event) => {
    self.skipWaiting();
});

self.addEventListener("activate", (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(
            keys
                .filter((k) => k !== STATIC_CACHE)
                .map((k) => caches.delete(k))
        );
        await self.clients.claim();
    })());
});

function isGET(req) {
    return req.method === "GET";
}

function isStaticAsset(url) {
    return (
        url.pathname.startsWith("/pwa_consultant/assets/") ||
        url.pathname.endsWith(".css") ||
        url.pathname.endsWith(".js") ||
        url.pathname.endsWith(".png") ||
        url.pathname.endsWith(".jpg") ||
        url.pathname.endsWith(".jpeg") ||
        url.pathname.endsWith(".svg") ||
        url.pathname.endsWith(".webp") ||
        url.pathname.endsWith(".woff2") ||
        url.pathname.endsWith(".woff") ||
        url.pathname.endsWith(".ttf") ||
        url.pathname.endsWith(".webmanifest")
    );
}

// Asset "immuable" : son URL porte une version (?v=mtime) qui change à chaque
// déploiement → on peut le servir depuis le cache SANS jamais le re-télécharger
// (contrairement au stale-while-revalidate qui re-fetchait à chaque visite).
function isVersionedAsset(url) {
    return url.searchParams.has("v");
}

self.addEventListener("fetch", (event) => {
    const req = event.request;
    if (!isGET(req)) return;

    const url = new URL(req.url);

    const isSameOrigin = url.origin === self.location.origin;
    const isGoogleFonts = url.origin.includes("fonts.googleapis.com") || url.origin.includes("fonts.gstatic.com");

    // 1) Stale-while-revalidate dla statycznych assetów : on sert le
    //    cache tout de suite MAIS on re-télécharge en arrière-plan → une
    //    mise à jour CSS/JS arrive au rechargement suivant (le cache-first
    //    pur gardait les anciens styles pour toujours).
    if (isSameOrigin && isStaticAsset(url)) {
        // a) Asset versionné (?v=…) → CACHE-FIRST immuable : servi depuis le
        //    cache sans re-fetch. La nouvelle version arrive via une nouvelle
        //    URL (?v change) au déploiement → aucune bande passante gaspillée
        //    sur les gros bundles (app.css ~332 Ko, app.js ~172 Ko) à chaque
        //    navigation.
        if (isVersionedAsset(url)) {
            event.respondWith((async () => {
                const cache = await caches.open(STATIC_CACHE);
                const cached = await cache.match(req);
                if (cached) return cached;
                const res = await fetch(req);
                if (res && res.status === 200) cache.put(req, res.clone());
                return res;
            })());
            return;
        }

        // b) Asset non versionné → stale-while-revalidate (sert vite, met à jour
        //    au chargement suivant).
        event.respondWith((async () => {
            const cache = await caches.open(STATIC_CACHE);
            const cached = await cache.match(req);
            const refresh = fetch(req).then((res) => {
                if (res && res.status === 200) cache.put(req, res.clone());
                return res;
            }).catch(() => cached);
            return cached || refresh;
        })());
        return;
    }

    // 2) Fonty — runtime cache
    if (isGoogleFonts) {
        event.respondWith((async () => {
            const cached = await caches.match(req);
            if (cached) return cached;
            const res = await fetch(req);
            const cache = await caches.open(STATIC_CACHE);
            cache.put(req, res.clone());
            return res;
        })());
        return;
    }

    // 3) HTML et API sont toujours lus depuis le réseau. Ne jamais les placer
    //    dans Cache Storage : ils peuvent contenir des données d'un utilisateur.
    event.respondWith((async () => {
        try {
            return await fetch(req);
        } catch (e) {
            if (req.mode === "navigate") {
                return Response.redirect("/pwa_consultant/offline.html", 302);
            }
            throw e;
        }
    })());
});


