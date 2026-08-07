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

        $client = new Client();
        $client->setClientId(env('GOOGLE_CLIENT_ID'));
        $client->setClientSecret(env('GOOGLE_CLIENT_SECRET'));

        // Cek kedaluwarsa token berdasarkan kolom DB
        $isExpired = is_null($user->google_token_expires_at)
            || Carbon::now()->greaterThanOrEqualTo($user->google_token_expires_at);

        if ($isExpired) {
            if ($user->google_refresh_token) {
                $client->setAccessToken($user->google_access_token);
                $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);

                // Cek jika Google mengembalikan error
                if (isset($newToken['error'])) {
                    Auth::logout();
                    return redirect()->route('login')->with('error', 'Sesi tidak valid. Silakan login ulang.');
                }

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

        $youtube = new YouTube($client);
        
        try {
            $rawItems = []; // Array penampung untuk seluruh lagu
            $nextPageToken = null; // Token awal bernilai kosong

            // Gunakan do-while loop untuk terus menembak API selama ada halaman selanjutnya
            do {
                $params = [
                    'playlistId' => $id,
                    'maxResults' => 50 
                ];

                // Jika nextPageToken ada isinya (berarti ada halaman selanjutnya), masukkan ke parameter
                if ($nextPageToken) {
                    $params['pageToken'] = $nextPageToken;
                }
                
                $response = $youtube->playlistItems->listPlaylistItems('snippet,contentDetails', $params);
                
                // Gabungkan (merge) 50 lagu yang baru ditarik ke dalam array penampung utama
                $rawItems = array_merge($rawItems, $response->getItems());

                // Cek apakah Google masih memberikan token untuk halaman selanjutnya
                $nextPageToken = $response->getNextPageToken();

            } while ($nextPageToken != null); // Looping berhenti jika token sudah null (habis)

            // Lakukan penyaringan (filtering) data mentah dari YouTube (Sama seperti sebelumnya)
            $items = [];
            foreach ($rawItems as $item) {
                $title = $item->getSnippet()->getTitle();
                $thumbnails = $item->getSnippet()->getThumbnails();
                
                if ($title !== 'Private video' && $title !== 'Deleted video' && !empty($thumbnails)) {
                    $items[] = $item;
                }
            }

            return view('playlist', compact('items', 'id'));

        } catch (\Exception $e) {
            return "Gagal mengambil daftar lagu: " . $e->getMessage();
        }
    }
}