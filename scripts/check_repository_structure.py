"""Check local source paths for case collisions and PSR-4 namespace placement."""
import re
import os
from pathlib import Path, PurePosixPath


def case_collisions(paths):
    """Detect collisions in any path prefix, including directory names."""
    seen = {}
    conflicts = set()
    for path in paths:
        parts = PurePosixPath(path).parts
        for i in range(1, len(parts) + 1):
            prefix = "/".join(parts[:i])
            key = prefix.casefold()
            old = seen.setdefault(key, prefix)
            if old != prefix:
                conflicts.add(tuple(sorted((old, prefix))))
    return sorted(conflicts)


def expected_namespace(path):
    """Return the PSR-4 namespace for PHP classes in managed directories."""
    parts = PurePosixPath(path).parts
    if not path.endswith(".php"):
        return None
    if parts[0] == "app":
        return "\\".join(("App", *parts[1:-1]))
    if parts[0] == "tests" and (path == "tests/TestCase.php" or parts[1] in {
        "Unit", "Feature", "Integration", "Fixtures", "Support"
    }):
        return "\\".join(("Tests", *parts[1:-1]))
    return None


def namespace_issue(path, source):
    expected = expected_namespace(path)
    if expected is None:
        return None
    found = re.search(r"(?m)^namespace\s+([^;]+);", source)
    actual = found.group(1).strip() if found else None
    if actual != expected:
        return f"{path}: namespace {actual!r}; expected {expected!r}"
    return None


# Only ignore known generated/private trees; no Git repository is required.
ROOT_IGNORED = {".git", ".artifacts", ".idea", "vendor", "node_modules", "logs", "backups", "coverage", ".vite", ".pytest_cache"}
GENERATED = {"public/build", "storage/logs", "storage/framework/cache", "storage/framework/sessions", "storage/framework/views", "storage/app/private", "bootstrap/cache"}


def local_paths(root):
    """Return local source paths and unexpected links, without following them."""
    paths, issues = [], []
    def fail(error):
        raise error

    for directory, dirs, files in os.walk(root, followlinks=False, onerror=fail):
        base = Path(directory)
        for name in sorted(dirs):
            path = base / name
            relative = path.relative_to(root).as_posix()
            if (relative in ROOT_IGNORED or relative in GENERATED or name == "__pycache__"):
                dirs.remove(name)
            elif path.is_symlink():
                issues.append(f"unexpected directory symlink: {relative}")
                dirs.remove(name)
            else:
                paths.append(relative)
        for name in sorted(files):
            path = base / name
            relative = path.relative_to(root).as_posix()
            if (name == ".env" or (name.startswith(".env.") and name != ".env.example")
                    or name.endswith((".pyc", ".log", ".key", ".pem", ".sqlite", ".sqlite3"))
                    or relative in {"ACESSO_LOCAL.txt", ".cianita-local.json", ".cianita-fedora.state", "public/hot"}):
                continue
            if path.is_symlink() or not path.is_file():
                issues.append(f"unexpected non-regular file: {relative}")
                continue
            paths.append(relative)
    return sorted(paths), sorted(issues)


def main():
    root = Path(__file__).resolve().parents[1]
    paths, issues = local_paths(root)
    issues += [f"case collision: {a} / {b}" for a, b in case_collisions(paths)]
    for path in paths:
        if expected_namespace(path) is not None and (root / path).is_file():
            issue = namespace_issue(path, (root / path).read_text(encoding="utf-8"))
            if issue:
                issues.append(issue)
    if issues:
        print("\n".join(issues))
        return 1
    print(f"Repository structure verified: {len(paths)} local paths (files and directories).")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
