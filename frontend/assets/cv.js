(() => {
    if (!window.CVerApi || !window.CVerCvRenderer) return;

    const parseId = () => {
        const match = window.location.hash.match(/^#\/cv\/([1-9][0-9]*)/);
        return match ? match[1] : null;
    };

    const id = parseId();
    const state = document.getElementById("cv-state");
    const content = document.getElementById("cv-content");
    const ownerActions = document.getElementById("cv-owner-actions");
    const editButton = document.getElementById("cv-edit");
    const publishButton = document.getElementById("cv-publish");
    const unpublishButton = document.getElementById("cv-unpublish");
    const deleteButton = document.getElementById("cv-delete");
    const shareButton = document.getElementById("cv-share");
    const downloadButton = document.getElementById("cv-download");
    const backButton = document.getElementById("cv-back");
    let cv = null;

    backButton?.addEventListener("click", () => {
        window.location.hash = sessionStorage.getItem("cver-last-view") || "#/main";
    });

    const showState = (message) => {
        state.hidden = false;
        content.hidden = true;
        state.textContent = message;
    };

    if (!id) {
        showState("CV not found.");
        return;
    }

    window.CVerApi.request(`/cvs/${id}`).then((record) => {
        cv = record;
        state.hidden = true;
        content.hidden = false;
        content.replaceChildren();
        if (!record.content) {
            const empty = document.createElement("p");
            empty.className = "cv-state";
            empty.textContent = "No content saved for this CV";
            content.append(empty);
        } else {
            content.append(window.CVerCvRenderer.create(record));
        }

        if (record.can_edit) {
            ownerActions.hidden = false;
            publishButton.hidden = record.status === "shared";
            unpublishButton.hidden = record.status !== "shared";
        }
    }).catch((error) => {
        showState(error.status === 404
            ? "This CV is not available."
            : error.status === 401
                ? "Sign in to view this CV."
                : error.message);
    });

    editButton?.addEventListener("click", () => {
        if (id) window.location.hash = `#/maker/${id}`;
    });

    publishButton?.addEventListener("click", async () => {
        publishButton.disabled = true;
        try {
            await window.CVerApi.request(`/cvs/${id}/publish`, {
                method: "POST",
                body: JSON.stringify({ title: cv?.name || "CV", body: "" })
            });
            window.location.reload();
        } catch (error) {
            showState(error.message);
        } finally {
            publishButton.disabled = false;
        }
    });

    unpublishButton?.addEventListener("click", async () => {
        unpublishButton.disabled = true;
        try {
            await window.CVerApi.request(`/cvs/${id}/publish`, { method: "DELETE" });
            window.location.reload();
        } catch (error) {
            showState(error.message);
        } finally {
            unpublishButton.disabled = false;
        }
    });

    deleteButton?.addEventListener("click", async () => {
        if (!window.confirm("Delete this CV and its published post?")) return;
        deleteButton.disabled = true;
        try {
            await window.CVerApi.request(`/cvs/${id}`, { method: "DELETE" });
            window.location.hash = "#/profile";
        } catch (error) {
            showState(error.message);
        } finally {
            deleteButton.disabled = false;
        }
    });

    shareButton?.addEventListener("click", async () => {
        const userId = window.prompt("Enter the friend user ID");
        if (!userId || !/^[1-9][0-9]*$/.test(userId)) return;
        shareButton.disabled = true;
        try {
            await window.CVerApi.request(`/cvs/${id}/shares`, {
                method: "POST",
                body: JSON.stringify({ user_id: Number(userId) })
            });
            showState("CV shared successfully.");
        } catch (error) {
            showState(error.message);
        } finally {
            shareButton.disabled = false;
        }
    });

    downloadButton?.addEventListener("click", () => {
        if (!cv) return;
        window.CVerCvRenderer.download(cv);
        if (cv.post_id) {
            window.CVerApi.request(`/posts/${cv.post_id}/download`, { method: "POST" })
                .catch(() => {});
        }
    });
})();
