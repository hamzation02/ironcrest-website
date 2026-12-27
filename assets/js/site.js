(function(){
 var SB_URL="https://tqkqdehoocfgufpaoagp.supabase.co",SB_KEY="sb_publishable_8KXZZk0rwVlcXZqpV5POsA_dKzbu-eO";
 document.documentElement.classList.add("js");
 var rv=document.querySelectorAll(".reveal");
 if("IntersectionObserver" in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add("in");io.unobserve(e.target)}})},{threshold:.15});rv.forEach(function(e){io.observe(e)})}else{rv.forEach(function(e){e.classList.add("in")})}
 var b=document.querySelector('.menu-btn'),n=document.getElementById('nav');
 if(b&&n){b.addEventListener('click',function(){var o=n.classList.toggle('open');b.setAttribute('aria-expanded',o)});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&n.classList.contains('open')){n.classList.remove('open');b.setAttribute('aria-expanded','false');b.focus()}})}
 var loaded=Date.now();
 var q=new URLSearchParams(location.search),sv=document.querySelector('select[name=service]');
 if(sv&&q.get('service')){sv.value=q.get('service')}
 document.querySelectorAll('form[data-enquiry]').forEach(function(f){
  var st=f.querySelector('.status'),btn=f.querySelector('button[type=submit]');
  function clear(){f.querySelectorAll('.err').forEach(function(e){e.textContent=''});f.querySelectorAll('[aria-invalid]').forEach(function(e){e.removeAttribute('aria-invalid')})}
  function show(id,msg){var el=f.querySelector('[name="'+id+'"]');var er=document.getElementById('err-'+id);if(er)er.textContent=msg;if(el)el.setAttribute('aria-invalid','true')}
  function check(){
   var bad=0,first=null;
   f.querySelectorAll('[required]').forEach(function(el){
    var ok=el.type==='checkbox'?el.checked:el.value.trim()!=='';
    if(ok&&el.type==='email')ok=/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(el.value.trim());
    if(!ok){bad++;show(el.name,el.type==='checkbox'?'Tick the box to continue.':el.type==='email'?'Enter a valid email address.':'This field is required.');if(!first)first=el}});
   var fl=f.querySelector('input[type=file]');
   if(fl&&fl.files.length){var big=false;if(fl.files.length>5){show('files','Attach no more than 5 files.');bad++}
    Array.prototype.forEach.call(fl.files,function(x){if(x.size>10*1048576)big=true});
    if(big){show('files','Each file must be 10 MB or smaller.');bad++}}
   if(first)first.focus();return bad===0}
  f.addEventListener('submit',function(e){
   e.preventDefault();clear();st.className='status';st.textContent='';
   if(!check())return;
   var d=new FormData(f);btn.disabled=true;var t=btn.textContent;btn.textContent='Sending';
   var g=function(k){return (d.get(k)||'').toString()};
   var body={p_form:f.getAttribute('data-enquiry'),p_name:g('name'),p_phone:g('phone'),p_email:g('email'),p_service:g('service'),p_org:g('organisation'),p_location:g('location'),p_description:g('description'),p_timeline:g('timeline'),p_budget:g('budget'),p_message:g('message'),p_consent:g('consent')==='yes',p_hp:g('website_url'),p_elapsed:Date.now()-loaded};
   fetch(SB_URL+'/rest/v1/rpc/submit_web_enquiry',{method:'POST',headers:{'Content-Type':'application/json','apikey':SB_KEY,'Authorization':'Bearer '+SB_KEY},body:JSON.stringify(body)}).then(function(r){return r.json().catch(function(){return null}).then(function(j){return{ok:r.ok,j:j}})}).then(function(x){
    if(x.ok&&typeof x.j==='string'){f.reset();st.className='status ok';st.innerHTML='<b>Request received.</b> Your reference is <b></b>. We will contact you using the details you gave.';st.querySelectorAll('b')[1].textContent=x.j;st.setAttribute('tabindex','-1');st.focus()}
    else{st.className='status bad';st.textContent=(x.j&&x.j.message&&x.j.code==='P0001')?x.j.message:'The form could not be sent. Please try again, or call or message us on WhatsApp.'}
   }).catch(function(){st.className='status bad';st.textContent='The form could not be sent. Check your connection, or call or message us on WhatsApp.'}).then(function(){btn.disabled=false;btn.textContent=t})
  })})
})();
