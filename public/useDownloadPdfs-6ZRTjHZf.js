import{ay as a,aB as n,r as o,e as u}from"./bundle.DEuXoIpD.js";/**
 * Invoice Ninja (https://invoiceninja.com).
 *
 * @link https://github.com/invoiceninja/invoiceninja source repository
 *
 * @copyright Copyright (c) 2022. Invoice Ninja LLC (https://invoiceninja.com)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */function r({entity:e}){const t=a();return s=>{s.length&&(n.processing(),t.fetchQuery([`/api/v1/${e}s/bulk`],()=>o("POST",u(`/api/v1/${e}s/bulk`),{action:"bulk_download",ids:s}).then(()=>n.success("downloaded_entities"))))}}export{r as u};
