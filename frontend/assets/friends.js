(() => {
    if (!window.CVerApi) return;

    const notice = document.getElementById("friends-notice");
    const friendsCount = document.getElementById("friends-count");
    const friendsList = document.getElementById("friends-list");
    const incomingList = document.getElementById("friends-incoming");
    const outgoingList = document.getElementById("friends-outgoing");
    const searchResults = document.getElementById("friends-search-results");

    const showNotice = (message) => {
        if (!notice) return;
        notice.textContent = message;
        notice.hidden = false;
    };

    const createUserCard = (author, actions = []) => {
        const card = document.createElement("article");
        card.className = "friend-card";
        const avatar = document.createElement("div");
        avatar.className = "friend-avatar friend-avatar-blue";
        avatar.setAttribute("aria-hidden", "true");
        if (author.avatar) {
            const image = document.createElement("img");
            image.src = author.avatar;
            image.alt = `${author.name} profile`;
            image.className = "friend-avatar-image";
            avatar.replaceChildren(image);
        } else {
            avatar.textContent = String(author.name || author.username || "?").slice(0, 2).toUpperCase();
        }
        const details = document.createElement("div");
        details.className = "friend-details";
        const name = document.createElement("h2");
        name.textContent = author.name;
        const username = document.createElement("p");
        username.textContent = `@${author.username}`;
        details.append(name, username);
        const actionBox = document.createElement("div");
        actionBox.className = "friend-actions";
        actions.forEach((action) => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = `friend-button ${action.className || ""}`;
            button.textContent = action.label;
            button.addEventListener("click", action.onClick);
            actionBox.append(button);
        });
        card.append(avatar, details, actionBox);
        return card;
    };

    const thread = document.getElementById("friends-thread");
    const threadTitle = document.getElementById("friends-thread-title");
    const threadList = document.getElementById("friends-thread-list");
    const threadStatus = document.getElementById("friends-thread-status");
    const threadForm = document.getElementById("friends-thread-form");
    const threadInput = document.getElementById("friends-thread-input");
    let threadUser = null;

    const loadThread = async () => {
        const user = threadUser;
        if (!user) return;
        threadStatus.textContent = "Loading messages...";
        try {
            const messages = await window.CVerApi.request(`/me/messages/${user.id}`);
            if (threadUser !== user) return;
            threadList.replaceChildren();
            messages.forEach((message) => {
                const mine = Number(message.sender_id) !== Number(user.id);
                const row = document.createElement("li");
                row.className = mine ? "friends-message friends-message-mine" : "friends-message";
                const who = document.createElement("strong");
                who.textContent = mine ? "You" : user.name;
                const body = document.createElement("p");
                body.textContent = message.body;
                const time = document.createElement("small");
                time.textContent = message.created_at;
                row.append(who, body, time);
                threadList.append(row);
            });
            threadStatus.textContent = messages.length ? "" : "No messages yet.";
            threadList.scrollTop = threadList.scrollHeight;
        } catch (error) {
            if (threadUser === user) threadStatus.textContent = error.message;
        }
    };

    const openThread = (user) => {
        threadUser = user;
        threadTitle.textContent = `Messages with ${user.name}`;
        threadList.replaceChildren();
        threadInput.value = "";
        thread.hidden = false;
        thread.scrollIntoView({ block: "nearest" });
        threadInput.focus();
        loadThread();
    };

    const closeThread = () => {
        threadUser = null;
        thread.hidden = true;
    };

    document.getElementById("friends-thread-close").addEventListener("click", closeThread);
    document.getElementById("friends-thread-refresh").addEventListener("click", loadThread);
    threadForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const user = threadUser;
        const body = threadInput.value.trim();
        if (!user || !body) return;
        const button = threadForm.querySelector("button[type=submit]");
        button.disabled = true;
        try {
            await window.CVerApi.request(`/me/messages/${user.id}`, {
                method: "POST",
                body: JSON.stringify({ body })
            });
            if (threadUser === user) {
                threadInput.value = "";
                await loadThread();
            }
        } catch (error) {
            threadStatus.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });

    const loadFriends = async () => {
        friendsList.replaceChildren();
        incomingList.replaceChildren();
        outgoingList.replaceChildren();
        try {
            const data = await window.CVerApi.request("/me/friends");
            friendsCount.textContent = `${data.friends.length} ${data.friends.length === 1 ? "friend" : "friends"}`;

            data.friends.forEach((item) => {
                friendsList.append(createUserCard(item.user, [
                    {
                        label: "Message",
                        onClick: () => openThread(item.user)
                    },
                    {
                        label: "Remove",
                        className: "friend-remove-button",
                        onClick: async () => {
                            if (!window.confirm(`Remove ${item.user.name}?`)) return;
                            try {
                                await window.CVerApi.request(`/me/friends/${item.relation_id}`, { method: "DELETE" });
                                if (threadUser && Number(threadUser.id) === Number(item.user.id)) closeThread();
                                await loadFriends();
                            } catch (error) {
                                showNotice(error.message);
                            }
                        }
                    }
                ]));
            });
            if (!data.friends.length) {
                const empty = document.createElement("p");
                empty.className = "friends-empty-state";
                empty.textContent = "Your friends list is empty.";
                friendsList.append(empty);
            }

            data.incoming.forEach((item) => {
                incomingList.append(createUserCard(item.user, [
                    {
                        label: "Accept",
                        onClick: async () => {
                            try {
                                await window.CVerApi.request(`/me/friends/${item.relation_id}`, {
                                    method: "PUT",
                                    body: JSON.stringify({ status: "accepted" })
                                });
                                await loadFriends();
                            } catch (error) {
                                showNotice(error.message);
                            }
                        }
                    },
                    {
                        label: "Decline",
                        className: "friend-remove-button",
                        onClick: async () => {
                            try {
                                await window.CVerApi.request(`/me/friends/${item.relation_id}`, { method: "DELETE" });
                                await loadFriends();
                            } catch (error) {
                                showNotice(error.message);
                            }
                        }
                    }
                ]));
            });
            data.outgoing.forEach((item) => {
                outgoingList.append(createUserCard(item.user, [
                    {
                        label: "Cancel",
                        className: "friend-remove-button",
                        onClick: async () => {
                            try {
                                await window.CVerApi.request(`/me/friends/${item.relation_id}`, { method: "DELETE" });
                                await loadFriends();
                            } catch (error) {
                                showNotice(error.message);
                            }
                        }
                    }
                ]));
            });
        } catch (error) {
            showNotice(error.status === 404
                ? "Friend management is not available from the backend yet."
                : error.message);
        }
    };

    document.getElementById("friends-search-form")?.addEventListener("submit", async (event) => {
        event.preventDefault();
        const query = document.getElementById("friends-search-input").value.trim();
        searchResults.replaceChildren();
        if (query.length < 2) {
            showNotice("Enter at least 2 characters.");
            return;
        }
        try {
            const users = await window.CVerApi.request(`/users/search?q=${encodeURIComponent(query)}`);
            if (!users.length) {
                const empty = document.createElement("p");
                empty.className = "friends-empty-state";
                empty.textContent = "No users found.";
                searchResults.append(empty);
                return;
            }
            users.forEach((user) => {
                searchResults.append(createUserCard(user, [
                    {
                        label: "Add friend",
                        onClick: async () => {
                            try {
                                await window.CVerApi.request("/me/friends", {
                                    method: "POST",
                                    body: JSON.stringify({ user_id: user.id })
                                });
                                await loadFriends();
                            } catch (error) {
                                showNotice(error.message);
                            }
                        }
                    }
                ]));
            });
        } catch (error) {
            showNotice(error.status === 404
                ? "User search is not available from the backend yet."
                : error.message);
        }
    });

    loadFriends();
})();
