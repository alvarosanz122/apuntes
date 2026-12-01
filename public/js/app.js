const uploadForm = document.querySelector("#upload-form");
const fileInput = document.querySelector("#documents");
const libraryStatus = document.querySelector("#library-status");
const documentList = document.querySelector("#document-list");
const chatForm = document.querySelector("#chat-form");
const question = document.querySelector("#question");
const conversation = document.querySelector("#conversation");
const quizButton = document.querySelector("#quiz-button");

function addMessage(className, text) {
  const item = document.createElement("p");
  item.className = className;
  item.textContent = text;
  conversation.appendChild(item);
  conversation.scrollTop = conversation.scrollHeight;
  return item;
}

async function loadDocuments() {
  const response = await fetch("documents.php");
  const data = await response.json();
  documentList.replaceChildren();
  for (const doc of data.documents) {
  const item = document.createElement("li");
  const name = document.createElement("span");
  name.textContent = doc.original_name + " ";
  const remove = document.createElement("button");
  remove.type = "button";
  remove.textContent = "Eliminar";
  remove.addEventListener("click", async () => {
    if (!confirm(`¿Eliminar ${doc.original_name}?`)) return;
    const response = await fetch("delete-document.php", {
      method: "POST", headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id: doc.id })
    });
    const result = await response.json();
    if (!response.ok) { libraryStatus.textContent = result.error || "No se pudo eliminar."; return; }
    await loadDocuments();
  });
  item.append(name, remove);
  documentList.appendChild(item);
}
  libraryStatus.textContent = data.documents.length
    ? `${data.documents.length} documento(s) en la biblioteca.`
    : "Todavía no se han cargado documentos.";
}

uploadForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (!fileInput.files.length) {
    libraryStatus.textContent = "Selecciona uno o más archivos primero.";
    return;
  }
  const button = uploadForm.querySelector("button");
  button.disabled = true;
  libraryStatus.textContent = "Leyendo documentos y creando fragmentos...";
  try {
    const response = await fetch("upload.php", { method: "POST", body: new FormData(uploadForm) });
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || "No se pudo guardar el archivo.");
    fileInput.value = "";
    await loadDocuments();
    libraryStatus.textContent = "Documento(s) añadidos. Ya puedes preguntar sobre ellos.";
  } catch (error) {
    libraryStatus.textContent = "Error: " + error.message;
  } finally {
    button.disabled = false;
  }
});

loadDocuments().catch((error) => {
  libraryStatus.textContent = "No se pudo cargar la biblioteca: " + error.message;
});

quizButton.addEventListener("click", async () => {
  const status = addMessage("status", "Preparando un cuestionario con tus apuntes...");
  quizButton.disabled = true;
  try {
    const response = await fetch("chat.php", {
      method: "POST", headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ mode: "quiz" })
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || "Error del servidor.");
    status.remove();
    addMessage("assistant-message", data.reply);
    if (Array.isArray(data.sources) && data.sources.length) {
      const names = [...new Set(data.sources.map((source) => source.name))];
      addMessage("source-list", "Cuestionario basado en: " + names.join(", "));
    }
  } catch (error) {
    status.textContent = "No se pudo crear el cuestionario: " + error.message;
  } finally {
    quizButton.disabled = false;
  }
});