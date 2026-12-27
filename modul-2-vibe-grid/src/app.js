const JIKAN_API_URL = 'https://api.jikan.moe/v4/anime?limit=24&sfw=true';

const OFFLINE_FALLBACK_MEDIA = [
  {
    id: 1,
    title: 'Solo Leveling: Arise',
    image: '../modul-1-landing/src/assets/anime.svg',
    score: 8.9,
    episodes: 25,
    year: 2024,
    genres: 'Action, Adventure, Fantasy',
    synopsis: 'Kisah Sung Jinwoo bangkit menjadi pemburu terkuat.',
    aura: 'High Energy',
  },
  {
    id: 2,
    title: "Frieren: Beyond Journey's End",
    image: '../modul-1-landing/src/assets/manga.svg',
    score: 9.3,
    episodes: 28,
    year: 2023,
    genres: 'Adventure, Drama, Fantasy',
    synopsis: 'Perjalanan elf abadi memahami makna waktu bersama manusia.',
    aura: 'Melancholy',
  },
  {
    id: 3,
    title: 'Hunter x Hunter (2011)',
    image: '../modul-1-landing/src/assets/drama.svg',
    score: 9.0,
    episodes: 148,
    year: 2011,
    genres: 'Action, Fantasy',
    synopsis: 'Petualangan Gon Freecss menapaki dunia Hunter penuh misteri.',
    aura: 'Binge Mode',
  },
];

let allMedia = [];
let activeAura = 'All';
let searchKeyword = '';

const mediaGrid = document.getElementById('media-grid');
const loadingState = document.getElementById('loading-state');
const errorState = document.getElementById('error-state');
const errorMessage = document.getElementById('error-message');
const emptyState = document.getElementById('empty-state');
const resultCount = document.getElementById('result-count');
const searchInput = document.getElementById('search-input');
const auraButtons = document.querySelectorAll('.aura-btn');
const retryBtn = document.getElementById('retry-btn');
const offlineFallbackBtn = document.getElementById('offline-fallback-btn');
const refreshApiBtn = document.getElementById('refresh-api-btn');

// Escape karakter HTML untuk mencegah celah XSS saat menyisipkan data ke template literal
function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function deriveAura(anime) {
  const genres = (anime.genres || []).map((g) => g.name.toLowerCase());

  if (genres.some((g) => ['action', 'sports', 'adventure', 'sci-fi'].includes(g))) {
    return 'High Energy';
  }
  if (genres.some((g) => ['drama', 'romance', 'slice of life', 'mystery', 'psychological'].includes(g))) {
    return 'Melancholy';
  }
  if ((anime.episodes && anime.episodes >= 20) || genres.includes('fantasy')) {
    return 'Binge Mode';
  }
  return 'High Energy';
}

function normalizeAnime(anime) {
  const genresList = (anime.genres || []).map((g) => g.name);
  return {
    id: anime.mal_id,
    title: anime.title_english || anime.title || 'Untitled',
    image: anime.images?.jpg?.large_image_url || anime.images?.jpg?.image_url || '',
    score: anime.score ?? 'N/A',
    episodes: anime.episodes ?? 'Ongoing',
    year: anime.year ?? anime.aired?.prop?.from?.year ?? '-',
    genres: genresList.length > 0 ? genresList.slice(0, 3).join(', ') : 'General',
    synopsis: anime.synopsis || 'Sinopsis belum tersedia dari Jikan API.',
    aura: deriveAura(anime),
  };
}

function setViewState({ loading = false, error = null }) {
  loadingState.classList.toggle('hidden', !loading);
  errorState.classList.toggle('hidden', !error);

  if (loading) {
    mediaGrid.innerHTML = '';
    emptyState.classList.add('hidden');
  }
  if (error) {
    errorMessage.textContent = error;
    mediaGrid.innerHTML = '';
    emptyState.classList.add('hidden');
    resultCount.textContent = 'Gagal memuat katalog dari Jikan API.';
  }
}

function renderMediaGrid() {
  const keyword = searchKeyword.trim().toLowerCase();

  const filtered = allMedia.filter((item) => {
    const matchAura = activeAura === 'All' || item.aura === activeAura;
    const matchSearch =
      keyword === '' ||
      item.title.toLowerCase().includes(keyword) ||
      item.genres.toLowerCase().includes(keyword);
    return matchAura && matchSearch;
  });

  resultCount.textContent = `Menampilkan ${filtered.length} dari ${allMedia.length} media (Aura: ${activeAura})`;

  if (filtered.length === 0) {
    mediaGrid.innerHTML = '';
    emptyState.classList.remove('hidden');
    return;
  }

  emptyState.classList.add('hidden');

  const cardsHtml = filtered
    .map(
      (item) => `
      <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-800 bg-fp-surface transition hover:-translate-y-1 hover:border-fp-primary/70">
        <div class="relative h-56 overflow-hidden bg-fp-card">
          <img
            src="${escapeHtml(item.image)}"
            alt="Poster ${escapeHtml(item.title)}"
            loading="lazy"
            class="h-full w-full object-cover"
          />
          <span class="absolute left-3 top-3 rounded-full bg-fp-bg/85 px-2.5 py-1 text-xs font-bold text-fp-accent backdrop-blur">
            ${escapeHtml(item.aura)}
          </span>
          <span class="absolute right-3 top-3 rounded-full bg-fp-primary/90 px-2.5 py-1 text-xs font-bold text-white">
            ★ ${escapeHtml(item.score)}
          </span>
        </div>
        <div class="flex flex-1 flex-col p-5">
          <p class="text-xs font-medium text-indigo-300">${escapeHtml(item.genres)}</p>
          <h3 class="mt-1.5 line-clamp-2 text-base font-bold text-white">${escapeHtml(item.title)}</h3>
          <p class="mt-2 line-clamp-3 flex-1 text-xs leading-relaxed text-fp-muted">${escapeHtml(item.synopsis)}</p>
          <div class="mt-4 flex items-center justify-between border-t border-slate-800 pt-3 text-xs text-slate-400">
            <span>Tahun: ${escapeHtml(item.year)}</span>
            <span>Ep: ${escapeHtml(item.episodes)}</span>
          </div>
        </div>
      </article>
    `
    )
    .join('');

  mediaGrid.innerHTML = cardsHtml;
}

async function fetchJikanMedia() {
  setViewState({ loading: true, error: null });

  try {
    const response = await fetch(JIKAN_API_URL);

    // Pemeriksaan wajib response.ok sesuai materi Fetch API Modul 2
    if (!response.ok) {
      throw new Error(`HTTP Error ${response.status}: Tidak dapat mengambil data dari Jikan API.`);
    }

    const payload = await response.json();
    const rawItems = Array.isArray(payload.data) ? payload.data : [];
    allMedia = rawItems.map(normalizeAnime);

    setViewState({ loading: false, error: null });
    renderMediaGrid();
  } catch (err) {
    setViewState({
      loading: false,
      error: err.message || 'Terjadi gangguan jaringan saat menghubungi Jikan API.',
    });
  }
}

// Event 1: Unified Search real-time (input event)
searchInput.addEventListener('input', (event) => {
  searchKeyword = event.target.value;
  renderMediaGrid();
});

// Event 2: Aura-Based Discovery filter buttons (click event)
auraButtons.forEach((btn) => {
  btn.addEventListener('click', () => {
    activeAura = btn.dataset.aura || 'All';

    auraButtons.forEach((other) => {
      const isActive = other === btn;
      other.classList.toggle('bg-fp-primary', isActive);
      other.classList.toggle('text-white', isActive);
      other.classList.toggle('font-bold', isActive);
      other.classList.toggle('border', !isActive);
      other.classList.toggle('border-slate-700', !isActive);
      other.classList.toggle('bg-fp-bg', !isActive);
      other.classList.toggle('text-slate-300', !isActive);
    });

    renderMediaGrid();
  });
});

retryBtn.addEventListener('click', fetchJikanMedia);
refreshApiBtn.addEventListener('click', fetchJikanMedia);
offlineFallbackBtn.addEventListener('click', () => {
  allMedia = [...OFFLINE_FALLBACK_MEDIA];
  setViewState({ loading: false, error: null });
  renderMediaGrid();
});

// Codelab 1a: Mobile Navbar Toggle
const mobileMenuBtn = document.getElementById('mobile-menu-btn');
const mobileMenu = document.getElementById('mobile-menu');

mobileMenuBtn.addEventListener('click', () => {
  const isHidden = mobileMenu.classList.toggle('hidden');
  mobileMenuBtn.setAttribute('aria-expanded', String(!isHidden));
});

// Codelab 1b: Validasi Form Kontak
const contactForm = document.getElementById('contact-form');
const contactSuccess = document.getElementById('contact-success');

function setFieldError(id, message) {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = message;
  el.classList.toggle('hidden', message === '');
}

contactForm.addEventListener('submit', (event) => {
  event.preventDefault();
  contactSuccess.classList.add('hidden');

  const name = document.getElementById('contact-name').value.trim();
  const email = document.getElementById('contact-email').value.trim();
  const message = document.getElementById('contact-message').value.trim();

  let hasError = false;

  if (name.length < 2) {
    setFieldError('error-contact-name', 'Nama lengkap wajib diisi minimal 2 karakter.');
    hasError = true;
  } else {
    setFieldError('error-contact-name', '');
  }

  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRegex.test(email)) {
    setFieldError('error-contact-email', 'Format email tidak valid.');
    hasError = true;
  } else {
    setFieldError('error-contact-email', '');
  }

  if (message.length < 10) {
    setFieldError('error-contact-message', 'Pesan wajib diisi minimal 10 karakter.');
    hasError = true;
  } else {
    setFieldError('error-contact-message', '');
  }

  if (!hasError) {
    contactSuccess.textContent = `Terima kasih, ${name}! Pesan Anda telah divalidasi secara lokal.`;
    contactSuccess.classList.remove('hidden');
    contactForm.reset();
  }
});

// Inisialisasi fetch pertama kali saat halaman dimuat
fetchJikanMedia();
