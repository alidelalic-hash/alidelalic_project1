(() => {
const mainApp = document.querySelector(".main-app");

if (mainApp) {
    const sidebarToggle = document.getElementById("sidebar-toggle");
    const sidebar = document.getElementById("main-sidebar");
    const sidebarBackdrop = document.getElementById("sidebar-backdrop");
    const sidebarLinks = sidebar.querySelectorAll(".main-sidebar-link");
    const mainContent = document.querySelector(".main-content");
    const quickMenu = document.getElementById("quick-menu");
    const commentsDrawer = document.getElementById("comments-drawer");
    const commentsBackdrop = document.getElementById("comments-backdrop");
    const commentsClose = document.getElementById("comments-close");
    const commentsTitle = document.getElementById("comments-drawer-title");
    const commentsPostTitle = document.getElementById("comments-post-title");
    const commentsList = document.getElementById("comments-list");
    const commentButtons = mainApp.querySelectorAll("[data-open-comments]");
    const profileLink = mainApp.querySelector(".main-profile-link");
    const userStatus = document.getElementById("user-status");
    const statusChoices = mainApp.querySelectorAll("[data-status-choice]");
    const statusNames = {
        available: "Available",
        away: "Away",
        busy: "Busy"
    };
    const statusClasses = {
        available: "status-green",
        away: "status-yellow",
        busy: "status-red"
    };
    let commentTrigger = null;

    const setSidebarOpen = (isOpen) => {
        mainApp.classList.toggle("sidebar-open", isOpen);
        sidebarToggle.setAttribute("aria-expanded", String(isOpen));
        sidebarToggle.setAttribute("aria-label", isOpen ? "Close navigation menu" : "Open navigation menu");
        sidebar.setAttribute("aria-hidden", String(!isOpen));
        sidebar.inert = !isOpen;

        if (isOpen) {
            sidebarBackdrop.hidden = false;
            const firstLink = sidebar.querySelector("a");
            if (firstLink) {
                firstLink.focus();
            }
        } else {
            sidebarToggle.focus();
        }
    };

    const mainNavbar = mainApp.querySelector(".main-navbar");

    sidebarToggle.addEventListener("click", () => {
        setSidebarOpen(sidebarToggle.getAttribute("aria-expanded") !== "true");
    });

    sidebarBackdrop.addEventListener("click", () => setSidebarOpen(false));
    sidebarBackdrop.addEventListener("transitionend", (event) => {
        if (event.propertyName === "opacity" && sidebarToggle.getAttribute("aria-expanded") !== "true") {
            sidebarBackdrop.hidden = true;
        }
    });
    sidebarLinks.forEach((link) => {
        link.addEventListener("click", () => setSidebarOpen(false));
    });

    const closeComments = (restoreFocus = true) => {
        mainApp.classList.remove("comments-open");
        commentsDrawer.setAttribute("aria-hidden", "true");
        commentsDrawer.inert = true;
        commentButtons.forEach((button) => button.setAttribute("aria-expanded", "false"));
        mainNavbar.inert = false;
        mainContent.inert = false;

        if (restoreFocus && commentTrigger) {
            commentTrigger.focus();
        }
    };

    const openComments = (button) => {
        const template = document.getElementById(button.dataset.commentTemplate);
        if (!template) {
            return;
        }

        if (sidebarToggle.getAttribute("aria-expanded") === "true") {
            setSidebarOpen(false);
        }
        quickMenu.open = false;
        commentTrigger = button;
        commentButtons.forEach((commentButton) => {
            commentButton.setAttribute("aria-expanded", String(commentButton === button));
        });
        commentsList.replaceChildren(template.content.cloneNode(true));
        commentsTitle.textContent = "CV comments";
        const postCard = button.closest("[data-post-card]");
        const postAuthor = postCard.querySelector(".main-post-author h3").textContent;
        const postType = postCard.querySelector(".main-post-type").textContent;
        commentsPostTitle.textContent = `${postAuthor} · ${postType}`;
        commentsDrawer.setAttribute("aria-hidden", "false");
        commentsDrawer.inert = false;
        commentsBackdrop.hidden = false;
        mainNavbar.inert = true;
        mainContent.inert = true;
        mainApp.classList.add("comments-open");
        commentsClose.focus();
    };

    commentButtons.forEach((button) => {
        button.addEventListener("click", () => {
            if (button.getAttribute("aria-expanded") === "true") {
                closeComments();
            } else {
                openComments(button);
            }
        });
    });

    commentsClose.addEventListener("click", () => closeComments());
    commentsBackdrop.addEventListener("click", () => closeComments());
    commentsBackdrop.addEventListener("transitionend", (event) => {
        if (event.target === commentsBackdrop && event.propertyName === "opacity"
            && !mainApp.classList.contains("comments-open")) {
            commentsBackdrop.hidden = true;
        }
    });

    statusChoices.forEach((choice) => {
        choice.addEventListener("click", () => {
            const status = choice.dataset.statusChoice;
            if (!statusNames[status]) {
                return;
            }

            userStatus.classList.remove("status-green", "status-yellow", "status-red");
            userStatus.classList.add(statusClasses[status]);
            userStatus.setAttribute("aria-label", `Status: ${statusNames[status]}`);
            profileLink.setAttribute("aria-label", `Open your profile. Status: ${statusNames[status]}`);

            statusChoices.forEach((statusChoice) => {
                statusChoice.setAttribute("aria-pressed", String(statusChoice === choice));
            });
            if (window.CVerApi) {
                window.CVerApi.request("/me/profile", {
                    method: "PUT",
                    body: JSON.stringify({ presence: status })
                }).catch((error) => console.error(error));
            }
        });
    });

    mainApp.addEventListener("click", (event) => {
        if (quickMenu.open && !quickMenu.contains(event.target)) {
            quickMenu.open = false;
        }
    });

    mainApp.addEventListener("keydown", (event) => {
        if (event.key === "Tab" && mainApp.classList.contains("comments-open")) {
            const focusableElements = commentsDrawer.querySelectorAll(
                "button:not([disabled]), a[href], input:not([disabled]), [tabindex]:not([tabindex=\"-1\"])"
            );
            const firstElement = focusableElements[0];
            const lastElement = focusableElements[focusableElements.length - 1];

            if (event.shiftKey && document.activeElement === firstElement) {
                event.preventDefault();
                lastElement.focus();
            } else if (!event.shiftKey && document.activeElement === lastElement) {
                event.preventDefault();
                firstElement.focus();
            }
        }

        if (event.key === "Escape") {
            if (mainApp.classList.contains("comments-open")) {
                closeComments();
            }
            if (sidebarToggle.getAttribute("aria-expanded") === "true") {
                setSidebarOpen(false);
            }
            quickMenu.open = false;
        }
    });

    if (window.CVerApi) {
        let feedPage = 1;
        let feedHasMore = false;
        const feedList = document.getElementById("main-feed-list");
        const loadMoreButton = document.getElementById("main-feed-load-more");
        let activeCommentsPostId = null;

        const showFeedState = (message) => {
            if (!feedList) return;
            feedList.replaceChildren();
            const state = document.createElement("p");
            state.className = "main-empty-state";
            state.textContent = message;
            feedList.append(state);
        };

        const loadComments = async (postId) => {
            const list = document.getElementById("comments-list");
            if (!list) return;
            list.replaceChildren();
            try {
                const comments = await window.CVerApi.request(`/posts/${postId}/comments`);
                if (!comments.length) {
                    const empty = document.createElement("p");
                    empty.className = "main-empty-state";
                    empty.textContent = "No comments yet.";
                    list.append(empty);
                    return;
                }
                for (const comment of comments) {
                    const item = document.createElement("article");
                    item.className = "main-comment";
                    const content = document.createElement("div");
                    content.className = "main-comment-content";
                    const author = document.createElement("strong");
                    author.textContent = comment.author.name;
                    const avatar = document.createElement("img");
                    avatar.className = "main-comment-avatar";
                    avatar.src = comment.author.avatar || "assets/imgs/procon.webp";
                    avatar.alt = `${comment.author.name} profile`;
                    const body = document.createElement("p");
                    body.textContent = comment.body;
                    content.append(avatar, author, body);
                    if (comment.can_delete) {
                        const remove = document.createElement("button");
                        remove.type = "button";
                        remove.textContent = "Delete";
                        remove.addEventListener("click", async () => {
                            try {
                                await window.CVerApi.request(`/comments/${comment.id}`, { method: "DELETE" });
                                await loadComments(postId);
                            } catch (error) {
                                window.alert(error.message);
                            }
                        });
                        content.append(remove);
                    }
                    item.append(content);
                    list.append(item);
                }
            } catch (error) {
                const state = document.createElement("p");
                state.className = "main-empty-state";
                state.textContent = error.status === 404
                    ? "Comments are not available yet."
                    : error.message;
                list.append(state);
            }
        };

        const openComments = (post) => {
            activeCommentsPostId = post.id;
            document.getElementById("comments-post-title").textContent =
                `${post.author.name} · ${post.title}`;
            const drawer = document.getElementById("comments-drawer");
            const backdrop = document.getElementById("comments-backdrop");
            drawer.setAttribute("aria-hidden", "false");
            drawer.inert = false;
            backdrop.hidden = false;
            document.querySelector(".main-navbar").inert = true;
            document.querySelector(".main-content").inert = true;
            document.querySelector(".main-app").classList.add("comments-open");
            loadComments(post.id);
        };

        const closeComments = () => {
            activeCommentsPostId = null;
            document.getElementById("comments-drawer").setAttribute("aria-hidden", "true");
            document.getElementById("comments-drawer").inert = true;
            document.getElementById("comments-backdrop").hidden = true;
            document.querySelector(".main-navbar").inert = false;
            document.querySelector(".main-content").inert = false;
            document.querySelector(".main-app").classList.remove("comments-open");
        };

        document.getElementById("comments-close")?.addEventListener("click", closeComments);
        document.getElementById("comments-backdrop")?.addEventListener("click", closeComments);
        document.getElementById("main-comments-form")?.addEventListener("submit", async (event) => {
            event.preventDefault();
            if (!activeCommentsPostId) return;
            const input = document.getElementById("main-comment-body");
            const body = input.value.trim();
            if (!body) return;
            try {
                await window.CVerApi.request(`/posts/${activeCommentsPostId}/comments`, {
                    method: "POST",
                    body: JSON.stringify({ body })
                });
                input.value = "";
                await loadComments(activeCommentsPostId);
            } catch (error) {
                window.alert(error.message);
            }
        });

        const renderFeedPost = (post) => {
            const card = document.createElement("article");
            card.className = "main-feed-card";

            const header = document.createElement("header");
            header.className = "main-feed-header";
            const avatar = document.createElement("img");
            avatar.className = "main-feed-author-avatar";
            avatar.src = post.author.avatar || "assets/imgs/procon.webp";
            avatar.alt = `${post.author.name} profile`;
            const author = document.createElement("strong");
            author.textContent = post.author.name;
            const username = document.createElement("span");
            username.textContent = `@${post.author.username}`;
            header.append(avatar, author, username);

            const title = document.createElement("h3");
            title.textContent = post.title;
            const body = document.createElement("p");
            body.textContent = post.body || "";

            const thumbnail = document.createElement("div");
            thumbnail.className = "main-feed-thumbnail";
            const hasCvContent = Boolean(window.CVerCvRenderer && post.cv?.content);
            thumbnail.hidden = !hasCvContent;
            if (hasCvContent) {
                thumbnail.append(window.CVerCvRenderer.create(post.cv));
            }

            const actions = document.createElement("div");
            actions.className = "main-feed-actions";

            const view = document.createElement("button");
            view.type = "button";
            view.textContent = "View";
            view.hidden = !post.cv?.id;
            view.addEventListener("click", () => {
                if (post.cv?.id) window.location.hash = `#/cv/${post.cv.id}`;
            });

            const like = document.createElement("button");
            like.type = "button";
            like.textContent = `Like ${post.likes}`;
            like.setAttribute("aria-pressed", String(post.my_reaction === "like"));
            like.addEventListener("click", async () => {
                try {
                    const result = await window.CVerApi.request(`/posts/${post.id}/reaction`, {
                        method: "PUT",
                        body: JSON.stringify({ type: post.my_reaction === "like" ? null : "like" })
                    });
                    post.likes = result.likes;
                    post.dislikes = result.dislikes;
                    post.my_reaction = result.my_reaction;
                    like.textContent = `Like ${post.likes}`;
                    dislike.textContent = `Dislike ${post.dislikes}`;
                    like.setAttribute("aria-pressed", String(post.my_reaction === "like"));
                    dislike.setAttribute("aria-pressed", String(post.my_reaction === "dislike"));
                } catch (error) {
                    window.alert(error.message);
                }
            });

            const dislike = document.createElement("button");
            dislike.type = "button";
            dislike.textContent = `Dislike ${post.dislikes}`;
            dislike.setAttribute("aria-pressed", String(post.my_reaction === "dislike"));
            dislike.addEventListener("click", async () => {
                try {
                    const result = await window.CVerApi.request(`/posts/${post.id}/reaction`, {
                        method: "PUT",
                        body: JSON.stringify({ type: post.my_reaction === "dislike" ? null : "dislike" })
                    });
                    post.likes = result.likes;
                    post.dislikes = result.dislikes;
                    post.my_reaction = result.my_reaction;
                    like.textContent = `Like ${post.likes}`;
                    dislike.textContent = `Dislike ${post.dislikes}`;
                    like.setAttribute("aria-pressed", String(post.my_reaction === "like"));
                    dislike.setAttribute("aria-pressed", String(post.my_reaction === "dislike"));
                } catch (error) {
                    window.alert(error.message);
                }
            });

            const comments = document.createElement("button");
            comments.type = "button";
            comments.textContent = `Comments ${post.comments_count}`;
            comments.addEventListener("click", () => openComments(post));

            const download = document.createElement("button");
            download.type = "button";
            download.textContent = `Download ${post.downloads}`;
            download.addEventListener("click", async () => {
                try {
                    await window.CVerApi.request(`/posts/${post.id}/download`, { method: "POST" });
                    if (post.cv) window.CVerCvRenderer.download(post.cv);
                } catch (error) {
                    window.alert(error.message);
                }
            });

            const report = document.createElement("button");
            report.type = "button";
            report.textContent = "Report";
            report.addEventListener("click", async () => {
                const reason = window.prompt("Reason for reporting this post");
                if (!reason) return;
                try {
                    await window.CVerApi.request("/reports", {
                        method: "POST",
                        body: JSON.stringify({ target_type: "post", target_id: post.id, reason })
                    });
                    window.alert("Report submitted.");
                } catch (error) {
                    window.alert(error.message);
                }
            });

            actions.append(view, like, dislike, comments, download, report);
            if (post.can_delete) {
                const remove = document.createElement("button");
                remove.type = "button";
                remove.textContent = "Delete";
                remove.addEventListener("click", async () => {
                    if (!window.confirm("Delete this post?")) return;
                    try {
                        await window.CVerApi.request(`/posts/${post.id}`, { method: "DELETE" });
                        await loadFeed(true);
                    } catch (error) {
                        window.alert(error.message);
                    }
                });
                actions.append(remove);
            }

            card.append(header, title, body, thumbnail, actions);
            return card;
        };

        const loadFeed = async (reset = false) => {
            if (reset) feedPage = 1;
            if (!feedList) return;
            if (reset) {
                feedList.replaceChildren();
                const loading = document.createElement("p");
                loading.className = "main-empty-state";
                loading.textContent = "Loading CV feed...";
                feedList.append(loading);
            }
            try {
                const result = await window.CVerApi.request(`/feed?page=${feedPage}`);
                if (reset) feedList.replaceChildren();
                if (!result.items.length && reset) {
                    const empty = document.createElement("p");
                    empty.className = "main-empty-state";
                    empty.textContent = "No published CVs yet.";
                    feedList.append(empty);
                }
                for (const post of result.items) {
                    feedList.append(renderFeedPost(post));
                }
                feedHasMore = result.has_more;
                loadMoreButton.hidden = !feedHasMore;
            } catch (error) {
                showFeedState(error.status === 404
                    ? "The CV feed is not available from the backend yet."
                    : error.message);
                loadMoreButton.hidden = true;
            }
        };

        loadMoreButton?.addEventListener("click", () => {
            if (!feedHasMore) return;
            feedPage += 1;
            loadFeed(false);
        });
        loadFeed(true);

        window.CVerApi.request("/templates").then((templates) => {
            const container = document.getElementById("cv-templates");
            if (!container) return;
            container.replaceChildren();
            const icon = document.createElement("div");
            icon.className = "main-section-icon";
            icon.textContent = "▤";
            icon.setAttribute("aria-hidden", "true");
            const copy = document.createElement("div");
            const heading = document.createElement("h2");
            heading.id = "templates-title";
            heading.textContent = "CV Templates";
            copy.append(heading);
            for (const template of templates) {
                const item = document.createElement("article");
                item.className = "main-template-item";
                const name = document.createElement("h3");
                name.textContent = template.name;
                item.append(name);
                if (template.description) {
                    const description = document.createElement("p");
                    description.textContent = template.description;
                    item.append(description);
                }
                copy.append(item);
            }
            container.append(icon, copy);
        }).catch((error) => console.error(error));

        window.CVerApi.request("/auth/me").then((user) => {
            const welcome = document.getElementById("welcome-title");
            if (welcome) welcome.textContent = `Welcome, ${user.name}.`;
            const profileImage = document.querySelector(".main-profile-avatar");
            if (profileImage) {
                profileImage.src = user.avatar || "assets/imgs/procon.webp";
                profileImage.alt = `${user.name} profile`;
            }
            const presence = statusNames[user.presence] ? user.presence : "available";
            const choice = document.querySelector(`[data-status-choice="${presence}"]`);
            if (choice) choice.click();
            if (user.role === "admin") {
                const adminPanel = document.getElementById("admin-panel");
                if (adminPanel) adminPanel.hidden = false;
                setupAdminCrud();
            }
        }).catch((error) => console.error(error));
    }

    function setupAdminCrud() {
        const buttons = document.querySelectorAll("[data-admin-entity]");
        const content = document.getElementById("admin-crud-content");
        if (!buttons.length || !content) return;
        let currentAdminId = window.CVerApi.getUser()?.id;
        const writableFields = {
            users: { name: "", role: "member", username: "", email: "", phone: "", bio: "" },
            friendships: { user_Id_1: 1, user_Id_2: 2, status: "pending" },
            posts: { title: "", body: "", status: "draft" },
            templates: { name: "", description: "" },
            styles: { name: "", description: "" },
            cvs: { name: "", status: "draft", temp_id: null },
            "template-styles": { temp_id: 1, style_id: 1 }
        };
        const editableValues = (entityName, record) => Object.fromEntries(
            Object.entries(writableFields[entityName]).map(([key, fallback]) => [key, record[key] ?? fallback])
        );
        const shortened = (key, value) => typeof value === "string" && value.length > 120
            ? `${value.slice(0, 120)}...`
            : value;

        const loadEntity = async (entityName, idField) => {
            try {
                content.replaceChildren();
                const records = await window.CVerApi.request(`/${entityName}`);
                const heading = document.createElement("h3");
                heading.textContent = entityName.replace("-", " ");
                content.append(heading);

                const createButton = document.createElement("button");
                createButton.type = "button";
                createButton.className = "admin-crud-create";
                createButton.textContent = `Create ${entityName}`;
                createButton.addEventListener("click", async () => {
                    const template = { ...writableFields[entityName] };
                    if (entityName === "users") template.password = "";
                    const json = window.prompt(`Enter JSON for a new ${entityName} record`, JSON.stringify(template));
                    if (!json) return;
                    try {
                        await window.CVerApi.request(`/${entityName}`, { method: "POST", body: json });
                        await loadEntity(entityName, idField);
                    } catch (error) {
                        window.alert(error.status === 403 ? "Admin permission required." : error.message);
                    }
                });
                content.append(createButton);

                if (!records.length) {
                    const empty = document.createElement("p");
                    empty.className = "main-empty-state";
                    empty.textContent = "No records found.";
                    content.append(empty);
                }

                for (const record of records) {
                    const row = document.createElement("article");
                    row.className = "admin-crud-row";
                    const details = document.createElement("pre");
                    details.textContent = JSON.stringify(record, shortened, 2);
                    if (entityName === "users") {
                        const status = document.createElement("span");
                        status.className = "admin-user-ban-status";
                        status.textContent = record.is_banned ? "Banned" : "Active";
                        details.append(status);
                    }
                    const actions = document.createElement("div");
                    actions.className = "admin-crud-actions";
                    const edit = document.createElement("button");
                    edit.type = "button";
                    edit.textContent = "Edit";
                    edit.addEventListener("click", async () => {
                        const json = window.prompt("Enter updated fields as JSON",
                            JSON.stringify(editableValues(entityName, record)));
                        if (!json) return;
                        try {
                            await window.CVerApi.request(`/${entityName}/${record[idField]}`, {
                                method: "PUT",
                                body: json
                            });
                            await loadEntity(entityName, idField);
                        } catch (error) {
                            window.alert(error.status === 403 ? "Admin permission required." : error.message);
                        }
                    });
                    const remove = document.createElement("button");
                    remove.type = "button";
                    remove.textContent = "Delete";
                    remove.addEventListener("click", async () => {
                        if (!window.confirm(`Delete ${entityName} record ${record[idField]}?`)) return;
                        try {
                            await window.CVerApi.request(`/${entityName}/${record[idField]}`, {
                                method: "DELETE"
                            });
                            await loadEntity(entityName, idField);
                        } catch (error) {
                            window.alert(error.status === 403 ? "Admin permission required." : error.message);
                        }
                    });
                    actions.append(edit);
                    if (entityName === "users" && Number(record[idField]) !== Number(currentAdminId)) {
                        const ban = document.createElement("button");
                        ban.type = "button";
                        ban.textContent = record.is_banned ? "Unban" : "Ban";
                        ban.addEventListener("click", async () => {
                            const action = record.is_banned ? "unban" : "ban";
                            if (!window.confirm(`${action === "ban" ? "Ban" : "Unban"} ${record.name || "this user"}?`)) return;
                            try {
                                await window.CVerApi.request(`/admin/users/${record[idField]}/ban`, {
                                    method: "PUT",
                                    body: JSON.stringify({ banned: action === "ban" })
                                });
                                await loadEntity(entityName, idField);
                            } catch (error) {
                                window.alert(error.status === 404
                                    ? "Ban/unban is not available from the backend yet."
                                    : error.message);
                            }
                        });
                        actions.append(ban);
                        actions.append(remove);
                    } else if (entityName !== "users") {
                        actions.append(remove);
                    }
                    row.append(details, actions);
                    content.append(row);
                }
            } catch (error) {
                content.textContent = error.status === 403
                    ? "Admin permission required."
                    : error.message;
            }
        };

        buttons.forEach((button) => {
            button.addEventListener("click", () => {
                buttons.forEach((choice) => choice.classList.toggle("is-active", choice === button));
                loadEntity(button.dataset.adminEntity, button.dataset.adminId);
            });
        });
        loadEntity("users", "id");
    }
}
})();
