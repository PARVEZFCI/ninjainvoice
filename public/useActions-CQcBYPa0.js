import{ay as j,az as k,aA as C,aB as x,r as b,e as m,$ as A,u as f,bu as B,bY as _,gi as w,aj as E,p as S,j as s,aI as d,af as l,as as T,aP as I,aK as M,aM as u,aN as p,a_ as P,a$ as $,b0 as O,i as R}from"./bundle.DEuXoIpD.js";/**
 * Invoice Ninja (https://invoiceninja.com).
 *
 * @link https://github.com/invoiceninja/invoiceninja source repository
 *
 * @copyright Copyright (c) 2022. Invoice Ninja LLC (https://invoiceninja.com)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */function D(){const o=j(),t=k(C);return async(a,i)=>(x.processing(),b("POST",m("/api/v1/designs/bulk"),{action:i,ids:a}).then(()=>{x.success(`${i}d_design`),A(["designs"]),t&&o.invalidateQueries([t])}))}/**
 * Invoice Ninja (https://invoiceninja.com).
 *
 * @link https://github.com/invoiceninja/invoiceninja source repository
 *
 * @copyright Copyright (c) 2022. Invoice Ninja LLC (https://invoiceninja.com)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */function L(){const[o]=f();return t=>{const a=()=>{if(t){const i=new Blob([JSON.stringify(t.design)],{type:"text/plain"}),r=URL.createObjectURL(i),n=document.createElement("a");n.download=`${t.name}_${o("export").toLowerCase()}`,n.href=r,n.target="_blank",document.body.appendChild(n),n.click(),document.body.removeChild(n)}};if(!navigator.clipboard)return a();t&&navigator.clipboard.writeText(JSON.stringify(t.design)).then(()=>x.success(B("copied_to_clipboard",{value:o("design").toLowerCase()}))).catch(()=>a())}}function F({withoutExportAction:o=!1}={}){const[t]=f(),{id:a}=_(),i=w(),r=D(),n=E(),g=L(),[c,h]=S.useState(!1),v=e=>{c||(x.processing(),h(!0),b("POST",m("/api/v1/designs/bulk"),{ids:[e.id],action:"clone"}).then(y=>{x.success("design_cloned"),i(["designs"]),n(R("/settings/invoice_design/custom_designs/:id/edit",{id:y.data.data.id}))}).finally(()=>h(!1)))};return[e=>s.jsx(d,{onClick:()=>v(e),icon:s.jsx(l,{element:T}),disabled:c,children:t("clone")}),e=>!o&&s.jsx(d,{onClick:()=>g(e),icon:s.jsx(l,{element:I}),disabled:c,children:t("export")}),()=>!!a&&s.jsx(M,{withoutPadding:!0}),e=>!!(a&&u(e)===p.Active)&&s.jsx(d,{onClick:()=>r([e.id],"archive"),icon:s.jsx(l,{element:P}),disabled:c,children:t("archive")}),e=>!!(a&&(u(e)===p.Archived||u(e)===p.Deleted))&&s.jsx(d,{onClick:()=>r([e.id],"restore"),icon:s.jsx(l,{element:$}),disabled:c,children:t("restore")}),e=>!!(a&&(u(e)===p.Active||u(e)===p.Archived))&&s.jsx(d,{onClick:()=>r([e.id],"delete"),icon:s.jsx(l,{element:O}),disabled:c,children:t("delete")})]}export{F as u};
