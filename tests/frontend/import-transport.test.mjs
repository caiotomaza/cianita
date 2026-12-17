import test from 'node:test';
import assert from 'node:assert/strict';
import { uploadImport } from '../../resources/js/features/vaults/import-transport.ts';
function setup() {
    const controller=new AbortController();const row={transfer:null,detail:'Enviando…'};
    const xhr={upload:{},headers:{},status:201,response:{data:{id:'note'}},account:'42',open(method,url){this.method=method;this.url=url;},setRequestHeader(k,v){this.headers[k]=v;},getResponseHeader(){return this.account;},send(form){this.form=form;},abort(){this.aborted=true;this.onabort();}};
    const context={accountId:'42',csrfToken:'synthetic-csrf',signal:controller.signal,failure:status=>Object.assign(new Error('HTTP '+status),{status}),createRequest:()=>xhr};
    const form=new FormData();form.append('file',new File(['synthetic'],'example.md'));
    return {controller,row,xhr,context,form};
}
test('multipart: usa CSRF/Idempotency-Key, bytes reais e não confirma ao fim do envio',async()=>{
    const {row,xhr,context,form}=setup();let done=false;
    const result=uploadImport('/api/vaults/1/import-entry',form,row,context,'test-key').then(x=>{done=true;return x;});
    assert.deepEqual(xhr.headers,{Accept:'application/json','X-CSRF-TOKEN':'synthetic-csrf','Idempotency-Key':'test-key'});assert.equal(xhr.form,form);
    xhr.upload.onprogress({lengthComputable:true,total:100,loaded:40});assert.equal(row.transfer,40);
    xhr.upload.onload();await Promise.resolve();assert.equal(row.transfer,null);assert.match(row.detail,/gravando/);assert.equal(done,false);
    xhr.onload();assert.deepEqual(await result,{data:{id:'note'}});
});
test('conta divergente, sessão inválida, 429 e resposta ausente não confirmam',async()=>{
    for (const [status,account,response,expected] of [[201,'43',{},401],[419,'42',{},401],[429,'42',{},429],[201,'42',null,undefined]]) {
        const {row,xhr,context,form}=setup();Object.assign(xhr,{status,account,response});
        const result=uploadImport('/api/vaults/import',form,row,context);xhr.onload();await assert.rejects(result,e=>e.status===expected);
    }
});
test('aborta na saída da página e não envia a URL fora do escopo',async()=>{
    const {controller,row,xhr,context,form}=setup();
    await assert.rejects(uploadImport('https://example.invalid/import',form,row,context),/Destino/);assert.equal(xhr.form,undefined);
    const result=uploadImport('/api/vaults/import',form,row,context);controller.abort();await assert.rejects(result,/não confirmada/);assert.equal(xhr.aborted,true);
    await assert.rejects(uploadImport('/api/vaults/import',form,row,context),/encerrada/);
});
