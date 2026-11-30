#!/usr/bin/env python3
"""Pruebas HTTP con MariaDB real. No afirman éxito si el servidor no está levantado."""
import json,os,sys,urllib.request,urllib.error,http.cookiejar,time,uuid
BASE=os.environ.get('TESLA_URL','http://localhost:8080')
cj=http.cookiejar.CookieJar();client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

def call(op,method='GET',payload=None,params=None,headers=None):
    from urllib.parse import urlencode
    url=BASE+'/api.php?'+urlencode({'op':op,**(params or {})})
    raw=json.dumps(payload).encode() if payload is not None else None
    h={'Content-Type':'application/json',**(headers or {})}
    try:
        with client.open(urllib.request.Request(url,data=raw,headers=h,method=method),timeout=15) as r:return r.status,json.loads(r.read())
    except urllib.error.HTTPError as e:return e.code,json.loads(e.read())

health=call('health');assert health[0]==200,health
print('OK health + MariaDB:',health[1]['database'])
_,d=call('departures');assert d,d
first=d[0];departure=first['id']
_,s=call('seats',params={'departure_id':departure});seat=next(x['number'] for x in s['seats'] if x['state']=='FREE')
import random
key=str(uuid.uuid4());payload={'departure_id':departure,'seat':seat,'passenger':'Persona de prueba','contact':'demo@example.test','method':'CASH'}
status,res=call('reserve','POST',payload,headers={'Idempotency-Key':key});assert status==201,(status,res)
assert res.get('access_token') and res.get('code'),res
print('OK reserva:',res['code'])
status,duplicate=call('reserve','POST',payload,headers={'Idempotency-Key':key});assert status==201 and duplicate.get('repeated'),(status,duplicate)
print('OK idempotencia')
status,collision=call('reserve','POST',dict(payload,contact='otra@example.test'),headers={'Idempotency-Key':key});assert status==409,(status,collision)
print('OK clave reutilizada rechazada')
status,full=call('reservation',params={'code':res['code'],'token':res['access_token']});assert status==200 and full['status']=='PENDING',full
print('OK consulta privada')
status,occupied=call('reserve','POST',dict(payload,passenger='Otra persona'),headers={'Idempotency-Key':str(uuid.uuid4())});assert status==409,(status,occupied)
print('OK no doble reserva')
status,cancel=call('cancel','POST',{'code':res['code'],'token':res['access_token']});assert status==200 and cancel['status']=='CANCELLED',cancel
print('OK cancelación')
admin_name=os.environ.get('TESLA_TEST_ADMIN_USER');admin_password=os.environ.get('TESLA_TEST_ADMIN_PASSWORD')
if not admin_name or not admin_password:
 print('SKIP pruebas autenticadas (definir TESLA_TEST_ADMIN_USER y TESLA_TEST_ADMIN_PASSWORD)')
 print('PRUEBAS BÁSICAS SUPERADAS');sys.exit(0)
status,session=call('login','POST',{'username':admin_name,'password':admin_password});assert status==200,(status,session)
csrf=session['csrf'];print('OK autenticación')
status,sale=call('sell','POST',{'departure_id':departure,'seat':seat,'passenger':'Venta de prueba','contact':'demo@example.test','method':'CASH','reference':'PRUEBA-'+uuid.uuid4().hex[:10],'verified':True},headers={'X-CSRF-Token':csrf,'Idempotency-Key':str(uuid.uuid4())});assert status==201 and sale['ticket_url'],(status,sale)
print('OK venta directa + boleto',sale['ticket_code'])
status,verify=call('verify_ticket',params={'code':sale['ticket_code'],'token':sale['ticket_token']});assert status==200 and not verify['used'],(status,verify)
print('OK verificación QR')
status,used=call('use_ticket','POST',{'code':sale['ticket_code'],'token':sale['ticket_token']},headers={'X-CSRF-Token':csrf});assert status==200,(status,used)
status,again=call('use_ticket','POST',{'code':sale['ticket_code'],'token':sale['ticket_token']},headers={'X-CSRF-Token':csrf});assert status==409,(status,again)
print('OK boleto de único uso')
print('TODAS LAS PRUEBAS SUPERADAS EN',BASE)
