import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const css = readFileSync(new URL('../../resources/css/tokens.css', import.meta.url), 'utf8');
const palettes = [...css.matchAll(/color-scheme: (dark|light);([^}]+)}/g)].map(([, scheme, block]) => ({
    scheme, values: Object.fromEntries([...block.matchAll(/--([a-z-]+):\s*(#[0-9a-fA-F]{6});/g)].map(([, name, value]) => [name, value])),
}));
function luminance(hex) {
    assert.match(hex, /^#[0-9a-f]{6}$/i);
    const [r, g, b] = hex.slice(1).match(/../g).map(value => parseInt(value, 16) / 255)
        .map(value => value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4);
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}
function ratio(a, b) {
    const x = luminance(a), y = luminance(b);
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
}

test('fórmula de contraste sRGB: extremos e cores idênticas', () => {
    assert.equal(ratio('#FFFFFF', '#000000'), 21);
    assert.equal(ratio('#FFFFFF', '#FFFFFF'), 1);
    assert.equal(ratio('#000000', '#FFFFFF'), 21);
});
test('paleta clara do sistema coincide com preferência explícita; todos os papéis existem', () => {
    assert.deepEqual(palettes.map(p => p.scheme), ['dark', 'light', 'light']);
    assert.deepEqual(palettes[1].values, palettes[2].values);
    assert.deepEqual(Object.keys(palettes[0].values), Object.keys(palettes[1].values));
});
test('contraste WCAG dos tokens efetivamente usados no CSS; sem arredondar antes do limite', () => {
    const surfaces = ['bg', 'panel', 'panel-alt', 'active', 'input'];
    for (const { scheme, values } of palettes.slice(0, 2)) {
        for (const fg of ['text', 'muted', 'accent', 'active-text', 'success', 'warning', 'error', 'border', 'focus']) {
            const min = ['border', 'focus'].includes(fg) ? 3 : 4.5;
            for (const bg of surfaces) assert.ok(ratio(values[fg], values[bg]) >= min, scheme + ': ' + fg + '/' + bg);
        }
        for (const bg of ['primary', 'primary-hover']) {
            assert.ok(ratio(values['primary-text'], values[bg]) >= 4.5);
            for (const surface of surfaces) assert.ok(ratio(values[bg], values[surface]) >= 3);
        }
    }
});

// Fundo semitransparente dos callouts: composição em sRGB (8% do tom).
test('contraste dos callouts nos temas claro e escuro', () => {
    const mix = (fg,bg) => '#' + [0,1,2].map(i=>Math.round(.08*parseInt(fg.slice(1+i*2,3+i*2),16)+.92*parseInt(bg.slice(1+i*2,3+i*2),16)).toString(16).padStart(2,'0')).join('');
    for (const {scheme,values} of palettes.slice(0,2)) for(const tone of ['accent','warning','error','success']) {
        const bg=mix(values[tone],values.bg);
        assert.ok(ratio(values[tone],bg)>=4.5, scheme+': '+tone);
        assert.ok(ratio(values.text,bg)>=4.5, scheme+': texto/'+tone);
    }
});

// A decisão r13 substitui os tamanhos por contexto, não apenas seus valores.
test('todos os controles usam um único tamanho SVG quadrado e traço local', () => {
    const cssFiles = ['tokens','foundation','refinement','auth-management','workspace','home-and-menus','personal-space','interaction-r6'];
    const all = cssFiles.map(name=>readFileSync(new URL('../../resources/css/'+name+'.css',import.meta.url),'utf8')).join('\n');
    assert.equal([...all.matchAll(/--icon-size:\s*1\.125rem;/g)].length,1);
    assert.doesNotMatch(all,/--icon-(?:dimension|xs|sm|md|lg|xl|empty)\b/);
    const component=readFileSync(new URL('../../resources/js/components/AppIcon.vue',import.meta.url),'utf8');
    assert.match(component,/viewBox="0 0 24 24" width="18" height="18"/);
    assert.match(component,/stroke="currentColor" stroke-width="2"/);
    assert.match(component,/preserveAspectRatio="xMidYMid meet"/);
});
