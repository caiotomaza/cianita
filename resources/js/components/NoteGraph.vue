<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import { layoutGraph, graphFrame, type GraphData } from '../features/workspace/note-graph';
const props = defineProps<{ data: GraphData | null; busy: boolean }>();
const emit = defineEmits<{ open: [id: string]; refresh: []; close: [] }>();
const query = ref('');
const isolated = ref(true);
const labels = ref(true);
const scale = ref(1);
const center = ref({ x: 500, y: 350 });
const drag = ref<{ x: number; y: number; cx: number; cy: number; id: number; nodeId: string | null; moved: boolean } | null>(null);
const positions = ref<Record<string,{x:number;y:number}>>({});
const canvas = ref<SVGSVGElement | null>(null);
const graph = computed(() => layoutGraph(props.data ?? {available:false,nodes:[],edges:[]}));
const nodes = computed(() => graph.value.nodes.filter(n => (isolated.value || n.degree > 0) && n.title.toLocaleLowerCase('pt-BR').includes(query.value.trim().toLocaleLowerCase('pt-BR'))).map(n=>({...n,...positions.value[n.id]})));
const byId = computed(() => new Map(nodes.value.map(n => [n.id,n])));
const lines = computed(() => graph.value.edges.flatMap(e => {const a=byId.value.get(e.source),b=byId.value.get(e.target);return a&&b?[{...e,a,b}]:[];}));
const viewBox = computed(() => `${center.value.x-500/scale.value} ${center.value.y-350/scale.value} ${1000/scale.value} ${700/scale.value}`);
const frame = computed(() => graphFrame(graph.value.nodes));
function zoom(factor:number):void {scale.value=Math.max(frame.value.scale/4,Math.min(4,scale.value*factor));}
function reset():void {
    const fitted=frame.value;
    scale.value=fitted.scale; center.value={x:fitted.x,y:fitted.y}; positions.value={};
}
watch(() => props.data, () => { reset(); labels.value=graph.value.nodes.length<=64; drag.value=null; }, { immediate:true });
function start(event:PointerEvent):void {
    if(event.button!==0 || !canvas.value || drag.value)return;
    const id=(event.target as Element).closest<SVGGElement>('.graph-node')?.dataset.nodeId ?? null;
    const node=id===null?null:byId.value.get(id);
    if(id!==null && !node)return;
    drag.value={x:event.clientX,y:event.clientY,cx:node?.x??center.value.x,cy:node?.y??center.value.y,id:event.pointerId,nodeId:id,moved:false};
    canvas.value.setPointerCapture(event.pointerId);
}
function move(event:PointerEvent):void {
    const d=drag.value,box=canvas.value?.getBoundingClientRect();
    if(!d||!box||event.pointerId!==d.id||!box.width||!box.height)return;
    const dx=event.clientX-d.x,dy=event.clientY-d.y;
    if(!d.moved && Math.hypot(dx,dy)<4)return;
    d.moved=true;
    const unit=Math.max(1000/box.width,700/box.height)/scale.value;
    if(d.nodeId!==null) positions.value={...positions.value,[d.nodeId]:{x:d.cx+dx*unit,y:d.cy+dy*unit}};
    else center.value={x:d.cx-dx*unit,y:d.cy-dy*unit};
}
function end(event:PointerEvent):void {
    const d=drag.value;if(!d||event.pointerId!==d.id)return;
    drag.value=null;
    if(canvas.value?.hasPointerCapture(event.pointerId))canvas.value.releasePointerCapture(event.pointerId);
    if(event.type==='pointerup' && !d.moved && d.nodeId!==null)emit('open',d.nodeId);
}
</script>
<template>
<section class="note-graph" aria-label="Mapa mental do cofre" :aria-busy="busy">
  <header class="graph-heading"><div><h2 id="mind-map-heading" tabindex="-1">Mapa mental</h2><p>Conexões entre notas deste cofre</p></div><button class="icon-button" title="Atualizar mapa mental" aria-label="Atualizar mapa mental" :disabled="busy" @click="emit('refresh')"><AppIcon name="refresh"/></button><button class="icon-button" aria-label="Fechar mapa mental" @click="emit('close')"><AppIcon name="close"/></button></header>
  <div v-if="busy" class="space-empty">Consultando notas e conexões…</div>
  <div v-else-if="!data?.available" class="space-empty"><AppIcon name="graph"/><h2>Mapa mental indisponível</h2><p>É necessário acesso integral ao cofre. Não são exibidas conexões de escopos privados.</p></div>
  <template v-else><p v-if="data.partial" class="graph-partial" role="status">Algumas notas não puderam ser analisadas. Todas as notas Markdown ativas estão representadas; somente conexões verificáveis são exibidas.</p><div class="graph-tools"><label><AppIcon name="search"/><input v-model="query" type="search" aria-label="Filtrar mapa mental" placeholder="Filtrar notas"/></label><label><input v-model="isolated" type="checkbox"/> Notas isoladas</label><label><input v-model="labels" type="checkbox"/> Títulos</label><span>{{ nodes.length }} notas · {{ lines.length }} conexões</span></div>
  <div v-if="!nodes.length" class="space-empty"><AppIcon name="graph"/><h2>Nenhuma nota para exibir</h2><p>Crie notas e conecte-as com [[Título da nota]].</p></div>
  <div v-else class="graph-canvas"><svg ref="canvas" :viewBox="viewBox" aria-label="Rede de notas; selecione um nó para abrir a nota" @pointerdown="start" @pointermove="move" @pointerup="end" @pointercancel="end" @wheel.prevent="zoom($event.deltaY<0?1.12:1/1.12)"><line v-for="edge in lines" :key="edge.source+'>'+edge.target" :x1="edge.a.x" :y1="edge.a.y" :x2="edge.b.x" :y2="edge.b.y" class="graph-edge"/><g v-for="node in nodes" :key="node.id" class="graph-node" :data-node-id="node.id" role="button" tabindex="0" :aria-label="'Abrir '+node.title" :transform="'translate('+node.x+' '+node.y+')'" @keydown.enter.prevent="emit('open',node.id)" @keydown.space.prevent="emit('open',node.id)"><title>{{ node.title }}</title><rect class="graph-hit" x="-24" y="-21" width="48" height="50"/><circle :r="Math.min(17,6+node.degree*1.6)"/><text v-if="labels" y="26" text-anchor="middle">{{ node.title.length>30?node.title.slice(0,29)+'…':node.title }}</text></g></svg><div class="graph-zoom"><button aria-label="Diminuir zoom" @click="zoom(1/1.25)"><AppIcon name="minus"/></button><button aria-label="Enquadrar todas as notas" @click="reset">{{ Math.round(scale*100) }}%</button><button aria-label="Aumentar zoom" @click="zoom(1.25)"><AppIcon name="plus"/></button></div></div><p class="graph-hint">Arraste os nós para reorganizar · arraste o fundo para navegar · role para ampliar · clique para abrir a nota. Links de notas salvas.</p></template>
</section>
</template>
