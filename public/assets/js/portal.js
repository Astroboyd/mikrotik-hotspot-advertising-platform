const video = document.getElementById("adVideo");
const button = document.getElementById("continueBtn");
const timerText = document.getElementById("timerText");
const percentText = document.getElementById("percentText");
const progressFill = document.getElementById("progressFill");
const systemMessage = document.getElementById("systemMessage");

let configuredSeconds = parseInt(button?.dataset.duration || "0", 10);
let requiredSeconds = configuredSeconds;
let maxWatchedSeconds = 0;
let completed = false;
let metadataLoaded = false;

function showMessage(type, text) {
    systemMessage.className = "system-message " + type;
    systemMessage.innerText = text;
}

function showButton() {
    completed = true;
    button.style.display = "block";
    timerText.innerText = "Publicidad completada. Ya puedes activar tu internet.";
    percentText.innerText = "100%";
    progressFill.style.width = "100%";
}

function updateProgress() {
    if (!requiredSeconds || requiredSeconds <= 0) {
        return;
    }

    const percent = Math.min(100, Math.floor((maxWatchedSeconds / requiredSeconds) * 100));
    percentText.innerText = percent + "%";
    progressFill.style.width = percent + "%";

    if (!completed) {
        timerText.innerText = "Tiempo visto: " + maxWatchedSeconds + " / " + requiredSeconds + " segundos";
    }

    if (percent >= 100 && !completed) {
        showButton();
    }
}

function prepareVideoDuration() {
    metadataLoaded = true;
    const realDuration = Math.floor(video.duration || 0);

    if (configuredSeconds <= 0) {
        requiredSeconds = realDuration;
    } else {
        requiredSeconds = configuredSeconds;
    }

    if (!requiredSeconds || requiredSeconds <= 0) {
        requiredSeconds = 1;
    }

    timerText.innerText = "Debes ver " + requiredSeconds + " segundos para activar tu internet.";
}

video.addEventListener("loadedmetadata", function () {
    prepareVideoDuration();
});

video.addEventListener("canplay", function () {
    if (!metadataLoaded) {
        prepareVideoDuration();
    }
});

video.addEventListener("timeupdate", function () {
    const currentTime = Math.floor(video.currentTime || 0);

    if (currentTime > maxWatchedSeconds) {
        maxWatchedSeconds = currentTime;
    }

    updateProgress();
});

video.addEventListener("ended", function () {
    maxWatchedSeconds = Math.floor(video.duration || maxWatchedSeconds || requiredSeconds);
    showButton();
});

video.addEventListener("seeking", function () {
    if (!completed && video.currentTime > maxWatchedSeconds + 2) {
        video.currentTime = maxWatchedSeconds;
    }
});

video.addEventListener("error", function () {
    showMessage("error", "No se pudo cargar el video. Revisa el archivo en la carpeta uploads.");
    timerText.innerText = "Error cargando anuncio.";
});

button.addEventListener("click", async function () {
    button.disabled = true;
    button.innerText = "Activando acceso...";
    showMessage("ok", "Validando anuncio completado...");

    const formData = new FormData();
    formData.append("view_id", button.dataset.viewId || "");
    formData.append("token", button.dataset.token || "");
    formData.append("mac", button.dataset.mac || "");
    formData.append("ip", button.dataset.ip || "");
    formData.append("watched_seconds", String(maxWatchedSeconds));
    formData.append("link_login", button.dataset.linkLogin || "");
    formData.append("link_orig", button.dataset.linkOrig || "http://neverssl.com");

    try {
        const response = await fetch("completar_anuncio.php", {
            method: "POST",
            body: formData,
            cache: "no-store"
        });

        const data = await response.json();

        if (data.success) {
            showMessage("ok", data.message || "Anuncio completado correctamente.");

            if (data.login_url && data.login_url.length > 0) {
                window.location.href = data.login_url;
                return;
            }

            button.innerText = "Anuncio completado";
            return;
        }

        button.disabled = false;
        button.innerText = "Intentar nuevamente";
        showMessage("error", data.message || "No se pudo activar el acceso.");
    } catch (error) {
        button.disabled = false;
        button.innerText = "Intentar nuevamente";
        showMessage("error", "Error de conexión con el servidor.");
    }
});
