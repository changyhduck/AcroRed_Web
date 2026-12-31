"""Run PHP CGI locally with synthetic data only. Arguments: PHP CLI, PHP 5.2 CGI, PHP 8.5 CGI."""
import csv
import io
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import subprocess
import sys
import tempfile
from urllib.parse import urlencode

repo = Path(__file__).resolve().parents[2]
cli, old, new = sys.argv[1:]
with tempfile.TemporaryDirectory() as tmp:
    root = Path(tmp).resolve()
    public = root / "public_html"
    private = root / "private"
    private.mkdir()
    shutil.copytree(repo / "release/public_html", public, ignore=shutil.ignore_patterns("pic", "download", "log"))
    # CGI can ignore command-line options when the query has no '='.
    (root / "php.ini").write_text('short_open_tag=0\nlog_errors=1\ndisplay_errors=0\nsession.save_path="' +
                                  root.as_posix() + '"\n', encoding="utf8")
    password = secrets.token_hex(20) + "'\\\"繁"
    env = {k: v for k, v in os.environ.items() if not k.startswith(("ACRORED_", "HTTP_", "PHP_"))}
    env.update(PHPRC=str(root), PHP_INI_SCAN_DIR=str(root / "no-ini"))
    subprocess.run([cli, "-n", str(repo / "dev/scripts/init-visit.php"), "qa", "--credentials-only"],
                   input=password.encode(), check=True, env=dict(env, ACRORED_DATA_DIR=str(private)))
    env["ACRORED_DATA_DIR"] = str(private)
    log = private / "visits.jsonl"
    login = "visit.php?login=1"
    download = "visit_log_download.php?download=1"
    clear = "clear_logs.php"
    title = "=1+2 測試 <script> & '\"\\"
    assert login in (public / "visit.html").read_text("utf8")

    def request(uri, status=200, fields=None, https="on"):
        global cookie
        path, _, query = uri.partition("?")
        data = urlencode(fields or {}).encode()
        params = dict(env, REDIRECT_STATUS="200", HTTPS=https, REMOTE_ADDR="127.0.0.1",
                      GATEWAY_INTERFACE="CGI/1.1", SERVER_PROTOCOL="HTTP/1.1", SERVER_NAME="localhost",
                      DOCUMENT_ROOT=str(public), REQUEST_URI="/"+uri, QUERY_STRING=query,
                      SCRIPT_NAME="/"+path, SCRIPT_FILENAME=str(public / path), HTTP_COOKIE=cookie,
                      CONTENT_TYPE="application/x-www-form-urlencoded", CONTENT_LENGTH=str(len(data)),
                      REQUEST_METHOD="POST" if fields is not None else "GET")
        r = subprocess.run([cgi],
                           cwd=public, env=params, input=data, capture_output=True, timeout=30)
        head, _, body = r.stdout.replace(b"\r\n", b"\n").partition(b"\n\n")
        match = re.search(rb"(?im)^Status: (\d+)", head)
        actual = int(match[1]) if match else 200
        assert not r.returncode and status == actual and not r.stderr, (path, actual, status, r.stderr[:450])
        for line in head.decode().splitlines():
            if line.lower().startswith("set-cookie:"):
                assert all(t in line.lower() for t in ("httponly", "secure", "samesite=strict"))
                cookie = line.split(": ", 1)[1].split(";")[0]
        return body.decode("utf-8-sig")

    def token(page):
        return re.search(r'name="csrf" value="([0-9a-f]+)"', page)[1]

    for i, cgi in enumerate([old, new, old]):
        cookie = ""
        version = subprocess.check_output([cgi, "-n", "-v"]).splitlines()[0].decode()
        print(version, flush=True)
        assert version.startswith("PHP 5.2.17 " if i != 1 else "PHP 8.5.")
        for endpoint in ("ip_location.php", "ipl.php"):
            for ip in ("127.0.0.1", "10.0.0.1", "192.168.92.39", "100.64.0.1", "169.254.1.2",
                       "192.0.2.1", "::1", "fc00::1", "fe80::1", "::ffff:10.0.0.1", "2001:db8::1"):
                data = json.loads(request(endpoint + "?" + urlencode({"ip": ip})))
                assert data["success"] and data["country"] == "本地網路" and data["ip"] == ip
            for query in ("", "ip[]=invalid", "ip=256.1.1.1", "ip=127.000.0.1", "ip=bad", "ip=1.2.3.4%00"):
                assert json.loads(request(endpoint + "?" + query))["success"] is False
        print("PASS: IP endpoints, private IPv4/IPv6 and invalid input")
        request(login, 503, https="off")
        request("visit.php", 401)
        request(download, 401)
        request(clear, 401)
        request("data_collection.php?" + urlencode({"title": title}))
        records = [json.loads(line) for line in log.read_text("utf8").splitlines()]
        assert len(records) == i+1 and all(row["title"] == title for row in records)
        form = request(login)
        assert 'type="password"' in form
        request(login, 403, dict(username="qa", password=password))
        request(login, 401, dict(username="qa", password="invalid", csrf=token(form)))
        session = cookie
        request(login, 303, dict(username="qa", password=password, csrf=token(request(login))))
        assert session and session != cookie
        saved = cookie
        cookie = cookie[:-1] + ("1" if cookie[-1] != "1" else "2")
        request(download, 401)
        cookie = saved
        view = request(login)
        assert view.count("&lt;script&gt;") == i+1
        csrf = token(view)
        rows = list(csv.reader(io.StringIO(request(download))))
        assert len(rows) == i+2 and rows[-1][-1] == "'" + title
        request(clear, 405)
        request(clear, 403, dict(confirm="1"))
        request(clear, 403, dict(csrf=csrf))
        assert log.stat().st_size > 0
        if i == 2:
            request(clear, 303, {"confirm": "1", "csrf": csrf, "return": "visit"})
            assert log.stat().st_size == 0
        saved = cookie
        request(login, 303, dict(action="logout", csrf=csrf))
        cookie = saved
        request(download, 401)
        print("PASS: login, JSONL, escaping, CSV, clear safeguards and logout")
    assert not (private / "visits.sqlite3").exists()
