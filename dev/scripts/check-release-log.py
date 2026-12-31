"""Test the publisher with disposable hosting settings, never the real release."""
import os
from pathlib import Path
import secrets
import shutil
import subprocess
import tempfile

php = os.environ.get("PHP_CLI", "php")
dev = Path(__file__).resolve().parents[1]

with tempfile.TemporaryDirectory(prefix="acrored-release-check-") as work:
    project = Path(work).resolve()
    shutil.copytree(dev, project / "dev", ignore=shutil.ignore_patterns(".release-history", "log", "node_modules"))
    site = project / "release/public_html"
    log = site / "log"
    history = project / "dev/.release-history"

    def publish():
        subprocess.run([php, "dev/scripts/publish.php"], cwd=project, check=True)

    publish()
    assert not log.exists()
    subprocess.run([php, "dev/scripts/init-visit.php", "qa", "--public-log", str(site)],
                   input=secrets.token_hex(20).encode(), cwd=project, check=True)
    expected = {p.name: p.read_bytes() for p in log.iterdir()}
    assert set(expected) == {"config.php", "index.html"}
    (log / "visits.php").write_bytes(b"synthetic")
    (log / "sessions").mkdir()
    (log / "sessions/test").write_bytes(b"synthetic")
    (site / "visit.html").write_text("old page", encoding="utf-8")
    publish()
    assert (site / "visit.html").read_bytes() == (dev / "visit.html").read_bytes()
    assert {p.name: p.read_bytes() for p in log.iterdir()} == expected
    backup, = history.iterdir()
    assert (backup / "log/visits.php").read_bytes() == b"synthetic"
    assert (backup / "log/sessions/test").is_file()
    publish()
    assert list(history.iterdir()) == [backup]
    assert {p.name: p.read_bytes() for p in log.iterdir()} == expected
    print("PASS: first build, changed site, excluded runtime files, verified settings and repeat publish.")
