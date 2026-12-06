import hashlib, json, pathlib, sys
master = pathlib.Path(sys.argv[1])
root = pathlib.Path('.')
# Compare actual bytes, not timestamps.
inventory=json.loads((root/'docs/tps-adoption/core-inventory.json').read_text())
counts={'identical':0,'different':0,'missing':0}
for row in inventory['files']:
    src=master/row['path']
    dst=root/row['path']
    assert src.is_file(), row['path']
    # Git blob object IDs, including the NUL delimiter.
    def gitblob(p):
        data=p.read_bytes()
        return hashlib.sha1(b'blob '+str(len(data)).encode()+bytes([0])+data).hexdigest()
    assert gitblob(src)==row['master'], row['path']
    status='missing' if not dst.is_file() else ('identical' if gitblob(dst)==row['master'] else 'different')
    counts[status]+=1
    if status!='identical': print(status,row['path'])
print(json.dumps(counts))
print('Inventory only: remaining differences are not certified or deployed.')
