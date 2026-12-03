"""HTTP integration checks. No SMTP credentials or real e-mail sending."""
import http.client
import pathlib
import re
import time
import unittest
import urllib.parse
import json

class FormTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        for attempt in range(50):
            try:
                c = http.client.HTTPConnection('127.0.0.1', 8080, timeout=5)
                c.request('GET', '/index.php')
                r = c.getresponse(); page = r.read().decode()
                if r.status != 200: raise RuntimeError(page)
                cls.cookie = r.getheader('Set-Cookie').split(';')[0]
                cls.token = re.search(r'name="csrf" value="([a-f0-9]+)"', page)[1]
                break
            except (OSError, RuntimeError):
                time.sleep(.1)
        else: raise RuntimeError('PHP server did not start')

    def request(self, method='POST', data=None, files=None):
        fields = dict(csrf=self.token, name='Test', phone='+420777123456', location='Prostejov', message='Test validation')
        if data: fields.update(data)
        if files is None:
            body=urllib.parse.urlencode(fields).encode(); content_type='application/x-www-form-urlencoded'
        else:
            boundary='sdkk-test-boundary'; parts=[]
            for k,v in fields.items():
                parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode())
            for name,content in files:
                parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="attachments[]"; filename="{name}"\r\nContent-Type: image/jpeg\r\n\r\n'.encode()+content+b'\r\n')
            parts.append(f'--{boundary}--\r\n'.encode());body=b''.join(parts);content_type='multipart/form-data; boundary='+boundary
        c=http.client.HTTPConnection('127.0.0.1',8080,timeout=10)
        c.request(method,'/send.php',body if method=='POST' else None,{'Cookie':self.cookie,'Accept':'application/json','Content-Type':content_type})
        r=c.getresponse(); payload=json.loads(r.read());c.close()
        self.assertFalse(payload['ok']);return r.status

    def test_method(self): self.assertEqual(self.request('GET'),405)
    def test_csrf(self): self.assertEqual(self.request(data={'csrf':'invalid'}),403)
    def test_honeypot(self): self.assertEqual(self.request(data={'website':'spam'}),422)
    def test_required(self): self.assertEqual(self.request(data={'name':''}),422)
    def test_phone(self): self.assertEqual(self.request(data={'phone':'not a phone'}),422)
    def test_nested_work(self): self.assertEqual(self.request(data={'work[0][x]':'invalid'}),422)
    def test_fake_image(self): self.assertEqual(self.request(files=[('fake.jpg',b'<?php echo "not an image";')]),422)
    def test_large_attachment(self): self.assertEqual(self.request(files=[('large.jpg',b'x'*(5*1024*1024+1))]),422)
    def test_too_many_attachments(self): self.assertEqual(self.request(files=[('fake.jpg',b'x')]*6),422)
    def test_valid_image_fails_safely_without_smtp(self):
        self.assertEqual(self.request(files=[('work.jpg',pathlib.Path('petr-4764.jpg').read_bytes())]),503)
    def test_valid_form_fails_safely_without_smtp(self): self.assertEqual(self.request(),503)

if __name__ == '__main__': unittest.main()
