(() => {
    window.CVerCvRenderer = {
        normalize(cv) {
            const content = cv && cv.content && typeof cv.content === "object"
                ? cv.content
                : null;
            return {
                name: content?.full_name || cv?.name || "Untitled CV",
                skills: content?.skills || "",
                birthDate: content?.birth_date || "",
                languages: Array.isArray(content?.languages) ? content.languages : [],
                education: content?.education || "",
                hobbies: content?.hobbies || "",
                photo: content?.photo || null,
                backgroundColour: content?.background_colour || "#f7f4ee",
                frameColour: content?.frame_colour || "#334b91",
                stickers: Array.isArray(content?.stickers) ? content.stickers : [],
                tempId: cv?.temp_id || null
            };
        },

        create(data) {
            const model = this.normalize(data);
            const sheet = document.createElement("article");
            sheet.className = "cv-render-sheet";
            sheet.style.setProperty("--cv-background", model.backgroundColour);
            sheet.style.setProperty("--cv-frame", model.frameColour);

            const frame = document.createElement("div");
            frame.className = "cv-render-frame";

            if (model.photo) {
                const photo = document.createElement("img");
                photo.className = "cv-render-photo";
                photo.src = model.photo;
                photo.alt = `${model.name} profile`;
                frame.append(photo);
            } else {
                const placeholder = document.createElement("div");
                placeholder.className = "cv-render-photo cv-render-photo-placeholder";
                placeholder.textContent = "Photo";
                frame.append(placeholder);
            }

            const name = document.createElement("h1");
            name.className = "cv-render-name";
            name.textContent = model.name;
            frame.append(name);

            const role = document.createElement("p");
            role.className = "cv-render-role";
            role.textContent = "CV Profile";
            frame.append(role);

            const sections = [
                ["Proficient in", model.skills || "Not provided"],
                ["Date of birth", model.birthDate || "Not provided"],
                ["Languages", model.languages.length ? model.languages.join(", ") : "No languages added"],
                ["Education", model.education || "Not provided"],
                ["Hobbies", model.hobbies || "Not provided"]
            ];
            for (const [heading, value] of sections) {
                const sectionHeading = document.createElement("h2");
                sectionHeading.textContent = heading;
                const sectionValue = document.createElement("p");
                sectionValue.textContent = value;
                frame.append(sectionHeading, sectionValue);
            }

            for (const sticker of model.stickers) {
                if (!sticker?.sticker) continue;
                const item = document.createElement("span");
                item.className = "cv-render-sticker";
                item.textContent = sticker.sticker;
                item.style.left = `${Math.max(0, Math.min(100, Number(sticker.x) || 0))}%`;
                item.style.top = `${Math.max(0, Math.min(100, Number(sticker.y) || 0))}%`;
                frame.append(item);
            }

            sheet.append(frame);
            return sheet;
        },

        download(cv) {
            const sheet = this.create(cv);
            const cloned = sheet.cloneNode(true);
            const photo = cloned.querySelector(".cv-render-photo");
            let photoHtml = "";
            if (photo && photo.tagName === "IMG") {
                photoHtml = `<img src="${photo.src.replace(/"/g, "&quot;")}" alt="Profile photo">`;
            }

            const model = this.normalize(cv);
            const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (character) => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                "\"": "&quot;",
                "'": "&#039;"
            })[character]);
            const stickersHtml = model.stickers.map((sticker) =>
                `<span style="position:absolute;left:${Number(sticker.x) || 0}%;top:${Number(sticker.y) || 0}%;font-size:34px">${escapeHtml(sticker.sticker)}</span>`
            ).join("");

            const html = `<!doctype html>
<html><head><meta charset="utf-8"><title>${escapeHtml(model.name)}</title>
<style>body{margin:0;display:grid;place-items:center;min-height:100vh;background:#eef2f8;font-family:Inter,Segoe UI,Arial,sans-serif}.cv{position:relative;width:min(700px,calc(100% - 32px));border:14px solid ${model.frameColour};border-radius:22px;background:${model.backgroundColour};padding:42px;box-sizing:border-box}.cv-photo{width:112px;height:112px;border-radius:50%;object-fit:cover}.cv h1{margin:16px 0 4px}.cv h2{margin:18px 0 4px;color:${model.frameColour};font-size:14px;text-transform:uppercase}.cv p{margin:0;line-height:1.6}</style></head>
<body><main class="cv">${photoHtml}<h1>${escapeHtml(model.name)}</h1><p>CV Profile</p><h2>Proficient in</h2><p>${escapeHtml(model.skills || "Not provided")}</p><h2>Date of birth</h2><p>${escapeHtml(model.birthDate || "Not provided")}</p><h2>Languages</h2><p>${escapeHtml(model.languages.join(", ") || "No languages added")}</p><h2>Education</h2><p>${escapeHtml(model.education || "Not provided")}</p><h2>Hobbies</h2><p>${escapeHtml(model.hobbies || "Not provided")}</p>${stickersHtml}</main></body></html>`;
            const url = URL.createObjectURL(new Blob([html], { type: "text/html;charset=utf-8" }));
            const link = document.createElement("a");
            link.href = url;
            link.download = `${model.name.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "") || "cv"}.html`;
            document.body.append(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        }
    };
})();
