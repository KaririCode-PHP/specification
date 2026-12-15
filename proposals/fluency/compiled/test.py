import json
from pathlib import Path
import shutil
import subprocess
import tempfile

import build

build.build()
outputs = [Path('factory.php'), Path('manifest.json')]
times = [p.stat().st_mtime_ns for p in outputs]
build.build()
assert times == [p.stat().st_mtime_ns for p in outputs]

model = build.load()
props = model['observed']['classes']['Line']['properties']
model['observed']['classes']['Line']['properties'] = dict(reversed(list(props.items())))
try:
    build.render(model)
except ValueError as error:
    assert 'order' in str(error)
else:
    raise AssertionError('Constructor drift accepted')

with tempfile.TemporaryDirectory() as tmp:
    target = Path(tmp) / 'compiled'
    target.mkdir()
    paths = json.loads(Path('manifest.json').read_text())
    del paths['lock']
    for name in [*paths, 'boot.php', 'manifest.json']:
        dest = target / name
        dest.parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(name, dest)
    command = ['php', '-r', 'require "boot.php"; boot("compiled");']
    subprocess.run(command, cwd=target, check=True)
    for name in paths:
        dest = target / name
        data = dest.read_bytes()
        dest.write_bytes(data + b' ')
        result = subprocess.run(command, cwd=target, capture_output=True)
        assert result.returncode and b'Stale artifact' in result.stdout + result.stderr, name
        dest.write_bytes(data)
