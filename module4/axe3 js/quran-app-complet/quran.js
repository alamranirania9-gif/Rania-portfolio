const API_URL = "https://api.quran.com/api/v4";

let chapters = [];
let reciters = [];
let currentChapters = [];

const reciterSelect = document.getElementById("reciterSelect");
const searchInput = document.getElementById("searchInput");
const sortSelect = document.getElementById("sortSelect");
const typeFilter = document.getElementById("typeFilter");
const randomBtn = document.getElementById("randomBtn");
const tracksContainer = document.getElementById("tracksContainer");
const statusMessage = document.getElementById("statusMessage");
const trackCount = document.getElementById("trackCount");
const audioPlayer = document.getElementById("audioPlayer");
const playerTitle = document.getElementById("playerTitle");
const playerReciter = document.getElementById("playerReciter");

// Requête Fetch avec contrôle du statut HTTP.
async function fetchJSON(url) {
    const response = await fetch(url);
    if (!response.ok) {
        throw new Error(`Erreur HTTP ${response.status}`);
    }
    return response.json();
}

async function loadChapters() {
    const data = await fetchJSON(`${API_URL}/chapters?language=fr`);
    return data.chapters || [];
}

async function loadReciters() {
    const data = await fetchJSON(`${API_URL}/resources/recitations?language=fr`);
    return data.recitations || [];
}

function getReciterName(reciter) {
    return reciter.reciter_name || reciter.name || reciter.translated_name?.name ||
        reciter.style || `Récitant ${reciter.id}`;
}

function populateReciters() {
    reciterSelect.innerHTML = "";
    reciters.forEach((reciter) => {
        const option = document.createElement("option");
        option.value = reciter.id;
        option.textContent = getReciterName(reciter);
        reciterSelect.appendChild(option);
    });
    document.getElementById("reciterTotal").textContent = reciters.length;
}

async function loadAudio(reciterId, chapterId) {
    const data = await fetchJSON(
        `${API_URL}/chapter_recitations/${reciterId}/${chapterId}`
    );
    return data.audio_file;
}

function getRevelationLabel(chapter) {
    const place = (chapter.revelation_place || "").toLowerCase();
    if (place.includes("makkah") || place.includes("mecca")) return "Mecquoise";
    if (place.includes("madinah") || place.includes("medina")) return "Médinoise";
    return chapter.revelation_place || "Sourate";
}

function getFilteredChapters() {
    const keyword = searchInput.value.trim().toLocaleLowerCase("fr");
    const selectedType = typeFilter.value;

    let result = chapters.filter((chapter) => {
        const name = (chapter.name_simple || "").toLocaleLowerCase("fr");
        const arabic = chapter.name_arabic || "";
        const matchesSearch = name.includes(keyword) ||
            arabic.includes(keyword) || String(chapter.id).includes(keyword);

        const place = (chapter.revelation_place || "").toLowerCase();
        const matchesType = selectedType === "all" ||
            (selectedType === "makkah" && (place.includes("makkah") || place.includes("mecca"))) ||
            (selectedType === "madinah" && (place.includes("madinah") || place.includes("medina")));

        return matchesSearch && matchesType;
    });

    const sortMode = sortSelect.value;
    if (sortMode === "verses-desc") {
        result = [...result].sort((a, b) => b.verses_count - a.verses_count);
    } else if (sortMode === "verses-asc") {
        result = [...result].sort((a, b) => a.verses_count - b.verses_count);
    } else if (sortMode === "name") {
        result = [...result].sort((a, b) => a.name_simple.localeCompare(b.name_simple, "fr"));
    } else {
        result = [...result].sort((a, b) => a.id - b.id);
    }
    return result;
}

function renderTracks(list) {
    tracksContainer.innerHTML = "";
    trackCount.textContent = `${list.length} / ${chapters.length} sourates`;

    if (!list.length) {
        const empty = document.createElement("div");
        empty.className = "empty-state";
        empty.textContent = "Aucune sourate ne correspond à votre recherche.";
        tracksContainer.appendChild(empty);
        return;
    }

    // map() et déstructuration : préparer les informations des cartes.
    const cardsData = list.map(({ id, name_simple, name_arabic, verses_count, revelation_place }) => ({
        id, name_simple, name_arabic, verses_count, revelation_place
    }));

    // forEach() : créer et afficher chaque carte dans le DOM.
    cardsData.forEach((chapter) => {
        const card = document.createElement("article");
        card.className = "surah-card";

        const number = document.createElement("div");
        number.className = "surah-number";
        number.textContent = chapter.id;

        const details = document.createElement("div");
        details.className = "surah-details";

        const title = document.createElement("h3");
        title.textContent = chapter.name_simple;

        const meta = document.createElement("p");
        meta.textContent = `${chapter.verses_count} versets · ${getRevelationLabel(chapter)}`;

        details.append(title, meta);

        const arabic = document.createElement("div");
        arabic.className = "surah-arabic";
        arabic.lang = "ar";
        arabic.dir = "rtl";
        arabic.textContent = chapter.name_arabic || "";

        const play = document.createElement("button");
        play.className = "play-button";
        play.type = "button";
        play.title = `Écouter ${chapter.name_simple}`;
        play.setAttribute("aria-label", `Écouter ${chapter.name_simple}`);
        play.textContent = "▶";

        play.addEventListener("click", () => playChapter(chapter, play));

        card.append(number, details, arabic, play);
        tracksContainer.appendChild(card);
    });
}

async function playChapter(chapter, button) {
    const reciterId = reciterSelect.value;
    if (!reciterId) {
        statusMessage.textContent = "Veuillez choisir un récitant.";
        return;
    }

    const reciter = reciters.find((item) => String(item.id) === String(reciterId));
    button.disabled = true;
    button.textContent = "…";
    statusMessage.textContent = `Chargement de ${chapter.name_simple}...`;

    try {
        const audioFile = await loadAudio(reciterId, chapter.id);
        const audioUrl = audioFile?.audio_url || audioFile?.url;

        if (!audioUrl) {
            throw new Error("Le fichier audio n'est pas disponible pour cette sourate.");
        }

        audioPlayer.src = audioUrl;
        playerTitle.textContent = `${chapter.id}. ${chapter.name_simple}`;
        playerReciter.textContent = getReciterName(reciter || {});
        audioPlayer.load();

        try {
            await audioPlayer.play();
            statusMessage.textContent = `Lecture : ${chapter.name_simple}`;
        } catch {
            statusMessage.textContent = "Récitation prête : appuyez sur Lecture dans le lecteur en bas.";
        }
    } catch (error) {
        statusMessage.textContent = error.message;
    } finally {
        button.disabled = false;
        button.textContent = "▶";
    }
}

function refreshList() {
    currentChapters = getFilteredChapters();
    renderTracks(currentChapters);
}

searchInput.addEventListener("input", refreshList);
sortSelect.addEventListener("change", refreshList);
typeFilter.addEventListener("change", refreshList);

randomBtn.addEventListener("click", () => {
    if (!chapters.length) return;
    const index = Math.floor(Math.random() * chapters.length);
    const randomChapter = chapters[index];
    searchInput.value = "";
    typeFilter.value = "all";
    sortSelect.value = "number";
    refreshList();

    const card = [...tracksContainer.querySelectorAll(".surah-card")]
        .find((element) => element.querySelector(".surah-number")?.textContent === String(randomChapter.id));

    if (card) {
        card.scrollIntoView({ behavior: "smooth", block: "center" });
        card.classList.add("highlight-card");
        card.style.borderColor = "var(--gold)";
        setTimeout(() => {
            card.style.borderColor = "";
        }, 1800);
    }
    statusMessage.textContent = `Votre sourate surprise : ${randomChapter.name_simple}`;
});

// Raccourci clavier pour accéder à la recherche.
document.addEventListener("keydown", (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
        event.preventDefault();
        searchInput.focus();
    }
});

async function init() {
    try {
        statusMessage.textContent = "Connexion à Quran.com et chargement des données...";
        // Promise.all() : charger les sourates et les récitateurs en parallèle.
        const [loadedChapters, loadedReciters] = await Promise.all([
            loadChapters(),
            loadReciters()
        ]);

        chapters = loadedChapters;
        reciters = loadedReciters;
        currentChapters = [...chapters];

        document.getElementById("surahTotal").textContent = chapters.length;
        populateReciters();
        refreshList();

        statusMessage.textContent = "Les sourates sont chargées. Bonne écoute !";
        console.log("Nombre de sourates :", chapters.length);
        console.log("Nombre de récitateurs :", reciters.length);
    } catch (error) {
        statusMessage.textContent = `Impossible de charger les données : ${error.message}`;
        tracksContainer.innerHTML = '<div class="empty-state">Vérifiez votre connexion Internet puis rechargez la page.</div>';
        console.error("Erreur de chargement :", error);
    }
}

init();
