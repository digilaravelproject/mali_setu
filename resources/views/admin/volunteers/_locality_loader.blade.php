<script>
async function loadTalukaLocalities(parent, child, selected = '') {
    const id = parent.value;
    const version = child.dataset.version = String(Number(child.dataset.version || 0) + 1);
    child.options.length = 1;
    child.disabled = true;
    const submit = child.form.querySelector('button[type="submit"],button:not([type])');
    if (submit) submit.disabled = !!id;
    child.options[0].text = id ? 'Loading…' : 'Select a taluka first';
    if (!id) return;
    try {
        const response = await fetch(@json(url('/admin/volunteers/localities')) + '/' + id, {headers: {Accept: 'application/json'}});
        if (!response.ok) throw new Error();
        const rows = await response.json();
        if (child.dataset.version !== version) return;
        child.options[0].text = 'All cities / villages';
        for (const row of rows) child.add(new Option(row.name, row.id));
        child.value = selected;
        child.disabled = false;
        if (submit) submit.disabled = false;
    } catch {
        if (child.dataset.version === version) child.options[0].text = 'Load failed. Reselect taluka.';
    }
}
</script>
