"""Isolated Linux smoke test. Run as a non-root user with PHP 5.2.17 CGI and 8.5 FPM."""
import csv
import http.client
import io
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import ssl
import subprocess
import sys
import tempfile
import time
from contextlib import ExitStack
from urllib.parse import urlencode

repo = Path(__file__).resolve().parents[2]
source = repo / "release/public_html"
old, modern = sys.argv[1:]
if os.geteuid() == 0 or not __debug__:
    raise SystemExit("Use a non-root account without -O")
os.umask(0o077)
with tempfile.TemporaryDirectory(prefix="ar-qa-") as folder, ExitStack() as stack:
    base = Path(folder)
    web = base / "httpdoc"
    shutil.copytree(source, web, ignore=shutil.ignore_patterns("pic", "download"))
    assert not (web / "log").exists()
    password = secrets.token_hex(20) + "'繁"
    init = ["php", "-n", str(repo / "dev/scripts/init-visit.php"), "qa", "--public-log", str(web)]
    subprocess.run(init, input=password.encode(), check=True)
    assert subprocess.run(init, input=password.encode(), capture_output=True).returncode != 0
    log = web / "log"
    assert sorted(x.name for x in log.iterdir()) == ["config.php", "index.html"]
    # The provider normally supplies this. Here even its session files must stay in the sandbox.
    sessions = log / "provider-sessions"
    sessions.mkdir()
    store = log / "visits.php"
    config = log / "config.php"
    guard = config.read_bytes().splitlines(keepends=True)[0]
    assert b"__halt_compiler" in guard and password.encode() not in config.read_bytes()
    for name in ("config.php", "visits.php"):
        assert name not in [p.name for p in source.rglob("*")]
    (web / "runtime.php").write_text("""<?php
    echo json_encode(array(PHP_VERSION, ini_get('open_basedir'), get_loaded_extensions(),
         @file_get_contents(dirname(dirname(__FILE__)).'/outside.txt') === false));
    """)
    (base / "outside.txt").write_text("not readable")
    subprocess.run(["openssl", "req", "-x509", "-newkey", "rsa:2048", "-nodes", "-days", "1",
                    "-subj", "/CN=127.0.0.1", "-addext", "subjectAltName=IP:127.0.0.1",
                    "-keyout", "key.pem", "-out", "cert.pem"], cwd=base, check=True, stderr=subprocess.PIPE)
    tls = ssl.create_default_context(cafile=str(base / "cert.pem"))
    env = {k: v for k, v in os.environ.items() if not k.startswith(("ACRORED_", "HTTP_", "PHP_"))}
    def start(command, ready):
        proc = subprocess.Popen(command, cwd=base, env=env)
        stack.callback(proc.wait, timeout=8)
        stack.callback(proc.terminate)
        for _ in range(100):
            if proc.poll() is not None:
                raise RuntimeError(command[0] + " failed to start")
            if ready.exists():
                return
            time.sleep(.05)
        raise TimeoutError(command[0])
    settings = ["open_basedir=" + str(web), "session.save_path=" + str(sessions),
                "display_errors=0", "log_errors=1", "expose_php=0"]
    options = [arg for setting in settings for arg in ("-d", setting)]
    start([old, "-n", *options, "-b", str(base / "old.sock")], base / "old.sock")
    (base / "fpm.conf").write_text(f"""[global]
error_log = {base}/fpm.log
[qa]
listen = {base}/new.sock
pm = static
pm.max_children = 1
""")
    start([modern, "-n", "-F", "-y", str(base / "fpm.conf"), *options], base / "new.sock")
    servers = ""
    for port, pool in [(18442, "old"), (18443, "new")]:
        servers += f"""
        server {{
            listen 127.0.0.1:{port} ssl;
            ssl_certificate {base}/cert.pem;
            ssl_certificate_key {base}/key.pem;
            root {web};
            location ^~ /log/provider-sessions/ {{ return 404; }}
            location ^~ /app/ {{ return 404; }}
            location ~ [.]php$ {{
                include /etc/nginx/fastcgi_params;
                fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
                fastcgi_pass unix:{base}/{pool}.sock;
            }}
        }}
        """
    (base / "nginx.conf").write_text(f"""daemon off;
pid {base}/nginx.pid;
error_log stderr warn;
events {{}}
http {{
    access_log off;
    include /etc/nginx/mime.types;
    client_body_temp_path {base}/body;
    proxy_temp_path {base}/proxy;
    fastcgi_temp_path {base}/fastcgi;
    uwsgi_temp_path {base}/uwsgi;
    scgi_temp_path {base}/scgi;
    {servers}
}}
""")
    apache = os.getenv("QA_APACHE_PREFIX")
    if not apache:
        start(["nginx", "-e", "stderr", "-p", folder, "-c", str(base / "nginx.conf")], base / "nginx.pid")
    else:
        modules = Path(apache) / "lib/apache2/modules"
        conf = f"""ServerRoot "{base}"
ServerName localhost
DefaultRuntimeDir "{base}"
PidFile "{base}/apache.pid"
ErrorLog "{base}/apache.log"
"""
        for module in ("mpm_event", "authz_core", "ssl", "env", "proxy", "proxy_fcgi"):
            conf += f'LoadModule {module}_module "{modules}/mod_{module}.so"\n'
        for port, pool in [(18442, "old"), (18443, "new")]:
            conf += f"""
Listen 127.0.0.1:{port}
<VirtualHost 127.0.0.1:{port}>
    SSLEngine On
    ProxyFCGIBackendType GENERIC
    SSLCertificateFile "{base}/cert.pem"
    SSLCertificateKeyFile "{base}/key.pem"
    DocumentRoot "{web}"
    <Directory "{web}">
        Require all granted
        AllowOverride None
    </Directory>
    <Directory "{web}/log/provider-sessions">
        Require all denied
    </Directory>
    <Directory "{web}/app">
        Require all denied
    </Directory>
    <FilesMatch "[.]php$">
        SetEnv HTTPS on
        SetHandler "proxy:unix:{base}/{pool}.sock|fcgi://localhost/"
    </FilesMatch>
</VirtualHost>
"""
        (base / "apache.conf").write_text(conf)
        start([str(Path(apache) / "sbin/apache2"), "-X", "-f", str(base / "apache.conf")], base / "apache.pid")
    def request(path, status=200, fields=None):
        global cookie
        conn = http.client.HTTPSConnection("127.0.0.1", port, context=tls, timeout=25)
        try:
            headers = {"Cookie": cookie, "Content-Type": "application/x-www-form-urlencoded"}
            conn.request("GET" if fields is None else "POST", "/" + path,
                         None if fields is None else urlencode(fields), headers)
            r = conn.getresponse()
            body = r.read().decode("utf-8-sig")
            assert r.status == status, (path, r.status, status, body[:120] if r.status == 503 else "")
            if r.getheader("Set-Cookie"):
                value = r.getheader("Set-Cookie")
                assert all(x in value for x in ("HttpOnly", "Secure", "SameSite=Strict"))
                cookie = value.split(";")[0]
            if status == 303:
                assert r.getheader("Location") == login
            if path == download and status == 200:
                assert r.headers.get_content_type() == "text/csv"
            return body
        finally:
            conn.close()

    def token(page):
        return re.search(r'name="csrf" value="([a-f0-9]+)"', page)[1]

    login = "visit.php?login=1"
    download = "visit_log_download.php?download=1"
    clear = "clear_logs.php"
    title = "=1+2 中文 <script> & '\""
    collect = "data_collection.php?" + urlencode({"title": title})
    for i, port in enumerate([18442, 18443, 18442]):
        cookie = ""
        version, allowed, modules, restricted = json.loads(request("runtime.php"))
        assert version.startswith("8.5." if i == 1 else "5.2.17")
        assert allowed == str(web) and restricted and not (base / "private").exists()
        assert not any(re.search("sql|pdo", m, re.I) for m in modules)
        print(version, "HTTPS, site directory only, no SQL", flush=True)
        assert login in request("visit.html")
        if i == 0:
            log.rename(base / "held-log")
            try:
                assert "log/" in request(login, 503)
                request(collect, 503)
            finally:
                (base / "held-log").rename(log)
            config.rename(log / "disabled.php")
            request(login, 503)
            request(collect, 503)
            (log / "disabled.php").rename(config)
            assert not store.exists()
            assert not (log / ".htaccess").exists()
            cfg = config.read_bytes()
            config.write_bytes(b"invalid")
            request(collect, 503)
            config.write_bytes(cfg)
            store.write_bytes(b"invalid")
            request(collect, 503)
            assert store.read_bytes() == b"invalid"
            store.unlink()
        for path in ("visit.php", download, clear):
            request(path, 401)
        request(collect)
        assert store.read_bytes().startswith(guard)
        entries = [json.loads(line) for line in store.read_text().splitlines()[1:]]
        assert len(entries) == i + 1 and entries[-1]["title"] == title
        # No directory-level deny rule for config or visits: PHP must stop before the data.
        request("app/visit-mode.php", 403 if apache else 404)
        request("log/index.html")
        for path in ("log/config.php", "log/visits.php"):
            body = request(path, 404)
            assert "pbkdf2" not in body and title not in body and "VISIT_GUARD" not in body
        assert json.loads(request("ip_location.php?ip=127.0.0.1"))["success"]
        form = request(login)
        assert 'type="password"' in form
        request(login, 403, dict(username="qa", password=password))
        request(login, 401, dict(username="qa", password="invalid", csrf=token(form)))
        csrf = token(request(login))
        before = cookie
        request(login, 303, dict(username="qa", password=password, csrf=csrf))
        assert cookie and cookie != before
        saved = cookie
        cookie = cookie[:-1] + ("0" if cookie[-1] != "0" else "1")
        request(download, 401)
        cookie = saved
        view = request(login)
        assert view.count("&lt;script&gt;") == i + 1
        csrf = token(view)
        rows = list(csv.reader(io.StringIO(request(download))))
        assert len(rows) == i + 2 and rows[-1][-1] == "'" + title
        request(clear, 405)
        request(clear, 403, dict(confirm="1"))
        request(clear, 403, dict(csrf=csrf))
        assert store.stat().st_size > len(guard)
        if i == 2:
            request(clear, 303, dict(confirm="1", csrf=csrf, **{"return": "visit"}))
            assert store.read_bytes() == guard and "目前沒有訪問紀錄" in request(login)
            request(collect)
            assert request(login).count("&lt;script&gt;") == 1
        saved = cookie
        request(login, 303, dict(action="logout", csrf=csrf))
        cookie = saved
        request(download, 401)
        for path in (store, config):
            result = subprocess.run([old, "-n", "-f", str(path)], capture_output=True, check=True)
            assert not result.stdout.split(b"\r\n\r\n", 1)[-1]
        print("PASS: guard, login, tracking, session, CSV, CSRF, logout, local IP", flush=True)
    print("PASS: clear, re-append and 5.2 → 8.5 → 5.2 continuity")
