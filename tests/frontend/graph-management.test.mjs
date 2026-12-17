import test from 'node:test';
import assert from 'node:assert/strict';
import {layoutGraph,graphFrame} from '../../resources/js/features/workspace/note-graph.ts';
import {managementUrl} from '../../resources/js/features/workspace/management-dialog.ts';
const base='http://localhost:8080/';
test('grafo determinístico, coordenadas finitas e arestas exclusivamente entre notas recebidas',()=>{
 const data={available:true,nodes:[{id:'a',title:'A'},{id:'b',title:'B'},{id:'c',title:'C'}],edges:[{source:'a',target:'b'},{source:'a',target:'private'},{source:'a',target:'a'},{source:'a',target:'b'}]};
 const result=layoutGraph(data); assert.deepEqual(result,layoutGraph(data)); assert.equal(result.nodes.length,3);assert.deepEqual(result.edges,[{source:'a',target:'b'}]);assert.deepEqual(result.nodes.map(n=>n.degree),[1,1,0]);assert.ok(result.nodes.every(n=>Number.isFinite(n.x)&&Number.isFinite(n.y)&&n.x>=45&&n.x<=955&&n.y>=45&&n.y<=655));
});
test('grafo indisponível não produz topologia',()=>{assert.deepEqual(layoutGraph({available:false,nodes:[{id:'x',title:'X'}],edges:[]}),{nodes:[],edges:[]});});
for(const count of [65,282,1000,10000]) test('grafo grande preserva '+count+' nós e conexões autorizadas',()=>{
 const nodes=Array.from({length:count},(_,i)=>({id:String(i),title:'Nota '+i}));
 const edges=nodes.slice(1).map((n,i)=>({source:String(i),target:n.id}));
 const data={available:true,nodes,edges:[...edges,{source:'0',target:'private'},{source:'0',target:'0'},edges[0]]};
 const result=layoutGraph(data);assert.equal(result.nodes.length,count);assert.deepEqual(result.edges,edges);
 assert.equal(new Set(result.nodes.map(n=>`${n.x},${n.y}`)).size,count);
 const frame=graphFrame(result.nodes);assert.ok(frame.scale>0 && frame.scale<=1);
 assert.ok(result.nodes.every(n=>Number.isFinite(n.x)&&Number.isFinite(n.y)&&Math.abs(n.x-frame.x)<500/frame.scale&&Math.abs(n.y-frame.y)<350/frame.scale));
 assert.deepEqual(layoutGraph(data),result);
});
test('diálogo permite navegação e mutações somente na mesma família',()=>{
 assert.ok(managementUrl('/groups/123',base,'groups'));assert.ok(managementUrl('/groups/123/actions/invite',base,'groups',true));assert.ok(managementUrl('/admin/accounts?page=2',base,'accounts'));assert.ok(managementUrl('/admin/accounts/7/deactivate',base,'accounts',true));assert.ok(managementUrl('/vaults/3/sharing/legacy/7/revoke',base,'3',true));assert.ok(managementUrl('/vaults/3/sharing?folder_id=5',base,'3'));
 for(const [path,scope] of [['https://example.org/groups','groups'],['//evil.test/groups','groups'],['/admin/accounts','groups'],['/logout','accounts'],['/vaults/4/sharing','3'],['/groups/123/actions/transfer','groups'],['javascript:alert(1)','groups'],['/groups#x','groups']])assert.equal(managementUrl(path,base,scope),null,path);
});
