# Crowdbox

A jukebox the whole room controls. Guests scan a QR code, request songs and vote;
when nobody has requested anything, the music follows the taste of the people in
the room.

This is the **phase 1 prototype**: it plays through the host's own Spotify
Premium account, so it is for personal use at home, not in a business. A venue
pilot needs a commercially licensed music provider instead (see the product brief).

## How it works

- **Host** (`/host`, needs an account): connects their Spotify, starts the night,
  sets house rules, vetoes songs, shows the join QR code.
- **Guests** (`/j/{code}`, no account): pick a display name, search, request,
  vote up or down, and optionally connect Spotify so their top artists and songs
  count toward the room. Guest Spotify tokens are used once and never stored.
- **TV screen** (`/tv/{code}`): now playing, up next and the QR code.
- **Conductor** (`php artisan jukebox:tick`, every 5 seconds via the scheduler):
  reads the host's Spotify player and, about 20 seconds before the current song
  ends, hands Spotify the top-voted request. With an empty queue it picks from
  the blended taste of guests who are present. With neither, Spotify keeps
  playing whatever the host had on.
- Live updates go over Laravel Reverb; pages also poll every 15 seconds.

House rules: songs in the queue per person, cooldown between requests, no
repeats within a window, net downvotes that drop a song, and explicit on or off.

## Run it

```bash
composer dev
```

This starts the web server on http://127.0.0.1:8000, Reverb, the scheduler,
the queue worker, logs and Vite. Use **http://127.0.0.1:8000** (not
`crowdbox.test`): Spotify only accepts `http://` redirects to the loopback IP.

1. Register a host account at http://127.0.0.1:8000/register.
2. On `/host`, connect Spotify (a Premium account).
3. Open Spotify on the device that should play (laptop, phone or speaker) and
   play anything, so it is the active device.
4. Start the night and open the TV screen.

### Spotify app settings

The `.env` uses the same Spotify developer app as `spotify-jukebox-app`. In the
[Spotify developer dashboard](https://developer.spotify.com/dashboard):

- Redirect URI: `http://127.0.0.1:8000/auth/callback`
- While the app is in development mode, every Spotify account that connects
  (host and guests) must be added under **User Management**.

### Letting phones join

Phones on the same Wi-Fi cannot reach `127.0.0.1`. In `.env`:

```dotenv
JUKEBOX_SERVE_HOST=0.0.0.0
JUKEBOX_PUBLIC_URL=http://<this Mac's Wi-Fi IP>:8000
```

Restart `composer dev` and the QR code will use that address. Joining,
requesting and voting work from phones. Connecting a guest's Spotify from a
phone does not: Spotify rejects `http://` redirects to anything other than
`127.0.0.1`. That needs an HTTPS tunnel and a second redirect URI.

## Tests

```bash
composer test   # Pint, PHPStan, Pest
npm run types:check && npm run check
```
