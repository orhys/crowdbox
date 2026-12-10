# Crowdbox

A jukebox the whole room controls. Guests scan a QR code, request songs and vote on what plays next. When nobody has requested anything, the music follows the taste of the people in the room.

> **Status: phase 1 prototype.** Playback goes through the host's own Spotify Premium account, so this version is for personal use, such as a party at home. Spotify's terms don't allow it in a business; a venue would need a commercially licensed music provider.

## Features

### Host

- Connects their Spotify Premium account (tokens are stored encrypted)
- Starts and ends the night, pauses the jukebox, and syncs with what Spotify is playing
- Sets house rules: requests in the queue per person, a cooldown between requests, no repeats within a time window, how many net downvotes drop a song, and whether explicit songs are allowed
- Vetoes songs from the queue
- Shows a QR code for guests to join

### Guests

- Join from their phone by scanning the QR code: no account, just a display name
- Search Spotify's catalog, request songs, and vote songs up or down
- Optionally connect Spotify so their top artists and songs count toward the room's taste. Guest Spotify tokens are used once and never stored

### TV screen

- A full-screen page showing what's playing now, what's up next, and the join QR code

### The conductor

A scheduled command (`php artisan jukebox:tick`, every 5 seconds) runs the night:

1. It reads the host's Spotify player.
2. About 20 seconds before the current song ends, it hands Spotify the top-voted request.
3. With an empty queue, it picks a song from the blended taste of the guests who are present. Each candidate track scores 3 points for every guest who has it as a top track, plus 1 point for every guest who has one of its artists as a top artist.
4. With no requests and no guest taste, Spotify keeps playing whatever the host had on.

Live updates go out over WebSockets with Laravel Reverb, and pages also poll every 15 seconds as a fallback.

## Tech stack

| Layer          | Tools                                                                                                                 |
| -------------- | --------------------------------------------------------------------------------------------------------------------- |
| Backend        | PHP 8.3+, [Laravel 13](https://laravel.com), Laravel Fortify                                                          |
| Real time      | [Laravel Reverb](https://reverb.laravel.com), Laravel Echo                                                            |
| Frontend       | [React 19](https://react.dev), TypeScript, [Inertia.js 3](https://inertiajs.com)                                      |
| Styling        | [Tailwind CSS 4](https://tailwindcss.com), Radix UI primitives (shadcn/ui-style components)                           |
| Music          | [Spotify Web API](https://developer.spotify.com/documentation/web-api) (OAuth, search, player)                        |
| Database       | SQLite by default                                                                                                     |
| Build and lint | [Vite+](https://viteplus.dev) (`vp`): build, format and lint                                                          |
| Quality        | [Pest](https://pestphp.com), [Larastan](https://github.com/larastan/larastan) (PHPStan), Laravel Pint, GitHub Actions |

The project started from the official [Laravel React starter kit](https://github.com/laravel/react-starter-kit).

## Getting started

### Requirements

- PHP 8.3 or newer
- Composer 2
- Node.js and npm
- A Spotify Premium account for the host
- A Spotify developer app (free)

### Install

```bash
git clone https://github.com/orhys/crowdbox.git
cd crowdbox
composer setup
```

`composer setup` installs PHP and Node dependencies, creates `.env` from `.env.example`, generates an app key, runs the migrations and builds the frontend.

Then give Reverb (the live-update server) an app ID, key and secret in `.env`. Any random strings work locally, for example:

```bash
php -r 'foreach (["ID", "KEY", "SECRET"] as $k) echo "REVERB_APP_$k=".bin2hex(random_bytes(10)).PHP_EOL;'
```

Paste the output over the empty `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET` lines.

### Set up a Spotify app

1. Create an app in the [Spotify developer dashboard](https://developer.spotify.com/dashboard).
2. Add the redirect URI `http://127.0.0.1:8000/auth/callback`.
3. Put the app's client ID and secret in `.env`:

    ```dotenv
    SPOTIFY_CLIENT_ID=your-client-id
    SPOTIFY_CLIENT_SECRET=your-client-secret
    SPOTIFY_REDIRECT_URI=http://127.0.0.1:8000/auth/callback
    ```

4. While the app is in development mode, add every Spotify account that will connect (host and guests) under **User Management**.

### Run it

```bash
composer dev
```

This starts the web server on http://127.0.0.1:8000, Reverb, the scheduler (which runs the conductor), the queue worker, logs and Vite.

Use **http://127.0.0.1:8000**, not a `.test` or `localhost` address: Spotify only accepts `http://` redirects to the loopback IP.

1. Register a host account at http://127.0.0.1:8000/register.
2. On `/host`, connect Spotify with a Premium account.
3. Open Spotify on the device that should play (laptop, phone or speaker) and play anything, so it becomes the active device.
4. Start the night and open the TV screen.

### Letting phones join

Phones on the same Wi-Fi can't reach `127.0.0.1`. Serve on your network instead by adding this to `.env`:

```dotenv
JUKEBOX_SERVE_HOST=0.0.0.0
JUKEBOX_PUBLIC_URL=http://<your computer's local IP>:8000
```

Restart `composer dev` and the QR code will use that address. Joining, requesting and voting all work from phones. Connecting a guest's Spotify from a phone doesn't yet: Spotify rejects `http://` redirects to anything but `127.0.0.1`, so it needs an HTTPS tunnel and a second redirect URI.

## Configuration

| Variable                                               | Purpose                                                              |
| ------------------------------------------------------ | -------------------------------------------------------------------- |
| `SPOTIFY_CLIENT_ID`, `SPOTIFY_CLIENT_SECRET`           | Your Spotify developer app                                           |
| `SPOTIFY_REDIRECT_URI`                                 | OAuth callback; must match the dashboard exactly                     |
| `JUKEBOX_SERVE_HOST`                                   | Set to `0.0.0.0` so `composer dev` serves on your network            |
| `JUKEBOX_PUBLIC_URL`                                   | The address phones use, for QR codes and join links                  |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` | Reverb WebSocket server credentials; any random strings work locally |

Timing and the default house rules are in `config/jukebox.php`: how early the next song is queued, how long a guest counts as present, and the defaults for new venues.

Never commit `.env`.

## Pages

| Path          | Access    | Description                                           |
| ------------- | --------- | ----------------------------------------------------- |
| `/host`       | Signed in | Host controls: Spotify, the night, house rules, queue |
| `/j/{code}`   | Anyone    | Guest room: join, search, request and vote            |
| `/tv/{code}`  | Anyone    | TV screen: now playing, up next and the QR code       |
| `/settings/*` | Signed in | Profile, security and appearance settings             |

Guest actions are rate-limited: joining, searching, requesting and voting each have their own limits.

## Project layout

```
app/
  Console/Commands/JukeboxTick.php   the conductor's scheduled command
  Http/Controllers/Jukebox/          host, room, TV and Spotify sign-in controllers
  Models/                            Venue, JukeboxSession, Patron, CheckIn, QueueItem, Vote, Track, TasteProfile, User
  Services/Jukebox/                  Conductor, TasteBlender, RequestTrack, CastVote, SessionState, PatronResolver
  Services/Spotify/                  Spotify OAuth and API client
config/jukebox.php                   timing and default house rules
resources/js/pages/                  host, room (join and show), tv
tests/                               Pest feature and unit tests
```

## Testing and code quality

```bash
composer test          # Pint style check, PHPStan, then the Pest test suite
composer ci:check      # format, lint, TypeScript, PHPStan and tests: what CI runs
npm run check          # Vite+ format and lint only
npm run check:fix      # fix formatting and lint issues
npm run types:check    # TypeScript type check
```

The tests fake Spotify, so they don't need a Spotify account. GitHub Actions runs `composer ci:check` on pushes and pull requests to `main`.

## License

Released under the [MIT License](LICENSE).
