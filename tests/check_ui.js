#!/usr/bin/env node
'use strict';
const fs=require('node:fs'),assert=require('node:assert/strict'),vm=require('node:vm');
const app=fs.readFileSync('public/assets/app.js','utf8');
const page=fs.readFileSync('public/index.php','utf8');
const css=fs.readFileSync('public/assets/informe-responsive.css','utf8');
new vm.Script(app,{filename:'app.js'});
for(const id of ['searchOrigin','searchDestination','bookingMethod','bookingPaymentHelp','bookingOutcome','lookupOutcome','reportResult']){
  assert(page.includes('id="'+id+'"'),'Falta elemento '+id);
}
assert(page.includes('class="hero-bus"')&&page.includes('Tu próximo viaje comienza'),'La portada TESLA no debe cambiar');
assert(page.includes('id="menuToggle"'),'El menu movil debe mantenerse');
for(const mark of ['function updateCountdowns','function qrInstructions','function updateDestinationOptions','function exportReportCSV','downloadReportCSV','data-expiry']){
  assert(app.includes(mark),'Falta funcionalidad '+mark);
}
assert(css.includes('.payment-qr-container')&&css.includes('@media(max-width:520px)'),'Faltan estilos moviles');
console.log('Contrato UI TESLA: OK (portada conservada, QR, reservas, reportes y movil)');
