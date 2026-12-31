#!/usr/bin/env python3
"""
Self-hosted local Google Play APK Bridge for APKFlow (Laravel).
Runs on 127.0.0.1:8085 and wraps your own `apkeep` binary + Google AAS token.
Zero third-party API fees or external dependencies.

Usage:
  export GOOGLE_EMAIL="your-burner@gmail.com"
  export GOOGLE_AAS_TOKEN="aas_et/..."
  export BRIDGE_SECRET="optional-random-secret"
  python3 server.py
"""
import hashlib
import json
import os
import re
import shutil
import subprocess
import time
import zipfile
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path
from urllib.parse import parse_qs, urlparse

HOST = os.getenv("BRIDGE_HOST", "127.0.0.1")
PORT = int(os.getenv("BRIDGE_PORT", "8085"))
APKEEP_BIN = os.getenv("APKEEP_BIN", shutil.which("apkeep") or "/usr/local/bin/apkeep")
GOOGLE_EMAIL = os.getenv("GOOGLE_EMAIL", "")
GOOGLE_AAS_TOKEN = os.getenv("GOOGLE_AAS_TOKEN", "")
DEVICE_PROFILE = os.getenv("GOOGLE_DEVICE", "px_9a")
BRIDGE_SECRET = os.getenv("BRIDGE_SECRET", "")
CACHE_DIR = Path(os.getenv("APK_CACHE_DIR", Path(__file__).resolve().parents[2] / "storage" / "app" / "apks"))
CACHE_TTL_SECONDS = int(os.getenv("APK_CACHE_TTL", str(6 * 3600)))

PKG_REGEX = re.compile(r"^[a-zA-Z][a-zA-Z0-9_]*(\.[a-zA-Z0-9_]+)+$")


def human_size(num: int) -> str:
    if num >= 1073741824:
        return f"{num / 1073741824:.2f} GB"
    if num >= 1048576:
        return f"{num / 1048576:.1f} MB"
    return f"{num / 1024:.0f} KB"


def file_hash(path: Path, algo: str) -> str:
    h = hashlib.new(algo)
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def find_latest_apk(pkg_dir: Path):
    if not pkg_dir.exists():
        return None
    files = [p for p in pkg_dir.rglob("*") if p.is_file() and p.suffix.lower() in {".apks", ".xapk", ".apk"} and p.stat().st_size > 1024]
    if not files:
        return None
    files.sort(key=lambda p: (1 if p.suffix.lower() in {".apks", ".xapk"} else 0, p.stat().st_mtime), reverse=True)
    return files[0]


def package_if_split(pkg: str, pkg_dir: Path):
    files = [p for p in pkg_dir.rglob("*") if p.is_file() and p.suffix.lower() in {".apk", ".xapk", ".apks", ".obb"} and p.stat().st_size > 1024]
    if not files:
        return None
    if len(files) == 1:
        return files[0]
    bundle = pkg_dir / f"{pkg}-bundle.apks"
    with zipfile.ZipFile(bundle, "w", compression=zipfile.ZIP_DEFLATED) as zf:
        for f in files:
            zf.write(f, arcname=f.name)
    return bundle


class BridgeHandler(BaseHTTPRequestHandler):
    def _send_json(self, status: int, payload: dict):
        body = json.dumps(payload).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def _check_auth(self) -> bool:
        if not BRIDGE_SECRET:
            return True
        return self.headers.get("X-Bridge-Token", "") == BRIDGE_SECRET

    def do_GET(self):
        parsed = urlparse(self.path)

        if parsed.path == "/health":
            return self._send_json(200, {
                "ok": True,
                "apkeep_installed": Path(APKEEP_BIN).exists(),
                "credentials_configured": bool(GOOGLE_EMAIL and GOOGLE_AAS_TOKEN),
                "cache_dir": str(CACHE_DIR),
            })

        if parsed.path != "/download":
            return self._send_json(404, {"error": "Not found"})

        if not self._check_auth():
            return self._send_json(401, {"error": "Unauthorized"})

        params = parse_qs(parsed.query)
        pkg = (params.get("package") or [""])[0].strip().lower()
        force_fresh = (params.get("fresh") or ["0"])[0] == "1"
        if not PKG_REGEX.match(pkg):
            return self._send_json(400, {"error": "Invalid package name"})

        if not Path(APKEEP_BIN).exists():
            return self._send_json(503, {"error": "apkeep binary not installed"})
        if not (GOOGLE_EMAIL and GOOGLE_AAS_TOKEN):
            return self._send_json(503, {"error": "GOOGLE_EMAIL / GOOGLE_AAS_TOKEN not set"})

        pkg_dir = CACHE_DIR / pkg
        pkg_dir.mkdir(parents=True, exist_ok=True)

        if not force_fresh:
            cached = find_latest_apk(pkg_dir)
            if cached and (time.time() - cached.stat().st_mtime) < CACHE_TTL_SECONDS:
                return self._send_json(200, self._build_response(pkg, cached, cached=True))

        for item in pkg_dir.iterdir():
            if item.is_file():
                item.unlink(missing_ok=True)
            elif item.is_dir():
                shutil.rmtree(item, ignore_errors=True)

        cmd = [
            APKEEP_BIN,
            "-a", pkg,
            "-d", "google-play",
            "-e", GOOGLE_EMAIL,
            "-t", GOOGLE_AAS_TOKEN,
            "-o", f"device={DEVICE_PROFILE},split_apk=1",
            str(pkg_dir),
        ]

        try:
            res = subprocess.run(cmd, capture_output=True, text=True, timeout=220)
            if res.returncode != 0:
                return self._send_json(502, {"error": "apkeep failed", "details": res.stderr[-400:]})
        except subprocess.TimeoutExpired:
            return self._send_json(504, {"error": "Download timed out"})

        apk = package_if_split(pkg, pkg_dir)
        if not apk:
            return self._send_json(404, {"error": "APK/APKS file not produced"})

        return self._send_json(200, self._build_response(pkg, apk, cached=False))

    def _build_response(self, pkg: str, path: Path, cached: bool) -> dict:
        size = path.stat().st_size
        rel = f"apks/{pkg}/{path.name}"
        ver_match = re.search(r"@([0-9][0-9A-Za-z._-]*)\.(apk|xapk|apks)$", path.name, re.I)
        return {
            "package": pkg,
            "download_url": f"local://{rel}",
            "provider": "Own Google Play Bridge (Cached)" if cached else "Own Direct Google Play Bridge",
            "version_name": ver_match.group(1) if ver_match else None,
            "size_bytes": size,
            "size_human": human_size(size),
            "md5": file_hash(path, "md5"),
            "sha1": file_hash(path, "sha1"),
        }


if __name__ == "__main__":
    CACHE_DIR.mkdir(parents=True, exist_ok=True)
    print(f"APKFlow Play Store Bridge listening on http://{HOST}:{PORT}")
    HTTPServer((HOST, PORT), BridgeHandler).serve_forever()
