const projects = document.querySelector("#projects");
const refresh = document.querySelector("#refresh");
const copyJson = document.querySelector("#copy-json");
const copyStatus = document.querySelector("#copy-status");
let currentSnapshot = null;

function text(value) {
  return document.createTextNode(String(value));
}

function cell(value, className = "") {
  const element = document.createElement("td");
  element.className = className;
  element.append(text(value));
  return element;
}

function projectRow(row) {
  const tr = document.createElement("tr");
  const identity = document.createElement("td");
  const label = document.createElement("strong");
  label.append(text(row.label));
  const repository = document.createElement("small");
  repository.append(text(row.repository));
  identity.append(label, repository);

  const status = document.createElement("td");
  const badge = document.createElement("span");
  badge.className = `badge ${row.ok ? "online" : "offline"}`;
  badge.append(text(row.ok ? "Działa" : "Problem"));
  status.append(badge);

  const publication = document.createElement("td");
  const publicationBadge = document.createElement("span");
  publicationBadge.className = `badge publication-${row.publication_state}`;
  const pubText = row.publication_state === "verified"
    ? "Potwierdzona"
    : row.publication_state === "not_verified"
      ? "Niepotwierdzona"
      : "Brak dowodu";
  publicationBadge.append(text(pubText));
  publication.append(publicationBadge);

  const details = row.error === null ? "—" : row.error;
  tr.append(
    identity,
    cell(row.domain, "domain"),
    status,
    publication,
    cell(row.status || "—", "numeric"),
    cell(`${row.latency_ms} ms`, "numeric"),
    cell(details, row.error === null ? "details" : "details error"),
  );
  return tr;
}

function exportSnapshot(data) {
  return {
    schema: data.schema,
    service: data.service,
    release_fingerprint: data.release_fingerprint,
    generated_at: data.timestamp,
    summary: data.summary,
    projects: data.services.map((row) => ({
      project_id: row.project_id,
      repository: row.repository,
      label: row.label,
      domain: row.domain,
      state: row.state,
      availability_state: row.availability_state,
      publication_state: row.publication_state,
      verification_mode: row.verification_mode,
      http_status: row.status,
      latency_ms: row.latency_ms,
      error: row.error,
    })),
  };
}

async function writeClipboard(value) {
  if (navigator.clipboard && window.isSecureContext) {
    await navigator.clipboard.writeText(value);
    return;
  }
  const textarea = document.createElement("textarea");
  textarea.value = value;
  textarea.setAttribute("readonly", "");
  textarea.className = "clipboard-fallback";
  document.body.append(textarea);
  textarea.select();
  const copied = document.execCommand("copy");
  textarea.remove();
  if (!copied) throw new Error("clipboard_unavailable");
}

async function load() {
  refresh.disabled = true;
  try {
    const response = await fetch(`/health.php?t=${Date.now()}`, {cache: "no-store"});
    if (!response.ok) throw new Error("status_http_error");
    const data = await response.json();
    currentSnapshot = exportSnapshot(data);
    projects.replaceChildren(...data.services.map(projectRow));
    copyJson.disabled = false;
    copyStatus.textContent = "";
    document.querySelector("#healthy").textContent = data.summary.healthy;
    document.querySelector("#failed").textContent = data.summary.failed;
    document.querySelector("#percentage").textContent = `${data.summary.health_percentage}%`;
    document.querySelector("#verified").textContent = data.summary.publication_verified;
    const state = document.querySelector("#state");
    state.textContent = data.status === "healthy"
      ? "Wszystkie usługi są osiągalne"
      : data.status === "degraded"
        ? "Część usług jest nieosiągalna"
        : "Usługi są nieosiągalne";
    document.querySelector("#dot").className = `dot ${data.status}`;
    document.querySelector("#updated").textContent = `Ostatnia aktualizacja: ${new Date(data.timestamp).toLocaleString("pl-PL")}`;
  } catch {
    currentSnapshot = null;
    copyJson.disabled = true;
    const unavailable = document.createElement("tr");
    const message = cell("Nie udało się pobrać danych usług.", "empty");
    message.colSpan = 7;
    unavailable.append(message);
    projects.replaceChildren(unavailable);
    document.querySelector("#state").textContent = "Nie udało się pobrać stanu";
    document.querySelector("#dot").className = "dot unhealthy";
    document.querySelector("#updated").textContent = "Spróbuj ponownie za chwilę.";
  } finally {
    refresh.disabled = false;
  }
}

refresh.addEventListener("click", load);
copyJson.addEventListener("click", async () => {
  if (!currentSnapshot) return;
  try {
    await writeClipboard(JSON.stringify(currentSnapshot, null, 2));
    copyStatus.textContent = "Skopiowano raport JSON.";
  } catch {
    copyStatus.textContent = "Nie udało się skopiować JSON.";
  }
});
load();
