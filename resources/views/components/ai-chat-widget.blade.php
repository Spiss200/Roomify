<!-- Roomify AI Concierge Widget (Slide-Over Right Drawer + localStorage History) -->
<div id="roomify-chat-container" class="font-sans print:hidden">

    <!-- Fixed Bottom-Right Trigger Button (bottom-6 right-6 with motion-safe pulse) -->
    <button id="chat-open-btn"
            type="button"
            onclick="toggleChatbot()"
            aria-expanded="false"
            aria-controls="chat-window"
            aria-label="Buka Roomify AI Concierge"
            class="fixed bottom-6 right-6 z-40 group flex items-center gap-3 px-4 py-3 rounded-full shadow-2xl text-white bg-navy-900 hover:bg-navy-800 dark:bg-emerald-700 dark:hover:bg-emerald-600 border border-white/20 ring-4 ring-emerald-500/15 transition-all duration-200 motion-safe:hover:-translate-y-0.5 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500">
        <span class="relative w-7 h-7 flex items-center justify-center text-emerald-400 dark:text-emerald-200" aria-hidden="true">
            <i class="fa-solid fa-sparkles text-lg"></i>
            <span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 bg-emerald-400 border-2 border-navy-900 dark:border-emerald-700 rounded-full motion-safe:animate-ping"></span>
            <span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 bg-emerald-400 border-2 border-navy-900 dark:border-emerald-700 rounded-full"></span>
        </span>
        <span class="text-left hidden sm:block pr-1">
            <span class="text-xs font-bold tracking-wide flex items-center gap-1.5 leading-tight text-white">
                AI Concierge
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/25 text-emerald-200 border border-emerald-400/30">Gemini</span>
            </span>
            <span class="text-[11px] text-gray-300 font-normal block leading-tight">Asisten Hotel &amp; Wisata Medan</span>
        </span>
    </button>

    <!-- Slide-Over Right Chat Drawer (<dialog> modal top-layer, inert background & overscroll containment) -->
    <dialog id="chat-window"
            aria-labelledby="chat-drawer-title"
            class="fixed inset-y-0 right-0 left-auto m-0 ml-auto h-full max-h-none w-full sm:w-[440px] max-w-full border-0 p-0 bg-transparent text-navy-900 dark:text-gray-100 shadow-2xl overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-navy-950/50 backdrop:backdrop-blur-xs transform transition-transform duration-300 ease-out motion-reduce:transition-none translate-x-full">

        <div class="h-full flex flex-col overflow-hidden bg-white dark:bg-gray-900 border-l border-gray-100 dark:border-gray-800">
            <!-- Drawer Header -->
            <header class="px-5 py-4 flex items-center justify-between text-white shrink-0 bg-navy-900 dark:bg-gray-950 border-b border-white/10">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-emerald-600/25 text-emerald-300 flex items-center justify-center border border-emerald-400/30 text-base shrink-0" aria-hidden="true">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </div>
                    <div class="min-w-0">
                        <h1 id="chat-drawer-title" class="font-serif text-xl sm:text-2xl font-normal leading-tight flex items-center gap-2 text-white truncate">
                            <span>Roomify <span class="italic text-emerald-300">Concierge</span></span>
                            <span class="w-2 h-2 rounded-full bg-emerald-400 motion-safe:animate-pulse shrink-0" aria-hidden="true"></span>
                        </h1>
                        <p class="text-[11px] text-gray-300 font-normal flex items-center gap-1.5 truncate">
                            <span>Gemini AI</span>
                            <span class="text-gray-500" aria-hidden="true">&bull;</span>
                            <span>312 Hotel Medan</span>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button"
                            id="chat-expand-btn"
                            onclick="toggleChatbotWidth()"
                            class="hidden sm:flex w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-gray-200 hover:text-white items-center justify-center transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-400"
                            title="Perluas / Kecilkan Drawer"
                            aria-label="Perluas atau kecilkan lebar drawer chat">
                        <i id="chat-expand-icon" class="fa-solid fa-up-right-and-down-left-from-center text-xs" aria-hidden="true"></i>
                    </button>
                    <button type="button"
                            onclick="resetChatbotHistory()"
                            class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-gray-200 hover:text-white flex items-center justify-center transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-400"
                            title="Hapus Riwayat &amp; Mulai Baru"
                            aria-label="Hapus riwayat dan mulai percakapan baru">
                        <i class="fa-solid fa-rotate-right text-xs" aria-hidden="true"></i>
                    </button>
                    <button type="button"
                            onclick="toggleChatbot()"
                            class="w-8 h-8 rounded-full bg-white/10 hover:bg-rose-600 text-gray-200 hover:text-white flex items-center justify-center transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-400"
                            title="Tutup Drawer Chat"
                            aria-label="Tutup drawer AI Concierge">
                        <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                    </button>
                </div>
            </header>

            <!-- Chat Messages Stream -->
            <div id="chat-messages"
                 role="log"
                 aria-live="polite"
                 aria-label="Riwayat percakapan AI Concierge"
                 class="flex-1 overflow-y-auto overscroll-contain p-4 space-y-4 text-xs bg-gray-50 dark:bg-gray-900/60"></div>

            <!-- Typing Indicator -->
            <div id="chat-typing"
                 role="status"
                 aria-live="polite"
                 class="hidden px-4 py-2.5 text-gray-700 dark:text-gray-300 text-xs flex items-center gap-2.5 bg-white dark:bg-gray-900 border-t border-gray-100 dark:border-gray-800 shrink-0">
                <div class="flex items-center gap-1" aria-hidden="true">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400 motion-safe:animate-bounce"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400 motion-safe:animate-bounce [animation-delay:150ms]"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400 motion-safe:animate-bounce [animation-delay:300ms]"></span>
                </div>
                <span class="font-medium">AI Concierge sedang mengetik jawaban...</span>
            </div>

            <!-- Chat Input Form -->
            <div class="p-4 bg-white dark:bg-gray-900 border-t border-gray-100 dark:border-gray-800 shrink-0 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <button type="button"
                            id="chat-gps-btn"
                            onclick="askNearbyHotelsWithGps()"
                            class="text-[11px] font-semibold px-3 py-1 rounded-full bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 flex items-center gap-1.5 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                        <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                        <span>Hotel Dekat Saya (GPS)</span>
                    </button>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 hidden sm:inline">Tersimpan otomatis di browser</span>
                </div>

                <form id="chat-form" onsubmit="handleChatSubmit(event)" class="flex items-center gap-2">
                    <label for="chat-input" class="sr-only">Tulis pertanyaan hotel atau wisata Medan</label>
                    <input type="text"
                           id="chat-input"
                           autofocus
                           maxlength="1500"
                           placeholder="Tanya hotel dekat USU &lt; 500rb, bandingkan, atau RMF-..."
                           autocomplete="off"
                           class="flex-1 bg-gray-50 dark:bg-gray-800 text-navy-900 dark:text-gray-100 placeholder-gray-500 dark:placeholder-gray-400 text-xs px-4 py-2.5 rounded-full border border-gray-200 dark:border-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:border-transparent transition motion-reduce:transition-none">
                    <button type="submit"
                            id="chat-send-btn"
                            class="w-10 h-10 rounded-full bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold transition-colors motion-reduce:transition-none shadow-sm flex items-center justify-center shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                            aria-label="Kirim pesan">
                        <i id="chat-send-icon" class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </div>
    </dialog>
</div>

<script>
    (function () {
        const CHAT_STORAGE_KEY = 'roomify_ai_chat_history';
        const LEGACY_SESSION_KEY = 'roomify_ai_chat_history_v2';
        let chatbotExpanded = false;
        let isSendingChat = false;
        let isClosingDrawer = false;
        let userGpsCoords = null;
        let chatTranscript = [];

        function prefersReducedMotion() {
            return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        }

        function getPageContext() {
            const path = window.location.pathname || '/';
            const hotelMatch = path.match(/^\/hotel\/([^\/?#]+)/i);
            const landmarkMatch = path.match(/^\/landmark\/([^\/?#]+)/i);

            const ctx = {
                page_path: path,
                hotel_id: hotelMatch ? decodeURIComponent(hotelMatch[1]) : null,
                landmark_id: landmarkMatch ? decodeURIComponent(landmarkMatch[1]) : null
            };

            if (userGpsCoords) {
                ctx.user_lat = userGpsCoords.lat;
                ctx.user_lng = userGpsCoords.lng;
            }

            return ctx;
        }

        function escapeHtml(value) {
            const entityMap = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
                '/': '&#x2F;'
            };
            return String(value ?? '').replace(/[&<>"'\/]/g, s => entityMap[s]);
        }

        function safeUrl(rawUrl) {
            if (!rawUrl) return '#';
            const str = String(rawUrl).trim();
            if (str.startsWith('/') || str.startsWith('https://') || str.startsWith('http://')) {
                return str;
            }
            return '#';
        }

        function formatMarkdownSafe(rawText) {
            const escaped = escapeHtml(rawText);
            return escaped
                .replace(/^###\s+(.+)$/gm, '<div class="font-bold text-navy-900 dark:text-white mt-1.5 mb-0.5">$1</div>')
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/\*(.+?)\*/g, '<em>$1</em>')
                .replace(/`([^`]+)`/g, '<code class="bg-gray-100 dark:bg-gray-800 text-emerald-700 dark:text-emerald-300 px-1.5 py-0.5 rounded text-[11px] font-mono border border-gray-200 dark:border-gray-700">$1</code>')
                .replace(/\n/g, '<br>');
        }

        function loadSavedTranscript() {
            try {
                let raw = localStorage.getItem(CHAT_STORAGE_KEY);
                if (!raw) {
                    const legacyRaw = sessionStorage.getItem(LEGACY_SESSION_KEY);
                    if (legacyRaw) {
                        localStorage.setItem(CHAT_STORAGE_KEY, legacyRaw);
                        raw = legacyRaw;
                    }
                }
                if (!raw) return [];
                const parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? parsed.slice(-24) : [];
            } catch (e) {
                return [];
            }
        }

        function saveTranscript() {
            try {
                localStorage.setItem(CHAT_STORAGE_KEY, JSON.stringify(chatTranscript.slice(-24)));
            } catch (e) {
                // Ignore storage quota errors
            }
        }

        function getWelcomeSuggestions() {
            const ctx = getPageContext();
            if (ctx.hotel_id) {
                return [
                    'Info fasilitas & harga hotel ini',
                    'Hotel lain dekat sini',
                    'Ketentuan check-in & e-KTP',
                    'Cek pesanan saya'
                ];
            }
            if (ctx.landmark_id) {
                return [
                    'Hotel terdekat dari landmark ini',
                    'Hotel murah dekat sini',
                    'Ketentuan check-in',
                    'Cek pesanan saya'
                ];
            }
            return [
                'Hotel dekat USU dibawah 500rb',
                'Hotel bintang 5 terbaik di Medan',
                'Bandingkan JW Marriott dan Cambridge',
                'Cek pesanan saya'
            ];
        }

        function renderWelcomeState() {
            const container = document.getElementById('chat-messages');
            if (!container) return;
            container.replaceChildren();

            const welcomeDiv = document.createElement('div');
            welcomeDiv.className = 'flex items-start gap-2.5';
            welcomeDiv.innerHTML = `
                <div class="w-7 h-7 rounded-full bg-navy-900 text-emerald-400 border border-navy-700 flex items-center justify-center text-xs shrink-0 mt-0.5" aria-hidden="true">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div class="max-w-[88%] bg-white dark:bg-gray-800 p-3.5 rounded-2xl rounded-tl-xs border border-gray-100 dark:border-gray-700 shadow-xs text-navy-900 dark:text-gray-200 leading-relaxed">
                    <p class="font-bold text-navy-900 dark:text-white mb-1">Halo! Saya Roomify AI Concierge</p>
                    <p class="text-gray-700 dark:text-gray-300">Didukung <strong>Gemini AI</strong> yang terhubung langsung ke 312 data hotel &amp; 24 landmark Medan. Tanyakan rekomendasi budget, fasilitas, perbandingan hotel, itinerary, atau cek tiket <code class="bg-gray-100 dark:bg-gray-900 text-emerald-700 dark:text-emerald-300 px-1 rounded">RMF-...</code> Anda.</p>
                </div>
            `;
            container.appendChild(welcomeDiv);

            const chipsWrap = document.createElement('div');
            chipsWrap.id = 'chat-quick-chips';
            chipsWrap.className = 'pt-1 flex flex-wrap gap-1.5';

            getWelcomeSuggestions().forEach(label => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'chat-prompt-chip px-3 py-1.5 rounded-full bg-white dark:bg-gray-800 hover:bg-emerald-50 dark:hover:bg-gray-700 text-navy-900 dark:text-gray-200 font-medium text-[11px] border border-gray-200 dark:border-gray-700 hover:border-emerald-400 shadow-xs transition-colors motion-reduce:transition-none text-left focus-visible:outline-2 focus-visible:outline-emerald-600';
                btn.dataset.prompt = label;
                btn.textContent = label;
                chipsWrap.appendChild(btn);
            });

            container.appendChild(chipsWrap);
        }

        function appendUserBubble(text) {
            const container = document.getElementById('chat-messages');
            if (!container) return;

            const div = document.createElement('div');
            div.className = 'flex items-start justify-end gap-2.5';
            div.innerHTML = `
                <div class="max-w-[85%] px-4 py-2.5 rounded-2xl rounded-tr-xs bg-navy-900 text-white dark:bg-emerald-700 font-medium shadow-xs leading-relaxed break-words">
                    ${escapeHtml(text)}
                </div>
            `;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }

        function appendBotBubble(payload) {
            const container = document.getElementById('chat-messages');
            if (!container) return;

            const replyText = payload.reply || '';
            const action = payload.action || null;
            const suggestions = Array.isArray(payload.suggestions) ? payload.suggestions : [];
            const hotels = Array.isArray(payload.hotels) ? payload.hotels : [];
            const location = payload.location || null;
            const engine = payload.engine || null;

            const div = document.createElement('div');
            div.className = 'flex items-start gap-2.5';

            let locationHtml = '';
            if (location && location.name) {
                const latText = typeof location.lat === 'number' ? location.lat.toFixed(4) : escapeHtml(location.lat || '');
                const lngText = typeof location.lng === 'number' ? location.lng.toFixed(4) : escapeHtml(location.lng || '');
                locationHtml = `
                    <div class="mt-3 p-3 rounded-2xl border border-emerald-200 dark:border-emerald-800/80 bg-emerald-50/70 dark:bg-emerald-950/40">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300 flex items-center gap-1">
                                <i class="fa-solid fa-location-dot text-rose-500" aria-hidden="true"></i> Lokasi &amp; Peta
                            </span>
                            <span class="text-[10px] font-mono text-gray-600 dark:text-gray-400 font-semibold">${latText}, ${lngText}</span>
                        </div>
                        <h2 class="font-bold text-navy-900 dark:text-white text-xs">${escapeHtml(location.name)}</h2>
                        <p class="text-[11px] text-gray-600 dark:text-gray-400 mt-0.5 leading-snug">${escapeHtml(location.desc || '')}</p>
                        <div class="mt-2.5 flex items-center gap-2 flex-wrap">
                            <a href="${escapeHtml(safeUrl(location.directions_url))}" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-[11px] flex items-center gap-1 shadow-xs transition-colors motion-reduce:transition-none">
                                <i class="fa-solid fa-location-arrow" aria-hidden="true"></i>
                                <span>Buka Google Maps</span>
                            </a>
                            <a href="${escapeHtml(safeUrl(location.search_url))}" class="px-3 py-1 rounded-full bg-navy-900 hover:bg-navy-800 dark:bg-gray-700 text-white font-semibold text-[11px] flex items-center gap-1 shadow-xs transition-colors motion-reduce:transition-none">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <span>Cari Hotel Sekitar</span>
                            </a>
                        </div>
                    </div>
                `;
            }

            let hotelsHtml = '';
            if (hotels.length > 0) {
                hotelsHtml = '<div class="mt-3 space-y-2">';
                hotels.forEach(h => {
                    const mapsLink = safeUrl(h.directions_url || h.maps_url || h.detail_url);
                    const detailLink = safeUrl(h.detail_url);
                    const imgSrc = safeUrl(h.foto || '/images/placeholder.svg');
                    const starBadge = h.star ? `<span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300">&#9733; ${escapeHtml(h.star)}</span>` : '';
                    const lmBadge = h.landmark ? `<span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/70">📍 ${escapeHtml(h.landmark)}</span>` : '';
                    const facArr = Array.isArray(h.fasilitas) ? h.fasilitas : [];
                    const facHtml = facArr.length > 0
                        ? `<div class="flex flex-wrap gap-1 pt-1">${lmBadge}${facArr.slice(0, 4).map(f => `<span class="text-[10px] px-2 py-0.5 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300">${escapeHtml(f)}</span>`).join('')}${facArr.length > 4 ? `<span class="text-[10px] px-1.5 py-0.5 rounded-full bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300">+${facArr.length - 4}</span>` : ''}</div>`
                        : (lmBadge ? `<div class="flex flex-wrap gap-1 pt-1">${lmBadge}</div>` : '');

                    hotelsHtml += `
                        <div class="p-3 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/80 flex flex-col gap-2">
                            <div class="flex items-center gap-2.5">
                                <img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(h.nama)}" width="48" height="48" loading="lazy" class="w-12 h-12 rounded-xl object-cover shrink-0 border border-gray-200 dark:border-gray-700" onerror="this.src='/images/placeholder.svg'">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h2 class="font-bold text-navy-900 dark:text-white text-xs truncate">${escapeHtml(h.nama)}</h2>
                                        ${starBadge}
                                    </div>
                                    <p class="text-[11px] text-gray-600 dark:text-gray-400 truncate">${escapeHtml(h.alamat)}</p>
                                    <div class="flex items-center justify-between gap-1 mt-0.5">
                                        <span class="font-bold text-emerald-700 dark:text-emerald-400 text-xs">${escapeHtml(h.harga)}</span>
                                        <div class="flex items-center gap-1">
                                            ${h.rating ? `<span class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">&#9733; ${escapeHtml(h.rating)}</span>` : ''}
                                            ${h.jarak ? `<span class="text-[10px] font-mono text-emerald-800 dark:text-emerald-300 font-semibold bg-emerald-50 dark:bg-emerald-950/70 px-1.5 py-0.5 rounded-full">${escapeHtml(h.jarak)}</span>` : ''}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            ${facHtml}
                            <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-gray-200/80 dark:border-gray-800">
                                <a href="${escapeHtml(mapsLink)}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-gray-200 hover:bg-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700 text-navy-900 dark:text-gray-200 flex items-center gap-1 transition-colors motion-reduce:transition-none">
                                    <i class="fa-solid fa-map-location-dot text-emerald-700 dark:text-emerald-400" aria-hidden="true"></i> Rute Maps
                                </a>
                                <a href="${escapeHtml(detailLink)}" class="text-[11px] font-semibold px-3 py-1 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white flex items-center gap-1 transition-colors motion-reduce:transition-none">
                                    <span>Detail Kamar</span> <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    `;
                });
                hotelsHtml += '</div>';
            }

            let actionHtml = '';
            if (action && action.label && action.url) {
                actionHtml = `
                    <div class="mt-3 pt-2.5 border-t border-gray-200 dark:border-gray-700">
                        <a href="${escapeHtml(safeUrl(action.url))}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-navy-900 hover:bg-navy-800 dark:bg-emerald-700 dark:hover:bg-emerald-600 text-white font-semibold text-xs shadow-xs transition-colors motion-reduce:transition-none">
                            <span>${escapeHtml(action.label)}</span>
                            <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                `;
            }

            const engineBadge = engine === 'gemini'
                ? '<div class="mt-2 flex items-center gap-1 text-[10px] font-semibold text-emerald-700 dark:text-emerald-400"><i class="fa-solid fa-sparkles" aria-hidden="true"></i><span>Dijawab oleh Gemini AI</span></div>'
                : '';

            div.innerHTML = `
                <div class="w-7 h-7 rounded-full bg-navy-900 text-emerald-400 border border-navy-700 flex items-center justify-center text-xs shrink-0 mt-0.5" aria-hidden="true">
                    <i class="fa-solid fa-robot"></i>
                </div>
                <div class="max-w-[88%] bg-white dark:bg-gray-800 p-3.5 rounded-2xl rounded-tl-xs border border-gray-100 dark:border-gray-700 shadow-xs text-navy-900 dark:text-gray-200 leading-relaxed break-words">
                    <div>${formatMarkdownSafe(replyText)}</div>
                    ${locationHtml}
                    ${hotelsHtml}
                    ${actionHtml}
                    ${engineBadge}
                    <div class="chat-suggestions-slot"></div>
                </div>
            `;

            const slot = div.querySelector('.chat-suggestions-slot');
            if (slot && suggestions.length > 0) {
                const wrap = document.createElement('div');
                wrap.className = 'mt-3 flex flex-wrap gap-1.5';
                suggestions.forEach(s => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'chat-prompt-chip px-2.5 py-1 rounded-full bg-gray-100 hover:bg-emerald-50 dark:bg-gray-700 dark:hover:bg-gray-600 text-navy-900 dark:text-gray-200 text-[11px] font-medium border border-gray-200 dark:border-gray-600 transition-colors motion-reduce:transition-none text-left focus-visible:outline-2 focus-visible:outline-emerald-600';
                    btn.dataset.prompt = s;
                    btn.textContent = s;
                    wrap.appendChild(btn);
                });
                slot.appendChild(wrap);
            }

            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }

        function setSendingState(sending) {
            isSendingChat = sending;
            const btn = document.getElementById('chat-send-btn');
            const icon = document.getElementById('chat-send-icon');
            const typing = document.getElementById('chat-typing');
            const messages = document.getElementById('chat-messages');

            if (btn) {
                btn.disabled = sending;
                btn.setAttribute('aria-busy', sending ? 'true' : 'false');
            }
            if (icon) {
                icon.className = sending
                    ? 'fa-solid fa-circle-notch motion-safe:animate-spin text-xs'
                    : 'fa-solid fa-paper-plane text-xs';
            }
            if (typing) {
                typing.classList.toggle('hidden', !sending);
            }
            if (sending && messages) {
                messages.scrollTop = messages.scrollHeight;
            }
        }

        function openDrawer() {
            const win = document.getElementById('chat-window');
            const btn = document.getElementById('chat-open-btn');
            if (!win || !btn || win.open) return;

            isClosingDrawer = false;
            win.showModal();
            btn.setAttribute('aria-expanded', 'true');

            if (prefersReducedMotion()) {
                win.classList.remove('translate-x-full');
            } else {
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        win.classList.remove('translate-x-full');
                    });
                });
            }
        }

        function closeDrawer() {
            const win = document.getElementById('chat-window');
            const btn = document.getElementById('chat-open-btn');
            if (!win || !win.open || isClosingDrawer) return;

            isClosingDrawer = true;
            win.classList.add('translate-x-full');

            const finishClose = () => {
                if (win.open) win.close();
                if (btn) btn.setAttribute('aria-expanded', 'false');
                isClosingDrawer = false;
            };

            const anims = typeof win.getAnimations === 'function' ? win.getAnimations() : [];
            if (prefersReducedMotion() || anims.length === 0) {
                finishClose();
                return;
            }

            let settled = false;
            const done = (ev) => {
                if (ev && ev.target !== win) return;
                if (settled) return;
                settled = true;
                win.removeEventListener('transitionend', done);
                finishClose();
            };
            win.addEventListener('transitionend', done);
            setTimeout(() => done(), 340);
        }

        window.toggleChatbot = function () {
            const win = document.getElementById('chat-window');
            if (!win) return;
            if (win.open) {
                closeDrawer();
            } else {
                openDrawer();
            }
        };

        window.toggleChatbotWidth = function () {
            const win = document.getElementById('chat-window');
            const icon = document.getElementById('chat-expand-icon');
            if (!win) return;

            chatbotExpanded = !chatbotExpanded;
            if (chatbotExpanded) {
                win.classList.remove('sm:w-[440px]');
                win.classList.add('sm:w-[580px]');
                if (icon) icon.className = 'fa-solid fa-down-left-and-up-right-to-center text-xs';
            } else {
                win.classList.remove('sm:w-[580px]');
                win.classList.add('sm:w-[440px]');
                if (icon) icon.className = 'fa-solid fa-up-right-and-down-left-from-center text-xs';
            }
        };

        window.resetChatbotHistory = function () {
            chatTranscript = [];
            try {
                localStorage.removeItem(CHAT_STORAGE_KEY);
                sessionStorage.removeItem(LEGACY_SESSION_KEY);
            } catch (e) {
                // Ignore
            }
            renderWelcomeState();
        };

        window.sendQuickPrompt = function (text) {
            const input = document.getElementById('chat-input');
            if (input && !isSendingChat) {
                input.value = text;
                window.handleChatSubmit(new Event('submit'));
            }
        };

        window.askNearbyHotelsWithGps = function () {
            if (isSendingChat) return;
            const gpsBtn = document.getElementById('chat-gps-btn');

            if (userGpsCoords) {
                window.sendQuickPrompt('Rekomendasi hotel terdekat dari lokasi saya');
                return;
            }

            if (!navigator.geolocation) {
                window.sendQuickPrompt('Rekomendasi hotel terdekat di pusat kota Medan');
                return;
            }

            if (gpsBtn) {
                gpsBtn.innerHTML = '<i class="fa-solid fa-spinner motion-safe:animate-spin" aria-hidden="true"></i><span>Mendeteksi GPS...</span>';
            }

            navigator.geolocation.getCurrentPosition(
                pos => {
                    userGpsCoords = {
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude
                    };
                    if (gpsBtn) {
                        gpsBtn.innerHTML = '<i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>GPS Aktif</span>';
                    }
                    window.sendQuickPrompt('Rekomendasi hotel terdekat dari lokasi saya');
                },
                () => {
                    if (gpsBtn) {
                        gpsBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i><span>Hotel Dekat Saya (GPS)</span>';
                    }
                    window.sendQuickPrompt('Rekomendasi hotel strategis di pusat kota Medan');
                },
                { timeout: 6000, maximumAge: 120000 }
            );
        };

        window.handleChatSubmit = async function (e) {
            if (e && e.preventDefault) e.preventDefault();
            if (isSendingChat) return;

            const input = document.getElementById('chat-input');
            const text = (input?.value || '').trim();
            if (!text) return;

            input.value = '';

            // Snapshot recent conversation history before appending current turn
            const historyPayload = chatTranscript
                .slice(-8)
                .map(item => ({
                    role: item.role === 'model' ? 'model' : 'user',
                    text: String(item.text || '').slice(0, 1200)
                }));

            appendUserBubble(text);
            chatTranscript.push({ role: 'user', text });
            saveTranscript();

            setSendingState(true);

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch('/api/ai-chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        message: text,
                        history: historyPayload,
                        context: getPageContext()
                    })
                });

                const data = await res.json();
                setSendingState(false);

                const botPayload = {
                    role: 'model',
                    text: data.reply || 'Maaf, saya belum menerima jawaban.',
                    reply: data.reply || 'Maaf, saya belum menerima jawaban.',
                    action: data.action || null,
                    suggestions: data.suggestions || [],
                    hotels: data.hotels || [],
                    location: data.location || null,
                    engine: data.engine || null
                };

                appendBotBubble(botPayload);
                chatTranscript.push(botPayload);
                saveTranscript();
            } catch (err) {
                setSendingState(false);
                const fallbackPayload = {
                    role: 'model',
                    text: 'Maaf, terjadi gangguan koneksi saat menghubungi layanan AI. Silakan coba kembali sesaat lagi.',
                    reply: 'Maaf, terjadi gangguan koneksi saat menghubungi layanan AI. Silakan coba kembali sesaat lagi.',
                    action: null,
                    suggestions: ['Cek pesanan saya', 'Waktu check-in', 'Hotel dekat USU'],
                    hotels: [],
                    location: null,
                    engine: 'local'
                };
                appendBotBubble(fallbackPayload);
            }
        };

        function initChatbotWidget() {
            const container = document.getElementById('chat-messages');
            const win = document.getElementById('chat-window');
            const btn = document.getElementById('chat-open-btn');
            if (!container) return;

            container.addEventListener('click', function (ev) {
                const chip = ev.target.closest('.chat-prompt-chip');
                if (chip && chip.dataset.prompt) {
                    window.sendQuickPrompt(chip.dataset.prompt);
                }
            });

            if (win) {
                win.addEventListener('cancel', function (ev) {
                    if (ev.cancelable) {
                        ev.preventDefault();
                        closeDrawer();
                    }
                });

                win.addEventListener('close', function () {
                    win.classList.add('translate-x-full');
                    win.returnValue = '';
                    isClosingDrawer = false;
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                });

                const outside = (e) => {
                    const r = win.getBoundingClientRect();
                    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                };
                let pressedOutside = false;
                win.addEventListener('pointerdown', (e) => {
                    pressedOutside = win.open && outside(e);
                });
                win.addEventListener('pointerup', (e) => {
                    if (win.open && pressedOutside && outside(e)) {
                        closeDrawer();
                    }
                });
            }

            renderWelcomeState();
            const saved = loadSavedTranscript();
            if (saved.length > 0) {
                chatTranscript = saved;
                saved.forEach(item => {
                    if (item.role === 'user') {
                        appendUserBubble(item.text || '');
                    } else {
                        appendBotBubble(item);
                    }
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initChatbotWidget);
        } else {
            initChatbotWidget();
        }
    })();
</script>
