
(()=>{
const income=[112,128,119,151,143,186.4,162,175,168,191,184,205],expense=[68,74,72,88,81,104.3,96,102,99,110,106,118];
const p=document.getElementById('finance-period'),r=document.getElementById('finance-range'),svg=document.getElementById('finance-chart');
const fmt=v=>new Intl.NumberFormat('id-ID',{maximumFractionDigits:1}).format(v);
function draw(){
if(!p.value)return;
let n=+r.value,d=new Date(p.value+'-01T12:00:00'),months=[];
for(let i=n-1;i>=0;i--){let m=new Date(d.getFullYear(),d.getMonth()-i,1),k=m.getMonth();months.push({m,a:income[k],b:expense[k]})}
let max=Math.max(...months.map(v=>v.a))*1.2;
let x=i=>65+i*860/Math.max(1,n-1),y=v=>270-v/max*220;
let h='';
for(let j=0;j<=4;j++){let v=max*j/4,yy=y(v);h+=`<line x1="65" x2="925" y1="${yy}" y2="${yy}" stroke="#e5e7eb"/><text x="55" y="${yy+4}" text-anchor="end" fill="#777">${fmt(v)}</text>`}
months.forEach((v,i)=>{h+=`<text x="${x(i)}" y="295" text-anchor="middle" fill="#666">${v.m.toLocaleDateString('id-ID',{month:'short',year:'2-digit'})}</text>`});
[['a','#247342','+'],['b','#a31b1b','−']].forEach(([key,color,sign])=>{
h+=`<polyline fill="none" stroke="${color}" stroke-width="3" stroke-linejoin="round" points="${months.map((v,i)=>x(i)+','+y(v[key])).join(' ')}"/>`;
months.forEach((v,i)=>{let xx=x(i),yy=y(v[key]);h+=`<circle cx="${xx}" cy="${yy}" r="4.5" fill="${color}" stroke="white" stroke-width="2"><title>${sign} Rp ${fmt(v[key])} juta</title></circle><text x="${xx}" y="${yy-10}" text-anchor="middle" fill="${color}" font-weight="600" font-size="11">${sign}${fmt(v[key])}</text>`})
});
svg.innerHTML=h;
document.getElementById('finance-caption').textContent=months[0].m.toLocaleDateString('id-ID',{month:'short',year:'numeric'})+' – '+d.toLocaleDateString('id-ID',{month:'short',year:'numeric'})+' · Rp juta';
}
p.onchange=draw;r.onchange=draw;draw();
})();
