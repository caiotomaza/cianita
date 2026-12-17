// Rotas HTML restritas à família e ao cofre que iniciou o diálogo.
export function managementUrl(value: string, base: string, scope: string, mutation = false): URL | null {
    try {
        const url = new URL(value, base), origin = new URL(base).origin;
        if (url.origin !== origin || url.username || url.password || url.hash) return null;
        const p = url.pathname;
        if (scope === 'groups' && (mutation ? /^\/groups(?:\/\d+\/actions\/(rename|archive|restore|invite|respond|revoke-invite|remove|leave|change-role|transfer|associate))?$/ : /^\/groups(?:\/\d+(?:\/inspect)?)?$/).test(p)) return url;
        if (scope === 'accounts' && (mutation ? /^\/admin\/accounts(?:\/\d+(?:\/(deactivate|reactivate))?)?$/ : /^\/admin\/accounts$/).test(p)) return url;
        if (/^[1-9]\d*$/.test(scope) && (mutation ? new RegExp(`^/vaults/${scope}/sharing(?:/(?:\\d+|legacy/\\d+)/revoke)?$`) : new RegExp(`^/vaults/${scope}/sharing$`)).test(p)) return url;
    } catch { /* invalid URL */ }
    return null;
}

// Importa apenas elementos de formulário e texto renderizados pelo Blade.
// Não injeta HTML arbitrário, scripts, CSS, imagens, frames ou handlers.
export function managementFragment(html: string, base: string, scope: string): DocumentFragment {
    const source = new DOMParser().parseFromString(html, 'text/html').querySelector('main.account-admin');
    if (!source) throw new Error('Resposta de gerenciamento inválida.');
    const allowed = new Set('main section article div h1 h2 h3 h4 p span small strong em ul ol li form label input select option button fieldset legend details summary nav a hr br img'.split(' '));
    const attributes = new Set('id class role aria-label aria-labelledby aria-describedby aria-expanded aria-current for name type value required maxlength minlength autocomplete checked selected disabled open multiple placeholder'.split(' '));
    const result = document.createDocumentFragment();
    function copy(node: Node, parent: Node): void {
        if (node.nodeType === Node.TEXT_NODE) { parent.appendChild(document.createTextNode(node.textContent ?? '')); return; }
        if (!(node instanceof Element)) return;
        const tag = node.localName;
        if (!allowed.has(tag)) return;
        const target = document.createElement(tag);
        if (tag === 'a') {
            const url = managementUrl(node.getAttribute('href') ?? '', base, scope);
            if (!url || !node.getAttribute('href')) return;
            target.setAttribute('href', url.href);
        }
        if (tag === 'img') {
            // Somente avatar privado, no mesmo origin e no contexto de grupos.
            try {
                const url = new URL(node.getAttribute('src') ?? '', base);
                if (scope !== 'groups' || url.origin !== new URL(base).origin || url.username || url.password || url.search || url.hash || !/^\/groups\/[1-9]\d*\/members\/[1-9]\d*\/avatar$/.test(url.pathname)) return;
                target.setAttribute('src', url.href); target.setAttribute('alt', '');
            } catch { return; }
        }
        if (tag === 'form') {
            const action = managementUrl(node.getAttribute('action') ?? '', base, scope, true);
            if (!action || node.getAttribute('method')?.toLowerCase() !== 'post') return;
            target.setAttribute('action', action.href); target.setAttribute('method', 'post');
        }
        for (const attr of Array.from(node.attributes)) if (attributes.has(attr.name)) target.setAttribute(attr.name, attr.value);
        if (tag === 'input' && !['text','email','password','hidden','checkbox','radio','number','search'].includes((target as HTMLInputElement).type)) return;
        parent.appendChild(target);
        for (const child of Array.from(node.childNodes)) copy(child,target);
    }
    for (const child of Array.from(source.childNodes)) copy(child,result);
    return result;
}
