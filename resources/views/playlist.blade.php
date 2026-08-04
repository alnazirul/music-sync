<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Lagu - Spotify Style</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom scrollbar ala Spotify */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #555; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #888; }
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
                    $thumbnail = $item->getSnippet()->getThumbnails()->getDefault()->getUrl();
                    $channelName = $item->getSnippet()->getVideoOwnerChannelTitle() ?? 'Unknown Artist';
                @endphp
                
                <div class="song-item group flex items-center justify-between p-2 md:p-3 rounded-md hover:bg-white/10 transition cursor-pointer" 
                     data-title="{{ strtolower($title) }}"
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
            @endforeach
        </div>
        
        <div id="no-results" class="hidden text-center text-gray-400 py-12">
            Lagu tidak ditemukan.
        </div>
    </div>

    <div class="fixed bottom-0 left-0 w-full bg-[#181818] border-t border-[#282828] p-3 md:p-4 z-50 flex items-center justify-between">
        
        <div class="flex items-center gap-3 w-1/3">
            <img id="player-thumbnail" src="https://via.placeholder.com/56x56.png?text=Musik" class="w-12 h-12 md:w-14 md:h-14 object-cover rounded hidden sm:block shadow-md">
            <div class="overflow-hidden">
                <p id="current-title" class="font-bold text-white text-sm md:text-base line-clamp-1 truncate">Belum ada lagu dipilih</p>
                <p id="current-channel" class="text-xs text-gray-400 mt-1 line-clamp-1 truncate">-</p>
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

        <div class="w-1/3 flex justify-end"></div>
    </div>

    {{-- JAVASCRIPT --}}
    <script src="https://www.youtube.com/iframe_api"></script>
    <script>
        var player;
        
        const originalQueue = [
            @foreach($items as $item)
                { 
                    id: '{{ $item->getContentDetails()->getVideoId() }}', 
                    title: '{!! addslashes($item->getSnippet()->getTitle()) !!}',
                    thumbnail: '{{ $item->getSnippet()->getThumbnails()->getDefault()->getUrl() }}',
                    channel: '{!! addslashes($item->getSnippet()->getVideoOwnerChannelTitle() ?? "Unknown Artist") !!}'
                },
            @endforeach
        ];

        let currentQueue = [...originalQueue];
        let currentIndex = -1;
        let isShuffle = false;
        let isLoop = false;
        let progressInterval;

        function onYouTubeIframeAPIReady() {
            player = new YT.Player('youtube-player', {
                height: '0', width: '0', videoId: '', 
                playerVars: { 'playsinline': 1, 'autoplay': 1 },
                events: { 'onStateChange': onPlayerStateChange }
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
                startProgressBar();
            } 
            else if (event.data === YT.PlayerState.PAUSED || event.data === YT.PlayerState.CUED) {
                iconPlay.classList.remove("hidden");
                iconPause.classList.add("hidden");
                stopProgressBar(); // <--- Hentikan progress bar sementara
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

        function playSong(videoId) {
            const index = currentQueue.findIndex(track => track.id === videoId);
            if (index !== -1) {
                currentIndex = index;
                executePlay(currentQueue[currentIndex]);
            }
        }

        function executePlay(track) {
            document.getElementById('current-title').innerText = track.title;
            document.getElementById('current-channel').innerText = track.channel; // <--- Baris Tambahan
            document.getElementById('player-thumbnail').src = track.thumbnail;
            
            if (player && player.loadVideoById) {
                player.loadVideoById(track.id);
            }
        }

        function playNext() {
            if (currentQueue.length === 0) return;
            currentIndex++;
            if (currentIndex >= currentQueue.length) currentIndex = 0;
            executePlay(currentQueue[currentIndex]);
        }

        function playPrevious() {
            if (currentQueue.length === 0) return;
            currentIndex--;
            if (currentIndex < 0) currentIndex = currentQueue.length - 1;
            executePlay(currentQueue[currentIndex]);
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
    </script>
</body>
</html>