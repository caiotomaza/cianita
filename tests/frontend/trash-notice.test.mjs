import test from 'node:test';
import assert from 'node:assert/strict';
import { createNoticeTimer, NOTICE_DURATION_MS } from '../../resources/js/features/vaults/transient-notice.ts';
import { mergeTrash, trashKey } from '../../resources/js/features/vaults/trash-list.ts';

test('aviso expira em 15 segundos; fechar cancela o callback', () => {
    const callbacks = new Map(); let serial = 0, dismissed = 0;
    const timer = createNoticeTimer((fn, ms) => { assert.equal(ms, 15000); callbacks.set(++serial, fn); return serial; }, id => callbacks.delete(id));
    assert.equal(NOTICE_DURATION_MS, 15000);
    timer.restart(() => dismissed++);
    callbacks.get(1)();
    assert.equal(dismissed, 1);
    timer.restart(() => dismissed++);
    const queued = callbacks.get(2);
    timer.clear(); queued();
    assert.equal(dismissed, 1);
});
test('aviso novo não é removido por callback do aviso anterior', () => {
    const callbacks = []; let first = 0, second = 0;
    const timer = createNoticeTimer(fn => callbacks.push(fn), () => {});
    timer.restart(() => first++); timer.restart(() => second++);
    callbacks[0](); callbacks[1]();
    assert.equal(first, 0); assert.equal(second, 1);
});
test('páginas da lixeira mantêm tipos distintos e não duplicam itens', () => {
    const vault = {kind:'vault',id:1,vault_id:1,title:'Cofre'};
    const folder = {kind:'folder',id:1,vault_id:1,title:'Pasta'};
    const file = {kind:'file',id:'a',vault_id:1,title:'Arquivo'};
    assert.notEqual(trashKey(vault), trashKey(folder));
    assert.deepEqual(mergeTrash([vault, folder], [folder,file]), [vault,folder,file]);
    assert.deepEqual(mergeTrash([file], [{...file,title:'Novo'}]), [{...file,title:'Novo'}]);
});
