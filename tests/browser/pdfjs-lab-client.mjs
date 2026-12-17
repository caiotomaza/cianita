// Executado somente na página sintética do laboratório; não importar no app.
import { getDocument, GlobalWorkerOptions, AnnotationMode, version } from '/build/pdf.mjs';

GlobalWorkerOptions.workerSrc = '/build/pdf.worker.mjs';
let stage = 'version';
const extracted = Object.create(null);
const check = value => { if (!value) throw new Error('assertion'); };
async function load(name) {
    const response = await fetch('/fixtures/' + name + '.pdf', { cache: 'no-store', credentials: 'omit' });
    check(response.ok);
    const bytes = new Uint8Array(await response.arrayBuffer());
    check(bytes.length > 0 && bytes.length <= (name === 'converted' ? 4 * 1024 * 1024 : 16384));
    return getDocument({
        data: bytes, enableXfa: false, useWasm: false, useSystemFonts: false,
        disableFontFace: true, useWorkerFetch: false, stopAtErrors: true,
        maxImageSize: 65536, canvasMaxAreaInBytes: 262144,
        standardFontDataUrl: '/standard_fonts/',
    });
}
async function rendered(name, expectText, scale) {
    const task = await load(name);
    try {
        const doc = await task.promise;
        check(doc.numPages === 1);
        const page = await doc.getPage(1);
        const viewport = page.getViewport({ scale });
        check(viewport.width > 0 && viewport.height > 0 && viewport.width * viewport.height <= (name === 'converted' ? 1048576 : 65536));
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        await page.render({ canvas, viewport, annotationMode: AnnotationMode.DISABLE }).promise;
        const pixels = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
        check(pixels.some((value, i) => i % 4 !== 3 && value < 240));
        const result = await page.getTextContent();
        const text = result.items.filter(item => typeof item.str === 'string').map(item => item.str).join(' ');
        check(name === 'converted' ? ['Cianita DOCX', 'Tabela A', 'Tabela B'].every(value => text.includes(value)) : expectText ? text.includes('Cianita probe') : text.trim() === '');
        check(new TextEncoder().encode(text).length <= 65535);
        extracted[name] = [text];
        // Sem annotation layer, scripting manager, formulário ou links ativos.
        check(document.querySelectorAll('a, iframe, object, embed, form').length === 0);
        canvas.width = 0;
        canvas.height = 0;
        page.cleanup();
    } finally {
        await task.destroy();
    }
}
async function rejected(name, expected) {
    const task = await load(name);
    try {
        let failure = null;
        try { await task.promise; } catch (error) { failure = error.name; }
        check(failure === expected);
    } finally {
        await task.destroy();
    }
}
try {
    check(version === document.body.dataset.version);
    stage = 'normal';
    await rendered('normal', true, 1);
    stage = 'zoom';
    await rendered('normal', true, 2);
    stage = 'scanned';
    await rendered('scanned', false, 1);
    stage = 'active';
    await rendered('active', true, 1);
    stage = 'encrypted';
    await rejected('encrypted', 'PasswordException');
    stage = 'invalid';
    await rejected('invalid', 'InvalidPDFException');
    if (document.body.dataset.converted === 'yes') {
        stage = 'converted';
        await rendered('converted', true, 1);
    }
    // Somente corpus sintético, via CDP privado do runner, sem log de texto.
    globalThis.documentTextLab = extracted;
    document.body.dataset.result = 'pass';
} catch (error) {
    document.body.dataset.result = 'fail';
    document.body.dataset.stage = stage + ':' + (typeof error.name === 'string' && /^[A-Za-z]+$/.test(error.name) ? error.name : 'Error');
}
