"""Run python3 tests/builder_api.py . using the same isolated site fixture as admin23.py."""
import http.cookiejar
import json
import re
import sys
import urllib.error
import urllib.request
from pathlib import Path

from admin23 import test_site


def run(root):
    with test_site(root) as (url, password, private):
        def session():
            client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
            csrf = ''

            def req(op='adminBuild23', *, status=200, bad=False, **data):
                nonlocal csrf
                request = urllib.request.Request(url + 'accounts.php', data=json.dumps(dict(op=op, **data)).encode(),
                    headers={'Origin': url[:-1], 'Content-Type': 'application/json', 'X-Fourbag-CSRF': 'bad' if bad else csrf})
                try:
                    res = client.open(request, timeout=8)
                except urllib.error.HTTPError as e:
                    res = e
                with res:
                    raw = res.read().decode()
                assert res.code == status, (status, res.code, raw[:160])
                assert 'no-store' in res.headers['Cache-Control']
                assert not any(k in raw for k in ('hidden_calibration', 'private_place', '"password"', '"epoch"', '"cal"', '"recovery"', '"match"', password))
                result = json.loads(raw)
                csrf = result.get('csrf', csrf)
                return result

            req('status')
            return req

        req = session()
        req(action='list', status=401)
        req('login', username='Player1', password=password)
        req(action='list', status=403)
        req('logout')
        req('login', username='House', password=password)
        req(action='list', bad=True, status=403)
        assert req(action='list')['items'] == []
        req(action='delete', status=400)
        req(action='read', id='../accounts', status=400)
        req(action='read', id='0'*32, status=404)
        config = dict(host='pc', display='ir', shelf='square', prices={}, qty={}, laborHours=29.5,
                      rate=54.75, tax=8.6, freight=210, reserve=15, catalog='R23.1',
                      notes='Private bench note\nRecheck clearances')
        new = dict(action='save', id='', version=0, name='  First unit  ', config=config, total=4749.72)
        req(**new, bad=True, status=403)
        for updates in (dict(host='other'), dict(shelf='bad'), dict(display='invalid'), dict(prices=[]),
                        dict(qty={'CAM A': 3}), dict(qty={'C': -1}), dict(prices={'C': '24.5'}),
                        dict(prices={'__proto__': 3}), dict(tax=101), dict(laborHours=True), dict(reserve=None),
                        dict(notes='x'*2001), dict(extras=[{}]), dict(extras=[dict(name='test', price=2, qty=3)]*21),
                        dict(notes='x'*40, extraData=True), dict(prices={str(i): 1 for i in range(201)})):
            req(**dict(new, config=dict(config, **updates)), status=400)
        req(**dict(new, name=' '), status=400)
        req(**dict(new, name='a'*81), status=400)
        req(**dict(new, version=1), status=409)
        req(**dict(new, total=-1), status=400)
        req(**dict(new, privileged=True), status=400)
        req(**dict(new, config=dict(config, notes='x'*34000)), status=413)
        assert req(action='list')['items'] == []
        first = req(**new)['build']
        key = first['id']
        assert first['config'] == config and first['name'] == 'First unit' and first['version'] == 1
        assert re.fullmatch(r'[0-9a-f]{32}', key)
        assert req(action='read', id=key)['build'] == first
        assert req(action='read', id=key, version=1)['build'] == first
        req(action='read', id=key, version=0, status=400)
        req(action='read', id=key, version=2, status=404)
        preview = req(action='list')['items']
        assert len(preview) == 1 and set(preview[0]) == {'id', 'name', 'version', 'updated', 'total', 'host', 'display', 'shelf', 'catalog'}
        assert preview[0]['total'] == 4749.72
        clone = session()
        clone('login', username='House', password=password)
        assert clone(action='read', id=key)['build'] == first
        second = clone(**dict(new, total=None))['build']
        assert second['id'] != key and second['total'] is None
        assert req(action='list')['items'][0]['id'] == second['id']
        changed = dict(config, host='pi', display='touch', shelf='level', prices={'P-1': 23.5, '1': 1.25},
                       qty={'P_2': 0, 'C': 0.5}, extras=[dict(name='Custom side trim', qty=2, price=11.95)])
        edit = dict(new, id=key, version=1, config=changed, total=3810.88, name='First unit • v2')
        saved = req(**edit)['build']
        assert saved['version'] == 2 and saved['config'] == changed and saved['total'] == 3810.88
        clone(**dict(edit, name='Stale edit'), status=409)
        assert clone(action='read', id=key)['build'] == saved
        assert clone(action='read', id=key, version=1)['build'] == first
        assert clone(action='list')['items'][0]['id'] == key
        assert clone(action='read', id=second['id'])['build'] == second
        req('logout')
        req(action='read', id=key, status=401)
        req('login', username='Player2', password=password)
        req(action='read', id=key, status=403)
        req(**dict(edit, version=2), status=403)
        store = private/'builds'
        assert (store.stat().st_mode & 0o077) == 0
        assert all(not f.stat().st_mode & 0o077 for f in store.iterdir())
        assert not (Path(root)/'builds'/f'{key}-1.json').exists()
        try:
            # The PHP development server may fall back to the public index for
            # a missing subdirectory. Require an exact match to the public court.
            with urllib.request.urlopen(url + 'builds/' + key + '-1.json', timeout=8) as result:
                assert result.headers.get_content_type() == 'text/html'
                assert result.read() == (Path(root)/'index.html').read_bytes()
                print('PASS missing private path returned only the public index, byte for byte')
        except urllib.error.HTTPError as e:
            assert e.code == 404
        index = store/'index.json'
        intact = index.read_bytes()
        index.write_text(json.dumps({'password': password}))
        clone(action='list', status=503)
        clone(**dict(edit, version=2), status=503)
        index.write_bytes(intact)
        assert clone(action='read', id=key)['build'] == saved
        print('PASS private builder, CSRF, roles, typed limits, catalog overrides, optional custom parts, independent copies, ordered summaries, history and stale save rejection')


if __name__ == '__main__':
    run(sys.argv[1] if len(sys.argv)>1 else '.')
