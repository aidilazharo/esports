document.addEventListener('DOMContentLoaded',()=>{
    'use strict';
    const root=document.getElementById('directory-search');if(!root)return;
    const type=root.dataset.type,role=root.dataset.role,q=document.getElementById('directory-q'),state=document.getElementById('directory-state'),rows=document.getElementById('directory-rows'),status=document.getElementById('directory-status'),prev=document.getElementById('directory-prev'),next=document.getElementById('directory-next'),pageLabel=document.getElementById('directory-page');
    let page=1,timer,controller;
    const cell=(tr,value)=>{const td=document.createElement('td');td.textContent=String(value??'');tr.append(td);return td;};
    async function load(){
        controller?.abort();controller=new AbortController();const signal=controller.signal;
        rows.replaceChildren();status.textContent='Loading directory…';prev.disabled=next.disabled=true;
        try{
            const params=new URLSearchParams({type,q:q.value.trim(),state:state?.value.trim()??'',page:String(page),limit:'25'});
            const response=await fetch('/api/directory.php?'+params,{signal,cache:'no-store',credentials:'same-origin'});
            const data=await response.json();if(signal.aborted)return;
            if(!response.ok||!data.success)throw new Error(data.message||'Directory unavailable');
            const count=data.total,limit=data.limit;
            status.textContent=count+' matching records · Snapshot '+new Date(data.generated_at).toLocaleString();
            for(const r of data.data){
                const tr=document.createElement('tr');
                cell(tr,r.full_name??r.school_name??r.name);cell(tr,r.student_number??r.school_code??r.code??r.id);
                cell(tr,type==='schools'?r.state:r.school_name);cell(tr,r.class_name??r.position??r.district);
                if(role==='admin'||role==='school'){
                    const td=cell(tr,'');
                    if(role==='admin'||type!=='schools'){
                        const link=document.createElement('a');link.href='/'+role+'/'+type+'.php?edit='+encodeURIComponent(String(r.id));link.textContent='Open live record';td.append(link);
                    }
                }
                rows.append(tr);
            }
            pageLabel.textContent='Page '+page+' of '+Math.max(1,Math.ceil(count/limit));prev.disabled=page<=1;next.disabled=page*limit>=count;
        }catch(error){if(signal.aborted)return;status.textContent=error.message||'Directory temporarily unavailable. Use Live records.';pageLabel.textContent='';}
    }
    function search(){clearTimeout(timer);controller?.abort();page=1;timer=setTimeout(load,200);}
    q.addEventListener('input',search);state?.addEventListener('input',search);
    prev.addEventListener('click',()=>{if(page>1){page--;load();}});next.addEventListener('click',()=>{page++;load();});load();
});