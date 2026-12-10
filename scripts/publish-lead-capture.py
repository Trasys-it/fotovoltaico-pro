"""Install only the Lead Capture overlay over the existing production FTPS account."""
import io
import json
import os
import re
import ssl
import sys
from ftplib import FTP_TLS, error_perm
from pathlib import Path
from urllib.error import HTTPError
from urllib.request import HTTPRedirectHandler, build_opener, urlopen

HOST = "fotovoltaicopro.it"
VERSION = "lead-1.0"


def live(path):
    with urlopen(f"https://{HOST}/{path}?release={os.environ['GITHUB_RUN_ID']}", timeout=25) as response:
        return response.read()


def add_editorial_navigation(page, css, name):
    link = b'<li><a href="/richiedi-consulenza/?origine=topbar">Richiedi una consulenza</a></li>'
    if link in page:
        return page
    page, count = re.subn(
        rb'(<nav\b[^>]*id="menu-principale"[^>]*>\s*<ul\b[^>]*>.*?)(</ul>)',
        lambda match: match[1] + link + match[2], page, count=1, flags=re.S,
    )
    if count != 1 or page.count(b"</head>") != 1:
        raise ValueError("Unexpected navigation markup in " + name)
    return page.replace(b"</head>", b"<style>" + css + b"</style></head>", 1)


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


def verify_workspace(area):
    opener = build_opener(NoRedirect())
    try:
        opener.open(f"https://{HOST}/{area}/?release={os.environ['GITHUB_RUN_ID']}", timeout=25).close()
    except HTTPError as error:
        with error:
            if (error.code == 303 and error.headers.get("Location") == f"/backend/?ritorno={area}"
                    and "no-store" in error.headers.get("Cache-Control", "")
                    and "noindex" in error.headers.get("X-Robots-Tag", "")):
                return
    raise RuntimeError(f"Anonymous access gate failed for /{area}/")


def install(root, form_only=False, workspaces=False, funnels=False, catalog=False):
    host, user = os.environ["FTP_SERVER"], os.environ["FTP_USERNAME"]
    if (host, user) != ("ns800.seeoux.com", f"deploy-production@{HOST}"):
        raise ValueError("Unexpected production FTPS destination")

    added_pages = ["richiedi-consulenza/index.html"]
    blog = ["blog/index.html", *sorted(path.relative_to(root).as_posix() for path in (root / "blog").glob("*/index.html"))]
    pages = ["privacy/index.html", "configuratore/index.html", *blog, "sitemap.xml", "index.html"]
    if form_only:
        blog = []
        pages = []
    backend = [f"backend/lead-capture/{name}.php" for name in ("core", "bootstrap", "delivery", "worker", "submit")]
    files = sorted((root / "_astro").glob("*"))
    assets = [path.relative_to(root).as_posix() for path in files if path.is_file()]
    directories = ("backend/lead-capture", "richiedi-consulenza")
    if workspaces or funnels:
        directories = ("tcrm", "smm")
        blog, pages, assets, added_pages = [], [], [], []
        backend = [
            "backend/operational-workspaces.php", "backend/operational-workspace-view.php",
            "backend/operational-workspaces.css", "backend/rbac-core.php",
            "backend/operational-view.php", "backend/operational-auth.php",
            "backend/index.php", "tcrm/index.php", "smm/index.php",
        ]
    if funnels:
        directories = ()
        backend = [
            "backend/lead-capture/core.php", "backend/operational-lead-import.php",
            "backend/operational-workspaces.css", "backend/operational-workspace-view.php",
            "backend/operational-workspaces.php",
        ]
    if catalog:
        directories = ("backend/plugins/tps-tcrm", "backend/plugins/tps-smm")
        blog, pages, assets, added_pages, backend = [], [], [], [], []
        plugin_assets = []
        for directory in directories:
            plugin_root = root / directory
            if not (plugin_root / ".twc-files.json").is_file():
                raise RuntimeError("Plugin integrity manifest missing for " + directory)
            plugin_assets.extend(path.relative_to(root).as_posix() for path in sorted(plugin_root.rglob("*")) if path.is_file())
        directories = tuple(dict.fromkeys([*directories, *[str(Path(name).parent) for name in plugin_assets]]))
        backend = sorted(plugin_assets, key=lambda name: name.endswith("/twc-plugin.json"))
    changes = {name: (root / name).read_bytes() for name in [*assets, *backend, *added_pages, *pages]}
    if not (workspaces or funnels or catalog) and not form_only and (b'fvp-home-20261208' not in changes["index.html"] or b'Come leggere la stima del risparmio' not in changes["configuratore/index.html"]):
        raise ValueError("Homepage or calculator regression in package")

    with FTP_TLS(context=ssl.create_default_context(), timeout=30) as ftp:
        ftp.connect(host)
        ftp.login(user, os.environ["FTP_PASSWORD"])
        ftp.prot_p()

        def read(name, optional=False):
            result = io.BytesIO()
            try:
                ftp.retrbinary("RETR " + name, result.write)
            except error_perm as error:
                if optional and str(error).startswith("550 "):
                    return None
                raise
            return result.getvalue()

        for directory in directories:
            try:
                ftp.mkd(directory)
            except error_perm:
                saved = ftp.pwd()
                ftp.cwd(directory)
                ftp.cwd(saved)

        def replace(name, value):
            temp = name + ".lead-" + os.environ["GITHUB_RUN_ID"]
            try:
                ftp.storbinary("STOR " + temp, io.BytesIO(value))
                if read(temp) != value:
                    raise RuntimeError("FTPS readback mismatch for " + name)
                ftp.rename(temp, name)
            except Exception:
                try:
                    ftp.delete(temp)
                except error_perm:
                    pass
                raise

        backup = {name: read(name, name not in pages) for name in changes}
        if not (workspaces or funnels or catalog) and not form_only and b'fvp-home-20261208' not in backup["index.html"]:
            raise ValueError("Unexpected live homepage version")
        # Keep editorial content already published from the TPS editor.
        css = Path("src/styles/lead-capture.css").read_bytes()
        for name in blog:
            changes[name] = add_editorial_navigation(backup[name], css, name)
        touched = []
        try:
            for name, value in changes.items():
                if backup[name] == value:
                    continue
                if name in assets and backup[name] is not None:
                    raise ValueError("Unexpected existing hashed asset " + name)
                replace(name, value)
                touched.append(name)
                if read(name) != value:
                    raise RuntimeError("FTPS verification failed for " + name)
                if not (workspaces or funnels or catalog) and name == backend[-1]:
                    readiness = json.loads(live(name))
                    if readiness.get("noticeVersion") != VERSION or not readiness.get("csrf"):
                        raise RuntimeError("Lead Capture storage readiness failed")
            public_checks = [
                ("", b"origine=homepage"), ("privacy/", b'id="lead-capture"'),
                ("configuratore/", b"origine=fcc"), ("richiedi-consulenza/", b'id="lead-form"'),
                ("sitemap.xml", b"richiedi-consulenza/"), ("blog/", b"origine=topbar"),
            ]
            if form_only:
                public_checks = [("richiedi-consulenza/", b'id="lead-form"')]
            if workspaces or funnels:
                public_checks = []
                for area in ("tcrm", "smm"):
                    verify_workspace(area)
            if catalog:
                public_checks = [("backend/", b'name="csrf"')]
            if funnels:
                readiness = json.loads(live("backend/lead-capture/submit.php"))
                if readiness.get("noticeVersion") != VERSION or not readiness.get("csrf"):
                    raise RuntimeError("Lead Capture storage readiness failed")
            for path, marker in public_checks:
                if marker not in live(path):
                    raise RuntimeError("Production HTTP check failed for /" + path)
        except Exception:
            for name in reversed(touched):
                try:
                    if backup[name] is None:
                        ftp.delete(name)
                    else:
                        replace(name, backup[name])
                except Exception:
                    print("::error::Rollback failed for " + name, file=sys.stderr)
            raise
    print("Production overlay and HTTP checks passed.")


if __name__ == "__main__":
    install(Path(sys.argv[1]), form_only="--form-only" in sys.argv[2:], workspaces="--workspaces" in sys.argv[2:], funnels="--funnels" in sys.argv[2:], catalog="--plugin-catalog" in sys.argv[2:])
