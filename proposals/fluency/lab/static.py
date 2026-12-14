"""Every intended diagnostic must appear at its exact line. Reject unrelated errors."""
from collections import Counter
import json
import os
from pathlib import Path
import subprocess
import sys

files = ['Composition.php', 'Steps.php', 'Prepared.php', 'Contracts.php', 'fixture.php']
expected = Counter((file, line, text.split('// expect ')[1].strip())
                   for file in files for line, text in enumerate(Path(file).read_text().splitlines(), 1)
                   if '// expect ' in text)
proc = subprocess.run([sys.argv[1], 'analyse', '--debug', '--no-progress', '--error-format=json',
                       '-l', 'max', '-a', os.environ['FRAMEWORK']+'/vendor/autoload.php', *files],
                      text=True, stdout=subprocess.PIPE)
report = json.loads(proc.stdout.splitlines()[-1])
actual = Counter((Path(file).name, item['line'], item.get('identifier'))
                 for file, detail in report['files'].items() for item in detail['messages'])
if proc.returncode != 1 or report['errors'] or actual != expected or sum(expected.values()) != 8:
    raise SystemExit(f'missing={expected-actual}, unexpected={actual-expected}, report={report}')
print('H5: eight expected static failures and no others')
