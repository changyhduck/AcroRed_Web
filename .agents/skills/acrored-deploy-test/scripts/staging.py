"""Prepare a local archive or verify the AcroRed staging site. Never changes the host."""
import argparse
import hashlib
import http.client
import json
import os
import re
import ssl
import sys
import tarfile
import tempfile
from contextlib import closing
from pathlib import Path
from urllib.parse import quote, urlencode

ROOT = Path(__file__).resolve().parents[4]
SITE = ROOT / "release" / "public_html"
HOST = "192.168.95.121"


def inventory():
    if SITE.parent.is_symlink() or SITE.is_symlink() or not (SITE / "index.html").is_file():
        raise SystemExit("Missing release/public_html/index.html. Run acrored-release first.")
    assets = set((ROOT / "dev/scripts/release-assets.txt").read_text("utf-8").splitlines())
    paths = []
    for path in SITE.rglob("*"):
        name = path.relative_to(SITE).as_posix()
        if path.is_symlink():
            raise SystemExit(f"Unexpected symlink: {name}")
        if path.is_dir():
            continue
        # Preserve the staging host's own log directory and credentials.
        if name in {"log/config.php", "log/index.html"}:
            continue
        if not path.is_file() or not (name in assets or re.fullmatch(
            r"(?:en/)?[a-z_]+\.html|(?:app/)?[a-z_-]+\.php", name
        )):
            raise SystemExit(f"Unexpected file: {name}")
        if not (ROOT / "dev" / name).is_file():
            raise SystemExit(f"No source: {name}")
        paths.append(name)
    missing = assets.difference(paths)
    if missing:
        raise SystemExit(f"Missing assets: {sorted(missing)}")
    return sorted(paths)


def sha(path):
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def package(paths):
    digest = hashlib.sha256()
    with tempfile.NamedTemporaryFile(prefix="acrored-", suffix=".tar.gz", delete=False) as tmp:
        archive = Path(tmp.name)
        with tarfile.open(fileobj=tmp, mode="w:gz", compresslevel=1) as tar:
            for name in paths:
                src = SITE / name
                checksum = sha(src)
                if sha(ROOT / "dev" / name) != checksum:
                    raise SystemExit(f"Outdated release: {name}")
                digest.update(f"{checksum}  ./{name}\n".encode("utf-8"))
                tar.add(src, arcname=name, recursive=False)
    print(f"archive={archive}\nfilename={archive.name}\nsha256={sha(archive)}")
    print(f"tree={digest.hexdigest()}\nfiles={len(paths)}")


def request(path, status=200, tls=None, session=None, fields=None):
    conn = (http.client.HTTPSConnection(HOST, timeout=10, context=tls) if tls
            else http.client.HTTPConnection(HOST, timeout=10))
    try:
        headers = {"Cache-Control": "no-cache"}
        if session is not None:
            if not tls:
                raise SystemExit("Credentials require HTTPS")
            headers["Cookie"] = session.get("cookie", "")
        if fields:
            if not tls:
                raise SystemExit("Form submission requires HTTPS")
            headers["Content-Type"] = "application/x-www-form-urlencoded"
        conn.request("POST" if fields else "GET", "/" + quote(path, safe="/?="),
                     body=urlencode(fields) if fields else None, headers=headers)
        response = conn.getresponse()
        if response.status != status:
            raise SystemExit(f"/{path}: HTTP {response.status}, expected {status}")
        if status == 302 and response.getheader("Location") != f"https://{HOST}/visit.html":
            raise SystemExit("Unexpected management redirect")
        if session is not None:
            cookie = response.getheader("Set-Cookie")
            if cookie:
                session["cookie"] = cookie.split(";", 1)[0]
            if path == "visit.php?login=1" and status == 200:
                match = re.search(rb'name="csrf" value="([0-9a-f]+)"', response.read())
                if not match:
                    raise SystemExit("Missing form token")
                session["csrf"] = match[1].decode()
            if status == 200 and path.startswith("visit_log_download") and response.headers.get_content_type() != "text/csv":
                raise SystemExit("Unexpected CSV content type")
            return
        return response.read() if status == 200 else b""
    finally:
        conn.close()


def verify(paths, cert, admin):
    tls = ssl.create_default_context(cafile=str(cert))
    with closing(http.client.HTTPSConnection(HOST, timeout=10, context=tls)) as conn:
        conn.connect()
        local = conn.sock.getsockname()[0]
        print(conn.sock.version(), "source", local)
    request("visit.html", 302)
    if b'name="password"' not in request("visit.php?login=1", tls=tls):
        raise SystemExit("Missing login form")
    for path in ("visit.php", "visit_log_download.php", "clear_logs.php"):
        request(path, 404)
        request(path, 401, tls)
    for path in ("app/visit-store.php", "scripts/publish.php", "dev/index.html", ".git/HEAD"):
        request(path, 404)
        request(path, 404, tls)
    print("HTTP/HTTPS access controls passed.")
    count = 0
    for path in paths + ["", "en/"]:
        if path.endswith(".php"):
            continue
        expected = (SITE / (path + "index.html" if path in ("", "en/") else path)).read_bytes()
        if path == "assets/js/home-entry.js":
            # Nginx suppresses the production redirect on the HTTP test host.
            expected = b"/* Local staging */"
        if request(path, tls=tls) != expected:
            raise SystemExit(f"HTTPS content differs: /{path}")
        if path in ("", "en/") and request(path) != expected:
            raise SystemExit(f"HTTP content differs: /{path}")
        count += 1
    print(f"Static files: {count - 2} matched, plus / and /en/.")
    for endpoint in ("ip_location.php", "ipl.php"):
        data = json.loads(request(endpoint + "?ip=127.0.0.1", tls=tls))
        if data.get("success") is not True or data.get("ip") != "127.0.0.1":
            raise SystemExit(f"Local IP check failed: {endpoint}")
    print("Both PHP loopback lookups passed.")
    if admin:
        if sys.stdin.isatty():
            raise SystemExit("Use the authorized workstation and pipe credentials via stdin.")
        username, password = sys.stdin.buffer.readline().rstrip(b"\r\n").decode().split(":", 1)
        session = {}
        login = "visit.php?login=1"
        request(login, 200, tls, session)
        request(login, 303, tls, session, dict(username=username, password=password, csrf=session["csrf"]))
        request(login, 200, tls, session)
        try:
            request("visit.php", 200, tls, session)
            request("visit_log_download.php?download=1", 200, tls, session)
            request("clear_logs.php", 405, tls, session)
        finally:
            request(login, 303, tls, session, dict(action="logout", csrf=session["csrf"]))
        request("visit_log_download.php?download=1", 401, tls, session)
        print("Authenticated administration and CSV passed. GET clear rejected.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    sub = parser.add_subparsers(dest="action", required=True)
    sub.add_parser("package")
    check = sub.add_parser("verify")
    check.add_argument("--cert", type=Path, default=Path(os.getenv("LOCALAPPDATA", ".")) /
                       "AcroRed" / HOST / "acrored-test.crt")
    check.add_argument("--admin", action="store_true")
    args = parser.parse_args()
    paths = inventory()
    if args.action == "package":
        package(paths)
    else:
        verify(paths, args.cert, args.admin)
