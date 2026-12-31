# Self-Hosted Direct Google Play Engine (`apkeep` + Bridge)

This directory lets you run your **own direct Google Play Store APK downloader** on your VPS/dedicated server — **zero third-party paid APIs**.

Google Play's delivery servers require an authenticated Google Play session (a burner/dedicated Google account's **AAS token**).

## Option A — Direct CLI Mode (Simplest, recommended on Ubuntu VPS)

1. Install `apkeep` (open-source EFF tool that pulls original APKs directly from Google Play):
   ```bash
   wget -O /usr/local/bin/apkeep https://github.com/EFForg/apkeep/releases/latest/download/apkeep-x86_64-unknown-linux-gnu
   chmod +x /usr/local/bin/apkeep
   ```
2. Generate an AAS token once for a dedicated burner Google account:
   ```bash
   apkeep -e "your-burner@gmail.com" --oauth-token "YOUR_OAUTH_TOKEN"
   ```
   (Follow the official `apkeep` documentation for getting your one-time OAuth token from Google Play.)
3. Open **Admin Panel → Downloader & API Providers**:
   - Set **Download Engine Mode** = `Own Direct Play Store System` (or `Hybrid Auto-Fallback`)
   - Set **Own Engine Driver** = `apkeep CLI (Direct on Server)`
   - Enter `own_engine_binary_path` = `/usr/local/bin/apkeep`
   - Enter your burner `own_engine_google_email` and `own_engine_aas_token`
   - Save!

Downloaded APKs are cached locally under `storage/app/apks/` and served directly by Laravel after the 10-second countdown page.

## Option B — Local Python Bridge (if running `apkeep` in a separate container/service)

```bash
export GOOGLE_EMAIL="your-burner@gmail.com"
export GOOGLE_AAS_TOKEN="aas_et/..."
export BRIDGE_SECRET="change-me-random-secret"
python3 tools/playstore-bridge/server.py
```

Then in **Admin Panel → Downloader & API Providers**, set:
- **Own Engine Driver** = `Local HTTP Bridge`
- **Bridge URL** = `http://127.0.0.1:8085`
- **Bridge Secret** = `change-me-random-secret`
