(() => {
    window.CVerApi = {
        getToken() {
            return localStorage.getItem("cver-jwt") || "";
        },
        getUser() {
            const raw = localStorage.getItem("cver-current-user");
            if (!raw) {
                return null;
            }
            try {
                return JSON.parse(raw);
            } catch (error) {
                return null;
            }
        },
        clearSession() {
            localStorage.removeItem("cver-jwt");
            localStorage.removeItem("cver-current-user");
        },
        async logout() {
            try {
                if (this.getToken()) {
                    await this.request("/auth/logout", { method: "POST" });
                }
            } finally {
                this.clearSession();
                window.location.hash = "#/login";
            }
        },
        async request(path, options = {}) {
            const token = this.getToken();
            const headers = new Headers(options.headers || {});
            if (token) {
                headers.set("Authorization", `Bearer ${token}`);
            }
            if (options.body && !headers.has("Content-Type")) {
                headers.set("Content-Type", "application/json");
            }

            const response = await fetch(`${window.CVER_API_BASE}${path}`, {
                ...options,
                headers,
                credentials: "include"
            });
            const result = await response.json().catch(() => ({ error: "Invalid server response." }));

            if (response.status === 401) {
                this.clearSession();
                window.location.hash = "#/login";
            }
            if (response.status === 403 && result.error === "Account suspended.") {
                this.clearSession();
                window.location.hash = "#/login";
                sessionStorage.setItem("cver-suspended-message", "Account suspended.");
            }
            if (!response.ok) {
                const error = new Error(result.error || "Request failed.");
                error.status = response.status;
                throw error;
            }
            return result.data;
        },
        async syncSession() {
            if (!this.getToken()) {
                this.applyAuthNavigation(null);
                return null;
            }
            try {
                const user = await this.request("/auth/me");
                localStorage.setItem("cver-current-user", JSON.stringify(user));
                this.applyAuthNavigation(user);
                return user;
            } catch (error) {
                if (error.status === 401) {
                    this.clearSession();
                    this.applyAuthNavigation(null);
                }
                return null;
            }
        },
        applyAuthNavigation(user) {
            document.querySelectorAll("[data-authenticated]").forEach((element) => {
                element.hidden = !user;
            });
            document.querySelectorAll("[data-guest]").forEach((element) => {
                element.hidden = Boolean(user);
            });
            document.querySelectorAll("[data-admin-only]").forEach((element) => {
                element.hidden = !user || user.role !== "admin";
            });
            document.querySelectorAll("[data-user-name]").forEach((element) => {
                element.textContent = user?.name || "";
            });
        },
        getGithubImport() {
            const user = this.getUser();
            if (!user) return null;
            const raw = localStorage.getItem(`cver-github-import-${user.id}`);
            if (!raw) return null;
            try {
                return JSON.parse(raw);
            } catch (error) {
                return null;
            }
        },
        saveGithubImport(profile, repositories) {
            const user = this.getUser();
            if (!user) return;
            localStorage.setItem(`cver-github-import-${user.id}`, JSON.stringify({
                profile,
                repositories
            }));
        }
    };

    window.addEventListener("hashchange", () => {
        const protectedRoutes = ["main", "profile", "friends", "maker", "cv"];
        const route = window.location.hash.startsWith("#/")
            ? window.location.hash.slice(2).split("#")[0]
            : "welcome";
        if (protectedRoutes.includes(route) && !window.CVerApi.getToken()) {
            window.location.hash = "#/login";
        }
    });

    window.addEventListener("click", (event) => {
        if (!(event.target instanceof Element)) return;
        const link = event.target.closest('a[href="#/login"]');
        if (link) {
            event.preventDefault();
            window.CVerApi.logout();
        }
    });
})();
