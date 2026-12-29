// Data yang paling sering diubah ada di bagian atas berkas ini.
{
const WA='6288213509165';
const KAWASAN=[
 {n:'Holyland',f:'yerusalem',a:'Matahari terbenam di atas Kota Tua Yerusalem',t:'Jejak kehidupan Yesus dan para nabi'},
 {n:'Timur Tengah',f:'',a:'',t:'Padang gurun dan negeri-negeri Perjanjian Lama'},
 {n:'Asia',f:'kapadokia',a:'Balon udara di atas lembah Kapadokia, Turkiye',t:'Dari jemaat mula-mula di Asia Kecil sampai Asia Timur'},
 {n:'Eropa',f:'roma',a:'Basilika Santo Petrus di Roma saat senja',t:'Kota-kota tua dan sejarah gereja'}];
// nama, nama kota sekarang, ayat, isi surat, lintang, bujur
const KOTA=[
 ['Efesus','Selçuk','Wahyu 2:1–7','Diajak kembali kepada kasih yang semula.',37.94,27.34],
 ['Smirna','Izmir','Wahyu 2:8–11','Setia sampai mati, dan menerima mahkota kehidupan.',38.42,27.14],
 ['Pergamus','Bergama','Wahyu 2:12–17','Bagi yang menang, manna tersembunyi dan batu putih.',39.13,27.18],
 ['Tiatira','Akhisar','Wahyu 2:18–29','Berpegang pada apa yang ada sampai Tuhan datang.',38.92,27.84],
 ['Sardis','Sart, dekat Salihli','Wahyu 3:1–6','Dipanggil untuk bangun dan menguatkan yang tersisa.',38.49,28.04],
 ['Filadelfia','Alaşehir','Wahyu 3:7–13','Pintu yang terbuka, yang tidak dapat ditutup siapa pun.',38.35,28.52],
 ['Laodikia','dekat Denizli','Wahyu 3:14–22','Teguran bagi yang suam-suam kuku: Aku berdiri di muka pintu dan mengetok.',37.84,29.11]];
const KREDIT=[
 `<a href="https://commons.wikimedia.org/wiki/File:TR.IZ.Selcuk_Ephesus_Celsus-Library_32_3x2-R_5K.jpg">Perpustakaan Celsus, Efesus</a>: Roy Egloff, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Sunset_over_Jerusalem_from_the_Mount_of_Olives_01.jpg">Yerusalem</a>: Davide Mauro, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Hot_Air_Balloons_over_Cappadocia_6.jpg">Kapadokia</a>: Slyronit, CC BY-SA 4.0, dipotong`,
 `<a href="https://commons.wikimedia.org/wiki/File:Rome_St.Peter%27s_Basilica_at_dusk.jpg">Roma</a>: Flickr 101165136@N07, CC BY 2.0, dipotong`];
const $=s=>document.querySelector(s),wa=t=>`https://wa.me/${WA}?text=${encodeURIComponent(t)}`;

$('#reg').innerHTML=KAWASAN.map(k=>`<a href="${wa(`Halo RJ, saya ingin tahu jadwal trip ${k.n}.`)}" target="_blank" rel="noopener">${k.f?`<img src="img/${k.f}.jpg" alt="${k.a}" loading="lazy">`:'<img class="cap" src="img/logo.png" alt="">'}<h3>${k.n}</h3><span>${k.t}</span><u>Tanya jadwal</u></a>`).join('');
document.querySelectorAll('[data-wa]').forEach(a=>{a.href=wa(a.dataset.wa);a.target='_blank';a.rel='noopener'});

// Peta: bujur dikalikan cos(38,5°) agar jaraknya proporsional
const P=KOTA.map(k=>[55+(k[5]-27.14)*.783*255,385-(k[4]-37.84)*255]);
const bintang=Array.from({length:60},(_,i)=>`<circle cx="${i*197%520}" cy="${i*i*31%440}" r="${i%4?.8:1.3}" fill="#fff" opacity=".35"/>`).join('');
$('#sky').innerHTML=bintang+`<polyline points="${P.join(' ')}" fill="none" stroke="#c9d0e2" stroke-width="1.5" stroke-dasharray="3 6"/>`+
 KOTA.map((k,i)=>{const [x,y]=P[i],kiri=i==6;return `<g data-i="${i}"><circle class="hl" cx="${x}" cy="${y}" r="20"/><path class="st" transform="translate(${x} ${y})" d="M0-12Q1.500-1.500 12 0 1.500 1.500 0 12-1.500 1.500-12 0-1.500-1.500 0-12"/><text x="${x+(kiri?-18:i?18:28)}" y="${y+(i==1?22:i==4?24:i==0?6:-8)}" text-anchor="${kiri?'end':'start'}">${k[0]}</text></g>`}).join('');
$('#kota').innerHTML=KOTA.map((k,i)=>`<li data-i="${i}"><h3>${k[0]}<span>${k[2]}</span></h3><p>${k[3]}</p><small>Sekarang: ${k[1]}</small></li>`).join('');
const sorot=e=>{const i=e.target.closest('[data-i]')?.dataset.i;if(i!=null)document.querySelectorAll('.seven [data-i]').forEach(x=>x.classList.toggle('on',x.dataset.i==i))};
for(const s of['#sky','#kota'])for(const v of['pointerover','click'])$(s).addEventListener(v,sorot);
document.querySelectorAll('.seven [data-i="0"]').forEach(x=>x.classList.add('on'));

$('#kredit').innerHTML=KREDIT.map(k=>`<li>${k}</li>`).join('');
const nav=$('#nav'),mn=$('#menu'),buka=v=>mn.setAttribute('aria-expanded',nav.classList.toggle('show',v));
mn.onclick=()=>buka();nav.onclick=e=>e.target.closest('a')&&buka(false);

$('#f').addEventListener('submit',e=>{e.preventDefault();
 const t='Halo RJ, saya ingin merencanakan trip.\n'+[...new FormData(e.target)].filter(x=>x[1].trim()).map(([k,v])=>`${k}: ${v.trim()}`).join('\n');
 $('#pesan').textContent=t;$('#kirim').href=wa(t);$('#hasil').hidden=false;$('#hasil').scrollIntoView({block:'nearest'})});
$('#f').addEventListener('input',()=>$('#hasil').hidden=true);
}
