import{u as r}from"./useSumTableColumn-D6jULTO9.js";import{u as a,w as c,du as i}from"./bundle.DEuXoIpD.js";/**
 * Invoice Ninja (https://invoiceninja.com).
 *
 * @link https://github.com/invoiceninja/invoiceninja source repository
 *
 * @copyright Copyright (c) 2022. Invoice Ninja LLC (https://invoiceninja.com)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */function b(){var s;const[t]=a(),o=c(),e=r();i();const n=[{column:"amount",id:"amount",label:t("amount"),format:(u,m)=>e(u,m)}],l=((s=o==null?void 0:o.table_footer_columns)==null?void 0:s.recurringInvoice)||[];return{footerColumns:n.filter(({id:u})=>l.includes(u)),allFooterColumns:n}}export{b as u};
