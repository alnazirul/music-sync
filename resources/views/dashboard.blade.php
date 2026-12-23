<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spotify Style Dashboard</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon/favicon-96x96.png') }}" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon/favicon.svg') }}" />
    <link rel="shortcut icon" href="{{ asset('favicon/favicon.ico') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon/apple-touch-icon.png') }}" />
    <meta name="apple-mobile-web-app-title" content="almusic-sync" />
    <link rel="manifest" href="favicon/site.webmanifest" />

    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background-color: #121212; color: #fff; }
    </style>
</head>
<body class="flex h-screen font-sans">

    <aside class="w-64 bg-black p-6 flex flex-col hidden md:flex">
        <h1 class="text-white text-2xl font-bold mb-8">Music-Sync</h1>
        <nav class="space-y-4 text-gray-400 font-semibold">
            <a href="#" class="hover:text-white flex items-center gap-4">🏠 Home</a>
            <a href="#" class="hover:text-white flex items-center gap-4">🔍 Search</a>
            <a href="#" class="hover:text-white flex items-center gap-4">📚 Your Library</a>
        </nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-8">
        <header class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-extrabold text-white">Selamat Datang, {{ Auth::user()->name }}</h2>
            <div class="bg-[#282828] px-4 py-2 rounded-full text-sm font-bold">
                Logged in via YouTube
            </div>
        </header>

        @if(empty($playlists))
            <p class="text-gray-400 text-center py-12">Belum ada playlist ditemukan.</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">
                @foreach($playlists as $playlist)
                    <div class="bg-[#181818] p-4 rounded-lg hover:bg-[#282828] transition-all duration-300 group">
                        <div class="relative mb-4">
                            <img src="{{ $playlist->getSnippet()->getThumbnails()->getHigh()->getUrl() }}" 
                                 alt="{{ $playlist->getSnippet()->getTitle() }}" 
                                 class="w-full aspect-square object-cover rounded shadow-md">
                            <a href="{{ route('playlist.show', $playlist->getId()) }}" 
                               class="absolute bottom-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity bg-[#1DB954] text-black w-12 h-12 rounded-full flex items-center justify-center shadow-xl">
                                <svg class="w-6 h-6 ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </a>
                        </div>
                        
                        <h3 class="font-bold text-white truncate">{{ $playlist->getSnippet()->getTitle() }}</h3>
                        <p class="text-gray-400 text-sm mt-1 truncate">
                            {{ $playlist->getContentDetails()->getItemCount() }} Lagu
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </main>

</body>
</html>