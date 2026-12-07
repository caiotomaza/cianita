"""Check tracked source paths for case collisions and PSR-4 namespace placement."""
import re
import subprocess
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


def main():
    root = Path(__file__).resolve().parents[1]
    raw = subprocess.check_output(["git", "ls-files", "-z"], cwd=root)
    paths = [p.decode("utf-8") for p in raw.split(b"\0") if p]
    issues = [f"case collision: {a} / {b}" for a, b in case_collisions(paths)]
    for path in paths:
        if expected_namespace(path) is not None:
            issue = namespace_issue(path, (root / path).read_text(encoding="utf-8"))
            if issue:
                issues.append(issue)
    if issues:
        print("\n".join(issues))
        return 1
    print(f"Repository structure verified: {len(paths)} tracked paths.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
