"""Overlay the Core bridge on a local, in-progress storefront. Never edits either source."""
import argparse
import hashlib
import json
from pathlib import Path
import shutil
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[1]
BASE = "a804760af65aa8383ca22b184e03060c7525051f"


def git(*args):
    return subprocess.check_output(["git", *args], cwd=ROOT)


def combine(relative, design, tmp):
    ours = ROOT / relative
    if not design.exists():
        if subprocess.run(["git", "cat-file", "-e", BASE + ":" + relative], cwd=ROOT,
                          stderr=subprocess.DEVNULL).returncode == 0:
            raise ValueError("Design removed an existing bridge target: " + relative)
        return ours.read_bytes()
    base = tmp / "original"
    base.write_bytes(git("show", BASE + ":" + relative))
    result = subprocess.run(["git", "merge-file", "--diff3", "-p", str(design), str(base), str(ours)],
                            capture_output=True)
    if not result.returncode:
        return result.stdout
    # Both branches inserted lines at the same seam. Accept only pure additions.
    seams = {"bootstrap.php": ("class-preview-bar.php", "class-core-content.php"),
             "class-routes.php": ("tt-preset-pages", "tt-native-core"),
                 "class-cart.php": ("$preorders = false;", "TT_Routes::native_core()") }
    if result.returncode == 1 and ours.name in seams:
        before, _, conflict = result.stdout.partition(b"<<<<<<< ")
        incoming, _, rest = conflict.partition(b"||||||| ")
        ancestor, _, rest = rest.partition(b"=======\n")
        core, _, tail = rest.partition(b">>>>>>> ")
        left, right = seams[ours.name]
        if (ancestor and not ancestor.splitlines()[1:] and tail and left.encode() in incoming
                and right.encode() in core and right.encode() not in incoming):
            return before + incoming.partition(b"\n")[2] + core + tail.partition(b"\n")[2]
    raise ValueError("Resolve storefront changes manually: " + relative)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("design_tree", type=Path)
    parser.add_argument("new_output", type=Path)
    args = parser.parse_args()
    source = (args.design_tree / "takeaway-theme").resolve()
    out = args.new_output.resolve()
    if out.exists() or source in out.parents or ROOT in out.parents:
        parser.error("Use a fresh output directory outside the source trees")
    with tempfile.TemporaryDirectory(dir=out.parent) as work:
        tmp = Path(work)
        target = tmp / "takeaway-theme"
        shutil.copytree(source, target, ignore=shutil.ignore_patterns(".git", ".DS_Store", "node_modules"))
        paths = git("diff", "--name-only", BASE, "--", "takeaway-theme").decode().splitlines()
        for path in paths:
            file = tmp / path
            file.write_bytes(combine(path, file, tmp))
            if file.suffix == ".php":
                subprocess.run(["php", "-l", str(file)], check=True, stdout=subprocess.DEVNULL)
        manifest = {str(p.relative_to(target)): hashlib.sha256(p.read_bytes()).hexdigest()
                    for p in sorted(target.rglob("*")) if p.is_file()}
        target.rename(out)
        print(json.dumps(manifest, indent=2))


if __name__ == "__main__":
    main()
