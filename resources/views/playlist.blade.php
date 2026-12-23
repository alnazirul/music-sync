<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Lagu - Spotify Style</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon/favicon-96x96.png') }}" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon/favicon.svg') }}" />
    <link rel="shortcut icon" href="{{ asset('favicon/favicon.ico') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon/apple-touch-icon.png') }}" />
    <meta name="apple-mobile-web-app-title" content="almusic-sync" />
    <link rel="manifest" href="favicon/site.webmanifest" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom scrollbar ala Spotify */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #555; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #888; }
    </style>
    <style>
        /* Running text untuk judul lagu yang panjang */
        .marquee-wrap {
            overflow: hidden;
            white-space: nowrap;
        }
        .marquee {
            display: inline-block;
            animation-play-state: paused;
        }
        .marquee.running {
            animation: marquee 8s linear infinite;
        }
        @keyframes marquee {
            0%, 15% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }
    </style>
</head>
<body class="bg-[#121212] text-gray-100 min-h-screen font-sans pb-28">

    <div class="sticky top-0 bg-[#121212]/95 backdrop-blur-md z-40 p-6 border-b border-white/10">
        <div class="max-w-5xl mx-auto flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <a href="{{ route('dashboard') }}" class="text-gray-400 hover:text-white transition text-sm mb-2 inline-block font-semibold">&larr; Kembali ke Dashboard</a>
                <h1 class="text-3xl font-extrabold text-white tracking-tight">Daftar Putar Musik</h1>
            </div>

            <div class="relative w-full md:w-80">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" id="searchInput" onkeyup="filterSongs()" placeholder="Cari di playlist..." 
                       class="w-full bg-[#242424] text-white rounded-full py-2 pl-10 pr-4 focus:outline-none focus:ring-2 focus:ring-white/50 focus:bg-[#2a2a2a] transition placeholder-gray-400 text-sm">
            </div>
        </div>
    </div>

    <div class="max-w-5xl mx-auto p-6">
        <div id="youtube-player" class="absolute w-0 h-0 overflow-hidden"></div>

        <div class="space-y-1 mt-4" id="song-list">
            @foreach($items as $index => $item)
                @php
                    $videoId = $item->getContentDetails()->getVideoId();
                    $title = $item->getSnippet()->getTitle();
                    $thumbnails = $item->getSnippet()->getThumbnails();
                    $defaultThumbnail = $thumbnails ? $thumbnails->getDefault() : null;
                    $thumbnail = $defaultThumbnail ? $defaultThumbnail->getUrl() : 'https://via.placeholder.com/88x88.png?text=Musik';
                    $channelName = $item->getSnippet()->getVideoOwnerChannelTitle() ?? 'Unknown Artist';
                    $unavailable = in_array($title, ['Private video', 'Deleted video'], true) || !$defaultThumbnail;
                @endphp
                
                @if(!$unavailable)
                <div class="song-item group flex items-center justify-between p-2 md:p-3 rounded-md hover:bg-white/10 transition cursor-pointer" 
                     data-title="{{ strtolower($title) }}"
                     data-video-id="{{ $videoId }}"
                     onclick="playSong('{{ $videoId }}')">
                    
                    <div class="flex items-center space-x-4 w-full">
                        <span class="text-gray-400 w-6 text-right text-sm group-hover:hidden">{{ $loop->iteration }}</span>
                        <span class="text-white w-6 text-right text-sm hidden group-hover:flex justify-end">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                        
                        <img src="{{ $thumbnail }}" alt="Thumbnail" class="w-10 h-10 object-cover rounded shadow">
                        
                        <div class="flex-1 pr-4">
                            <h3 class="font-medium text-white text-base line-clamp-1 group-hover:text-green-400 transition">{{ $title }}</h3>
                            <p class="text-xs text-gray-400 mt-1 line-clamp-1">{{ $channelName }}</p>
                        </div>
                    </div>
                </div>
                @endif
            @endforeach
        </div>

        <div id="load-sentinel" class="h-16 flex items-center justify-center" data-next-page="{{ $nextPageToken }}">
            @if($nextPageToken)
                <div id="load-spinner" class="hidden w-7 h-7 rounded-full border-2 border-gray-600 border-t-[#1DB954] animate-spin" aria-label="Memuat lagu"></div>
            @endif
        </div>
        
        <div id="no-results" class="hidden text-center text-gray-400 py-12">
            Lagu tidak ditemukan.
        </div>
    </div>

    <div class="fixed bottom-0 left-0 w-full bg-[#181818] border-t border-[#282828] p-3 md:p-4 z-50 flex items-center justify-between">
        
    <div class="flex items-center gap-3 w-1/3 min-w-[0]">
        <img id="player-thumbnail" src="https://via.placeholder.com/56x56.png?text=Musik" class="w-12 h-12 md:w-14 md:h-14 object-cover rounded hidden sm:block shadow-md shrink-0">
        <div class="overflow-hidden min-w-[0]">
            <div id="title-wrap" class="marquee-wrap min-w-[0]">
                <p id="current-title" class="font-bold text-white text-sm md:text-base marquee min-w-[0]">Belum ada lagu dipilih</p>
            </div>
            <p id="current-channel" class="text-xs text-gray-400 mt-1 truncate min-w-[0]">-</p>
            </div>
        </div>

        <div class="flex flex-col items-center justify-center w-full md:w-1/2 px-4">
            
            <div class="flex items-center space-x-4 md:space-x-6 mb-2">
                <button id="btn-shuffle" onclick="toggleShuffle()" class="relative text-gray-400 hover:text-white transition flex flex-col items-center" title="Shuffle">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 3 21 3 21 8"></polyline><line x1="4" y1="20" x2="21" y2="3"></line><polyline points="21 16 21 21 16 21"></polyline><line x1="15" y1="15" x2="21" y2="21"></line><line x1="4" y1="4" x2="9" y2="9"></line></svg>
                    <span id="dot-shuffle" class="hidden absolute -bottom-2 w-1 h-1 bg-[#1DB954] rounded-full"></span>
                </button>
                
                <button onclick="playPrevious()" class="text-gray-400 hover:text-white transition" title="Previous">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M6 6h2v12H6zm3.5 6l8.5 6V6z"/></svg>
                </button>
                
                <button id="btn-play-pause" onclick="togglePlayPause()" class="w-10 h-10 bg-white text-black rounded-full flex items-center justify-center hover:scale-105 transition shadow-lg">
                    <svg id="icon-play" class="ml-1" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                    <svg id="icon-pause" class="hidden" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                </button>
                
                <button onclick="playNext()" class="text-gray-400 hover:text-white transition" title="Next">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
                </button>
                
                <button id="btn-loop" onclick="toggleLoop()" class="relative text-gray-400 hover:text-white transition flex flex-col items-center" title="Loop">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>
                    <span id="dot-loop" class="hidden absolute -bottom-2 w-1 h-1 bg-[#1DB954] rounded-full"></span>
                </button>
            </div>

            <div class="flex items-center w-full space-x-3 text-xs text-gray-400">
                <span id="time-current" class="w-10 text-right">0:00</span>
                
                <input type="range" id="progress-bar" min="0" max="100" value="0" 
                       class="w-full h-1 bg-gray-600 rounded-lg appearance-none cursor-pointer accent-[#1DB954]" 
                       oninput="seekToTime()">
                       
                <span id="time-total" class="w-10 text-left">0:00</span>
            </div>
        </div>

        <div class="w-1/3 flex items-center gap-2">
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707 1.707L4.707 16H4a1 1 0 01-1-1zM17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"></path></svg>
            <input type="range" id="volume-slider" min="0" max="100" value="100" class="w-24 h-1 bg-gray-600 rounded-lg appearance-none cursor-pointer accent-[#1DB954]" oninput="setVolume()">
        </div>
    </div>

    {{-- JAVASCRIPT --}}
    <script src="https://www.youtube.com/iframe_api"></script>
    <script>
        var player;
        
        @php
            $initialQueue = [];
            foreach ($items as $item) {
                $snippet = $item->getSnippet();
                $thumbnails = $snippet->getThumbnails();
                $defaultThumbnail = $thumbnails ? $thumbnails->getDefault() : null;
                $title = $snippet->getTitle();
                $initialQueue[] = [
                    'id' => $item->getContentDetails()->getVideoId(),
                    'title' => $title,
                    'thumbnail' => $defaultThumbnail ? $defaultThumbnail->getUrl() : 'https://via.placeholder.com/88x88.png?text=Musik',
                    'channel' => $snippet->getVideoOwnerChannelTitle() ?? 'Unknown Artist',
                    'unavailable' => in_array($title, ['Private video', 'Deleted video'], true) || !$defaultThumbnail,
                ];
            }
        @endphp
        const failedTrackIds = new Set(
            JSON.parse(localStorage.getItem('musicSyncFailedTrackIds') || '[]')
        );
        const originalQueue = @json(array_values(array_filter($initialQueue, fn ($track) => !$track['unavailable']))).filter(track => !failedTrackIds.has(track.id));

        let currentQueue = [...originalQueue];
        let currentIndex = -1;
        let isShuffle = false;
        let isLoop = false;
        let progressInterval;
        let isLoadingMore = false;
        let desiredVolume = Number(localStorage.getItem('musicSyncVolume'));
        if (!Number.isFinite(desiredVolume) || desiredVolume < 0 || desiredVolume > 100) {
            desiredVolume = 100;
        }
        const itemsEndpoint = '/playlist/' + encodeURIComponent(@json($id)) + '/items';

        document.querySelectorAll('.song-item[data-video-id]').forEach(row => {
            if (failedTrackIds.has(row.dataset.videoId)) row.remove();
        });
        document.getElementById('volume-slider').value = desiredVolume;

        function appendSong(track) {
            if (track.unavailable) return;
            const row = document.createElement('div');
            row.className = 'song-item group flex items-center justify-between p-2 md:p-3 rounded-md hover:bg-white/10 transition cursor-pointer';
            row.dataset.title = track.title.toLowerCase();
            row.dataset.videoId = track.id;
            row.addEventListener('click', () => playSong(track.id));

            const container = document.createElement('div');
            container.className = 'flex items-center space-x-4 w-full';

            const number = document.createElement('span');
            number.className = 'text-gray-400 w-6 text-right text-sm group-hover:hidden';
            number.textContent = document.querySelectorAll('.song-item').length + 1;

            const image = document.createElement('img');
            image.src = track.thumbnail;
            image.alt = 'Thumbnail';
            image.className = 'w-10 h-10 object-cover rounded shadow';

            const text = document.createElement('div');
            text.className = 'flex-1 pr-4';
            const title = document.createElement('h3');
            title.className = 'font-medium text-white text-base line-clamp-1 group-hover:text-green-400 transition';
            title.textContent = track.title;
            const channel = document.createElement('p');
            channel.className = 'text-xs text-gray-400 mt-1 line-clamp-1';
            channel.textContent = track.channel;
            text.append(title, channel);
            container.append(number, image, text);
            row.append(container);

            document.getElementById('song-list').append(row);
        }

        async function loadMoreSongs() {
            const sentinel = document.getElementById('load-sentinel');
            const pageToken = sentinel.dataset.nextPage;
            if (!pageToken || isLoadingMore) return;

            isLoadingMore = true;
            let spinner = document.getElementById('load-spinner');
            if (!spinner) {
                spinner = document.createElement('div');
                spinner.id = 'load-spinner';
                spinner.className = 'w-7 h-7 rounded-full border-2 border-gray-600 border-t-[#1DB954] animate-spin';
                spinner.setAttribute('aria-label', 'Memuat lagu');
                sentinel.append(spinner);
            }
            spinner.classList.remove('hidden');

            try {
                const response = await fetch(itemsEndpoint + '?pageToken=' + encodeURIComponent(pageToken), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) throw new Error('Gagal memuat lagu');
                const data = await response.json();

                data.items.forEach(track => {
                    const normalized = {
                        id: track.videoId,
                        title: track.title,
                        thumbnail: track.thumbnail,
                        channel: track.channel,
                        unavailable: track.unavailable,
                    };
                    if (normalized.unavailable || failedTrackIds.has(normalized.id)) return;
                    appendSong(normalized);
                    originalQueue.push(normalized);
                    currentQueue.push(normalized);
                });

                sentinel.dataset.nextPage = data.nextPageToken || '';
                if (!data.nextPageToken) {
                    sentinel.innerHTML = '';
                }
            } catch (error) {
                console.error(error);
            } finally {
                isLoadingMore = false;
                if (document.getElementById('load-spinner')) {
                    document.getElementById('load-spinner').classList.add('hidden');
                }
            }
        }

        const loadObserver = new IntersectionObserver(entries => {
            if (entries[0].isIntersecting) {
                loadMoreSongs();
            }
        }, { rootMargin: '300px' });
        loadObserver.observe(document.getElementById('load-sentinel'));

        function applyPlayerVolume() {
            if (!player || typeof player.setVolume !== 'function') return;
            const currentVolume = typeof player.getVolume === 'function'
                ? player.getVolume()
                : desiredVolume;
            if (currentVolume !== desiredVolume) {
                player.setVolume(desiredVolume);
            }
        }

        function onYouTubeIframeAPIReady() {
            player = new YT.Player('youtube-player', {
                height: '0', width: '0', videoId: '', 
                playerVars: { 'playsinline': 1, 'autoplay': 1 },
                events: {
                    'onStateChange': onPlayerStateChange,
                    'onError': onPlayerError,
                    'onReady': applyPlayerVolume
                }
            });
        }

        // Fitur Search / Filter
        function filterSongs() {
            const input = document.getElementById('searchInput').value.toLowerCase();
            const songs = document.getElementsByClassName('song-item');
            let hasResults = false;

            for (let i = 0; i < songs.length; i++) {
                const title = songs[i].getAttribute('data-title');
                if (title.includes(input)) {
                    songs[i].style.display = "flex";
                    hasResults = true;
                } else {
                    songs[i].style.display = "none";
                }
            }

            document.getElementById('no-results').style.display = hasResults ? "none" : "block";
        }

        function onPlayerStateChange(event) {
            const iconPlay = document.getElementById('icon-play');
            const iconPause = document.getElementById('icon-pause');

            if (event.data === YT.PlayerState.PLAYING) {
                iconPlay.classList.add("hidden");
                iconPause.classList.remove("hidden");
                applyPlayerVolume();
                startProgressBar();
            } 
            else if (event.data === YT.PlayerState.PAUSED || event.data === YT.PlayerState.CUED) {
                iconPlay.classList.remove("hidden");
                iconPause.classList.add("hidden");
                applyPlayerVolume();
                stopProgressBar(); // <--- Hentikan progress bar sementara
            }
            else if (event.data === YT.PlayerState.BUFFERING) {
                applyPlayerVolume();
            }
            else if (event.data === YT.PlayerState.ENDED) {
                stopProgressBar(); // <--- Hentikan saat lagu habis
                if (isLoop) {
                    if (player && player.seekTo) {
                        player.seekTo(0);
                        player.playVideo();
                    }
                } else {
                    playNext();
                }
            }
        }

        function onPlayerError(event) {
            if (currentIndex < 0) return;
            const track = currentQueue[currentIndex];
            if (track) {
                failedTrackIds.add(track.id);
                localStorage.setItem('musicSyncFailedTrackIds', JSON.stringify([...failedTrackIds]));
                hideTrack(track.id);
                const originalIndex = originalQueue.findIndex(item => item.id === track.id);
                if (originalIndex !== -1) originalQueue.splice(originalIndex, 1);
                currentQueue.splice(currentIndex, 1);
                currentIndex = Math.max(-1, currentIndex - 1);
            }
            stopProgressBar();
            playNext();
        }

        function hideTrack(videoId) {
            const row = document.querySelector(`.song-item[data-video-id="${CSS.escape(videoId)}"]`);
            if (row) row.remove();
        }

        function playSong(videoId) {
            const index = currentQueue.findIndex(track => track.id === videoId);
            if (index !== -1) {
                currentIndex = index;
                if (currentQueue[index].unavailable || failedTrackIds.has(currentQueue[index].id)) {
                    playNext();
                } else {
                    executePlay(currentQueue[index]);
                }
            }
        }

        function executePlay(track) {
            if (!track || track.unavailable || failedTrackIds.has(track.id)) {
                playNext();
                return;
            }
            document.getElementById('current-title').innerText = track.title;
            document.getElementById('current-channel').innerText = track.channel;
            document.getElementById('player-thumbnail').src = track.thumbnail;
            
            if (player && player.loadVideoById) {
                player.loadVideoById(track.id);
                applyPlayerVolume();
                setTimeout(applyPlayerVolume, 100);
                setTimeout(applyPlayerVolume, 500);
            }
            
            updateMarquee();
        }

        function playNext() {
            if (currentQueue.length === 0) return;
            for (let attempts = 0; attempts < currentQueue.length; attempts++) {
                currentIndex++;
                if (currentIndex >= currentQueue.length) currentIndex = 0;
                const track = currentQueue[currentIndex];
                if (!track.unavailable && !failedTrackIds.has(track.id)) {
                    executePlay(track);
                    return;
                }
            }
        }

        function playPrevious() {
            if (currentQueue.length === 0) return;
            for (let attempts = 0; attempts < currentQueue.length; attempts++) {
                currentIndex--;
                if (currentIndex < 0) currentIndex = currentQueue.length - 1;
                const track = currentQueue[currentIndex];
                if (!track.unavailable && !failedTrackIds.has(track.id)) {
                    executePlay(track);
                    return;
                }
            }
        }

        function togglePlayPause() {
            if (!player || !player.getPlayerState) return;
            const state = player.getPlayerState();
            
            if (state === YT.PlayerState.PLAYING) {
                player.pauseVideo();
            } else {
                if (currentIndex === -1 && currentQueue.length > 0) {
                    currentIndex = 0;
                    executePlay(currentQueue[currentIndex]);
                } else {
                    player.playVideo();
                }
            }
        }
        
        function toggleLoop() {
            isLoop = !isLoop;
            const btn = document.getElementById('btn-loop');
            const dot = document.getElementById('dot-loop');
            
            // Ubah warna ikon SVG
            btn.classList.toggle("text-[#1DB954]", isLoop);
            btn.classList.toggle("text-gray-400", !isLoop);
            
            // Tampilkan titik hijau kecil di bawah ikon (seperti Spotify)
            dot.classList.toggle("hidden", !isLoop);
        }

        function toggleShuffle() {
            isShuffle = !isShuffle;
            const btn = document.getElementById('btn-shuffle');
            const dot = document.getElementById('dot-shuffle');
            
            // Ubah warna ikon SVG
            btn.classList.toggle("text-[#1DB954]", isShuffle);
            btn.classList.toggle("text-gray-400", !isShuffle);
            
            // Tampilkan titik hijau kecil di bawah ikon
            dot.classList.toggle("hidden", !isShuffle);
            
            if (isShuffle) {
                let currentTrack = currentIndex !== -1 ? currentQueue[currentIndex] : null;
                currentQueue = shuffleArray([...originalQueue]);
                if (currentTrack) {
                    currentQueue = currentQueue.filter(track => track.id !== currentTrack.id);
                    currentQueue.unshift(currentTrack);
                    currentIndex = 0;
                }
            } else {
                let currentTrack = currentIndex !== -1 ? currentQueue[currentIndex] : null;
                currentQueue = [...originalQueue]; 
                if (currentTrack) {
                    currentIndex = currentQueue.findIndex(track => track.id === currentTrack.id);
                }
            }
        }

        function shuffleArray(array) {
            let currentIndex = array.length, randomIndex;
            while (currentIndex !== 0) {
                randomIndex = Math.floor(Math.random() * currentIndex);
                currentIndex--;
                [array[currentIndex], array[randomIndex]] = [array[randomIndex], array[currentIndex]];
            }
            return array;
        }

        // Fungsi untuk mengubah format detik (misal: 125) menjadi format menit (misal: 2:05)
        function formatTime(timeInSeconds) {
            if (!timeInSeconds || isNaN(timeInSeconds)) return "0:00";
            const minutes = Math.floor(timeInSeconds / 60);
            const seconds = Math.floor(timeInSeconds % 60);
            return minutes + ":" + (seconds < 10 ? "0" : "") + seconds;
        }

        // Fungsi menggerakkan progress bar setiap 1 detik
        function startProgressBar() {
            // Segera perbarui total durasi lagu saat lagu mulai diputar
            const duration = player.getDuration();
            document.getElementById('time-total').innerText = formatTime(duration);
            document.getElementById('progress-bar').max = duration;
            
            // Perbarui posisi titik hijau setiap 1000ms (1 detik)
            progressInterval = setInterval(function() {
                applyPlayerVolume();
                const currentTime = player.getCurrentTime();
                document.getElementById('time-current').innerText = formatTime(currentTime);
                document.getElementById('progress-bar').value = currentTime;
            }, 1000);
        }

        // Fungsi menghentikan pergerakan saat lagu dipause
        function stopProgressBar() {
            clearInterval(progressInterval);
        }

        // Fungsi saat pengguna menggeser titik hijau secara manual
        function seekToTime() {
            const seekValue = document.getElementById('progress-bar').value;
            player.seekTo(seekValue, true);
            document.getElementById('time-current').innerText = formatTime(seekValue);
        }

        // Fungsi untuk mengatur volume pemutar
        function setVolume() {
            desiredVolume = Number(document.getElementById('volume-slider').value);
            localStorage.setItem('musicSyncVolume', desiredVolume);
            applyPlayerVolume();
        }

        // Running text untuk judul lagu yang panjang
        function updateMarquee() {
            const title = document.getElementById('current-title');
            const wrap = document.getElementById('title-wrap');
            if (!title || !wrap) return;
            const overflows = title.scrollWidth > wrap.clientWidth;

            // Reset animasi agar selalu mulai dari awal saat lagu berganti
            title.classList.remove('running');
            void title.offsetWidth; // trigger reflow
            title.classList.toggle('running', overflows);
        }

        function executePlay(track) {
            document.getElementById('current-title').innerText = track.title;
            document.getElementById('current-channel').innerText = track.channel;
            document.getElementById('player-thumbnail').src = track.thumbnail;
            
            if (player && player.loadVideoById) {
                player.loadVideoById(track.id);
            }
            
            updateMarquee();
        }
    </script>
</body>
</html>