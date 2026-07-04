/**
 * My Cinema — Frontend
 * Consomme l'API PHP (backend/index.php) via fetch pour gérer
 * les films, les salles et les séances.
 */
const API_URL = 'https://backend-production-81f96.up.railway.app/api';

let moviesPage = 1;
const MOVIES_PER_PAGE = 10;

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[char]));
}

function showMessage(elementId, text, isError) {
    const el = document.getElementById(elementId);
    el.textContent = text;
    el.className = 'message ' + (isError ? 'message-error' : 'message-success');
}

/* ============================= NAVIGATION ============================= */

function initNavigation() {
    document.querySelectorAll('.sidebar li').forEach((item) => {
        item.addEventListener('click', () => {
            document.querySelectorAll('.sidebar li').forEach((li) => li.classList.remove('active'));
            document.querySelectorAll('main > section').forEach((section) => section.setAttribute('hidden', ''));

            item.classList.add('active');
            document.getElementById(item.dataset.section).removeAttribute('hidden');
        });
    });
}

/* ============================== FILMS =============================== */

async function loadMovies(page = 1) {
    moviesPage = page;
    try {
        const response = await fetch(`${API_URL}/movies?page=${page}&limit=${MOVIES_PER_PAGE}`);
        const result = await response.json();
        renderMovies(result.data || []);
        renderMoviesPagination(result.page, result.limit, result.total);
    } catch (error) {
        console.error('Erreur lors du chargement des films :', error);
    }
}

// Liste complète (non paginée) utilisée pour remplir le <select> du formulaire de séance.
async function loadMoviesForSelect() {
    try {
        const response = await fetch(`${API_URL}/movies?page=1&limit=100`);
        const result = await response.json();
        populateMovieSelect(result.data || []);
    } catch (error) {
        console.error('Erreur lors du chargement des films :', error);
    }
}

function renderMovies(movies) {
    const tableBody = document.querySelector('#moviesTable tbody');
    tableBody.innerHTML = '';

    movies.forEach((movie) => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${escapeHtml(movie.title)}</td>
            <td>${escapeHtml(movie.genre)}</td>
            <td>${escapeHtml(movie.release_year)}</td>
            <td>${escapeHtml(movie.duration)} min</td>
            <td>${escapeHtml(movie.director)}</td>
            <td>
                <button class="btn-action btn-edit" data-id="${movie.id}">Modifier</button>
                <button class="btn-action btn-delete" data-id="${movie.id}">Supprimer</button>
            </td>`;
        row.querySelector('.btn-edit').addEventListener('click', () => editMovie(movie));
        row.querySelector('.btn-delete').addEventListener('click', () => deleteMovie(movie.id));
        tableBody.appendChild(row);
    });
}

function renderMoviesPagination(page, limit, total) {
    const container = document.getElementById('moviesPagination');
    const totalPages = Math.max(1, Math.ceil(total / limit));
    container.innerHTML = `
        <button ${page <= 1 ? 'disabled' : ''} id="moviesPrev">&laquo; Précédent</button>
        <span>Page ${page} / ${totalPages}</span>
        <button ${page >= totalPages ? 'disabled' : ''} id="moviesNext">Suivant &raquo;</button>`;

    document.getElementById('moviesPrev').addEventListener('click', () => loadMovies(page - 1));
    document.getElementById('moviesNext').addEventListener('click', () => loadMovies(page + 1));
}

function populateMovieSelect(movies) {
    const select = document.getElementById('movieSelect');
    const previousValue = select.value;
    select.innerHTML = '';
    movies.forEach((movie) => {
        const option = document.createElement('option');
        option.value = movie.id;
        option.textContent = movie.title;
        select.appendChild(option);
    });
    if (previousValue) {
        select.value = previousValue;
    }
}

function editMovie(movie) {
    document.getElementById('movieId').value = movie.id;
    document.getElementById('title').value = movie.title;
    document.getElementById('genre').value = movie.genre || '';
    document.getElementById('duration').value = movie.duration;
    document.getElementById('releaseYear').value = movie.release_year;
    document.getElementById('director').value = movie.director || '';
    document.getElementById('description').value = movie.description || '';
    document.getElementById('movieFormTitle').textContent = 'Modifier le film';
}

function resetMovieForm() {
    document.getElementById('movieForm').reset();
    document.getElementById('movieId').value = '';
    document.getElementById('movieFormTitle').textContent = 'Ajouter un film';
    document.getElementById('movieMessage').textContent = '';
}

async function saveMovie(event) {
    event.preventDefault();

    const id = document.getElementById('movieId').value;
    const data = {
        title: document.getElementById('title').value,
        genre: document.getElementById('genre').value,
        duration: document.getElementById('duration').value,
        release_year: document.getElementById('releaseYear').value,
        director: document.getElementById('director').value,
        description: document.getElementById('description').value,
    };

    try {
        const response = await fetch(id ? `${API_URL}/movies?id=${id}` : `${API_URL}/movies`, {
            method: id ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
        });
        const result = await response.json();

        if (!response.ok) {
            showMessage('movieMessage', result.error || 'Une erreur est survenue.', true);
            return;
        }

        showMessage('movieMessage', id ? 'Film modifié avec succès.' : 'Film ajouté avec succès.', false);
        resetMovieForm();
        loadMovies(moviesPage);
        loadMoviesForSelect();
    } catch (error) {
        console.error(error);
        showMessage('movieMessage', 'Impossible de contacter le serveur.', true);
    }
}

async function deleteMovie(id) {
    if (!confirm('Voulez-vous supprimer ce film ?')) return;

    try {
        const response = await fetch(`${API_URL}/movies?id=${id}`, { method: 'DELETE' });
        const result = await response.json();

        if (!response.ok) {
            alert(result.error || 'Suppression impossible.');
            return;
        }

        loadMovies(moviesPage);
        loadMoviesForSelect();
    } catch (error) {
        console.error(error);
        alert('Erreur lors de la suppression.');
    }
}

/* ============================== SALLES ================================ */

async function loadRooms() {
    try {
        const response = await fetch(`${API_URL}/rooms`);
        const rooms = await response.json();
        renderRooms(rooms);
        populateRoomSelect(rooms);
    } catch (error) {
        console.error('Erreur lors du chargement des salles :', error);
    }
}

function renderRooms(rooms) {
    const tableBody = document.querySelector('#roomsTable tbody');
    tableBody.innerHTML = '';

    rooms.forEach((room) => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${escapeHtml(room.name)}</td>
            <td>${escapeHtml(room.capacity)}</td>
            <td>${escapeHtml(room.type)}</td>
            <td>
                <button class="btn-action btn-edit" data-id="${room.id}">Modifier</button>
                <button class="btn-action btn-delete" data-id="${room.id}">Supprimer</button>
            </td>`;
        row.querySelector('.btn-edit').addEventListener('click', () => editRoom(room));
        row.querySelector('.btn-delete').addEventListener('click', () => deleteRoom(room.id));
        tableBody.appendChild(row);
    });
}

function populateRoomSelect(rooms) {
    const select = document.getElementById('roomSelect');
    const previousValue = select.value;
    select.innerHTML = '';
    rooms.forEach((room) => {
        const option = document.createElement('option');
        option.value = room.id;
        option.textContent = `${room.name} (${room.type || 'Standard'})`;
        select.appendChild(option);
    });
    if (previousValue) {
        select.value = previousValue;
    }
}

function editRoom(room) {
    document.getElementById('roomId').value = room.id;
    document.getElementById('roomName').value = room.name;
    document.getElementById('roomCapacity').value = room.capacity;
    document.getElementById('roomType').value = room.type || 'Standard';
    document.getElementById('roomFormTitle').textContent = 'Modifier la salle';
}

function resetRoomForm() {
    document.getElementById('roomForm').reset();
    document.getElementById('roomId').value = '';
    document.getElementById('roomFormTitle').textContent = 'Ajouter une salle';
    document.getElementById('roomMessage').textContent = '';
}

async function saveRoom(event) {
    event.preventDefault();

    const id = document.getElementById('roomId').value;
    const data = {
        name: document.getElementById('roomName').value,
        capacity: document.getElementById('roomCapacity').value,
        type: document.getElementById('roomType').value,
    };

    try {
        const response = await fetch(id ? `${API_URL}/rooms?id=${id}` : `${API_URL}/rooms`, {
            method: id ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
        });
        const result = await response.json();

        if (!response.ok) {
            showMessage('roomMessage', result.error || 'Une erreur est survenue.', true);
            return;
        }

        showMessage('roomMessage', id ? 'Salle modifiée avec succès.' : 'Salle ajoutée avec succès.', false);
        resetRoomForm();
        loadRooms();
    } catch (error) {
        console.error(error);
        showMessage('roomMessage', 'Impossible de contacter le serveur.', true);
    }
}

async function deleteRoom(id) {
    if (!confirm('Voulez-vous supprimer cette salle ?')) return;

    try {
        const response = await fetch(`${API_URL}/rooms?id=${id}`, { method: 'DELETE' });
        const result = await response.json();

        if (!response.ok) {
            alert(result.error || 'Suppression impossible.');
            return;
        }

        if (result.softDeleted) {
            alert(result.message);
        }

        loadRooms();
    } catch (error) {
        console.error(error);
        alert('Erreur lors de la suppression.');
    }
}

/* ============================== SEANCES ================================ */

async function loadScreenings() {
    try {
        const response = await fetch(`${API_URL}/screenings`);
        const screenings = await response.json();
        renderScreenings(screenings);
    } catch (error) {
        console.error('Erreur lors du chargement des séances :', error);
    }
}

function renderScreenings(screenings) {
    const tableBody = document.querySelector('#screeningsTable tbody');
    tableBody.innerHTML = '';

    screenings.forEach((screening) => {
        const start = new Date(screening.start_time);
        const end = new Date(start.getTime() + screening.movie_duration * 60000);

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${escapeHtml(screening.movie_title)}</td>
            <td>${escapeHtml(screening.room_name)}</td>
            <td>${start.toLocaleString('fr-FR')}</td>
            <td>${end.toLocaleString('fr-FR')}</td>
            <td>
                <button class="btn-action btn-edit" data-id="${screening.id}">Modifier</button>
                <button class="btn-action btn-delete" data-id="${screening.id}">Supprimer</button>
            </td>`;
        row.querySelector('.btn-edit').addEventListener('click', () => editScreening(screening));
        row.querySelector('.btn-delete').addEventListener('click', () => deleteScreening(screening.id));
        tableBody.appendChild(row);
    });
}

function toDatetimeLocalValue(dateString) {
    const date = new Date(dateString);
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function editScreening(screening) {
    document.getElementById('screeningId').value = screening.id;
    document.getElementById('movieSelect').value = screening.movie_id;
    document.getElementById('roomSelect').value = screening.room_id;
    document.getElementById('startTime').value = toDatetimeLocalValue(screening.start_time);
    document.getElementById('screeningFormTitle').textContent = 'Modifier la séance';
}

function resetScreeningForm() {
    document.getElementById('screeningForm').reset();
    document.getElementById('screeningId').value = '';
    document.getElementById('screeningFormTitle').textContent = 'Planifier une séance';
    document.getElementById('screeningMessage').textContent = '';
}

async function saveScreening(event) {
    event.preventDefault();

    const id = document.getElementById('screeningId').value;
    const data = {
        movie_id: document.getElementById('movieSelect').value,
        room_id: document.getElementById('roomSelect').value,
        start_time: document.getElementById('startTime').value,
    };

    try {
        const response = await fetch(id ? `${API_URL}/screenings?id=${id}` : `${API_URL}/screenings`, {
            method: id ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
        });
        const result = await response.json();

        if (!response.ok) {
            showMessage('screeningMessage', result.error || 'Une erreur est survenue.', true);
            return;
        }

        showMessage('screeningMessage', id ? 'Séance modifiée avec succès.' : 'Séance ajoutée avec succès.', false);
        resetScreeningForm();
        loadScreenings();
    } catch (error) {
        console.error(error);
        showMessage('screeningMessage', 'Impossible de contacter le serveur.', true);
    }
}

async function deleteScreening(id) {
    if (!confirm('Voulez-vous supprimer cette séance ?')) return;

    try {
        const response = await fetch(`${API_URL}/screenings?id=${id}`, { method: 'DELETE' });
        const result = await response.json();

        if (!response.ok) {
            alert(result.error || 'Suppression impossible.');
            return;
        }

        loadScreenings();
    } catch (error) {
        console.error(error);
        alert('Erreur lors de la suppression.');
    }
}

/* ============================== INIT ================================ */

document.addEventListener('DOMContentLoaded', () => {
    initNavigation();
    loadMovies();
    loadMoviesForSelect();
    loadRooms();
    loadScreenings();
});
