(() => {
    const loginForm = document.querySelector(".login-form");
    if (!loginForm) {
        return;
    }

    const hint = loginForm.querySelector(".login-hint");
    const suspendedMessage = sessionStorage.getItem("cver-suspended-message");
    if (suspendedMessage) {
        hint.textContent = suspendedMessage;
        sessionStorage.removeItem("cver-suspended-message");
    }
    const githubButton = document.getElementById("github-login");
    if (githubButton) {
        githubButton.addEventListener("click", () => {
            window.location.href = `${window.CVER_API_BASE}/auth/github`;
        });
    }
    loginForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const emailInput = document.getElementById("login-email");
        const passwordInput = document.getElementById("login-password");
        const submitButton = loginForm.querySelector('button[type="submit"]');

        if (!emailInput.value.trim() || !passwordInput.value) {
            hint.textContent = "Enter your email and password.";
            return;
        }

        submitButton.disabled = true;
        hint.textContent = "Signing in...";

        try {
            const response = await fetch(`${window.CVER_API_BASE}/auth/login`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                credentials: "include",
                body: JSON.stringify({
                    email: emailInput.value.trim(),
                    password: passwordInput.value
                })
            });
            const result = await response.json();
            if (!response.ok) {
                if (response.status === 403 && result.error === "Account suspended.") {
                    localStorage.removeItem("cver-jwt");
                    localStorage.removeItem("cver-current-user");
                    hint.textContent = "Account suspended.";
                    return;
                }
                throw new Error(result.error || "Sign-in failed.");
            }

            localStorage.setItem("cver-jwt", result.data.token);
            localStorage.setItem("cver-current-user", JSON.stringify(result.data.user));
            window.location.hash = "#/main";
        } catch (error) {
            hint.textContent = error.message;
        } finally {
            submitButton.disabled = false;
        }
    });
})();
