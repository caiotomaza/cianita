#!/usr/bin/env python3
"""Executar somente no laboratório descartável da CI; credenciais fictícias."""
import json
import os
import secrets
import subprocess
from smoke_http import provision

if __name__ == "__main__":
    if os.environ.get("CIANITA_SMOKE_LAB") != "1" or os.environ.get("CI") != "true":
        raise SystemExit("Ensaio restrito ao laboratório descartável da CI.")
    accounts = []
    for label in ("a", "b"):
        email = f"interface-{label}-{secrets.token_hex(8)}@example.test"
        password = secrets.token_urlsafe(24)
        provision(email, "Conta de teste", password)
        accounts.append({"email": email, "password": password})
    # Concessão explícita em conta sintética; não promove automaticamente a primeira conta.
    subprocess.run(["docker", "compose", "-p", "cianita", "exec", "-T", "app", "php", "artisan",
                    "cianita:user:manage", "admin", accounts[0]["email"]],
                   input="yes\n", text=True, check=True, stdout=subprocess.DEVNULL,
                   stderr=subprocess.DEVNULL, timeout=60)
    subprocess.run(["node", "tests/browser/interface.mjs"], input=json.dumps(accounts),
                   text=True, check=True, timeout=180)
