#!/usr/bin/env python3
"""Fourbag R23 single-unit desktop launcher and local bench report. Python 3.10+."""
import argparse
import datetime
import fcntl
import json
import os
from pathlib import Path
import platform
import re
import shutil
import signal
import subprocess
import sys
import time
from urllib.parse import urlsplit, urlunsplit, parse_qsl

SCHEMA = 'fourbag.unit/23'
MARK = '# Managed by Fourbag R23\n'


def read(path):
    try:
        return path.read_text(errors='replace').strip(' \n\t\0')
    except OSError:
        return ''


def browser():
    return shutil.which('chromium') or shutil.which('chromium-browser') or shutil.which('google-chrome')


def probe(root=Path('/'), home=None):
    """Count physical USB video parents once even if they present multiple V4L nodes."""
    sysfs = root/'sys/class'
    devices = set()
    for v in (sysfs/'video4linux').glob('video*'):
        try:
            device = (v/'device').resolve(strict=True)
        except (OSError, RuntimeError):
            continue
        parent = next((p for p in [device, *device.parents]
                       if (p/'idVendor').exists() and (p/'idProduct').exists()), None)
        if parent is not None:
            devices.add(parent)
    temps = []
    for zone in (sysfs/'thermal').glob('thermal_zone*'):
        if not re.search('cpu|pkg|soc', read(zone/'type'), re.I):
            continue
        value = read(zone/'temp')
        if re.fullmatch(r'-?\d{1,6}', value):
            temps.append(int(value)/1000)
    mem = re.search(r'(?m)^MemTotal:\s+(\d+) kB', read(root/'proc/meminfo'))
    outputs = [read(p) for p in (sysfs/'drm').glob('card*-*/status')]
    flags = None
    pi = read(root/'proc/device-tree/model')
    tool = shutil.which('vcgencmd')
    if 'Raspberry Pi' in pi and tool:
        try:
            result = subprocess.run([tool, 'get_throttled'], timeout=3, capture_output=True, text=True, check=True)
            m = re.fullmatch(r'throttled=0x([a-fA-F0-9]{1,8})', result.stdout.strip())
            if m:
                flags = int(m[1], 16)
        except (OSError, subprocess.SubprocessError):
            pass
    model = re.match(r'Raspberry Pi (?:[0-9]+|Compute Module [0-9]+)(?: Model [AB]\+?)?', pi)
    return dict(schema=SCHEMA, measured=datetime.datetime.now(datetime.timezone.utc).isoformat(timespec='seconds'),
                machine=model[0] if model else 'Linux ' + platform.machine(),
                memoryGiB=round(int(mem[1])/1048576, 1) if mem else None,
                availableGiB=round(shutil.disk_usage(home or Path.home()).free/(1024**3), 1),
                cpuC=round(max(temps), 1) if temps else None, piFlags=flags,
                displays=outputs.count('connected') if outputs else None,
                usbVideo=len(devices) if (sysfs/'video4linux').is_dir() else None,
                browser=bool(browser()))


def court(url):
    if not url.isascii() or re.search(r'[\x00-\x20\x7f\\#%]', url):
        raise ValueError('Use an unescaped public court URL without a fragment.')
    u = urlsplit(url)
    if not u.hostname or not re.fullmatch(r'(?:[A-Za-z0-9.-]+|\[::1\])(?::[0-9]+)?', u.netloc) or u.port == 0:
        raise ValueError('A host name and optional port are required. Do not include credentials.')
    if u.scheme != 'https' and not (u.scheme == 'http' and u.hostname in ('localhost', '127.0.0.1', '::1')):
        raise ValueError('Use HTTPS for the game or HTTP on loopback for development.')
    if any(k not in ('v','unit') for k, v in parse_qsl(u.query,keep_blank_values=True,strict_parsing=True)):
        raise ValueError('Remove player links and other parameters.')
    if not re.fullmatch(r'(/[A-Za-z0-9_-]+)*/?(index\.html)?', u.path) or not (u.path.endswith(('/', '/index.html')) or u.path==''):
        raise ValueError('Use a folder URL ending in / or the public index.html.')
    return urlunsplit((u.scheme, u.netloc, u.path if u.path.endswith('index.html') else u.path+'index.html', 'v=23&unit=r23',''))


def command(exe, profile, url):
    return [exe, '--kiosk', '--no-first-run', '--no-default-browser-check', '--user-data-dir='+str(profile), court(url)]


def configure(base, home, url=None):
    target = base/'autostart/fourbag-r23.desktop'
    if target.is_symlink() or (target.exists() and not read(target).startswith(MARK)):
        raise ValueError('A different startup file already exists. Left unchanged.')
    if not url:
        target.unlink(missing_ok=True)
        return
    # Constant Exec line. The settings file is data, never a shell command.
    script = str(Path(__file__).resolve())
    if not re.fullmatch(r'[A-Za-z0-9_/ .+-]+', script):
        raise ValueError('Keep unit_host.py in a simple local path.')
    uri = court(url)
    home.mkdir(mode=0o700, parents=True, exist_ok=True)
    (home/'url').write_text(uri+'\n')
    target.parent.mkdir(parents=True,exist_ok=True)
    tmp = target.with_suffix('.new')
    with tmp.open('x') as stream:
        stream.write(MARK+'[Desktop Entry]\nType=Application\nName=Fourbag R23\nExec=/usr/bin/python3 "'+script+'" run\nTerminal=false\n')
    os.replace(tmp,target)


def supervise(args, attempts=4):
    stop = False
    proc = None
    def shutdown(*_):
        nonlocal stop
        stop = True
        if proc and proc.poll() is None:
            proc.terminate()
    old = {s:signal.signal(s,shutdown) for s in (signal.SIGINT,signal.SIGTERM)}
    try:
        for i in range(attempts):
            if stop:
                return 0
            proc = subprocess.Popen(args)
            code = proc.wait()
            if not code or stop:
                return 0
            if i+1 < attempts:
                time.sleep(2**(i+1))
        return 1
    finally:
        for s, handler in old.items():
            signal.signal(s,handler)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    subs = parser.add_subparsers(dest='action',required=True)
    report = subs.add_parser('report',help='Local hardware snapshot')
    report.add_argument('--output',type=Path)
    run = subs.add_parser('run',help='Open the unit in a dedicated browser profile')
    run.add_argument('--url')
    run.add_argument('--dry-run',action='store_true')
    subs.add_parser('enable',help='Opt in to desktop autostart').add_argument('--url',required=True)
    subs.add_parser('disable',help='Remove Fourbag desktop autostart')
    a = parser.parse_args()
    home = Path.home()/'.local/share/fourbag-r23'
    base = Path(os.environ.get('XDG_CONFIG_HOME') or Path.home()/'.config')
    if a.action == 'report':
        data = json.dumps(probe(),indent=2)+'\n'
        if a.output:
            with a.output.open('x') as f:
                f.write(data)
        else:
            print(data,end='')
        return 0
    if a.action=='run' and a.dry_run:
        print(json.dumps(command(browser() or 'chromium',home/'profile',a.url or read(home/'url'))))
        return 0
    if os.geteuid()==0:
        parser.error('Use the unprivileged game desktop account.')
    if a.action!='run':
        configure(base,home,getattr(a,'url',None))
        return 0
    exe=browser()
    if not exe or not (os.getenv('DISPLAY') or os.getenv('WAYLAND_DISPLAY')):
        parser.error('Start from a graphical session with Chromium installed.')
    args=command(exe,home/'profile',a.url or read(home/'url'))
    home.mkdir(mode=0o700, parents=True, exist_ok=True)
    with (home/'session.lock').open('a') as lock:
        try:
            fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        except BlockingIOError:
            parser.error('The game is already running.')
        return supervise(args)


if __name__=='__main__':
    try:
        sys.exit(main())
    except (OSError,ValueError) as error:
        print('Fourbag:', error, file=sys.stderr)
        sys.exit(2)
