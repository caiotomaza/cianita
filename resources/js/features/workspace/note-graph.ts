export type GraphNode = { id: string; title: string };
export type GraphEdge = { source: string; target: string };
export type GraphData = { available: boolean; partial?: boolean; nodes: GraphNode[]; edges: GraphEdge[] };
export type PositionedNode = GraphNode & { x: number; y: number; degree: number };

// Layout determinístico: forças para grafos pequenos, percurso de adjacência para grafos maiores.
export function layoutGraph(data: GraphData): { nodes: PositionedNode[]; edges: GraphEdge[] } {
    if (!data.available) return { nodes: [], edges: [] };
    const unique = [...new Map(data.nodes.map(n => [n.id, n])).values()];
    const nodes = unique.map((n, i) => ({ ...n, x: 500 + Math.cos(i * 2.399963) * 45 * Math.sqrt(i + 1), y: 350 + Math.sin(i * 2.399963) * 45 * Math.sqrt(i + 1), degree: 0 }));
    const byId = new Map(nodes.map(n => [n.id, n]));
    const indices = new Map(nodes.map((n,i)=>[n.id,i]));
    const edges = [...new Map(data.edges.filter(e => byId.has(e.source) && byId.has(e.target) && e.source !== e.target).map(e => [JSON.stringify([e.source, e.target]), e])).values()];
    for (const e of edges) { byId.get(e.source)!.degree++; byId.get(e.target)!.degree++; }
    // Limiar de algoritmo, não limite de conteúdo. Evita custo quadrático em cofres grandes.
    if (nodes.length > 64) {
        const adjacency = nodes.map(() => [] as number[]);
        for (const edge of edges) {
            const a = indices.get(edge.source)!, b = indices.get(edge.target)!;
            adjacency[a].push(b); adjacency[b].push(a);
        }
        const visited = new Uint8Array(nodes.length);
        const order: number[] = [];
        // Prioriza componentes conectados e mantém vizinhos próximos sem simular forças globais.
        for (const first of [...nodes.keys()].sort((a,b) => nodes[b].degree-nodes[a].degree || a-b)) {
            if (visited[first]) continue;
            const queue = [first]; visited[first] = 1;
            for (let i = 0; i < queue.length; i++) {
                const index = queue[i]; order.push(index);
                for (const neighbor of adjacency[index]) {
                    if (visited[neighbor]) continue;
                    visited[neighbor] = 1; queue.push(neighbor);
                }
            }
        }
        // O raio cresce com a quantidade de nós; não comprime todos em uma área fixa.
        order.forEach((index, i) => {
            const root = Math.sqrt(i);
            const radius = 65 * root, angle = 3 * root;
            nodes[index].x = 500 + Math.cos(angle) * radius;
            nodes[index].y = 350 + Math.sin(angle) * radius;
        });
        return { nodes, edges };
    }
    for (let step = 0; step < 150; step++) {
        const forces = nodes.map(n => ({ x: (500 - n.x) * .012, y: (350 - n.y) * .012 }));
        for (let i = 0; i < nodes.length; i++) for (let j = i + 1; j < nodes.length; j++) {
            const dx = nodes[i].x - nodes[j].x, dy = nodes[i].y - nodes[j].y;
            const d = Math.max(8, Math.hypot(dx, dy)), f = Math.min(14, 4200 / (d * d));
            forces[i].x += dx / d * f; forces[i].y += dy / d * f;
            forces[j].x -= dx / d * f; forces[j].y -= dy / d * f;
        }
        for (const e of edges) {
            const a = indices.get(e.source)!, b = indices.get(e.target)!;
            const dx = nodes[b].x - nodes[a].x, dy = nodes[b].y - nodes[a].y, d = Math.max(1, Math.hypot(dx, dy));
            const f = (d - 115) * .022; forces[a].x += dx / d * f; forces[a].y += dy / d * f; forces[b].x -= dx / d * f; forces[b].y -= dy / d * f;
        }
        const cooling = 1 - step / 180;
        nodes.forEach((n, i) => { n.x = Math.max(45, Math.min(955, n.x + Math.max(-16, Math.min(16, forces[i].x)) * cooling)); n.y = Math.max(45, Math.min(655, n.y + Math.max(-16, Math.min(16, forces[i].y)) * cooling)); });
    }
    if(nodes.length>1){
        const minX=Math.min(...nodes.map(n=>n.x)),maxX=Math.max(...nodes.map(n=>n.x)),minY=Math.min(...nodes.map(n=>n.y)),maxY=Math.max(...nodes.map(n=>n.y));
        const factor=Math.min(2.6,720/Math.max(1,maxX-minX),480/Math.max(1,maxY-minY));
        nodes.forEach(n=>{n.x=500+(n.x-(minX+maxX)/2)*factor;n.y=350+(n.y-(minY+maxY)/2)*factor;});
    }
    return { nodes, edges };
}

/** Enquadra todo o mapa, sem um piso fixo de zoom que recorte cofres grandes. */
export function graphFrame(nodes: PositionedNode[]): { x: number; y: number; scale: number } {
    if (!nodes.length) return { x: 500, y: 350, scale: 1 };
    let minX=Infinity, maxX=-Infinity, minY=Infinity, maxY=-Infinity;
    for (const node of nodes) {
        minX=Math.min(minX,node.x); maxX=Math.max(maxX,node.x);
        minY=Math.min(minY,node.y); maxY=Math.max(maxY,node.y);
    }
    return { x:(minX+maxX)/2, y:(minY+maxY)/2, scale:Math.min(1,1000/(maxX-minX+160),700/(maxY-minY+120)) };
}
