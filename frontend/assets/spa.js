(() => {
    const app = document.getElementById("app");
    const frontendIndex = window.location.pathname.indexOf("/frontend/");
    const frontendRoot = frontendIndex === -1
        ? window.location.pathname.replace(/\/[^/]*$/, "")
        : window.location.pathname.slice(0, frontendIndex);
    window.CVER_API_BASE = `${window.location.origin}${frontendRoot}/backend/api/v1`;
    const viewFiles = {
        welcome: "welcome.html",
        login: "login.html",
        signup: "signup.html",
        main: "main.html",
        friends: "friends.html",
        profile: "profile.html",
        maker: "maker.html",
        cv: "cv.html"
    };
    const loadedAssets = [];
    let activeRoute = null;
    let activeId = null;
    let navigationId = 0;
    let lastRoute = "welcome";
    let lastRouteBeforeMaker = "welcome";
    let ignoreNextHashChange = false;
    let makerLeaveConfirmed = false;

    const skeletonMarkup = `
        <div class="spa-skeleton" role="status" aria-label="Loading page">
            <span class="spa-sr-only">Loading CVer...</span>
            <div class="spa-skeleton-navbar">
                <div class="spa-skeleton-line spa-skeleton-short"></div>
                <div class="spa-skeleton-line spa-skeleton-medium"></div>
            </div>
            <div class="spa-skeleton-content">
                <div class="spa-skeleton-line spa-skeleton-hero"></div>
                <div class="spa-skeleton-line spa-skeleton-title"></div>
                <div class="spa-skeleton-line spa-skeleton-wide"></div>
                <div class="spa-skeleton-grid">
                    <div class="spa-skeleton-card"></div>
                    <div class="spa-skeleton-card"></div>
                    <div class="spa-skeleton-card"></div>
                </div>
            </div>
        </div>`;

    const parseHash = (hash) => {
        if (!hash.startsWith("#/")) {
            return { route: "welcome", anchor: hash.slice(1) };
        }

        const routeAndAnchor = hash.slice(2);
        const anchorIndex = routeAndAnchor.indexOf("#");
        const routePart = anchorIndex === -1
            ? routeAndAnchor
            : routeAndAnchor.slice(0, anchorIndex);
        const parts = routePart.split("/");
        return {
            route: parts[0],
            id: parts[1] ? encodeURIComponent(parts[1]) : null,
            anchor: anchorIndex === -1 ? "" : routeAndAnchor.slice(anchorIndex + 1)
        };
    };

    const showError = (error) => {
        console.error("Unable to load the requested CVer view.", error);
        const message = document.createElement("p");
        message.setAttribute("role", "alert");
        message.textContent = "This page could not be loaded. Please try again.";
        app.replaceChildren(message);
        app.setAttribute("aria-busy", "false");
    };

    const appendStylesheets = async (viewDocument, viewUrl, requestId) => {
        const nextStylesheets = Array.from(
            viewDocument.head.querySelectorAll('link[rel~="stylesheet"][href]')
        ).map((stylesheet) => {
            const link = document.createElement("link");
            link.rel = "stylesheet";
            link.href = new URL(stylesheet.getAttribute("href"), viewUrl).href + "?v=2";
            link.dataset.spaAsset = "";
            return link;
        });

        try {
            await Promise.all(nextStylesheets.map((link) => new Promise((resolve, reject) => {
                link.addEventListener("load", resolve, { once: true });
                link.addEventListener("error", () => reject(new Error(`Could not load stylesheet: ${link.href}`)), {
                    once: true
                });
                document.head.append(link);
            })));
        } catch (error) {
            nextStylesheets.forEach((link) => link.remove());
            throw error;
        }

        if (requestId !== navigationId) {
            nextStylesheets.forEach((link) => link.remove());
            return false;
        }

        loadedAssets.forEach((asset) => asset.remove());
        loadedAssets.splice(0, loadedAssets.length, ...nextStylesheets);
        return true;
    };

    const loadViewScripts = async (viewDocument, viewUrl, requestId) => {
        loadedAssets.filter((asset) => asset.tagName === "SCRIPT").forEach((script) => script.remove());
        for (const viewScript of viewDocument.querySelectorAll("script")) {
            if (requestId !== navigationId) {
                return false;
            }

            const script = document.createElement("script");
            if (viewScript.type) {
                script.type = viewScript.type;
            }

            if (viewScript.src) {
                script.src = new URL(viewScript.getAttribute("src"), viewUrl).href + "?v=2";
                script.async = false;
                await new Promise((resolve, reject) => {
                    script.addEventListener("load", resolve, { once: true });
                    script.addEventListener("error", () => reject(new Error(`Could not load script: ${script.src}`)), {
                        once: true
                    });
                    document.head.append(script);
                });
            } else {
                script.textContent = viewScript.textContent;
                document.head.append(script);
            }

            script.dataset.spaAsset = "";
            loadedAssets.push(script);
        }
        return requestId === navigationId;
    };

    const scrollToAnchor = (anchor) => {
        if (!anchor) {
            window.scrollTo(0, 0);
            return;
        }
        document.getElementById(anchor)?.scrollIntoView();
    };

    const renderRoute = async () => {
        const requestId = ++navigationId;
        const { route, anchor, id } = parseHash(window.location.hash);
        activeId = id;
        const viewFile = viewFiles[route];
        if (!viewFile) {
            showError(new Error(`Unknown view route: ${route}`));
            return;
        }
        if (route !== "maker") {
            sessionStorage.setItem("cver-last-view", `#/${route}${id ? `/${id}` : ""}${anchor ? `#${anchor}` : ""}`);
        }
        app.setAttribute("aria-busy", "true");
        app.replaceChildren();
        const loading = document.createElement("p");
        loading.className = "spa-sr-only";
        loading.textContent = "Loading CVer...";
        app.append(loading);

        try {
            const viewUrl = new URL(viewFile + "?v=2", new URL("views/", window.location.href));
            const [response] = await Promise.all([
                fetch(viewUrl),
                new Promise((resolve) => window.setTimeout(resolve, 320))
            ]);
            if (!response.ok) {
                throw new Error(`View request failed with status ${response.status}: ${viewUrl.href}`);
            }

            const viewDocument = new DOMParser().parseFromString(await response.text(), "text/html");
            if (requestId !== navigationId) {
                return;
            }

            viewDocument.body.querySelectorAll("[src], [poster]").forEach((element) => {
                ["src", "poster"].forEach((attribute) => {
                    const value = element.getAttribute(attribute);
                    if (value) {
                        element.setAttribute(attribute, new URL(value, viewUrl).href);
                    }
                });
            });
            app.replaceChildren(...Array.from(viewDocument.body.childNodes));
            document.title = viewDocument.title || "CVer";

            if (!await appendStylesheets(viewDocument, viewUrl, requestId)
                || !await loadViewScripts(viewDocument, viewUrl, requestId)) {
                return;
            }

            const protectedRoutes = ["main", "profile", "friends", "maker", "cv"];
            if (window.CVerApi) {
                await window.CVerApi.syncSession();
            }
            if (["welcome", "login", "signup"].includes(route)
                && window.CVerApi?.getToken()) {
                window.location.hash = "#/main";
                return;
            }
            if (protectedRoutes.includes(route) && !window.CVerApi?.getToken()) {
                window.location.hash = "#/login";
                return;
            }
            if (protectedRoutes.includes(route) && window.CVerApi?.getToken()) {
                try {
                    const currentUser = await window.CVerApi.request("/auth/me");
                    localStorage.setItem("cver-current-user", JSON.stringify(currentUser));
                    if (route === "admin" && currentUser.role !== "admin") {
                        window.location.hash = "#/main";
                        return;
                    }
                } catch (error) {
                    if (error.status === 401) {
                        return;
                    }
                    throw error;
                }
            }

            activeRoute = route;
            app.setAttribute("aria-busy", "false");
            scrollToAnchor(anchor);
        } catch (error) {
            if (requestId === navigationId) {
                showError(error);
            }
        }
    };

    app.addEventListener("click", (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const link = event.target.closest("a[href]");
        if (!link || event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
            || (link.target && link.target !== "_self") || link.hasAttribute("download")) {
            return;
        }

        const href = link.getAttribute("href");
        if (href.startsWith("#/")) {
            const { route } = parseHash(href);
            if (viewFiles[route]) {
                event.preventDefault();
                if (activeRoute === "maker" && route !== "maker" && !window.cverMakerClean) {
                    window.cverMakerLeaveTarget = href;
                    const leaveModal = document.getElementById("maker-leave-modal");
                    if (leaveModal) {
                        leaveModal.hidden = false;
                        document.getElementById("maker-leave-cancel")?.focus();
                    }
                    return;
                }
                if (route === "maker") {
                    lastRouteBeforeMaker = activeRoute || lastRoute;
                    window.cverMakerReturnRoute = `#/${lastRouteBeforeMaker}`;
                    window.cverMakerReturnRoute = `#/${lastRouteBeforeMaker}`;
                }
                window.location.hash = href;
            }
            return;
        }

        if (href.startsWith("#")) {
            event.preventDefault();
            if (href.length > 1) {
                window.location.hash = `#/${activeRoute || "welcome"}${href}`;
            }
        }
    });

    window.addEventListener("hashchange", () => {
        const { route, anchor, id } = parseHash(window.location.hash);
        if (ignoreNextHashChange) {
            ignoreNextHashChange = false;
            return;
        }
        if (window.cverMakerLeaveConfirmed) {
            window.cverMakerLeaveConfirmed = false;
            activeRoute = route;
            renderRoute();
            return;
        }
        if (activeRoute === "maker" && route !== "maker" && !window.cverMakerClean) {
            window.cverMakerLeaveTarget = `#/${route}${anchor ? `#${anchor}` : ""}`;
            ignoreNextHashChange = true;
            window.location.replace("#/maker");
            const leaveModal = document.getElementById("maker-leave-modal");
            if (leaveModal) {
                leaveModal.hidden = false;
                document.getElementById("maker-leave-cancel")?.focus();
            }
            return;
        }
        if (route === "maker") {
            lastRouteBeforeMaker = activeRoute || lastRoute;
        }
        if (route === activeRoute && id === activeId) {
            scrollToAnchor(anchor);
        } else {
            renderRoute();
        }
    });

    renderRoute();
})();
