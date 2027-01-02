@if($isHost)
    // Report the room roster, excluding the host. Token requests are not joins.
    function trackAttendance(readCount) {
        const url = @js(route('admin.webinars.attendance', $webinar));
        let debounce;
        const report = (joined, keepalive = false) => fetch(url, {
            method: 'POST', keepalive,
            headers: {'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':options.csrf},
            body: JSON.stringify({joined})
        }).catch(error => console.warn('Attendance update failed', error));
        const send = () => { if (!leaving) report(readCount()); };
        const timer = setInterval(send, 15000);
        stopAttendance = () => {
            clearTimeout(debounce);
            clearInterval(timer);
            report(0, true);
        };
        send();
        return () => {
            clearTimeout(debounce);
            debounce = setTimeout(send, 1000);
        };
    }
@endif
