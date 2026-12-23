<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Carbon\Carbon;
use Google\Client;
use Google\Service\YouTube;

class GoogleAuthController extends Controller
{
    // 1. Mengarahkan pengguna ke halaman login Google
    public function redirectToGoogle()
    {
        /** @var \Laravel\Socialite\Two\GoogleProvider $driver */
        $driver = Socialite::driver('google');

        return $driver
            ->scopes([
                'https://www.googleapis.com/auth/youtube.readonly', // Izin membaca playlist
            ])
            ->with([
                'access_type' => 'offline', 
                'prompt' => 'consent' // Wajib untuk mendapatkan refresh_token
            ])
            ->stateless()
            ->redirect();
    }

    // 2. Menerima kembalian data (callback) dari Google setelah login sukses
    public function handleGoogleCallback()
    {
        try {
            /** @var \Laravel\Socialite\Two\GoogleProvider $driver */
            $driver = Socialite::driver('google');
            
            // Sekarang IDE tahu bahwa $driver memiliki method stateless()
            $googleUser = $driver->stateless()->user();

            // Cari atau buat user baru di database lokal berdasarkan email/google_id
            $user = User::updateOrCreate([
                'email' => $googleUser->getEmail(),
            ], [
                'name' => $googleUser->getName(),
                'google_id' => $googleUser->getId(),
                'google_access_token' => $googleUser->token,
                'google_refresh_token' => $googleUser->refreshToken, // Disimpan untuk masa depan
                'google_token_expires_at' => Carbon::now()->addSeconds($googleUser->expiresIn),
                // Jika user baru, buat password dummy acak karena Laravel butuh kolom password terisi
                'password' => bcrypt(str()->random(16)) 
            ]);

            // Login-kan user ke sistem Laravel (true = ingat login permanen)
            Auth::login($user, true);

            // Redirect ke halaman dashboard atau halaman utama aplikasi Anda
            return redirect('/dashboard')->with('success', 'Berhasil terhubung dengan YouTube!');

        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Gagal login menggunakan Google: ' . $e->getMessage());
            //dd($e->getMessage(), $e->getTraceAsString());
        }
    }

    public function showDashboard()
    {
        $user = Auth::user();

        // 1. Inisialisasi Google Client
        $client = new Client();
        $client->setClientId(env('GOOGLE_CLIENT_ID'));
        $client->setClientSecret(env('GOOGLE_CLIENT_SECRET'));

        // 2. Cek apakah token sudah kedaluwarsa berdasarkan kolom DB (lebih reliable)
        $isExpired = is_null($user->google_token_expires_at)
            || Carbon::now()->greaterThanOrEqualTo($user->google_token_expires_at);

        if ($isExpired) {
            if ($user->google_refresh_token) {
                // Ambil token baru menggunakan refresh_token
                $client->setAccessToken($user->google_access_token);
                $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);

                // Cek jika Google mengembalikan error
                if (isset($newToken['error'])) {
                    Auth::logout();
                    return redirect()->route('login')->with('error', 'Sesi tidak valid. Silakan login ulang.');
                }

                // Update token baru ke database
                $user->update([
                    'google_access_token' => $newToken['access_token'],
                    'google_token_expires_at' => Carbon::now()->addSeconds($newToken['expires_in']),
                ]);

                $client->setAccessToken($newToken['access_token']);
            } else {
                return redirect()->route('login')->with('error', 'Sesi habis, silakan login ulang.');
            }
        } else {
            // Token masih valid, langsung set
            $client->setAccessToken($user->google_access_token);
        }

        // 3. Panggil Service YouTube Data API v3
        $youtube = new YouTube($client);
        
        try {
            // Minta data playlist milik pengguna yang sedang login (mine => true)
            $params = [
                'mine' => true,
                'maxResults' => 25
            ];
            
            $response = $youtube->playlists->listPlaylists('snippet,contentDetails', $params);
            $playlists = $response->getItems();

            // 4. Lempar data playlist ke halaman view dashboard
            return view('dashboard', compact('playlists'));

        } catch (\Exception $e) {
            return "Gagal mengambil playlist: " . $e->getMessage();
        }
    }

    public function showPlaylistItems($id)
    {
        $user = Auth::user();
        $client = $this->getAuthorizedClient($user);
        if (!$client) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Sesi tidak valid. Silakan login ulang.');
        }

        $youtube = new YouTube($client);
        
        try {
            $params = ['playlistId' => $id, 'maxResults' => 50];
            $response = $youtube->playlistItems->listPlaylistItems('snippet,contentDetails', $params);
            $items = $response->getItems();
            $nextPageToken = $response->getNextPageToken();

            return view('playlist', compact('items', 'id', 'nextPageToken'));

        } catch (\Exception $e) {
            return "Gagal mengambil daftar lagu: " . $e->getMessage();
        }
    }

    public function loadPlaylistItems($id)
    {
        $user = Auth::user();
        $client = $this->getAuthorizedClient($user);
        if (!$client) {
            return response()->json(['error' => 'Sesi tidak valid.'], 401);
        }

        $youtube = new YouTube($client);
        $nextPageToken = request('pageToken');

        try {
            $params = ['playlistId' => $id, 'maxResults' => 50];
            if ($nextPageToken) {
                $params['pageToken'] = $nextPageToken;
            }
            $response = $youtube->playlistItems->listPlaylistItems('snippet,contentDetails', $params);
            $items = array_map(fn ($item) => $this->playlistItemData($item), $response->getItems());
            $nextPageToken = $response->getNextPageToken();

            return response()->json(['items' => $items, 'nextPageToken' => $nextPageToken]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function getAuthorizedClient($user)
    {
        $client = new Client();
        $client->setClientId(env('GOOGLE_CLIENT_ID'));
        $client->setClientSecret(env('GOOGLE_CLIENT_SECRET'));

        $isExpired = is_null($user->google_token_expires_at)
            || Carbon::now()->greaterThanOrEqualTo($user->google_token_expires_at);

        if (!$isExpired) {
            $client->setAccessToken($user->google_access_token);
            return $client;
        }

        if (!$user->google_refresh_token) {
            return null;
        }

        $client->setAccessToken($user->google_access_token);
        $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);
        if (isset($newToken['error'])) {
            return null;
        }

        $user->update([
            'google_access_token' => $newToken['access_token'],
            'google_token_expires_at' => Carbon::now()->addSeconds($newToken['expires_in']),
        ]);
        $client->setAccessToken($newToken['access_token']);
        return $client;
    }

    private function playlistItemData($item)
    {
        $snippet = $item->getSnippet();
        $thumbnails = $snippet->getThumbnails();
        $thumbnail = $thumbnails ? $thumbnails->getDefault() : null;
        $title = $snippet->getTitle();

        return [
            'videoId' => $item->getContentDetails()->getVideoId(),
            'title' => $title,
            'thumbnail' => $thumbnail ? $thumbnail->getUrl() : 'https://via.placeholder.com/88x88.png?text=Musik',
            'channel' => $snippet->getVideoOwnerChannelTitle() ?? 'Unknown Artist',
            'unavailable' => in_array($title, ['Private video', 'Deleted video'], true) || !$thumbnail,
        ];
    }
}