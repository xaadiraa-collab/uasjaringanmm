// Konfirmasi hapus
function confirmDelete() {
    return confirm("Yakin ingin menghapus aset multimedia ini?");
}

// Dark / Light Mode
const themeToggle = document.getElementById('themeToggle');
const savedTheme = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
if (themeToggle) {
    themeToggle.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
    themeToggle.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        themeToggle.textContent = next === 'dark' ? '☀️' : '🌙';
    });
}

// Live Search & Filter Kategori (dinamis untuk mendukung item IndexedDB)
const searchInput = document.getElementById('searchInput');
const pills = document.querySelectorAll('.pill');
let activeFilter = 'all';

function filterCards() {
    const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
    document.querySelectorAll('.card').forEach(card => {
        const type = card.dataset.type;
        const title = card.dataset.title || '';
        const desc = card.dataset.desc || '';
        const matchType = activeFilter === 'all' || type === activeFilter;
        const matchSearch = title.includes(query) || desc.includes(query);
        card.style.display = (matchType && matchSearch) ? 'flex' : 'none';
    });
}

if (searchInput) {
    searchInput.addEventListener('input', filterCards);
}

pills.forEach(pill => {
    pill.addEventListener('click', () => {
        pills.forEach(p => p.classList.remove('active'));
        pill.classList.add('active');
        activeFilter = pill.dataset.filter;
        filterCards();
    });
});

// Live Preview untuk Gambar, Video, dan Audio saat Upload/Edit
function previewMedia(event) {
    const file = event.target.files[0];
    const container = document.getElementById('previewContainer');
    if (!container) return;
    container.innerHTML = '';
    if (!file) return;

    const url = URL.createObjectURL(file);
    if (file.type.startsWith('image/')) {
        container.innerHTML = `<img src="${url}" alt="Preview">`;
    } else if (file.type.startsWith('video/')) {
        container.innerHTML = `<video src="${url}" controls></video>`;
    } else if (file.type.startsWith('audio/')) {
        container.innerHTML = `<audio src="${url}" controls></audio>`;
    } else {
        container.innerHTML = `<p style="font-size:0.85rem;color:var(--text-muted)">📄 File dipilih: <strong>${file.name}</strong></p>`;
    }
}

// ==========================================================
// Mode Tanpa MySQL (Vercel): IndexedDB CRUD untuk Tugas 11
// ==========================================================
(function () {
    if (!window.T11_LOCAL_MODE || !window.indexedDB) return;

    const DB_NAME = 'jaringanmm_t11_db';
    const STORE_NAME = 'items';
    const DELETED_KEY = 'jaringanmm_t11_deleted';

    function openDB() {
        return new Promise((resolve, reject) => {
            const req = indexedDB.open(DB_NAME, 1);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    db.createObjectStore(STORE_NAME, { keyPath: 'id' });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function getAllItems() {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const req = tx.objectStore(STORE_NAME).getAll();
            req.onsuccess = () => {
                const list = Array.isArray(req.result) ? req.result : [];
                list.sort((a, b) => Number(b.id) - Number(a.id));
                resolve(list);
            };
            req.onerror = () => reject(req.error);
        });
    }

    async function getItem(id) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const req = tx.objectStore(STORE_NAME).get(Number(id));
            req.onsuccess = () => resolve(req.result || null);
            req.onerror = () => reject(req.error);
        });
    }

    async function putItem(record) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            tx.objectStore(STORE_NAME).put(record);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function deleteItem(id) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            tx.objectStore(STORE_NAME).delete(Number(id));
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    function getDeletedBundled() {
        try {
            return JSON.parse(localStorage.getItem(DELETED_KEY) || '[]');
        } catch {
            return [];
        }
    }

    function markBundledDeleted(fileName) {
        const arr = getDeletedBundled();
        if (fileName && !arr.includes(fileName)) {
            arr.push(fileName);
            localStorage.setItem(DELETED_KEY, JSON.stringify(arr));
        }
    }

    function detectType(filename) {
        const ext = (filename.split('.').pop() || '').toLowerCase();
        if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(ext)) return 'image';
        if (['mp4', 'webm', 'mov', 'mkv'].includes(ext)) return 'video';
        if (['mp3', 'wav', 'ogg', 'm4a', 'flac'].includes(ext)) return 'audio';
        return 'other';
    }

    function fmtNow() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    }

    // 1) Halaman upload.php
    const uploadForm = document.querySelector('form[action="upload_process.php"]');
    if (uploadForm) {
        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const judul = (document.getElementById('judul')?.value || '').trim();
            const deskripsi = (document.getElementById('deskripsi')?.value || '').trim();
            const file = document.getElementById('gambar')?.files?.[0];
            if (!judul || !file) {
                alert('Judul dan file multimedia wajib diisi.');
                return;
            }
            const ext = (file.name.split('.').pop() || 'FILE').toUpperCase();
            await putItem({
                id: Date.now(),
                judul,
                deskripsi,
                gambar: file.name,
                type: detectType(file.name),
                ext,
                created_at: fmtNow(),
                blob: file
            });
            window.location.href = 'list.php?msg=uploaded';
        });
    }

    // 2) Halaman edit.php
    const editForm = document.querySelector('form[action="edit_process.php"]');
    if (editForm) {
        const params = new URLSearchParams(window.location.search);
        const localId = params.get('local_id');
        let currentLocal = null;

        if (localId) {
            (async () => {
                currentLocal = await getItem(localId);
                if (!currentLocal) return;
                document.getElementById('judul').value = currentLocal.judul || '';
                document.getElementById('deskripsi').value = currentLocal.deskripsi || '';
                const curLabel = document.querySelector('.form-header strong');
                if (curLabel) curLabel.textContent = currentLocal.gambar || '';
            })();
        }

        editForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const judul = (document.getElementById('judul')?.value || '').trim();
            const deskripsi = (document.getElementById('deskripsi')?.value || '').trim();
            const newFile = document.getElementById('gambar')?.files?.[0] || null;

            if (localId && currentLocal) {
                const updated = {
                    ...currentLocal,
                    judul,
                    deskripsi,
                    gambar: newFile ? newFile.name : currentLocal.gambar,
                    type: newFile ? detectType(newFile.name) : currentLocal.type,
                    ext: newFile ? (newFile.name.split('.').pop() || 'FILE').toUpperCase() : currentLocal.ext,
                    blob: newFile || currentLocal.blob
                };
                await putItem(updated);
                window.location.href = 'list.php?msg=updated';
                return;
            }

            // Jika mengedit item bawaan saat tanpa MySQL, simpan salinannya ke IndexedDB & sembunyikan bawaan
            const oldFile = editForm.querySelector('input[name="gambar_lama"]')?.value || '';
            const origFileName = newFile ? newFile.name : oldFile;
            let blobToStore = newFile;
            if (!blobToStore && oldFile) {
                try {
                    const resp = await fetch('uploads/' + encodeURIComponent(oldFile));
                    if (resp.ok) blobToStore = await resp.blob();
                } catch {}
            }
            if (oldFile) markBundledDeleted(oldFile);
            await putItem({
                id: Date.now(),
                judul,
                deskripsi,
                gambar: origFileName,
                type: detectType(origFileName),
                ext: (origFileName.split('.').pop() || 'FILE').toUpperCase(),
                created_at: fmtNow(),
                blob: blobToStore
            });
            window.location.href = 'list.php?msg=updated';
        });
    }

    // 3) Halaman list.php
    const mediaGrid = document.getElementById('mediaGrid');
    if (mediaGrid) {
        (async () => {
            const deleted = getDeletedBundled();
            mediaGrid.querySelectorAll('.card').forEach((card) => {
                const openLink = card.querySelector('.btn-open');
                const href = openLink ? openLink.getAttribute('href') : '';
                const fname = decodeURIComponent((href || '').split('/').pop().split('?')[0]);
                if (deleted.includes(fname)) {
                    card.remove();
                } else {
                    const delBtn = card.querySelector('.btn-delete');
                    if (delBtn) {
                        delBtn.addEventListener('click', (e) => {
                            e.preventDefault();
                            if (!confirmDelete()) return;
                            markBundledDeleted(fname);
                            window.location.href = 'list.php?msg=deleted';
                        });
                    }
                }
            });

            const localItems = await getAllItems();
            if (localItems.length > 0) {
                const empty = mediaGrid.querySelector('.empty-state');
                if (empty) empty.remove();

                const frag = document.createDocumentFragment();
                localItems.forEach((row) => {
                    const mediaUrl = row.blob ? URL.createObjectURL(row.blob) : ('uploads/' + encodeURIComponent(row.gambar));
                    const article = document.createElement('article');
                    article.className = 'card';
                    article.dataset.type = row.type || 'other';
                    article.dataset.title = (row.judul || '').toLowerCase();
                    article.dataset.desc = (row.deskripsi || '').toLowerCase();

                    const wrapper = document.createElement('div');
                    wrapper.className = 'media-wrapper';
                    const badge = document.createElement('span');
                    badge.className = 'ext-badge badge-' + (row.type || 'other');
                    badge.textContent = row.ext || 'FILE';
                    wrapper.appendChild(badge);

                    if (row.type === 'image') {
                        const img = document.createElement('img');
                        img.src = mediaUrl;
                        img.alt = row.judul;
                        wrapper.appendChild(img);
                    } else if (row.type === 'video') {
                        const video = document.createElement('video');
                        video.controls = true;
                        video.src = mediaUrl;
                        wrapper.appendChild(video);
                    } else if (row.type === 'audio') {
                        const box = document.createElement('div');
                        box.className = 'audio-box';
                        box.innerHTML = '<div class="audio-icon">🎵</div>';
                        const audio = document.createElement('audio');
                        audio.controls = true;
                        audio.src = mediaUrl;
                        box.appendChild(audio);
                        wrapper.appendChild(box);
                    } else {
                        wrapper.insertAdjacentHTML('beforeend', '<div class="file-box"><div class="file-icon">📄</div><span>Dokumen / File</span></div>');
                    }

                    const body = document.createElement('div');
                    body.className = 'card-body';
                    const h3 = document.createElement('h3');
                    h3.textContent = row.judul;
                    const p = document.createElement('p');
                    p.className = 'desc';
                    if (row.deskripsi) {
                        p.textContent = row.deskripsi;
                    } else {
                        p.innerHTML = '<em>Tanpa deskripsi.</em>';
                    }
                    const dateEl = document.createElement('span');
                    dateEl.className = 'date';
                    dateEl.textContent = 'Upload: ' + (row.created_at || '');

                    const actions = document.createElement('div');
                    actions.className = 'card-actions';

                    const editLink = document.createElement('a');
                    editLink.href = 'edit.php?local_id=' + encodeURIComponent(row.id);
                    editLink.className = 'btn btn-sm btn-edit';
                    editLink.textContent = 'Edit';

                    const delLink = document.createElement('a');
                    delLink.href = '#';
                    delLink.className = 'btn btn-sm btn-delete';
                    delLink.textContent = 'Hapus';
                    delLink.addEventListener('click', async (e) => {
                        e.preventDefault();
                        if (!confirmDelete()) return;
                        await deleteItem(row.id);
                        window.location.href = 'list.php?msg=deleted';
                    });

                    const openLink = document.createElement('a');
                    openLink.href = mediaUrl;
                    openLink.target = '_blank';
                    openLink.className = 'btn btn-sm btn-open';
                    openLink.textContent = 'Buka ↗';

                    actions.appendChild(editLink);
                    actions.appendChild(delLink);
                    actions.appendChild(openLink);
                    body.appendChild(h3);
                    body.appendChild(p);
                    body.appendChild(dateEl);
                    body.appendChild(actions);
                    article.appendChild(wrapper);
                    article.appendChild(body);
                    frag.appendChild(article);
                });
                mediaGrid.prepend(frag);
            }

            // Perbarui hitungan filter pills
            const counts = { all: 0, image: 0, video: 0, audio: 0, other: 0 };
            mediaGrid.querySelectorAll('.card').forEach((c) => {
                counts.all++;
                const t = c.dataset.type || 'other';
                if (counts[t] !== undefined) counts[t]++;
            });
            const labels = { all: 'Semua', image: 'Gambar', video: 'Video', audio: 'Audio', other: 'Lainnya' };
            pills.forEach((pill) => {
                const f = pill.dataset.filter;
                if (labels[f]) pill.textContent = `${labels[f]} (${counts[f] || 0})`;
            });
            filterCards();
        })();
    }
})();
