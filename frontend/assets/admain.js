(() => {
    if (!window.CVerApi) return;

    const entities = [
        ["users", "id"],
        ["friendships", "relation_id"],
        ["posts", "id"],
        ["templates", "id"],
        ["styles", "id"],
        ["cvs", "id"],
        ["template-styles", "id"]
    ];

    const container = document.getElementById("admin-database");
    if (!container) return;

    const panel = document.createElement("div");
    panel.className = "admin-crud-panel";
    container.append(panel);

    const loadEntity = async (entityName, idField) => {
        try {
            const records = await window.CVerApi.request(`/${entityName}`);
            panel.replaceChildren();

            const heading = document.createElement("h3");
            heading.textContent = entityName;
            panel.append(heading);

            const createButton = document.createElement("button");
            createButton.type = "button";
            createButton.textContent = `Create ${entityName}`;
            createButton.addEventListener("click", async () => {
                const json = window.prompt(`Enter JSON for new ${entityName} record`);
                if (!json) return;
                try {
                    await window.CVerApi.request(`/${entityName}`, {
                        method: "POST",
                        body: json
                    });
                    await loadEntity(entityName, idField);
                } catch (error) {
                    window.alert(error.status === 403 ? "Admin permission required." : error.message);
                }
            });
            panel.append(createButton);

            for (const record of records) {
                const row = document.createElement("div");
                row.className = "admin-crud-row";
                const text = document.createElement("pre");
                text.textContent = JSON.stringify(record, null, 2);

                const editButton = document.createElement("button");
                editButton.type = "button";
                editButton.textContent = "Edit";
                editButton.addEventListener("click", async () => {
                    const json = window.prompt("Enter updated fields as JSON", JSON.stringify(record));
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

                const deleteButton = document.createElement("button");
                deleteButton.type = "button";
                deleteButton.textContent = "Delete";
                deleteButton.addEventListener("click", async () => {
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

                row.append(text, editButton, deleteButton);
                panel.append(row);
            }
        } catch (error) {
            panel.textContent = error.status === 403
                ? "Admin permission required."
                : error.message;
        }
    };

    const tabs = document.createElement("nav");
    tabs.className = "admin-crud-tabs";
    for (const [entityName, idField] of entities) {
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = entityName;
        button.addEventListener("click", () => loadEntity(entityName, idField));
        tabs.append(button);
    }
    container.prepend(tabs);
    loadEntity("users", "id");
})();
