import{u as k,aj as p,aD as j,cs as h,M as x,ak as y,j as i,aI as t,af as s,as as f,g2 as A,aK as C,aM as a,aN as o,a_ as _,a$ as b,b0 as D,bq as I,c8 as g}from"./bundle.DEuXoIpD.js";import{b as E,A as d}from"./transactions-BeVM1nip.js";/**
 * Invoice Ninja (https://invoiceninja.com).
 *
 * @link https://github.com/invoiceninja/invoiceninja source repository
 *
 * @copyright Copyright (c) 2022. Invoice Ninja LLC (https://invoiceninja.com)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */function S(){return n=>n.includes("\\n ")?n.replace("\\n",""):n.includes("\\n")?n.replace("\\n"," "):n}function q(){const[n]=k(),c=E(),u=p(),{isEditPage:l}=j({entity:"transaction"}),{data:r}=h(),m=x(y),v=e=>{r&&(m(I.cloneDeep({...r,line_items:[{...g(),notes:e.description,cost:e.amount,product_key:e.date,quantity:1}]})),u("/invoices/create?action=invoice_transaction"))};return[e=>e.base_type===d.Credit&&i.jsx(t,{onClick:()=>v(e),icon:i.jsx(s,{element:f}),children:n("create_invoice")}),e=>e.payment_id&&i.jsx(t,{onClick:()=>c([e.id],"unlink"),icon:i.jsx(s,{element:A}),children:n("unlink")}),e=>!!((e.payment_id||e.base_type===d.Credit)&&l)&&i.jsx(C,{withoutPadding:!0}),e=>a(e)===o.Active&&l&&i.jsx(t,{onClick:()=>c([e.id],"archive"),icon:i.jsx(s,{element:_}),children:n("archive")}),e=>(a(e)===o.Archived||a(e)===o.Deleted)&&l&&i.jsx(t,{onClick:()=>c([e.id],"restore"),icon:i.jsx(s,{element:b}),children:n("restore")}),e=>(a(e)===o.Active||a(e)===o.Archived)&&l&&i.jsx(t,{onClick:()=>c([e.id],"delete"),icon:i.jsx(s,{element:D}),children:n("delete")})]}export{q as a,S as u};
