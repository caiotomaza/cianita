/** Pure source operations. Live rows never become a second storage format. */
export function lineOffset(text:string,index:number):number {
    const lines=text.split('\n');
    return lines.slice(0,Math.max(0,Math.min(index,lines.length-1))).reduce((offset,line)=>offset+line.length+1,0);
}
export function linePosition(text:string,offset:number):{line:number;column:number} {
    const prefix=text.slice(0,Math.max(0,Math.min(offset,text.length)));
    return {line:prefix.split('\n').length-1,column:prefix.length-prefix.lastIndexOf('\n')-1};
}
export function replaceLine(text:string,index:number,value:string):{text:string;offset:number} {
    const lines=text.split('\n');
    if(index<0||index>=lines.length)return {text,offset:0};
    const offset=lineOffset(text,index);
    lines[index]=value.replace(/\r\n?/g,'\n');
    return {text:lines.join('\n'),offset};
}
export function moveLine(text:string,index:number,direction:-1|1):{text:string;line:number} {
    const lines=text.split('\n'),next=index+direction;
    if(index<0||index>=lines.length||next<0||next>=lines.length)return {text,line:index};
    [lines[index],lines[next]]=[lines[next],lines[index]];
    return {text:lines.join('\n'),line:next};
}
export function describeLines(text:string):{raw:string;label:string;kind:string}[] {
    let fence:{char:string;length:number}|null=null;
    let frontmatter=false;
    return text.split('\n').map((raw,index)=>{
        if(index===0&&raw.replace(/^\uFEFF/,'')==='---'){frontmatter=true;return {raw,label:raw,kind:'literal'};}
        if(frontmatter){if(raw==='---'||raw==='...')frontmatter=false;return {raw,label:raw,kind:'literal'};}
        const marker=/^ {0,3}(`{3,}|~{3,})/.exec(raw)?.[1];
        if(fence){if(marker&&marker[0]===fence.char&&marker.length>=fence.length&&/^ {0,3}(?:`+|~+)\s*$/.test(raw))fence=null;return {raw,label:raw,kind:'literal'};}
        if(marker){fence={char:marker[0],length:marker.length};return {raw,label:raw,kind:'literal'};}
        const heading=/^ {0,3}(#{1,6})\s+(.*)$/.exec(raw);
        if(heading)return {raw,label:heading[2],kind:'h'+heading[1].length};
        if(/^ {0,3}>\s?/.test(raw))return {raw,label:raw.replace(/^ {0,3}>\s?/,''),kind:'quote'};
        if(/^ {0,3}[-*+]\s+/.test(raw)&&!/^ {0,3}[-*+]\s+\[[ xX]\]/.test(raw))return {raw,label:raw.replace(/^( {0,3})[-*+]\s+/,'$1• '),kind:'text'};
        return {raw,label:raw,kind:'text'};
    });
}
export function canUseContinuous(text:string):boolean {
    return text.length<=200000&&!text.includes('\r')&&text.split('\n').length<=1000;
}

/** Formatting a raw selection must not treat literal code or YAML as prose. */
export function touchesLiteralSource(source: string, start: number, end: number): boolean {
    const normalized = source.replace(/\r\n|\r/g, '\n');
    const a = source.slice(0, start).replace(/\r\n|\r/g, '\n').length;
    const b = source.slice(0, end).replace(/\r\n|\r/g, '\n').length;
    const first = linePosition(normalized, a).line;
    const last = linePosition(normalized, b > a ? b - 1 : b).line;
    return describeLines(normalized).slice(first, last + 1).some(line => line.kind === 'literal');
}
