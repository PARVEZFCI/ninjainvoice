import{cL as v,c7 as h,t as _,bq as i,c8 as p,c9 as C,ca as y}from"./bundle.DEuXoIpD.js";/**
 * Invoice Ninja (https://invoiceninja.com).
 *
 * @link https://github.com/invoiceninja/invoiceninja source repository
 *
 * @copyright Copyright (c) 2022. Invoice Ninja LLC (https://invoiceninja.com)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */function I(){const d=v(),o=h(),l=_();return async u=>{const r=await d.find(u);return o(r.currency_id||l.settings.currency_id)}}/**
 * Invoice Ninja (https://invoiceninja.com).
 *
 * @link https://github.com/invoiceninja/invoiceninja source repository
 *
 * @copyright Copyright (c) 2022. Invoice Ninja LLC (https://invoiceninja.com)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */function w({purchaseOrder:d,setPurchaseOrder:o,setInvoiceSum:l}){const u=I(),r=(n,e)=>{o(t=>t&&{...t,[n]:e})};return{handleChange:r,handleInvitationChange:(n,e,t)=>{let c=[...n.invitations];const a=(c==null?void 0:c.find(s=>s.vendor_contact_id===e))||-1;if(a!==-1&&t===!1&&(c=c.filter(s=>s.vendor_contact_id!==e)),a===-1){const s={vendor_contact_id:"",client_contact_id:""};s.vendor_contact_id=e,c.push(s)}r("invitations",c)},calculateInvoiceSum:async n=>{const e=await u(n.vendor_id),t=n.uses_inclusive_taxes?new C(n,e).build():new y(n,e).build();return l&&l(t),t.invoice},handleLineItemChange:(n,e,t)=>{const c=i.cloneDeep(n);i.set(c,`line_items.${e}`,t),o(c)},handleLineItemPropertyChange:(n,e,t,c)=>{const a=i.cloneDeep(n);a.line_items[c][e]!==t&&(i.set(a,`line_items.${c}.${e}`,t),o(a))},handleCreateLineItem:n=>{const e=i.cloneDeep(n);e.line_items.push({...p(),quantity:1}),o(e)},handleDeleteLineItem:(n,e)=>{const t=i.cloneDeep(n);t.line_items.splice(e,1),o(t)},handleProductChange:(n,e,t)=>{if(!n)return;const c=i.cloneDeep(n);i.set(c,`line_items.${e}`,t),o(c)}}}export{w as u};
