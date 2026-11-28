/* Public school directory only. Private member records are never loaded here. */
(() => {
    'use strict';
    let pending=null,expires=0;
    const upper=value=>String(value??'').trim().toLocaleUpperCase();
    async function load(){
        if(pending&&Date.now()<expires)return pending;
        expires=Date.now()+120000;
        pending=fetch('/api/registration/schools.php?directory=1',{headers:{Accept:'application/json'},credentials:'same-origin'}).then(async response=>{
            const data=await response.json();
            if(!response.ok||!data.success||!Array.isArray(data.schools))throw new Error('School directory unavailable');
            return data.schools.map(s=>({school:s,search:upper([s.code,s.name,s.type,s.state,s.district].join(' '))}));
        }).catch(error=>{pending=null;expires=0;throw error;});
        return pending;
    }
    async function search(query='',limit=30,exact=false){
        const rows=await load(),q=upper(query);
        const matches=rows.filter(r=>exact?upper(r.school.code)===q:!q||r.search.includes(q));
        matches.sort((a,b)=>Number(upper(b.school.code)===q)-Number(upper(a.school.code)===q));
        return {success:true,schools:matches.slice(0,limit).map(r=>r.school),total:matches.length};
    }
    window.esportsRegistrationDirectory={search};
})();