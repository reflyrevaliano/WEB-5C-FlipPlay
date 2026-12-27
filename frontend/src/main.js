import { apiFetch, registerUnauthorizedHandler } from './services/api.js';
import {
  clearSession,
  getStoredUser,
  getUserRole,
  isAuthenticated,
  isCreator,
  loginRequest,
  logoutRequest,
  registerRequest,
  syncCurrentUser,
} from './services/auth.js';
import { clearFieldErrors, escapeHtml, renderFieldErrors } from './utils/sanitize.js';

const TYPE_LABELS = {
  anime: 'Anime',
  drama: 'Drama',
  manga: 'Manga',
  light_novel: 'Light Novel',
};

const state = {
  page: 1,
  search: '',
  type: '',
  aura: '',
  collectionMediaIds: new Set(),
  creatorItems: [],
  editingMediaId: null,
  currentRoute: 'catalog',
};

// Banner Notifikasi Global
const bannerWrap = document.getElementById('global-banner-wrap');
const bannerBox = document.getElementById('global-banner');
const bannerText = document.getElementById('global-banner-text');

function showBanner(message, variant = 'info') {
  const styles = {
    info: 'border-indigo-500/40 bg-indigo-950/50 text-indigo-200',
    success: 'border-emerald-500/40 bg-emerald-950/50 text-emerald-200',
    warning: 'border-amber-500/40 bg-amber-950/50 text-amber-200',
    error: 'border-rose-500/40 bg-rose-950/50 text-rose-200',
  };
  bannerBox.className = `flex items-center justify-between gap-4 rounded-xl border px-4 py-3 text-sm font-medium ${styles[variant] || styles.info}`;
  bannerText.textContent = message;
  bannerWrap.classList.remove('hidden');
}

function hideBanner() {
  bannerWrap.classList.add('hidden');
}

document.getElementById('global-banner-close').addEventListener('click', hideBanner);

// Penanganan terpusat token kedaluwarsa (401)
registerUnauthorizedHandler((message) => {
  clearSession();
  state.collectionMediaIds.clear();
  updateNavbarAuthUI();
  showBanner(message, 'error');
  navigateTo('login');
});

function updateNavbarAuthUI() {
  const loggedIn = isAuthenticated();
  const creatorMode = isCreator();
  const user = getStoredUser();
  const role = getUserRole() || user?.role || 'user';

  // Desktop nav
  document.getElementById('nav-collections-item').classList.toggle('hidden', !loggedIn);
  document.getElementById('nav-creator-item').classList.toggle('hidden', !creatorMode);

  const guestActions = document.getElementById('auth-guest-actions');
  const userActions = document.getElementById('auth-user-actions');
  guestActions.classList.toggle('hidden', loggedIn);
  guestActions.classList.toggle('md:flex', !loggedIn);
  userActions.classList.toggle('hidden', !loggedIn);
  userActions.classList.toggle('md:flex', loggedIn);

  // Mobile nav
  document.getElementById('mobile-collections-item').classList.toggle('hidden', !loggedIn);
  document.getElementById('mobile-creator-item').classList.toggle('hidden', !creatorMode);
  document.getElementById('mobile-guest-actions').classList.toggle('hidden', loggedIn);
  document.getElementById('mobile-user-actions').classList.toggle('hidden', !loggedIn);
  document.getElementById('mobile-user-actions').classList.toggle('flex', loggedIn);

  if (loggedIn && user) {
    document.getElementById('nav-user-name').textContent = user.name;
    document.getElementById('nav-user-role').textContent = role;
    document.getElementById('mobile-user-name').textContent = user.name;
    document.getElementById('mobile-user-role').textContent = role;
  }
}

function getFallbackCover(type, title) {
  const colors = {
    anime: '#4f46e5',
    drama: '#db2777',
    manga: '#059669',
    light_novel: '#d97706',
  };
  const bg = colors[type] || '#334155';
  const label = TYPE_LABELS[type] || 'MEDIA';
  const safeTitle = String(title || 'FlipPlay').slice(0, 22);
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="600" height="360" viewBox="0 0 600 360"><rect width="600" height="360" fill="${bg}"/><text x="32" y="64" fill="#ffffff" font-family="sans-serif" font-size="18" font-weight="700" opacity="0.85">${label.toUpperCase()}</text><text x="32" y="290" fill="#ffffff" font-family="sans-serif" font-size="32" font-weight="800">${safeTitle.replace(/[<>&"]/g, '')}</text></svg>`;
  return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
}

// =========================================================
// ROUTER & ROUTE GUARD (Role & Auth Checks)
// =========================================================
function getRequestedRoute() {
  const valid = ['catalog', 'collections', 'creator-studio', 'login', 'register'];
  const hashRoute = window.location.hash.replace(/^#\/?/, '').trim();
  if (valid.includes(hashRoute)) {
    return hashRoute;
  }

  const pathRoute = window.location.pathname.replace(/^\/+|\/+$/g, '').trim();
  return valid.includes(pathRoute) ? pathRoute : 'catalog';
}

function navigateTo(route) {
  if (window.location.hash === `#${route}`) {
    renderRoute();
    return;
  }
  window.location.hash = `#${route}`;
}

function redirectSafelyToLogin(message, variant = 'warning') {
  showBanner(message, variant);
  window.history.replaceState(null, '', '#login');
  return 'login';
}

function renderRoute() {
  let route = getRequestedRoute();

  // Route Guard 1: Koleksi butuh login
  if (route === 'collections' && !isAuthenticated()) {
    route = redirectSafelyToLogin('Silakan masuk terlebih dahulu untuk mengakses Koleksi Saya.', 'warning');
  }

  // Route Guard 2: Creator Studio butuh login + role creator
  if (route === 'creator-studio') {
    if (!isAuthenticated()) {
      route = redirectSafelyToLogin('Akses ditolak: Silakan login sebagai Creator untuk membuka Creator Studio.', 'warning');
    } else if (!isCreator()) {
      clearSession();
      updateNavbarAuthUI();
      route = redirectSafelyToLogin(
        'Akses ditolak (403): Halaman Creator Studio hanya dapat diakses oleh role creator. Anda dialihkan ke halaman login.',
        'error'
      );
    }
  }

  state.currentRoute = route;

  const views = ['catalog', 'collections', 'creator-studio', 'login', 'register'];
  views.forEach((v) => {
    const el = document.getElementById(`view-${v}`);
    if (el) el.classList.toggle('hidden', v !== route);
  });

  if (route === 'catalog') {
    loadCatalog();
  } else if (route === 'collections') {
    loadCollections();
  } else if (route === 'creator-studio') {
    loadCreatorStudio();
  }
}

window.addEventListener('hashchange', renderRoute);

// =========================================================
// VIEW: CATALOG (GET /api/media + Search + Filter + Pagination)
// =========================================================
async function syncUserCollectionIds() {
  if (!isAuthenticated()) {
    state.collectionMediaIds.clear();
    return;
  }
  try {
    const res = await apiFetch('/collections');
    const items = Array.isArray(res.data) ? res.data : [];
    state.collectionMediaIds = new Set(items.map((item) => item.id));
  } catch {
    // Biarkan ditangani oleh apiFetch jika 401
  }
}

async function loadCatalog() {
  const loadingEl = document.getElementById('catalog-loading');
  const errorEl = document.getElementById('catalog-error');
  const errorTextEl = document.getElementById('catalog-error-text');
  const emptyEl = document.getElementById('catalog-empty');
  const gridEl = document.getElementById('catalog-grid');
  const paginationEl = document.getElementById('catalog-pagination');
  const metaTextEl = document.getElementById('catalog-meta-text');

  loadingEl.classList.remove('hidden');
  errorEl.classList.add('hidden');
  emptyEl.classList.add('hidden');
  gridEl.innerHTML = '';
  paginationEl.innerHTML = '';

  const params = new URLSearchParams();
  params.set('page', String(state.page));
  params.set('per_page', '6');
  if (state.search.trim()) params.set('search', state.search.trim());
  if (state.type) params.set('type', state.type);
  if (state.aura) params.set('aura', state.aura);

  try {
    const [mediaRes] = await Promise.all([
      apiFetch(`/media?${params.toString()}`),
      syncUserCollectionIds(),
    ]);

    loadingEl.classList.add('hidden');

    const items = Array.isArray(mediaRes.data) ? mediaRes.data : [];
    const meta = mediaRes.meta || { current_page: 1, last_page: 1, total: items.length };

    document.getElementById('stat-total-media').textContent = String(meta.total ?? items.length);
    metaTextEl.textContent = `Halaman ${meta.current_page} dari ${meta.last_page} (${meta.total ?? items.length} konten)`;

    if (items.length === 0) {
      emptyEl.classList.remove('hidden');
      return;
    }

    gridEl.innerHTML = items.map((item) => renderCatalogCard(item)).join('');
    renderPagination(meta.current_page, meta.last_page);
  } catch (err) {
    loadingEl.classList.add('hidden');
    errorTextEl.textContent = err.message || 'Gagal memuat data dari server FlipPlay.';
    errorEl.classList.remove('hidden');
    metaTextEl.textContent = 'Gagal memuat katalog.';
  }
}

function renderCatalogCard(item) {
  const coverSrc = item.cover_url || getFallbackCover(item.type, item.title);
  const typeLabel = TYPE_LABELS[item.type] || item.type;
  const inCollection = state.collectionMediaIds.has(item.id);
  const loggedIn = isAuthenticated();

  const collectButton = loggedIn
    ? inCollection
      ? `<button type="button" data-action="remove-collection" data-id="${item.id}" class="rounded-lg border border-emerald-500/40 bg-emerald-500/15 px-3 py-1.5 text-xs font-bold text-emerald-300 transition hover:bg-rose-500/20 hover:text-rose-300 hover:border-rose-500/40">Tersimpan ✓</button>`
      : `<button type="button" data-action="add-collection" data-id="${item.id}" class="rounded-lg bg-fp-primary px-3 py-1.5 text-xs font-bold text-white transition hover:bg-fp-primary-hover">+ Koleksi</button>`
    : `<a href="#login" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-300 transition hover:border-fp-primary hover:text-white">Simpan</a>`;

  return `
    <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-800 bg-fp-surface transition hover:-translate-y-1 hover:border-fp-primary/60">
      <div class="relative h-48 overflow-hidden bg-fp-card">
        <img src="${escapeHtml(coverSrc)}" alt="Cover ${escapeHtml(item.title)}" class="h-full w-full object-cover" />
        <span class="absolute left-3 top-3 rounded-full bg-fp-bg/85 px-2.5 py-1 text-[11px] font-bold text-fp-accent backdrop-blur">
          ${escapeHtml(item.aura)}
        </span>
        <span class="absolute right-3 top-3 rounded-full bg-fp-primary/90 px-2.5 py-1 text-[11px] font-bold text-white">
          ★ ${escapeHtml(item.rating ?? '8.0')}
        </span>
      </div>
      <div class="flex flex-1 flex-col p-5">
        <div class="flex items-center justify-between text-xs">
          <span class="font-bold uppercase tracking-wider text-indigo-300">${escapeHtml(typeLabel)}</span>
          <span class="text-fp-muted">${escapeHtml(item.release_year)}</span>
        </div>
        <h3 class="mt-2 line-clamp-1 text-lg font-bold text-white">${escapeHtml(item.title)}</h3>
        <p class="mt-1 text-xs font-medium text-slate-400">${escapeHtml(item.genre)}</p>
        <p class="mt-2 line-clamp-2 flex-1 text-xs leading-relaxed text-fp-muted">${escapeHtml(item.synopsis || 'Tidak ada sinopsis.')}</p>
        <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-800 pt-3">
          <button type="button" data-action="detail" data-id="${item.id}" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:border-fp-primary hover:text-white">
            Detail
          </button>
          ${collectButton}
        </div>
      </div>
    </article>
  `;
}

function renderPagination(currentPage, lastPage) {
  const paginationEl = document.getElementById('catalog-pagination');
  if (lastPage <= 1) return;

  const buttons = [];
  buttons.push(`
    <button type="button" data-page="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''} class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-40">
      Prev
    </button>
  `);

  for (let p = 1; p <= lastPage; p += 1) {
    const activeClass = p === currentPage ? 'bg-fp-primary text-white font-bold' : 'border border-slate-700 bg-fp-surface text-slate-300 hover:border-fp-primary';
    buttons.push(`<button type="button" data-page="${p}" class="rounded-lg px-3 py-1.5 text-xs ${activeClass}">${p}</button>`);
  }

  buttons.push(`
    <button type="button" data-page="${currentPage + 1}" ${currentPage >= lastPage ? 'disabled' : ''} class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-40">
      Next
    </button>
  `);

  paginationEl.innerHTML = buttons.join('');
}

document.getElementById('catalog-pagination').addEventListener('click', (event) => {
  const btn = event.target.closest('button[data-page]');
  if (!btn || btn.disabled) return;
  state.page = Number(btn.dataset.page);
  loadCatalog();
});

document.getElementById('catalog-grid').addEventListener('click', async (event) => {
  const btn = event.target.closest('button[data-action]');
  if (!btn) return;
  const mediaId = Number(btn.dataset.id);
  const action = btn.dataset.action;

  if (action === 'detail') {
    await openDetailModal(mediaId);
  } else if (action === 'add-collection') {
    await handleAddToCollection(mediaId, btn);
  } else if (action === 'remove-collection') {
    await handleRemoveFromCollection(mediaId, btn);
  }
});

let searchDebounce = null;
document.getElementById('catalog-search').addEventListener('input', (event) => {
  clearTimeout(searchDebounce);
  searchDebounce = setTimeout(() => {
    state.search = event.target.value;
    state.page = 1;
    loadCatalog();
  }, 250);
});

document.getElementById('catalog-type-filter').addEventListener('change', (event) => {
  state.type = event.target.value;
  state.page = 1;
  loadCatalog();
});

document.querySelectorAll('.catalog-aura-btn').forEach((btn) => {
  btn.addEventListener('click', () => {
    state.aura = btn.dataset.aura || '';
    state.page = 1;

    document.querySelectorAll('.catalog-aura-btn').forEach((other) => {
      const active = other === btn;
      other.className = active
        ? 'catalog-aura-btn rounded-xl bg-fp-primary px-3.5 py-1.5 text-xs font-bold text-white'
        : 'catalog-aura-btn rounded-xl border border-slate-700 bg-fp-bg px-3.5 py-1.5 text-xs font-semibold text-slate-300 hover:border-fp-primary';
    });

    loadCatalog();
  });
});

document.getElementById('catalog-retry-btn').addEventListener('click', loadCatalog);

async function handleAddToCollection(mediaId, btn) {
  btn.disabled = true;
  try {
    await apiFetch('/collections', {
      method: 'POST',
      body: JSON.stringify({ media_id: mediaId }),
    });
    showBanner('Media berhasil ditambahkan ke koleksi Anda.', 'success');
    await loadCatalog();
  } catch (err) {
    if (err.status === 401) return;
    showBanner(err.message || 'Gagal menambahkan media ke koleksi.', 'error');
  } finally {
    btn.disabled = false;
  }
}

async function handleRemoveFromCollection(mediaId, btn) {
  btn.disabled = true;
  try {
    await apiFetch(`/collections/${mediaId}`, { method: 'DELETE' });
    showBanner('Media dihapus dari koleksi Anda.', 'info');
    if (state.currentRoute === 'collections') {
      await loadCollections();
    } else {
      await loadCatalog();
    }
  } catch (err) {
    if (err.status === 401) return;
    showBanner(err.message || 'Gagal menghapus media dari koleksi.', 'error');
  } finally {
    btn.disabled = false;
  }
}

// =========================================================
// MODAL DETAIL (GET /api/media/{id})
// =========================================================
const detailModal = document.getElementById('detail-modal');
function closeDetailModal() {
  detailModal.classList.add('hidden');
  detailModal.classList.remove('flex');
}

document.getElementById('detail-modal-close').addEventListener('click', closeDetailModal);
detailModal.addEventListener('click', (event) => {
  if (event.target === detailModal) closeDetailModal();
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && !detailModal.classList.contains('hidden')) {
    closeDetailModal();
  }
});

async function openDetailModal(mediaId) {
  const badgeEl = document.getElementById('detail-modal-badge');
  const titleEl = document.getElementById('detail-modal-title');
  const bodyEl = document.getElementById('detail-modal-body');

  badgeEl.textContent = 'Memuat...';
  titleEl.textContent = 'Mengambil Detail Media';
  bodyEl.innerHTML = '<p class="text-sm text-fp-muted">Mohon tunggu...</p>';
  detailModal.classList.remove('hidden');
  detailModal.classList.add('flex');

  try {
    const res = await apiFetch(`/media/${mediaId}`);
    const item = res.data;
    const coverSrc = item.cover_url || getFallbackCover(item.type, item.title);
    const collectors = Array.isArray(item.collectors) ? item.collectors : [];

    badgeEl.textContent = `${TYPE_LABELS[item.type] || item.type} • ${item.aura}`;
    titleEl.textContent = item.title;
    bodyEl.innerHTML = `
      <img src="${escapeHtml(coverSrc)}" alt="Cover ${escapeHtml(item.title)}" class="h-56 w-full rounded-xl object-cover" />
      <div class="grid grid-cols-2 gap-3 rounded-xl bg-fp-bg p-4 text-xs sm:grid-cols-4">
        <div><span class="text-fp-muted">Genre:</span><p class="font-semibold text-white">${escapeHtml(item.genre)}</p></div>
        <div><span class="text-fp-muted">Tahun:</span><p class="font-semibold text-white">${escapeHtml(item.release_year)}</p></div>
        <div><span class="text-fp-muted">Eps / Chapter:</span><p class="font-semibold text-white">${escapeHtml(item.episodes_or_chapters ?? '-')}</p></div>
        <div><span class="text-fp-muted">Rating:</span><p class="font-semibold text-fp-accent">★ ${escapeHtml(item.rating ?? '8.0')}</p></div>
      </div>
      <div>
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Sinopsis</h3>
        <p class="mt-1 text-sm leading-relaxed text-slate-200">${escapeHtml(item.synopsis || 'Belum ada sinopsis.')}</p>
      </div>
      <div class="border-t border-slate-800 pt-3">
        <p class="text-xs text-fp-muted">
          Dikoleksi oleh <strong class="text-white">${collectors.length}</strong> pengguna${collectors.length > 0 ? ': ' + collectors.map((c) => escapeHtml(c.name)).join(', ') : '.'}
        </p>
      </div>
    `;
  } catch (err) {
    badgeEl.textContent = 'Error';
    titleEl.textContent = 'Gagal Memuat Detail';
    bodyEl.innerHTML = `<p class="text-sm text-rose-300">${escapeHtml(err.message)}</p>`;
  }
}

// =========================================================
// VIEW: COLLECTIONS (GET /api/collections & DELETE)
// =========================================================
async function loadCollections() {
  const loadingEl = document.getElementById('collections-loading');
  const errorEl = document.getElementById('collections-error');
  const emptyEl = document.getElementById('collections-empty');
  const gridEl = document.getElementById('collections-grid');

  loadingEl.classList.remove('hidden');
  errorEl.classList.add('hidden');
  emptyEl.classList.add('hidden');
  gridEl.innerHTML = '';

  try {
    const res = await apiFetch('/collections');
    loadingEl.classList.add('hidden');
    const items = Array.isArray(res.data) ? res.data : [];

    if (items.length === 0) {
      emptyEl.classList.remove('hidden');
      return;
    }

    gridEl.innerHTML = items
      .map((item) => {
        const coverSrc = item.cover_url || getFallbackCover(item.type, item.title);
        return `
          <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-800 bg-fp-surface">
            <img src="${escapeHtml(coverSrc)}" alt="Cover ${escapeHtml(item.title)}" class="h-44 w-full object-cover" />
            <div class="flex flex-1 flex-col p-5">
              <span class="text-xs font-bold uppercase text-indigo-300">${escapeHtml(TYPE_LABELS[item.type] || item.type)} • ${escapeHtml(item.aura)}</span>
              <h3 class="mt-1 text-base font-bold text-white">${escapeHtml(item.title)}</h3>
              <p class="mt-1 flex-1 text-xs text-fp-muted">${escapeHtml(item.genre)}</p>
              <button type="button" data-remove-col="${item.id}" class="mt-4 w-full rounded-xl border border-rose-500/40 bg-rose-500/10 py-2 text-xs font-bold text-rose-300 transition hover:bg-rose-500/20">
                Hapus dari Koleksi
              </button>
            </div>
          </article>
        `;
      })
      .join('');
  } catch (err) {
    loadingEl.classList.add('hidden');
    if (err.status === 401) return;
    errorEl.textContent = err.message || 'Gagal memuat koleksi.';
    errorEl.classList.remove('hidden');
  }
}

document.getElementById('collections-grid').addEventListener('click', async (event) => {
  const btn = event.target.closest('button[data-remove-col]');
  if (!btn) return;
  if (!confirm('Hapus media ini dari koleksi Anda?')) return;
  const mediaId = Number(btn.dataset.removeCol);
  await handleRemoveFromCollection(mediaId, btn);
});

// =========================================================
// VIEW: CREATOR STUDIO (CRUD + File Upload FormData + _method=PATCH)
// =========================================================
const creatorForm = document.getElementById('creator-form');
const creatorCoverInput = document.getElementById('creator-cover');
const creatorCoverPreview = document.getElementById('creator-cover-preview');
let activePreviewObjectUrl = null;

function revokeActivePreviewUrl() {
  if (activePreviewObjectUrl) {
    URL.revokeObjectURL(activePreviewObjectUrl);
    activePreviewObjectUrl = null;
  }
}

creatorCoverInput.addEventListener('change', () => {
  revokeActivePreviewUrl();
  const file = creatorCoverInput.files?.[0];
  if (file) {
    activePreviewObjectUrl = URL.createObjectURL(file);
    creatorCoverPreview.src = activePreviewObjectUrl;
    creatorCoverPreview.classList.remove('hidden');
  } else {
    creatorCoverPreview.src = '';
    creatorCoverPreview.classList.add('hidden');
  }
});

function resetCreatorForm() {
  revokeActivePreviewUrl();
  creatorForm.reset();
  clearFieldErrors(creatorForm);
  state.editingMediaId = null;
  document.getElementById('creator-media-id').value = '';
  document.getElementById('creator-form-title').textContent = 'Tambah Konten Baru';
  document.getElementById('creator-submit-btn').textContent = 'Simpan Konten';
  document.getElementById('creator-cancel-edit').classList.add('hidden');
  creatorCoverPreview.src = '';
  creatorCoverPreview.classList.add('hidden');
}

document.getElementById('creator-cancel-edit').addEventListener('click', resetCreatorForm);

async function loadCreatorStudio() {
  const loadingEl = document.getElementById('creator-list-loading');
  const errorEl = document.getElementById('creator-error-banner');
  const listEl = document.getElementById('creator-list');
  const countEl = document.getElementById('creator-list-count');

  loadingEl.classList.remove('hidden');
  errorEl.classList.add('hidden');
  listEl.innerHTML = '';

  try {
    const res = await apiFetch('/creator/media?per_page=50');
    loadingEl.classList.add('hidden');
    const items = Array.isArray(res.data) ? res.data : [];
    state.creatorItems = items;
    countEl.textContent = `${items.length} konten`;

    if (items.length === 0) {
      listEl.innerHTML = '<div class="rounded-2xl border border-slate-800 bg-fp-surface p-6 text-center text-sm text-fp-muted">Belum ada konten di Creator Studio.</div>';
      return;
    }

    listEl.innerHTML = items
      .map((item) => {
        const coverSrc = item.cover_url || getFallbackCover(item.type, item.title);
        return `
          <div class="flex flex-col gap-4 rounded-2xl border border-slate-800 bg-fp-surface p-4 sm:flex-row sm:items-center">
            <img src="${escapeHtml(coverSrc)}" alt="Cover ${escapeHtml(item.title)}" class="h-24 w-full shrink-0 rounded-xl object-cover sm:w-36" />
            <div class="flex-1 min-w-0">
              <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold uppercase">
                <span class="rounded bg-indigo-500/20 px-2 py-0.5 text-indigo-300">${escapeHtml(TYPE_LABELS[item.type] || item.type)}</span>
                <span class="rounded bg-amber-500/20 px-2 py-0.5 text-amber-300">${escapeHtml(item.aura)}</span>
              </div>
              <h3 class="mt-1 truncate text-base font-bold text-white">${escapeHtml(item.title)}</h3>
              <p class="text-xs text-fp-muted">${escapeHtml(item.genre)} • ${escapeHtml(item.release_year)}</p>
              ${item.cover_url ? `<a href="${escapeHtml(item.cover_url)}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block text-[11px] text-indigo-300 hover:underline">Buka URL Cover Publik ↗</a>` : ''}
            </div>
            <div class="flex gap-2 shrink-0">
              <button type="button" data-creator-edit="${item.id}" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-semibold text-white hover:border-fp-primary">Edit</button>
              <button type="button" data-creator-delete="${item.id}" class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-1.5 text-xs font-semibold text-rose-300 hover:bg-rose-500/20">Hapus</button>
            </div>
          </div>
        `;
      })
      .join('');
  } catch (err) {
    loadingEl.classList.add('hidden');
    if (err.status === 401) return;
    if (err.status === 403) {
      errorEl.textContent = 'Akses Ditolak (403 Forbidden): Hanya akun dengan role creator yang diizinkan mengelola Creator Studio.';
    } else {
      errorEl.textContent = err.message || 'Gagal memuat daftar konten Creator Studio.';
    }
    errorEl.classList.remove('hidden');
  }
}

document.getElementById('creator-list').addEventListener('click', async (event) => {
  const editBtn = event.target.closest('button[data-creator-edit]');
  const deleteBtn = event.target.closest('button[data-creator-delete]');

  if (editBtn) {
    const id = Number(editBtn.dataset.creatorEdit);
    const item = state.creatorItems.find((m) => m.id === id);
    if (!item) return;

    clearFieldErrors(creatorForm);
    state.editingMediaId = id;
    document.getElementById('creator-media-id').value = String(id);
    document.getElementById('creator-title').value = item.title || '';
    document.getElementById('creator-type').value = item.type || 'anime';
    document.getElementById('creator-aura').value = item.aura || 'High Energy';
    document.getElementById('creator-genre').value = item.genre || '';
    document.getElementById('creator-year').value = String(item.release_year || 2025);
    document.getElementById('creator-episodes').value = String(item.episodes_or_chapters || 1);
    document.getElementById('creator-rating').value = String(item.rating || 8.0);
    document.getElementById('creator-synopsis').value = item.synopsis || '';
    creatorCoverInput.value = '';

    if (item.cover_url) {
      creatorCoverPreview.src = item.cover_url;
      creatorCoverPreview.classList.remove('hidden');
    } else {
      creatorCoverPreview.classList.add('hidden');
    }

    document.getElementById('creator-form-title').textContent = `Edit Konten: ${item.title}`;
    document.getElementById('creator-submit-btn').textContent = 'Perbarui Konten';
    document.getElementById('creator-cancel-edit').classList.remove('hidden');
    creatorForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    return;
  }

  if (deleteBtn) {
    const id = Number(deleteBtn.dataset.creatorDelete);
    if (!confirm('Yakin ingin menghapus konten ini secara permanen?')) return;

    deleteBtn.disabled = true;
    try {
      await apiFetch(`/creator/media/${id}`, { method: 'DELETE' });
      showBanner('Konten berhasil dihapus.', 'success');
      if (state.editingMediaId === id) resetCreatorForm();
      await loadCreatorStudio();
    } catch (err) {
      if (err.status === 401) return;
      showBanner(err.message || 'Gagal menghapus konten.', 'error');
    } finally {
      deleteBtn.disabled = false;
    }
  }
});

creatorForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearFieldErrors(creatorForm);

  const submitBtn = document.getElementById('creator-submit-btn');
  const errorBanner = document.getElementById('creator-error-banner');
  errorBanner.classList.add('hidden');

  const isEdit = Boolean(state.editingMediaId);
  const originalLabel = submitBtn.textContent;
  submitBtn.disabled = true;
  submitBtn.textContent = isEdit ? 'Memperbarui...' : 'Mengunggah...';

  try {
    const formData = new FormData();
    formData.append('title', document.getElementById('creator-title').value.trim());
    formData.append('type', document.getElementById('creator-type').value);
    formData.append('aura', document.getElementById('creator-aura').value);
    formData.append('genre', document.getElementById('creator-genre').value.trim());
    formData.append('release_year', document.getElementById('creator-year').value);
    formData.append('episodes_or_chapters', document.getElementById('creator-episodes').value);
    formData.append('rating', document.getElementById('creator-rating').value);
    formData.append('synopsis', document.getElementById('creator-synopsis').value.trim());

    const coverFile = creatorCoverInput.files?.[0];
    if (coverFile) {
      formData.append('cover', coverFile);
    }

    if (isEdit) {
      // Method spoofing POST + _method=PATCH agar PHP mem-parsing multipart/form-data (Modul 6)
      formData.append('_method', 'PATCH');
      await apiFetch(`/creator/media/${state.editingMediaId}`, {
        method: 'POST',
        body: formData,
      });
      showBanner('Konten berhasil diperbarui!', 'success');
    } else {
      await apiFetch('/creator/media', {
        method: 'POST',
        body: formData,
      });
      showBanner('Konten baru dan file cover berhasil diterbitkan!', 'success');
    }

    resetCreatorForm();
    await loadCreatorStudio();
  } catch (err) {
    if (err.status === 401) return;
    if (err.status === 422 && err.errors) {
      renderFieldErrors(creatorForm, err.errors);
    } else if (err.status === 403) {
      errorBanner.textContent = 'Akses Ditolak (403): Hanya akun dengan role creator yang dapat mengubah konten.';
      errorBanner.classList.remove('hidden');
    } else {
      errorBanner.textContent = err.message || 'Terjadi kesalahan saat menyimpan konten.';
      errorBanner.classList.remove('hidden');
    }
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = originalLabel;
  }
});

// =========================================================
// AUTH: LOGIN & REGISTER FORMS
// =========================================================
const loginForm = document.getElementById('login-form');
loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearFieldErrors(loginForm);
  const errorBox = document.getElementById('login-general-error');
  const submitBtn = document.getElementById('login-submit-btn');
  errorBox.classList.add('hidden');

  submitBtn.disabled = true;
  submitBtn.textContent = 'Memproses...';

  try {
    const email = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;

    const result = await loginRequest(email, password);
    updateNavbarAuthUI();
    showBanner(`Selamat datang, ${result.user.name} (${result.user.role})!`, 'success');
    loginForm.reset();
    navigateTo(result.user.role === 'creator' ? 'creator-studio' : 'catalog');
  } catch (err) {
    if (err.status === 422 && err.errors) {
      renderFieldErrors(loginForm, err.errors);
    } else {
      errorBox.textContent = err.message || 'Email atau password salah.';
      errorBox.classList.remove('hidden');
    }
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Masuk';
  }
});

const registerForm = document.getElementById('register-form');
registerForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearFieldErrors(registerForm);
  const errorBox = document.getElementById('register-general-error');
  const submitBtn = document.getElementById('register-submit-btn');
  errorBox.classList.add('hidden');

  submitBtn.disabled = true;
  submitBtn.textContent = 'Mendaftarkan...';

  try {
    await registerRequest({
      name: document.getElementById('register-name').value.trim(),
      email: document.getElementById('register-email').value.trim(),
      password: document.getElementById('register-password').value,
      password_confirmation: document.getElementById('register-password-confirmation').value,
    });

    registerForm.reset();
    showBanner('Registrasi berhasil! Silakan masuk dengan akun baru Anda.', 'success');
    navigateTo('login');
  } catch (err) {
    if (err.status === 422 && err.errors) {
      renderFieldErrors(registerForm, err.errors);
    } else {
      errorBox.textContent = err.message || 'Gagal melakukan registrasi.';
      errorBox.classList.remove('hidden');
    }
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Daftar Sekarang';
  }
});

// =========================================================
// LOGOUT & MOBILE MENU
// =========================================================
async function handleLogout() {
  await logoutRequest();
  state.collectionMediaIds.clear();
  updateNavbarAuthUI();
  showBanner('Anda telah keluar. Token JWT telah dinonaktifkan.', 'info');
  navigateTo('catalog');
}

document.getElementById('logout-btn').addEventListener('click', handleLogout);
document.getElementById('mobile-logout-btn').addEventListener('click', handleLogout);

const mobileMenuBtn = document.getElementById('mobile-menu-btn');
const mobileMenu = document.getElementById('mobile-menu');
mobileMenuBtn.addEventListener('click', () => {
  const isHidden = mobileMenu.classList.toggle('hidden');
  mobileMenuBtn.setAttribute('aria-expanded', String(!isHidden));
});
document.querySelectorAll('.mobile-nav-link').forEach((link) => {
  link.addEventListener('click', () => {
    mobileMenu.classList.add('hidden');
    mobileMenuBtn.setAttribute('aria-expanded', 'false');
  });
});

// Inisialisasi Aplikasi
async function bootstrapApp() {
  updateNavbarAuthUI();
  if (isAuthenticated()) {
    try {
      await syncCurrentUser();
      updateNavbarAuthUI();
    } catch {
      // Penanganan 401 otomatis oleh apiFetch handler
    }
  }
  renderRoute();
}

bootstrapApp();
