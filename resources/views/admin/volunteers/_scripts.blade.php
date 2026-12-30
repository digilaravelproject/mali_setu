@include('admin.volunteers._locality_loader')
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const cascade=(parent,child,key)=>{const apply=()=>[...child.options].forEach((o,i)=>{if(i)o.hidden=!parent.value||o.dataset[key]!==parent.value});parent.addEventListener('change',()=>{child.value='';apply();child.dispatchEvent(new Event('change'))});apply()};
    const filterState=document.getElementById('volFilterState'),filterDistrict=document.getElementById('volFilterDistrict'),filterTaluka=document.getElementById('volFilterTaluka'),filterLocality=document.getElementById('volFilterLocality');
    if(filterState){cascade(filterState,filterDistrict,'state');cascade(filterDistrict,filterTaluka,'district');filterTaluka.addEventListener('change',()=>loadTalukaLocalities(filterTaluka,filterLocality));loadTalukaLocalities(filterTaluka,filterLocality,@json(request('locality_id', '')))}

    const modal=document.getElementById('locationModal'),state=document.getElementById('allocState'),district=document.getElementById('allocDistrict'),taluka=document.getElementById('allocTaluka'),locality=document.getElementById('allocLocality');
    if(modal){
        const filter=(parent,child,key)=>[...child.options].forEach((o,i)=>{if(i)o.hidden=!parent.value||o.dataset[key]!==parent.value});
        state.addEventListener('change',()=>{district.value='';taluka.value='';locality.value='';filter(state,district,'state');filter(district,taluka,'district');loadTalukaLocalities(taluka,locality)});
        district.addEventListener('change',()=>{taluka.value='';locality.value='';filter(district,taluka,'district');loadTalukaLocalities(taluka,locality)});
        taluka.addEventListener('change',()=>{locality.value='';loadTalukaLocalities(taluka,locality)});
        modal.addEventListener('show.bs.modal',e=>{const b=e.relatedTarget;document.getElementById('locationForm').action=`{{ url('/admin/volunteers/users') }}/${b.dataset.userId}/location`;state.value=b.dataset.state||'';filter(state,district,'state');district.value=b.dataset.district||'';filter(district,taluka,'district');taluka.value=b.dataset.taluka||'';loadTalukaLocalities(taluka,locality,b.dataset.locality||'')});
    }

    const commissionModal=document.getElementById('commissionModal'),defaultFields=document.getElementById('defaultCommissionFields'),roleFields=document.getElementById('roleCommissionFields');
    if(commissionModal){const toggle=()=>{const role=document.getElementById('roleCommissionMode').checked;defaultFields.classList.toggle('d-none',role);roleFields.classList.toggle('d-none',!role);document.getElementById('defaultCommissionPoints').required=!role;roleFields.querySelectorAll('input').forEach(i=>i.required=role)};document.querySelectorAll('.commission-mode').forEach(i=>i.addEventListener('change',toggle));commissionModal.addEventListener('show.bs.modal',e=>{const b=e.relatedTarget;document.getElementById('commissionForm').action=`{{ url('/admin/volunteers/users') }}/${b.dataset.userId}/commission`;document.getElementById('commissionUserName').textContent=b.dataset.userName;document.getElementById(b.dataset.mode==='role_wise'?'roleCommissionMode':'defaultCommissionMode').checked=true;document.getElementById('defaultCommissionPoints').value=b.dataset.default||0;['general','matrimony','business','volunteer'].forEach(role=>document.getElementById(`roleCommission${role[0].toUpperCase()+role.slice(1)}`).value=b.dataset[role]||0);toggle()})}
});
</script>
