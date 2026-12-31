(() => {
    if (!window.CVerApi) return;

    const profileIdMatch = window.location.hash.match(/^#\/profile\/([1-9][0-9]*)/);
    const routeProfileId = profileIdMatch ? Number(profileIdMatch[1]) : null;
    let viewingProfile = null;
    let expertise = [];

    const setText = (selector, value) => {
        const element = document.querySelector(selector);
        if (element) element.textContent = value;
    };

    const hideElement = (element, hidden) => {
        if (element) element.hidden = hidden;
    };

    const createCvRow = (cv) => {
        const row = document.createElement("a");
        row.className = "profile-cv-row";
        row.href = `#/cv/${cv.id}`;
        const name = document.createElement("strong");
        name.textContent = cv.name;
        const status = document.createElement("span");
        status.textContent = cv.status;
        row.append(name, status);
        return row;
    };

    const showTab = (tabName) => {
        const tabs = document.querySelectorAll("[data-profile-tab]");
        tabs.forEach((tab) => {
            tab.setAttribute("aria-current", String(tab.dataset.profileTab === tabName));
        });
        document.getElementById("created-cvs").hidden = tabName !== "created";
        document.getElementById("posted-cvs").hidden = tabName !== "posted";
        document.getElementById("shared-cvs").hidden = tabName !== "shared";
    };

    document.querySelectorAll("[data-profile-tab]").forEach((tab) => {
        tab.addEventListener("click", () => showTab(tab.dataset.profileTab));
    });

    const loadProfile = async () => {
        try {
            const ownProfile = await window.CVerApi.request("/auth/me");
            const profile = routeProfileId
                ? await window.CVerApi.request(`/users/${routeProfileId}/profile`)
                : ownProfile;
            viewingProfile = profile;
            const isOwnProfile = profile.id === ownProfile.id;

            setText("#profile-name", profile.name);
            setText(".profile-username", profile.email || `@${profile.username}`);
            setText(".profile-bio", profile.bio || "No biography added.");
            setText("#profile-friends-count", String(profile.friends_count ?? 0));
            setText("#created-cv-count", String(profile.created_cvs_count ?? 0));
            setText("#posted-cv-count", String(profile.posted_cvs_count ?? 0));

            const avatar = document.querySelector(".profile-avatar");
            if (avatar) {
                avatar.src = profile.avatar || "assets/imgs/procon.webp";
                avatar.alt = `${profile.name} profile`;
            }

            document.getElementById("profile-shared-tab").hidden = !isOwnProfile;
            hideElement(document.getElementById("profile-settings-panel"), true);

            const friendButton = document.getElementById("profile-friend-button");
            if (friendButton) {
                friendButton.hidden = isOwnProfile;
                if (profile.friendship?.status === "accepted") {
                    friendButton.textContent = "Remove friend";
                } else if (profile.friendship?.direction === "incoming") {
                    friendButton.textContent = "Accept request";
                } else if (profile.friendship?.direction === "outgoing") {
                    friendButton.textContent = "Cancel request";
                } else {
                    friendButton.textContent = "Add friend";
                }
                friendButton.onclick = async () => {
                    try {
                        if (profile.friendship?.direction === "incoming") {
                            await window.CVerApi.request(`/me/friends/${profile.friendship.relation_id}`, {
                                method: "PUT",
                                body: JSON.stringify({ status: "accepted" })
                            });
                        } else if (profile.friendship?.status === "accepted"
                            || profile.friendship?.direction === "outgoing") {
                            await window.CVerApi.request(`/me/friends/${profile.friendship.relation_id}`, {
                                method: "DELETE"
                            });
                        } else {
                            await window.CVerApi.request("/me/friends", {
                                method: "POST",
                                body: JSON.stringify({ user_id: profile.id })
                            });
                        }
                        await loadProfile();
                    } catch (error) {
                        window.alert(error.message);
                    }
                };
            }

            try {
                const cvs = await window.CVerApi.request("/cvs?scope=mine");
                const ownedCvs = cvs.filter((cv) => isOwnProfile
                    ? Number(cv.author.id) === Number(profile.id)
                    : Number(cv.author.id) === Number(profile.id));
                const created = document.getElementById("created-cvs");
                created.querySelector(".profile-empty-state")?.remove();
                created.querySelectorAll(".profile-cv-row").forEach((row) => row.remove());
                ownedCvs.forEach((cv) => created.append(createCvRow(cv)));

                const postedCvs = ownedCvs.filter((cv) => cv.status === "shared");
                const posted = document.getElementById("posted-cvs");
                posted.querySelector(".profile-empty-state")?.remove();
                posted.querySelectorAll(".profile-cv-row").forEach((row) => row.remove());
                postedCvs.forEach((cv) => posted.append(createCvRow(cv)));

                if (isOwnProfile) {
                    try {
                        const sharedCvs = await window.CVerApi.request("/me/shared-cvs");
                        const shared = document.getElementById("shared-cvs");
                        shared.querySelector(".profile-empty-state")?.remove();
                        shared.querySelectorAll(".profile-cv-row").forEach((row) => row.remove());
                        sharedCvs.forEach((cv) => shared.append(createCvRow(cv)));
                        setText("#shared-cv-count", String(sharedCvs.length));
                    } catch (error) {
                        setText("#shared-cv-count", "0");
                    }
                }
            } catch (error) {
                document.querySelectorAll(".profile-cv-row").forEach((row) => row.remove());
            }

            if (isOwnProfile) {
                if (window.location.hash.includes("#profile-settings")) {
                    document.getElementById("profile-settings-panel").hidden = false;
                }
                document.getElementById("profile-settings-name").value = profile.name || "";
                document.getElementById("profile-settings-username").value = profile.username || "";
                document.getElementById("profile-settings-bio").value = profile.bio || "";
                document.getElementById("profile-settings-avatar").value = profile.avatar || "";
                document.getElementById("github-username").value = profile.github_username || "";
                const avatarPreview = document.getElementById("profile-avatar-preview");
                const avatarPlaceholder = document.getElementById("profile-avatar-placeholder");
                if (avatarPreview && avatarPlaceholder) {
                    if (profile.avatar) {
                        avatarPreview.src = profile.avatar;
                        avatarPreview.hidden = false;
                        avatarPlaceholder.hidden = true;
                    } else {
                        avatarPreview.hidden = true;
                        avatarPlaceholder.hidden = false;
                    }
                }
                expertise = Array.isArray(profile.expertise) ? profile.expertise.slice(0, 10) : [];
                renderExpertise();
            }
        } catch (error) {
            document.querySelector(".profile-main").textContent =
                error.status === 404 ? "Profile not found." : error.message;
        }
    };

    const settingsLink = document.getElementById("profile-settings");
    settingsLink?.addEventListener("click", (event) => {
        event.preventDefault();
        const panel = document.getElementById("profile-settings-panel");
        if (panel) {
            panel.hidden = false;
            panel.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    });

    const expertiseInput = document.getElementById("expertise-input");
    const expertiseAdd = document.getElementById("expertise-add");
    const expertiseList = document.getElementById("profile-expertise-list");
    const expertiseCounter = document.getElementById("expertise-counter");
    const expertiseLimitMessage = document.getElementById("expertise-limit-message");
    let expertiseLimitTimer = null;

    function renderExpertise() {
        if (!expertiseList) return;
        expertiseList.replaceChildren();
        for (let index = 0; index < expertise.length; index += 1) {
            const li = document.createElement("li");
            const name = document.createElement("span");
            name.textContent = expertise[index];
            const remove = document.createElement("button");
            remove.type = "button";
            remove.textContent = "×";
            remove.setAttribute("aria-label", `Remove ${expertise[index]}`);
            remove.addEventListener("click", () => {
                expertise.splice(index, 1);
                renderExpertise();
            });
            li.append(name, remove);
            expertiseList.append(li);
        }
        if (expertiseCounter) expertiseCounter.textContent = `${expertise.length} / 10`;
        if (expertiseAdd) expertiseAdd.setAttribute("aria-disabled", String(expertise.length >= 10));
    }

    const showExpertiseLimit = () => {
        if (!expertiseLimitMessage) return;
        expertiseLimitMessage.textContent = "Expertise limit reached";
        expertiseLimitMessage.classList.remove("is-visible");
        requestAnimationFrame(() => expertiseLimitMessage.classList.add("is-visible"));
        clearTimeout(expertiseLimitTimer);
        expertiseLimitTimer = setTimeout(() => {
            expertiseLimitMessage.classList.remove("is-visible");
        }, 2600);
    };

    const addExpertise = () => {
        const value = expertiseInput.value.trim();
        if (!value) return;
        if (expertise.length >= 10) {
            showExpertiseLimit();
            return;
        }
        if (!expertise.some((item) => item.toLowerCase() === value.toLowerCase())) {
            expertise.push(value);
            expertiseInput.value = "";
            renderExpertise();
        }
    };
    expertiseAdd?.addEventListener("click", addExpertise);
    const githubImportButton = document.getElementById("github-import-button");
    const githubUsername = document.getElementById("github-username");
    const githubResult = document.getElementById("github-import-result");
    const renderGithubImport = (profile, repositories) => {
        if (!githubResult) return;
        githubResult.replaceChildren();
        githubResult.classList.add("github-import-result");
        const summary = document.createElement("div");
        summary.className = "github-profile-summary";
        const avatar = document.createElement("img");
        avatar.src = profile.avatar_url || "";
        avatar.alt = `${profile.name || profile.login} GitHub avatar`;
        const copy = document.createElement("div");
        const title = document.createElement("strong");
        title.textContent = profile.name || profile.login;
        const bio = document.createElement("p");
        bio.textContent = profile.bio || "No public biography.";
        copy.append(title, bio);
        summary.append(avatar, copy);
        const actions = document.createElement("div");
        actions.className = "github-import-actions";
        const view = document.createElement("a");
        view.className = "github-profile-link";
        view.href = profile.html_url;
        view.target = "_blank";
        view.rel = "noopener";
        view.textContent = "View GitHub profile";
        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "github-import-remove";
        remove.textContent = "Remove import";
        remove.addEventListener("click", async () => {
            const user = window.CVerApi.getUser();
            if (user) localStorage.removeItem(`cver-github-import-${user.id}`);
            githubResult.replaceChildren();
            githubResult.classList.remove("github-import-result");
            if (githubUsername) githubUsername.value = "";
            try {
                await window.CVerApi.request("/me/profile", {
                    method: "PUT",
                    body: JSON.stringify({ github_username: null })
                });
            } catch (error) {
                window.alert(error.message);
            }
        });
        actions.append(view, remove);
        githubResult.append(summary, actions);
        if (repositories?.length) {
            const heading = document.createElement("h4");
            heading.textContent = "Public repositories";
            const list = document.createElement("div");
            list.className = "github-repository-list";
            repositories.slice(0, 10).forEach((repo) => {
                const link = document.createElement("a");
                link.className = "github-repository";
                link.href = repo.html_url;
                link.target = "_blank";
                link.rel = "noopener";
                link.textContent = `${repo.name}${repo.language ? " · " + repo.language : ""}`;
                list.append(link);
            });
            githubResult.append(heading, list);
        }
    };
    const savedGithubImport = window.CVerApi.getGithubImport();
    if (savedGithubImport) {
        renderGithubImport(savedGithubImport.profile, savedGithubImport.repositories);
    }
    window.CVerApi.request("/auth/me").then(async (ownProfile) => {
        if (!ownProfile.github_username) return;
        if (savedGithubImport) return;
        githubUsername.value = ownProfile.github_username;
        try {
            const profile = await window.CVerApi.request(`/github/profile?username=${encodeURIComponent(ownProfile.github_username)}`);
            const repositories = await window.CVerApi.request(`/github/repos?username=${encodeURIComponent(ownProfile.github_username)}`);
            window.CVerApi.saveGithubImport(profile, repositories);
            renderGithubImport(profile, repositories);
        } catch (error) {
            githubResult.textContent = error.status === 404
                ? "Saved GitHub profile not found."
                : error.message;
        }
    }).catch(() => {});
    githubImportButton?.addEventListener("click", async () => {
        const username = githubUsername.value.trim();
        if (!username) {
            githubResult.textContent = "Enter a GitHub username.";
            return;
        }
        githubResult.textContent = "Loading GitHub profile...";
        try {
            const profile = await window.CVerApi.request(`/github/profile?username=${encodeURIComponent(username)}`);
            const repositories = await window.CVerApi.request(`/github/repos?username=${encodeURIComponent(username)}`);
            window.CVerApi.saveGithubImport(profile, repositories);
            renderGithubImport(profile, repositories);
            await window.CVerApi.request("/me/profile", {
                method: "PUT",
                body: JSON.stringify({ github_username: username })
            });
        } catch (error) {
            githubResult.textContent = error.status === 404
                ? "GitHub profile not found."
                : error.message;
        }
    });

    expertiseInput?.addEventListener("keydown", (event) => {
        if (event.key === "Enter") {
            event.preventDefault();
            addExpertise();
        }
    });

    document.getElementById("profile-remove-picture")?.addEventListener("click", async () => {
        try {
            await window.CVerApi.request("/me/profile", {
                method: "PUT",
                body: JSON.stringify({ avatar: null })
            });
            document.getElementById("profile-settings-avatar").value = "";
            const avatarPreview = document.getElementById("profile-avatar-preview");
            const avatarPlaceholder = document.getElementById("profile-avatar-placeholder");
            if (avatarPreview) {
                avatarPreview.hidden = true;
                avatarPreview.removeAttribute("src");
            }
            if (avatarPlaceholder) avatarPlaceholder.hidden = false;
            document.querySelector(".profile-avatar").src = "assets/imgs/procon.webp";
            await loadProfile();
        } catch (error) {
            window.alert(error.message);
        }
    });

    const avatarInput = document.getElementById("profile-settings-avatar-file");
    const avatarDrop = document.getElementById("profile-avatar-drop");
    const avatarPreview = document.getElementById("profile-avatar-preview");
    const avatarPlaceholder = document.getElementById("profile-avatar-placeholder");
    const avatarHiddenInput = document.getElementById("profile-settings-avatar");
    const avatarError = document.getElementById("profile-avatar-error");

    const applyAvatarFile = (file) => {
        if (!file) return;
        if (!["image/jpeg", "image/png"].includes(file.type)) {
            avatarError.textContent = "Choose a JPEG or PNG image.";
            return;
        }
        avatarError.textContent = "";
        const reader = new FileReader();
        reader.addEventListener("load", () => {
            const image = new Image();
            image.addEventListener("load", () => {
                const maxSize = 600;
                const scale = Math.min(1, maxSize / Math.max(image.width, image.height));
                const canvas = document.createElement("canvas");
                canvas.width = Math.max(1, Math.round(image.width * scale));
                canvas.height = Math.max(1, Math.round(image.height * scale));
                const context = canvas.getContext("2d");
                context.fillStyle = "#ffffff";
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);

                let quality = 0.82;
                let dataUrl = canvas.toDataURL("image/jpeg", quality);
                while (dataUrl.length > 400000 && quality > 0.45) {
                    quality -= 0.08;
                    dataUrl = canvas.toDataURL("image/jpeg", quality);
                }
                if (dataUrl.length > 400000) {
                    avatarError.textContent = "Choose a smaller image.";
                    return;
                }
                avatarHiddenInput.value = dataUrl;
                avatarPreview.src = dataUrl;
                avatarPreview.hidden = false;
                avatarPlaceholder.hidden = true;
            });
            image.src = reader.result;
        });
        reader.readAsDataURL(file);
    };

    avatarInput?.addEventListener("change", () => applyAvatarFile(avatarInput.files[0]));
    ["dragenter", "dragover"].forEach((eventName) => {
        avatarDrop?.addEventListener(eventName, (event) => {
            event.preventDefault();
            avatarDrop.classList.add("is-dragging");
        });
    });
    ["dragleave", "drop"].forEach((eventName) => {
        avatarDrop?.addEventListener(eventName, (event) => {
            event.preventDefault();
            avatarDrop.classList.remove("is-dragging");
        });
    });
    avatarDrop?.addEventListener("drop", (event) => {
        applyAvatarFile(event.dataTransfer.files[0]);
    });

    document.getElementById("profile-settings-form")?.addEventListener("submit", async (event) => {
        event.preventDefault();
        try {
            await window.CVerApi.request("/me/profile", {
                method: "PUT",
                body: JSON.stringify({
                    name: document.getElementById("profile-settings-name").value.trim(),
                    username: document.getElementById("profile-settings-username").value.trim(),
                    bio: document.getElementById("profile-settings-bio").value.trim(),
                    avatar: document.getElementById("profile-settings-avatar").value.trim(),
                    github_username: document.getElementById("github-username").value.trim() || null,
                    expertise
                })
            });
            await loadProfile();
        } catch (error) {
            window.alert(error.message);
        }
    });

    loadProfile();
})();
