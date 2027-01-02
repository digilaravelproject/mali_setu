@if($isHost)
    // Report the room roster, excluding the host. Token requests are not joins.
    function trackAttendance(readRoster) {
        const url = @js(route('admin.webinars.attendance', $webinar));
        let debounce;
        const report = (ids, keepalive = false) => fetch(url, {
            method: 'POST', keepalive,
            headers: {'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':options.csrf},
            body: JSON.stringify({
                joined: ids.length,
                member_ids: [...new Set(ids.filter(id => Number.isSafeInteger(id) && id > 0))],
                leaving: keepalive
            })
        }).then(response => {
            if (!response.ok) throw new Error('HTTP ' + response.status);
        }).catch(error => console.warn('Attendance update failed', error));
        const send = () => { if (!leaving) report(readRoster()); };
        const timer = setInterval(send, 15000);
        stopAttendance = () => {
            clearTimeout(debounce);
            clearInterval(timer);
            report([], true);
        };
        send();
        return () => {
            clearTimeout(debounce);
            debounce = setTimeout(send, 1000);
        };
    }
@endif
