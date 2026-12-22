from playwright.sync_api import sync_playwright
from pathlib import Path
from http.server import ThreadingHTTPServer, SimpleHTTPRequestHandler
from threading import Thread
import json
server=ThreadingHTTPServer(('127.0.0.1',0),SimpleHTTPRequestHandler)
Thread(target=server.serve_forever,daemon=True).start()
base=f'http://127.0.0.1:{server.server_port}'
Path('review-preview').mkdir(exist_ok=True)
with sync_playwright() as p:
 browser=p.chromium.launch(args=['--no-sandbox'])
 for width,height in [(390,844),(1280,900)]:
  page=browser.new_page(viewport={'width':width,'height':height})
  errors=[];page.on('pageerror',lambda e: errors.append(str(e)))
  page.on('dialog',lambda d:d.accept())
  # Local preview does not contact the real site or database.
  page.route('**/*',lambda route:route.continue_() if route.request.url.startswith(base) else route.abort())
  page.goto(base+'/')
  assert page.locator('h1').count()==1
  assert page.locator('a[href="/mahale/gohardasht/"]').count()>0
  if width==390:
   page.locator('#menu-toggle').click()
   assert page.locator('#menu-toggle').get_attribute('aria-expanded')=='true'
   page.locator('#menu-toggle').click()
  assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
  page.screenshot(path=f'review-preview/home-{width}.png',full_page=True)
  for district in ['gohardasht','baghestan','jahanshahr']:
   page.goto(base+'/mahale/'+district+'/')
   assert page.locator('h1').count()==1
   assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
   page.screenshot(path=f'review-preview/{district}-{width}.png',full_page=True)
  for path,kind in [('/darkhast-melk/','darkhast'),('/sabt-file/','sabt')]:
   page.goto(base+path)
   page.evaluate("""kind => {state.deal='فروش';state.category='آپارتمان';document.querySelector('#f-phone').value='09123456789';document.querySelector(kind==='sabt'?'#f-name':'#f-family').value='آزمایش';if(kind==='sabt')document.querySelector('#f-area-m2').value='100';document.querySelector('#f-agree').checked=true;show(LAST);}""",kind)
   intercept=[]
   def on_route(route):
    body=route.request.post_data_json;intercept.append(body['code'])
    route.fulfill(status=503,content_type='application/json',body='{"ok":false}')
   page.route('**/api/submit',on_route)
   page.evaluate("kind=>kind==='sabt'?submit():runMatch()",kind)
   key='adak_sabt_v2' if kind=='sabt' else 'adak_req_v1'
   assert page.evaluate('(k)=>!!localStorage.getItem(k)',key)
   assert page.locator('#next').is_enabled()
   page.unroute('**/api/submit',on_route)
   page.reload()
   assert page.evaluate("document.querySelector('#f-phone').value")=='09123456789'
   page.evaluate("()=>{document.querySelector('#f-agree').checked=true;show(LAST);}")
   def on_success(route):
    body=route.request.post_data_json;intercept.append(body['code']);route.fulfill(status=201,content_type='application/json',body=json.dumps({'ok':True,'saved':True,'code':body['code']}))
   page.route('**/api/submit',on_success)
   page.evaluate("kind=>kind==='sabt'?submit():runMatch()",kind)
   assert intercept[0]==intercept[1]
   assert not page.evaluate('(k)=>!!localStorage.getItem(k)',key)
   page.unroute('**/api/submit',on_success)
   page.screenshot(path=f'review-preview/{kind}-{width}.png',full_page=True)
   print('PASS',width,kind,'failure/reload/retry/success')
  assert not errors,errors
  page.close()
 browser.close()
server.shutdown()
