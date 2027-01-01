"""Check Adak's Instagram references in repository sources and generated pages."""

import re
import subprocess
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PROFILE = "https://www.instagram.com/_Adak_realestate_/"


def main():
    legacy = subprocess.run(
        [
            "git", "grep", "--untracked", "-I", "-n", "-o", "-i", "-F",
            "-e", "Adaak.realestate",
            "-e", "realestate.adak.ir",
            "--", ".", ":(exclude)scripts/check_instagram.py",
        ],
        cwd=ROOT,
    )
    if legacy.returncode == 0:
        raise SystemExit("Legacy Instagram references found (see file and line above).")
    if legacy.returncode != 1:
        raise SystemExit(f"Could not search for legacy Instagram references (git exit {legacy.returncode}).")

    for path in ("index.html", "daftar-amlak-karaj/index.html", "darkhast-melk/index.html", "sabt-file/index.html"):
        html = (ROOT / path).read_text(encoding="utf-8")
        if f'href="{PROFILE}"' not in html:
            raise SystemExit(f"{path}: missing the official Instagram link.")
        if path in ("index.html", "daftar-amlak-karaj/index.html"):
            if not re.search(r'"sameAs"\s*:\s*\[[^\]]*"' + re.escape(PROFILE) + r'"', html):
                raise SystemExit(f"{path}: missing the official Instagram URL in JSON-LD sameAs.")

    print("Instagram links and JSON-LD verified.")


if __name__ == "__main__":
    main()
