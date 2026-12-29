'use strict';
const $ = id => document.getElementById(id);
const number = new Intl.NumberFormat('en-MA');
const money = cents => new Intl.NumberFormat('en-MA',{style:'currency',currency:'MAD',currencyDisplay:'code',minimumFractionDigits:2}).format(cents/100);
let snapshot = null;
let rowId = 0;
let busy = false;
const create = (tag,text,cls) => {const node=document.createElement(tag); if(text !== undefined)node.textContent=text;if(cls)node.className=cls;return node;};
function setFeedback(message, kind=''){ $('feedback').textContent=message; $('feedback').className=kind; }
function metric(id,num){ $(id).textContent=number.format(num); }
async function load(){
  try{
    const response=await fetch('/api/snapshot',{headers:{Accept:'application/json'},cache:'no-store'});
    if(!response.ok)throw Error('Snapshot unavailable.');
    snapshot=await response.json();
    $('connection').textContent='';
    $('connection').append(create('span',undefined,'dot'),document.createTextNode('Database connected'));
    $('connection').className='status';
    metric('product-count',snapshot.summary.products);metric('unit-count',snapshot.summary.units);metric('low-count',snapshot.summary.low_stock);
    $('order-value').textContent=money(snapshot.summary.draft_total_cents);
    $('order-count').textContent=`${snapshot.summary.draft_orders} record${snapshot.summary.draft_orders===1?"":"s"}`;
    renderProducts();renderOrders();if(!$('lines').children.length)addLine();else refreshOptions();
    syncTotal();
  }catch(e){
    $('connection').textContent='Database unavailable';$('connection').className='status error';
    setFeedback('Start the local Laravel server and migrate the demo database.','error');$('submit').disabled=true;
    throw e;
  }
}
function renderProducts(){
  const term=$('search').value.toLowerCase().trim(), tbody=$('products');tbody.replaceChildren();
  for(const p of snapshot.products.filter(p=>(p.name+' '+p.sku+' '+p.category).toLowerCase().includes(term))){
    const row=create('tr'), desc=create('td');
    desc.append(create('strong',p.name),create('small',p.sku+' · '+p.category));
    const qty=create('td'), pill=create('span',number.format(p.stock)+' units','stock-pill'+(p.stock===0?' zero':p.stock<=5?' low':''));
    qty.append(pill);row.append(desc,create('td',money(p.price_cents),'money'),qty);tbody.append(row);
  }
  if(!tbody.children.length){const row=create('tr'), cell=create('td','No matching products.','empty');cell.colSpan=3;row.append(cell);tbody.append(row);}
}
function renderOrders(){
  const tbody=$('order-history');tbody.replaceChildren();
  for(const o of snapshot.orders){
    const row=create('tr'), ref=create('td','SD-'+String(o.id).padStart(4,'0'));
    ref.append(create('small',String(o.created_at).slice(0,10)));
    const status=create('td');status.append(create('span','Draft','stock-pill'));
    row.append(ref,create('td',o.customer_label),create('td',number.format(o.item_count)),create('td',money(o.total_cents),'money'),status);tbody.append(row);
  }
  if(!tbody.children.length){const row=create('tr'),cell=create('td','No drafts yet. Create a demo order to see a persistent SQL record.','empty');cell.colSpan=5;row.append(cell);tbody.append(row);}
}
function refreshOptions(){
  const selects=[...document.querySelectorAll('.line select')];
  const used=new Set(selects.map(el=>el.value).filter(Boolean));
  selects.forEach(el=>{
    const current=el.value;el.replaceChildren(create('option','Choose product'));el.options[0].value='';
    snapshot.products.forEach(p=>{
      const opt=create('option',p.name+` (${p.stock})`);opt.value=String(p.id);
      opt.disabled=p.stock===0 || (used.has(opt.value)&&opt.value!==current);
      el.append(opt);
    });
    el.value=current;
  });
}
function addLine(){
  if(!snapshot||$('lines').children.length>=6)return;
  const n=++rowId, row=create('div',undefined,'line');
  const label=create('label','Product');label.htmlFor='product-'+n;
  const sel=create('select');sel.id='product-'+n;sel.required=true;
  label.append(sel);
  const qlabel=create('label','Qty');qlabel.htmlFor='qty-'+n;
  const qty=create('input');qty.id='qty-'+n;qty.type='number';qty.min=1;qty.max=20;qty.value=1;qty.required=true;qlabel.append(qty);
  const rm=create('button','×','remove');rm.type='button';rm.setAttribute('aria-label','Remove product row '+n);rm.addEventListener('click',()=>{row.remove();if(!$('lines').children.length)addLine();refreshOptions();syncTotal();});
  sel.addEventListener('change',()=>{refreshOptions();syncTotal();});qty.addEventListener('input',syncTotal);
  row.append(label,qlabel,rm);$('lines').append(row);refreshOptions();syncTotal();
}
function selectedLines(){return [...document.querySelectorAll('.line')].map(row=>({product_id:Number(row.querySelector('select').value),quantity:Number(row.querySelector('input').value)}));}
function syncTotal(){
  if(!snapshot)return;
  let total=0,valid=true;const items=selectedLines(),seen=new Set();
  for(const item of items){
    const product=snapshot.products.find(p=>p.id===item.product_id);
    if(!product||!Number.isInteger(item.quantity)||item.quantity<1||item.quantity>20||item.quantity>product.stock||seen.has(item.product_id)){valid=false;continue;}
    seen.add(item.product_id);total+=product.price_cents*item.quantity;
  }
  $('estimated-total').textContent=money(total);$('submit').disabled=busy||!valid;
  $('add-line').disabled=busy||$('lines').children.length>=Math.min(6,snapshot.products.filter(p=>p.stock>0).length);
}
$('search').addEventListener('input',()=>{if(snapshot)renderProducts();});
$('add-line').addEventListener('click',addLine);
$('order-form').addEventListener('submit',async event=>{
  event.preventDefault();if(busy||$('submit').disabled)return;
  busy=true;syncTotal();setFeedback('Saving draft to the database…');
  try{
    const response=await fetch('/api/orders',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify({customer_label:$('customer').value.trim(),items:selectedLines()})});
    const data=await response.json();
    if(response.status!==201)throw Error(Object.values(data.errors||{}).flat().join(' ')||data.message||'Draft could not be saved.');
    const ref='SD-'+String(data.order.id).padStart(4,'0');
    $('lines').replaceChildren();await load();
    setFeedback(ref+' saved. The database stock has been updated.','success');
  }catch(e){setFeedback(e.message||'Could not update inventory.','error');}
  finally{busy=false;syncTotal();}
});
load().catch(()=>{});
