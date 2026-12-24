"""Check public pinned browser copies without installing Fabric's Node-only extras."""
from pathlib import Path
import urllib.request
import hashlib
import base64
import tarfile
import io
root = Path(__file__).resolve().parent.parent
for installed, copied in {
 'jquery/dist/jquery.min.js':'assets/js/jquery-3.8.0.min.js',
 'jquery/LICENSE.txt':'assets/js/LICENSE-jquery-3.8.0.txt',
 'bootstrap/dist/js/bootstrap.bundle.min.js':'assets/js/bootstrap-5.3.9.bundle.min.js',
 'bootstrap/LICENSE':'assets/js/LICENSE-bootstrap-5.3.9.txt',
}.items():
 assert (root/'node_modules'/installed).read_bytes() == (root/copied).read_bytes(), copied
with urllib.request.urlopen('https://registry.npmjs.org/fabric/-/fabric-7.4.0.tgz',timeout=60) as response:
 data=response.read()
assert 'sha512-'+base64.b64encode(hashlib.sha512(data).digest()).decode() == 'sha512-NalYDc3eifTl1C33zryQwpH6+XA/2ClxQrH9vkASkZw3tbkRmorpikhYMmxhUTmi7O3e9ODz0vOT8qfaCh9IVA=='
with tarfile.open(fileobj=io.BytesIO(data)) as archive:
 for installed,copied in {'package/dist/index.min.js':'assets/js/fabric-7.4.0.min.js','package/LICENSE':'assets/js/LICENSE-fabric-7.4.0.txt'}.items():
  assert archive.extractfile(installed).read() == (root/copied).read_bytes(), copied
print('Public pinned copies match their upstream distributions.')
