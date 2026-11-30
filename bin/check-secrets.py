#!/usr/bin/env python3
"""Scan reproducible des fichiers suivis et de l'historique, sans afficher de secret."""
import re
import subprocess
import sys
patterns = [
    re.compile(rb'-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----'),
    re.compile(rb'\b(?:gh[pousr]_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]{30,}|sk-[A-Za-z0-9_-]{24,})'),
    re.compile(rb'APP_SECRET\s*=\s*["\']?[a-fA-F0-9]{32,}'),
]
objects = subprocess.check_output(['git', 'rev-list', '--objects', '--all']).splitlines()
failures = []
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
    if any(pattern.search(content) for pattern in patterns):
        failures.append(name.decode(errors='replace'))
print(f'{checked} objets Git textuels inspectés ; {len(failures)} détection(s).')
if failures:
    print('\n'.join(sorted(set(failures))))
    sys.exit(1)
