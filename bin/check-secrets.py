#!/usr/bin/env python3
"""Scan reproducible des fichiers suivis et de l'historique, sans afficher de secret."""
import re
import json
import hashlib
from pathlib import Path
import subprocess
import sys
patterns = [
    re.compile(rb'-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----'),
    re.compile(rb'\b(?:gh[pousr]_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]{30,}|sk-[A-Za-z0-9_-]{24,})'),
    re.compile(rb'APP_SECRET\s*=\s*["\']?[a-fA-F0-9]{32,}'),
]
objects = subprocess.check_output(['git', 'rev-list', '--objects', '--all']).splitlines()
revoked = json.loads(Path("docs/SECRET-SCAN.json").read_text())["revoked_development_config_line_sha256"]
revoked_count = 0
failures = []
current_objects = {line.split()[2] for line in subprocess.check_output(['git', 'ls-tree', '-r', 'HEAD']).splitlines()}
checked = 0
for record in objects:
    parts = record.split(b' ', 1)
    if len(parts) < 2:
        continue
    oid, name = parts
    if name.lower().endswith((b'.png', b'.pdf', b'.jpg', b'.woff2')):
        continue
    content = subprocess.check_output(['git', 'cat-file', '-p', oid.decode()])
    checked += 1
    for pattern in patterns:
        for match in pattern.finditer(content):
            if oid not in current_objects and name == b'.env.dev' and hashlib.sha256(match.group(0)).hexdigest() == revoked:
                revoked_count += 1
            else:
                failures.append(name.decode(errors='replace'))
print(f'{checked} objets Git textuels inspectés ; {len(failures)} détection(s) non résolue(s) ; {revoked_count} secret de développement historique retiré et identifié par empreinte.')
if failures:
    print('\n'.join(sorted(set(failures))))
    sys.exit(1)
