import hashlib, json, pathlib, re, sys, zipfile
archive, target = sys.argv[1:]
root = pathlib.Path(target)
with zipfile.ZipFile(archive) as z:
    names = [x.filename for x in z.infolist() if not x.is_dir()]
    assert len(names) == len(set(names))
    for n in names:
        assert re.fullmatch(r'[A-Za-z0-9._/-]+', n)
        assert not n.startswith('/') and all(p not in ('', '.', '..') for p in n.split('/'))
        assert n.startswith('public/') or n in ('manifest.json','content-seed.json')
    m = json.loads(z.read('manifest.json'))
    assert m['kind'] == 'staging-overlay-only'
    assert m['commit'] == 'a316501ae880dd11d783d3815b34f39c87c7737a'
    assert set(names) == {'manifest.json'} | {x['path'] for x in m['files']}
    for x in m['files']:
        data = z.read(x['path'])
        assert len(data) == x['bytes'] and hashlib.sha256(data).hexdigest() == x['sha256']
        if x['path'].startswith('public/'):
            assert not re.search(r'(?:^|/)(?:config\.php|\.env|app\.key|activation\.token|fcc-access\.hash|[^/]+\.(?:sql|sqlite|pem|key|bak))$', x['path'], re.I)
    assert 'public/fcc/index.html' not in names
    assert 'public/backend/index.php' not in names
    assert 'public/fcc/.htaccess' in names
    assert 'public/backend/content/.htaccess' in names
    z.extractall(root)
print('Overlay checksum and manifest verified')
