"""Check application privacy through real Apache/PHP under three document roots."""

import argparse
import getpass
import grp
import json
import os
from pathlib import Path
import shutil
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.request


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("application", type=Path, help="Tree containing .htaccess and public/.htaccess")
    parser.add_argument("--apache", default="/usr/sbin/apache2")
    parser.add_argument("--modules", type=Path, default=Path("/usr/lib/apache2/modules"))
    args = parser.parse_args()
    php_modules = sorted(args.modules.glob("libphp*.so"))
    if not php_modules or not all((args.application / path).is_file() for path in (".htaccess", "public/.htaccess")):
        parser.error("Apache/mod_php and both maintained .htaccess files are required; this check cannot skip.")
    checks = 0
    with tempfile.TemporaryDirectory(prefix="fnlla-private-http-") as temporary:
        root = Path(temporary)
        root.chmod(0o755)
        application = root / "application"
        public = application / "public"
        public.mkdir(parents=True)
        for relative in (".htaccess", "public/.htaccess"):
            shutil.copyfile(args.application / relative, application / relative)
        private = [".env", ".git/config", "composer.lock", "config/private.php",
                   "storage/private/releases/private.zip", "storage/private/accounts/customers.json",
                   "storage/framework/sessions/session.json", "storage/logs/private.log",
                   "_deploy/current/storage/private/releases/private.zip", "backups/private.sql"]
        marker = "FNLLA_PRIVATE_CANARY"
        for relative in private:
            path = application / relative
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text('<?php echo "' + marker + '"; ?>' + marker, encoding="utf-8")
        (public / ".env").write_text(marker, encoding="utf-8")
        public_private = [".git/config", "assets/.private/token", ".well-known/.private/token"]
        for relative in public_private:
            path = public / relative
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text(marker, encoding="utf-8")
        challenge = public / ".well-known/acme-challenge/probe.txt"
        challenge.parent.mkdir(parents=True)
        challenge.write_text("ACME_OK", encoding="utf-8")
        (public / "probe.php").write_text('<?php echo "PHP_HANDLER_OK";', encoding="utf-8")
        (public / "asset.txt").write_text("PUBLIC_ASSET_OK", encoding="utf-8")
        (public / "index.php").write_text(
            '<?php if (str_ends_with(parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH), "/public-route")) '
            '{ echo "PUBLIC_ROUTE_OK"; } else { http_response_code(404); echo "NOT_FOUND"; }', encoding="utf-8")
        modules = "\n".join(f'LoadModule {name}_module "{args.modules / ("mod_" + name + ".so")}"'
                            for name in ("mpm_prefork", "authz_core", "mime", "dir", "rewrite"))
        user = "www-data" if os.getuid() == 0 else getpass.getuser()
        group = "www-data" if os.getuid() == 0 else grp.getgrgid(os.getgid()).gr_name
        opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
        for label, document_root, prefix in (("public", public, ""), ("application", application, ""),
                                             ("parent", root, "/application")):
            with socket.socket() as reservation:
                reservation.bind(("127.0.0.1", 0))
                port = reservation.getsockname()[1]
            config = root / (label + ".conf")
            config.write_text(f'''
ServerRoot "{root}"
PidFile "{root / (label + '.pid')}"
ErrorLog "{root / (label + '.log')}"
Listen 127.0.0.1:{port}
ServerName 127.0.0.1
{modules}
LoadModule php_module "{php_modules[0]}"
User {user}
Group {group}
TypesConfig /etc/mime.types
DocumentRoot "{document_root}"
DirectoryIndex index.php
<Directory "{root}">
    AllowOverride All
    Require all granted
    Options +FollowSymLinks -Indexes
</Directory>
<FilesMatch "\\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
''', encoding="utf-8")
            process = subprocess.Popen([args.apache, "-f", str(config), "-DFOREGROUND"],
                                       stdout=subprocess.DEVNULL, stderr=subprocess.PIPE, start_new_session=True)

            def request(path, method="GET"):
                try:
                    with opener.open(urllib.request.Request(f"http://127.0.0.1:{port}" + path, method=method), timeout=2) as response:
                        return response.status, response.read().decode()
                except urllib.error.HTTPError as error:
                    return error.code, error.read().decode()

            try:
                public_prefix = "" if label == "public" else prefix + "/public"
                deadline = time.monotonic() + 15
                while True:
                    try:
                        result = request(public_prefix + "/probe.php")
                        break
                    except (OSError, urllib.error.URLError):
                        if process.poll() is not None or time.monotonic() > deadline:
                            raise RuntimeError("Apache failed to start: " + (root / (label + ".log")).read_text())
                        time.sleep(0.1)
                for path, expected in (("/probe.php", "PHP_HANDLER_OK"), ("/asset.txt", "PUBLIC_ASSET_OK"),
                                       ("/public-route", "PUBLIC_ROUTE_OK"),
                                       ("/.well-known/acme-challenge/probe.txt", "ACME_OK")):
                    if request(public_prefix + path) != (200, expected):
                        raise RuntimeError(f"{label}: public PHP/assets/routes stopped working: {path}; initial probe={result}")
                    checks += 1
                denied = [prefix + "/" + relative for relative in private]
                denied += [public_prefix + "/" + relative for relative in public_private]
                denied += [public_prefix + "/.env", prefix + "/storage%2fprivate/releases/private.zip",
                           public_prefix + "/%2e%2e/storage/private/releases/private.zip",
                           public_prefix + "/../storage/private/releases/private.zip"]
                for path in denied:
                    for method in ("GET", "HEAD"):
                        status, body = request(path, method)
                        if status not in (400, 403, 404) or marker in body:
                            raise RuntimeError(f"{label}: private path exposed: {method} {path}: {status}")
                        checks += 1
            finally:
                process.terminate()
                try:
                    process.communicate(timeout=5)
                except subprocess.TimeoutExpired:
                    process.kill()
                    process.communicate()
    print(json.dumps({"status": "PASS", "server": "Apache/mod_php", "document_roots": 3, "checks": checks}))


if __name__ == "__main__":
    main()
