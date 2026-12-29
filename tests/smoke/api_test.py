"""Run against a fresh disposable local database, never production."""
import json
import os
import urllib.request
import urllib.error
import sys

base = os.environ.get("STOCKDESK_TEST_URL", "http://127.0.0.1:8178").rstrip("/")
def req(path, data=None):
    payload = None if data is None else json.dumps(data).encode()
    request = urllib.request.Request(base+path, data=payload, headers={"Accept":"application/json","Content-Type":"application/json"})
    try:
        with urllib.request.urlopen(request) as response: return response.status, json.loads(response.read())
    except urllib.error.HTTPError as response: return response.code, json.loads(response.read())

code, old = req('/api/snapshot')
assert code==200 and old['currency']=='MAD' and len(old['products'])>=2, old
print("PASS GET /api/snapshot: live products and summary")
p1,p2=old['products'][:2]
def qty(s,id): return next(p['stock'] for p in s['products'] if p['id']==id)
def rejects(body, label):
    status,data=req('/api/orders',body)
    assert status==422, (label,status,data)
    print('PASS 422 '+label)

rejects({"customer_label":"Demo test","items":[{"product_id":p1['id'],"quantity":0}]},"reject invalid quantity")
rejects({"customer_label":"Demo test","items":[{"product_id":999999,"quantity":1}]},"reject unknown product")
rejects({"customer_label":"Demo test","items":[{"product_id":p1['id'],"quantity":1},{"product_id":p1['id'],"quantity":1}]},"reject duplicate product")
rejects({"customer_label":"Demo test","items":[{"product_id":p1['id'],"quantity":1},{"product_id":p2['id'],"quantity":1,"unit_price_cents":1}]},"reject price override")

# Use a low-stock item so a valid first item is decremented before failure:
low=next(p for p in old['products'] if 0<=p['stock']<20 and p['id']>p1['id'])
rejects({"customer_label":"Demo test","items":[{"product_id":p1['id'],"quantity":1},{"product_id":low['id'],"quantity":low['stock']+1}]},"reject insufficient stock")
_,check=req('/api/snapshot')
assert qty(check,p1['id'])==qty(old,p1['id']) and check['summary']['draft_orders']==old['summary']['draft_orders'], check
print("PASS transaction rollback: earlier stock and order count unchanged")
code, created=req('/api/orders',{"customer_label":"Demo test","items":[{"product_id":p1['id'],"quantity":2},{"product_id":p2['id'],"quantity":1}]})
assert code==201 and created['order']['total_cents']==p1['price_cents']*2+p2['price_cents'], created
assert created['order']['status']=='draft'
_,new=req('/api/snapshot')
assert qty(new,p1['id'])==qty(old,p1['id'])-2 and qty(new,p2['id'])==qty(old,p2['id'])-1
assert new['summary']['draft_orders']==old['summary']['draft_orders']+1
assert new['summary']['draft_total_cents']==old['summary']['draft_total_cents']+created['order']['total_cents']
assert any(o['id']==created['order']['id'] and o['item_count']==3 for o in new['orders'])
print("PASS 201 valid draft: server-side prices, persisted order, synchronized stock and summary")
print("ALL API SMOKE TESTS PASSED")
