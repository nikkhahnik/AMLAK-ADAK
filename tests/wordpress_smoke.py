import json, re, urllib.request, urllib.error, sys
from base64 import b64decode
base='http://127.0.0.1:8081'
page_id=sys.argv[1]
html=urllib.request.urlopen(base+'/?page_id='+page_id, timeout=20).read().decode()
boot=re.search(r'window\.ADAK_FORM=(\{.*?\});</script>',html)
assert boot, 'missing nonce from actual theme form'
cfg=json.loads(boot.group(1))
def send(payload):
 request=urllib.request.Request(cfg['url'],data=json.dumps(payload).encode(),headers={'Content-Type':'application/json'},method='POST')
 try:
  with urllib.request.urlopen(request,timeout=30) as f:return f.status,json.load(f)
 except urllib.error.HTTPError as e:return e.code,json.load(e)
data={'code':'ADK-'+'a'*32,'kind':'sabt','agree':True,'nonce':cfg['nonce'],'name':'Fixture','phone':'09123456789','deal':'فروش','category':'آپارتمان','areaM2':'100','photos':['UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoQABAAAUAmJaQAA3AA/vz0AAA=']}
status,body=send(data)
assert status==201 and body['saved'] and body['code']==data['code'],(status,body)
status,body=send(data)
assert status==200 and body['duplicate'],(status,body)
assert send(dict(data,desc='changed'))[0]==409
assert send(dict(data,nonce='invalid'))[0]==403
assert send(dict(data,code='ADK-'+'c'*32,photos=['invalid']))[0]==400
request=dict(data,kind='darkhast',code='ADK-'+'b'*32,family='Fixture',photos=[])
status,body=send(request)
assert status==201 and body['saved'],(status,body)
print('WordPress HTTP smoke: two real DB inserts, private WebP, retry, conflict, invalid nonce and photo.')
