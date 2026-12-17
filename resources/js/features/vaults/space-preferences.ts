import { isVisibleVault, type Vault } from './vault-access.ts';

export type SpaceSection = 'personal' | 'shared' | 'recent' | 'starred' | 'trash' | 'storage';
export type SpacePreferences = { layout: 'list' | 'grid'; starred: number[]; recent: {id:number; at:number}[] };
const validId = (id: unknown): id is number => typeof id === 'number' && Number.isSafeInteger(id) && id > 0;
const keyFor = (id: string) => /^[1-9][0-9]*$/.test(id) ? 'cianita.space.v1.' + id : null;
export function normalizeSpacePreferences(value: unknown): SpacePreferences {
    const obj = value && typeof value === 'object' ? value as Partial<SpacePreferences> : {};
    const recent = Array.isArray(obj.recent) ? obj.recent.filter((entry): entry is {id:number; at:number} => !!entry && validId(entry.id) && Number.isSafeInteger(entry.at) && entry.at > 0) : [];
    const unique = new Map<number, number>();
    for (const item of recent) unique.set(item.id, Math.max(unique.get(item.id) ?? 0,item.at));
    return { layout: obj.layout === 'grid' ? 'grid' : 'list', starred: Array.isArray(obj.starred) ? [...new Set(obj.starred.filter(validId))].slice(0,256) : [], recent:[...unique].map(([id,at])=>({id,at})).sort((a,b)=>b.at-a.at).slice(0,100) };
}
export function readSpacePreferences(account: string): SpacePreferences {
    try { const key=keyFor(account); return normalizeSpacePreferences(key ? JSON.parse(localStorage.getItem(key) ?? '{}') : {}); }
    catch { return normalizeSpacePreferences(null); }
}
export function writeSpacePreferences(account:string, value:SpacePreferences):void {
    try {const key=keyFor(account); if(key) localStorage.setItem(key,JSON.stringify(normalizeSpacePreferences(value)));} catch { /* Preferência efêmera se o armazenamento local estiver indisponível. */ }
}
export function toggleStar(value:SpacePreferences,id:number):SpacePreferences {
    return normalizeSpacePreferences({...value,starred:value.starred.includes(id)?value.starred.filter(x=>x!==id):[id,...value.starred]});
}
export function recordVisit(value:SpacePreferences,id:number,at:number):SpacePreferences {
    return normalizeSpacePreferences({...value,recent:[{id,at},...value.recent.filter(x=>x.id!==id)]});
}
// IDs do navegador não concedem acesso, nem restauram nomes antigos. Somente respostas atuais autorizadas são renderizadas.
export function filterSpaceVaults(vaults:Vault[],section:SpaceSection,prefs:SpacePreferences,query:string,order:'name'|'recent'):Vault[] {
    const recent=new Map(prefs.recent.map(x=>[x.id,x.at]));
    const term=query.trim().toLocaleLowerCase('pt-BR');
    return vaults.filter(v=>isVisibleVault(v) && v.name.toLocaleLowerCase('pt-BR').includes(term) && (section==='personal'?v.access_origin==='owned':section==='shared'?v.access_origin!=='owned':section==='recent'?recent.has(v.id):section==='starred'?prefs.starred.includes(v.id):false))
        .sort((a,b)=>(section==='recent'||order==='recent'?(recent.get(b.id)??0)-(recent.get(a.id)??0):0)||a.name.localeCompare(b.name,'pt-BR'));
}
