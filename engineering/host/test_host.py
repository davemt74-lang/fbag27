import unittest
from unittest.mock import patch,Mock
from tempfile import TemporaryDirectory
from pathlib import Path
import json
import unit_host as h


class Host(unittest.TestCase):
    def setUp(self):
        d=TemporaryDirectory()
        self.addCleanup(d.cleanup)
        self.r=Path(d.name)

    def file(self,name,data=''):
        p=self.r/name
        p.parent.mkdir(parents=True,exist_ok=True)
        p.write_text(data)
        return p

    def test_no_sensors(self):
        data=h.probe(self.r,self.r)
        for key in ('piFlags','cpuC','memoryGiB','usbVideo','displays'):
            self.assertIsNone(data[key])

    def test_pi_and_video(self):
        self.file('proc/device-tree/model','Raspberry Pi 5 Model B Rev 1.0\0')
        self.file('proc/meminfo','MemTotal:        8192000 kB\n')
        for i in range(3):
            parent='sys/bus/usb/devices/1-'+str(i//2)
            self.file(parent+'/idVendor','1234')
            self.file(parent+'/idProduct','1234')
            dev=self.file(parent+'/camera/serial','SECRET').parent
            node=self.file('sys/class/video4linux/video%d/index'%i).parent
            (node/'device').symlink_to(dev)
        self.file('sys/class/drm/card1-HDMI-A-1/status','connected')
        self.file('sys/class/drm/card1-HDMI-A-2/status','disconnected')
        self.file('sys/class/thermal/thermal_zone0/type','cpu-thermal')
        self.file('sys/class/thermal/thermal_zone0/temp','64800')
        with patch('unit_host.shutil.which',return_value='/bin/tool'), patch('unit_host.subprocess.run',return_value=Mock(stdout='throttled=0x10001\n')):
            data=h.probe(self.r,self.r)
        self.assertEqual([data[k] for k in ('cpuC','usbVideo','displays','piFlags','memoryGiB')],[64.8,2,1,65537,7.8])
        self.assertNotIn('SECRET',json.dumps(data))

    def test_court(self):
        for bad in ('http://game.example/','https://a@game.example','https://x/?invite=1','https://x/#watch','https://x/phone.html','https://x/../','https://x:65536/', 'https://x/\n--evil','https://x/a%2Fb/'):
            with self.assertRaises(ValueError):
                h.court(bad)
        for u in ('http://127.0.0.1:8080/test/', 'https://game.example/', 'http://[::1]:8900/'):
            self.assertEqual(h.court(u+'index.html?v=22.3'),u+'index.html?v=23&unit=r23')
            self.assertEqual(h.court(u),h.court(h.court(u)))
        self.assertEqual(h.command('chromium',self.r,u)[-1],h.court(u))

    def test_desktop(self):
        file=self.r/'autostart/fourbag-r23.desktop'
        h.configure(self.r,self.r,'https://example.org/')
        self.assertIn('unit_host.py" run', file.read_text())
        self.assertEqual(h.read(self.r/'url'),h.court('https://example.org/'))
        h.configure(self.r,self.r)
        self.assertFalse(file.exists())
        file.write_text('Other')
        with self.assertRaises(ValueError):
            h.configure(self.r,self.r)

    def test_crash(self):
        with patch('unit_host.subprocess.Popen') as run, patch('unit_host.time.sleep') as delay:
            run.return_value.wait.side_effect=[1,2,1,1,0]
            self.assertEqual(h.supervise(['demo']),1)
            self.assertEqual(delay.call_count,3)
            self.assertEqual(h.supervise(['demo']),0)
            self.assertEqual(run.call_count,5)

if __name__=='__main__': unittest.main()
