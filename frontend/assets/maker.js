(() => {
    const form = document.getElementById("cv-form");
    if (!form) {
        return;
    }
    form.addEventListener("submit", (event) => event.preventDefault());

    const elements = {
        name: document.getElementById("cv-name"),
        skills: document.getElementById("cv-skills"),
        hobbies: document.getElementById("cv-hobbies"),
        education: document.getElementById("education-level"),
        day: document.getElementById("birth-day"),
        month: document.getElementById("birth-month"),
        year: document.getElementById("birth-year"),
        language: document.getElementById("spoken-language")
    };
    const languages = [];
    const preview = document.getElementById("cv-preview");
    const status = document.getElementById("maker-status");
    let tempId = 1;
    let stickers = [];
    let editingCvId = null;
    let savedPhoto = null;

    const makerIdMatch = window.location.hash.match(/^#\/maker\/([1-9][0-9]*)/);
    editingCvId = makerIdMatch ? Number(makerIdMatch[1]) : null;
    const uploadButton = document.getElementById("upload-cv");
    if (uploadButton) {
        const user = window.CVerApi?.getUser();
    }

    for (let day = 1; day <= 31; day += 1) {
        elements.day.add(new Option(String(day).padStart(2, "0"), day));
    }
    const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
    monthNames.forEach((name, index) => elements.month.add(new Option(name, index + 1)));
    for (let year = new Date().getFullYear(); year >= 1940; year -= 1) {
        elements.year.add(new Option(String(year), year));
    }

    ["English", "Bosnian", "Croatian", "Serbian", "German", "French", "Spanish", "Italian", "Turkish", "Arabic", "Chinese", "Japanese", "Korean", "Portuguese", "Dutch", "Russian"].forEach((language) => {
        elements.language.add(new Option(language, language));
    });

    // Browsers report colours as rgb(...), but the API expects #rrggbb.
    const toHex = (colour, fallback) => {
        if (/^#[0-9a-f]{6}$/i.test(colour)) return colour;
        const parts = String(colour).match(/\d+/g);
        return parts && parts.length >= 3
            ? `#${parts.slice(0, 3).map((part) => Number(part).toString(16).padStart(2, "0")).join("")}`
            : fallback;
    };

    const updatePreview = () => {
        const allBirthParts = elements.day.value && elements.month.value && elements.year.value;
        const birthDate = allBirthParts
            ? `${elements.year.value}-${String(elements.month.value).padStart(2, "0")}-${String(elements.day.value).padStart(2, "0")}`
            : null;
        const birthLabel = birthDate
            ? `${elements.day.value} ${elements.month.selectedOptions[0]?.text} ${elements.year.value}`
            : "Not provided";

        const sheet = window.CVerCvRenderer?.create({
            name: elements.name.value.trim() || "Your Name",
            content: {
                full_name: elements.name.value.trim() || "Your Name",
                skills: elements.skills.value.trim(),
                birth_date: birthDate,
                languages,
                education: elements.education.value,
                hobbies: elements.hobbies.value.trim(),
                photo: savedPhoto,
                background_colour: toHex(preview.style.backgroundColor, "#f7f4ee"),
                frame_colour: toHex(preview.style.borderColor, "#334b91"),
                stickers
            }
        });
        if (sheet) {
            preview.replaceChildren(sheet);
            sheet.queryed = false;
            sheet.querySelectorAll(".cv-render-sticker").forEach((stickerElement, stickerIndex) => {
                stickerElement.setAttribute("draggable", "true");
                stickerElement.addEventListener("dblclick", () => {
                    stickers.splice(stickerIndex, 1);
                    updatePreview();
                });
                stickerElement.addEventListener("pointerdown", (event) => {
                    stickerElement.setPointerCapture?.(event.pointerId);
                    const move = (moveEvent) => {
                        const rect = sheet.getBoundingClientRect();
                        const x = ((moveEvent.clientX - rect.left) / rect.width) * 100;
                        const y = ((moveEvent.clientY - rect.top) / rect.height) * 100;
                        stickers[stickerIndex].x = Math.max(0, Math.min(100, x));
                        stickers[stickerIndex].y = Math.max(0, Math.min(100, y));
                        updatePreview();
                    };
                    const end = () => {
                        stickerElement.removeEventListener("pointermove", move);
                        stickerElement.removeEventListener("pointerup", end);
                    };
                    stickerElement.addEventListener("pointermove", move);
                    stickerElement.addEventListener("pointerup", end);
                });
            });
        }
    };

    [elements.name, elements.skills, elements.hobbies, elements.education, elements.day, elements.month, elements.year].forEach((element) => {
        element.addEventListener("input", updatePreview);
        element.addEventListener("change", updatePreview);
    });

    if (editingCvId && window.CVerApi) {
        window.CVerApi.request(`/cvs/${editingCvId}`).then((cv) => {
            const content = cv.content;
            if (!content) {
                status.textContent = "No content saved for this CV.";
                updatePreview();
                return;
            }
            elements.name.value = content.full_name || cv.name || "";
            elements.skills.value = content.skills || "";
            elements.hobbies.value = content.hobbies || "";
            elements.education.value = content.education || "";
            languages.splice(0, languages.length, ...(Array.isArray(content.languages) ? content.languages : []));
            document.getElementById("language-list").replaceChildren();
            for (const language of languages) {
                const tag = document.createElement("span");
                tag.className = "maker-language-tag";
                tag.textContent = language;
                document.getElementById("language-list").append(tag);
            }
            if (content.birth_date) {
                const [year, month, day] = content.birth_date.split("-");
                elements.year.value = year || "";
                elements.month.value = month ? String(Number(month)) : "";
                elements.day.value = day ? String(Number(day)) : "";
            }
            savedPhoto = content.photo || null;
            stickers = Array.isArray(content.stickers) ? content.stickers.map((item) => ({ ...item })) : [];
            tempId = Number(cv.temp_id) || 1;
            document.querySelectorAll("[data-temp-id]").forEach((button) => {
                const active = Number(button.dataset.tempId) === tempId;
                button.classList.toggle("is-active", active);
                button.setAttribute("aria-pressed", String(active));
            });
            preview.style.backgroundColor = content.background_colour || "#f7f4ee";
            preview.style.borderColor = content.frame_colour || "#334b91";
            if (savedPhoto) {
                photoPreview.src = savedPhoto;
                photoPreview.hidden = false;
                photoPlaceholder.hidden = true;
            }
            updatePreview();
        }).catch((error) => {
            status.textContent = error.status === 404
                ? "This CV is not available."
                : error.message;
        });
    }

    document.getElementById("add-language").addEventListener("click", () => {
        const language = elements.language.value;
        if (!language || languages.includes(language)) {
            return;
        }
        languages.push(language);
        const tag = document.createElement("span");
        tag.className = "maker-language-tag";
        const text = document.createElement("span");
        text.textContent = language;
        const remove = document.createElement("button");
        remove.type = "button";
        remove.textContent = "×";
        remove.setAttribute("aria-label", `Remove ${language}`);
        remove.addEventListener("click", () => {
            languages.splice(languages.indexOf(language), 1);
            tag.remove();
            updatePreview();
        });
        tag.append(text, remove);
        document.getElementById("language-list").append(tag);
        updatePreview();
    });

    const photoInput = document.getElementById("cv-photo");
    const photoDrop = document.getElementById("photo-drop");
    const photoPreview = document.getElementById("photo-preview");
    const photoPlaceholder = document.getElementById("photo-placeholder");
    const previewPhoto = document.getElementById("preview-photo");

    const applyPhoto = (file) => {
        if (!file || !file.type.startsWith("image/")) {
            status.textContent = "Please select a valid image file.";
            return;
        }
        const reader = new FileReader();
        reader.addEventListener("load", () => {
            const image = new Image();
            image.addEventListener("load", () => {
                const scale = Math.min(1, 600 / Math.max(image.width, image.height));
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
                    status.textContent = "Please choose a smaller photo.";
                    return;
                }
                savedPhoto = dataUrl;
                photoPreview.src = dataUrl;
                photoPreview.hidden = false;
                photoPlaceholder.hidden = true;
                updatePreview();
            });
            image.src = reader.result;
        });
        reader.readAsDataURL(file);
    };

    photoInput.addEventListener("change", () => applyPhoto(photoInput.files[0]));
    ["dragenter", "dragover"].forEach((eventName) => {
        photoDrop.addEventListener(eventName, (event) => {
            event.preventDefault();
            photoDrop.classList.add("is-dragging");
        });
    });
    ["dragleave", "drop"].forEach((eventName) => {
        photoDrop.addEventListener(eventName, (event) => {
            event.preventDefault();
            photoDrop.classList.remove("is-dragging");
        });
    });
    photoDrop.addEventListener("drop", (event) => applyPhoto(event.dataTransfer.files[0]));

    const colourToggle = document.getElementById("colour-toggle");
    const colourPanel = document.getElementById("colour-panel");
    colourToggle.addEventListener("click", () => {
        const open = colourPanel.hidden;
        colourPanel.hidden = !open;
        colourToggle.setAttribute("aria-expanded", String(open));
    });

    let colourTarget = "background";
    document.querySelectorAll("[data-colour-target]").forEach((button) => {
        button.addEventListener("click", () => {
            colourTarget = button.dataset.colourTarget;
            document.querySelectorAll("[data-colour-target]").forEach((choice) => {
                const active = choice === button;
                choice.classList.toggle("is-active", active);
                choice.setAttribute("aria-pressed", String(active));
            });
        });
    });

    document.querySelectorAll("[data-colour]").forEach((button) => {
        button.addEventListener("click", () => {
            if (colourTarget === "frame") {
                preview.style.borderColor = button.dataset.colour;
            } else {
                preview.style.backgroundColor = button.dataset.colour;
            }
        });
    });
    document.getElementById("custom-colour").addEventListener("input", (event) => {
        if (colourTarget === "frame") {
            preview.style.borderColor = event.target.value;
        } else {
            preview.style.backgroundColor = event.target.value;
        }
    });

    document.querySelectorAll("[data-temp-id]").forEach((button) => {
        button.addEventListener("click", () => {
            tempId = Number(button.dataset.tempId);
            document.querySelectorAll("[data-temp-id]").forEach((choice) => {
                const active = choice === button;
                choice.classList.toggle("is-active", active);
                choice.setAttribute("aria-pressed", String(active));
            });
            if (tempId === 2) {
                preview.style.backgroundColor = "#eef3ff";
                preview.style.borderColor = "#4569e8";
            } else if (tempId === 3) {
                preview.style.backgroundColor = "#f5ddcf";
                preview.style.borderColor = "#b77958";
            } else {
                preview.style.backgroundColor = "#f7f4ee";
                preview.style.borderColor = "#334b91";
            }
            updatePreview();
        });
    });

    const stickersToggle = document.getElementById("stickers-toggle");
    const stickersPanel = document.getElementById("stickers-panel");
    stickersToggle.addEventListener("click", () => {
        const open = stickersPanel.hidden;
        stickersPanel.hidden = !open;
        stickersToggle.setAttribute("aria-expanded", String(open));
    });

    const stickerList = document.getElementById("maker-sticker-list");
    ["⭐","🎓","💼","🚀","🎨","💡","🏆","✨","📚","💻"].forEach((emoji) => {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "maker-sticker-choice";
        button.textContent = emoji;
        button.setAttribute("aria-label", `Add ${emoji} sticker`);
        button.addEventListener("click", () => {
            stickers.push({ sticker: emoji, x: 50, y: 50 });
            updatePreview();
        });
        stickerList?.append(button);
    });

    stickerList?.addEventListener("dblclick", (event) => {
        const target = event.target;
        if (!(target instanceof HTMLButtonElement)) return;
        stickers = stickers.filter((item) => item.sticker !== target.textContent);
        updatePreview();
    });

    const leaveModal = document.getElementById("maker-leave-modal");
    const leaveCancel = document.getElementById("maker-leave-cancel");
    const leaveConfirm = document.getElementById("maker-leave-confirm");
    const leaveMaker = () => {
        const target = window.cverMakerLeaveTarget
            || window.cverMakerReturnRoute
            || sessionStorage.getItem("cver-last-view")
            || "#/main";
        window.cverMakerLeaveTarget = null;
        window.cverMakerReturnRoute = null;
        window.cverMakerLeaveConfirmed = true;
        window.location.hash = target;
    };
    // Ask before leaving only when there are unsaved changes.
    window.cverMakerClean = true;
    const markUnsaved = (event) => {
        const target = event.target;
        if (target.closest("#save-draft-cv, #upload-cv, #download-cv, #maker-back, #maker-leave-modal")) return;
        if (event.type === "click" && !target.closest("button")) return;
        if (event.type === "pointerdown" && !target.closest(".cv-render-sticker")) return;
        window.cverMakerClean = false;
    };
    const makerPage = form.closest("main") || form;
    ["input", "change", "drop", "click", "pointerdown"].forEach((name) => {
        makerPage.addEventListener(name, markUnsaved, true);
    });

    document.getElementById("maker-back").addEventListener("click", () => {
        if (window.cverMakerClean) {
            leaveMaker();
            return;
        }
        leaveModal.hidden = false;
        leaveCancel.focus();
    });
    leaveCancel.addEventListener("click", () => {
        leaveModal.hidden = true;
        document.getElementById("maker-back").focus();
    });
    leaveConfirm.addEventListener("click", leaveMaker);
    leaveModal.addEventListener("click", (event) => {
        if (event.target === leaveModal) {
            leaveModal.hidden = true;
        }
    });

    document.getElementById("download-cv").addEventListener("click", () => {
        window.CVerCvRenderer.download(buildCvRecord());
    });

    const getBirthDate = () => {
        if (!elements.day.value || !elements.month.value || !elements.year.value) return null;
        return `${elements.year.value}-${String(elements.month.value).padStart(2, "0")}-${String(elements.day.value).padStart(2, "0")}`;
    };

    const buildCvRecord = () => ({
        id: editingCvId,
        name: elements.name.value.trim() || "Untitled CV",
        temp_id: tempId,
        content: {
            full_name: elements.name.value.trim() || "Your Name",
            skills: elements.skills.value.trim(),
            birth_date: getBirthDate(),
            languages: [...languages],
            education: elements.education.value,
            hobbies: elements.hobbies.value.trim(),
            photo: savedPhoto,
            background_colour: toHex(preview.style.backgroundColor, "#f7f4ee"),
            frame_colour: toHex(preview.style.borderColor, "#334b91"),
            stickers: stickers.map((item) => ({ ...item }))
        }
    });

    const saveCv = async (statusValue) => {
        const user = window.CVerApi?.getUser();
        if (!user) {
            status.textContent = "Sign in before saving a CV.";
            return null;
        }
        if (!elements.name.value.trim()) {
            status.textContent = "Enter a CV name.";
            return null;
        }

        const buttons = [document.getElementById("save-draft-cv"), document.getElementById("upload-cv")];
        buttons.forEach((button) => { if (button) button.disabled = true; });
        const record = buildCvRecord();
        const body = {
            name: record.name,
            status: statusValue,
            temp_id: record.temp_id,
            content: record.content
        };
        try {
            let saved;
            if (editingCvId) {
                saved = await window.CVerApi.request(`/cvs/${editingCvId}`, {
                    method: "PUT",
                    body: JSON.stringify(body)
                });
            } else {
                saved = await window.CVerApi.request("/cvs", {
                    method: "POST",
                    body: JSON.stringify(body)
                });
                editingCvId = saved.id;
                window.history.replaceState(null, "", `#/maker/${saved.id}`);
            }
            return saved;
        } catch (error) {
            status.textContent = error.message;
            window.cverMakerClean = false;
            return null;
        } finally {
            buttons.forEach((button) => { if (button) button.disabled = false; });
        }
    };

    document.getElementById("save-draft-cv").addEventListener("click", async () => {
        const saved = await saveCv("draft");
        if (saved) {
            status.textContent = "Draft saved.";
            window.cverMakerClean = true;
        }
    });

    document.getElementById("upload-cv").addEventListener("click", async () => {
        const saved = await saveCv("completed");
        if (!saved) return;
        try {
            await window.CVerApi.request(`/cvs/${saved.id}/publish`, {
                method: "POST",
                body: JSON.stringify({
                    title: saved.name,
                    body: `Proficient in: ${saved.content?.skills || "Not provided"}`
                })
            });
            status.textContent = "CV posted successfully.";
            window.cverMakerClean = true;
        } catch (error) {
            status.textContent = error.status === 404
                ? "The publish endpoint is not available yet."
                : error.message;
        }
    });

    updatePreview();
})();
