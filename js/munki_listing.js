// Format error_json / warning_json arrays for listing display
var munkiJsonMessages = function(col, row) {
    var cell = $('td:eq('+col+')', row);
    var raw = cell.text().trim();
    if (!raw || raw === 'null' || raw === '[]') {
        cell.text('');
        return;
    }
    var text = raw;
    try {
        var parsed = JSON.parse(raw);
        if (Array.isArray(parsed)) {
            text = parsed.filter(Boolean).join(' · ');
        } else if (parsed != null) {
            text = String(parsed);
        }
    } catch (err) {
        // Keep raw text if not JSON
    }
    if (!text) {
        cell.text('');
        return;
    }
    var displayText = text.length > 300 ? text.substring(0, 300) + '…' : text;
    cell.empty().append($('<span>').attr('title', text).text(displayText));
};

// Custom formatter for Munki starttime with sync status
var munkiStarttimeWithSync = function(col, row) {
    var cell = $('td:eq('+col+')', row);
    var timestamp = cell.text().trim();
    
    if (!timestamp || timestamp === '' || timestamp === 'null') {
        cell.html('<span class="text-muted">Never</span>');
        return;
    }
    
    // Munki 7+ compatibility: Handle both Unix timestamp (Munki 7+) and string format (older versions)
    var momentTime;
    if (!isNaN(timestamp)) {
        // Munki 7+ has this as a Unix timestamp
        momentTime = moment(timestamp * 1000);
    } else {
        // Older versions of Munki save it as a string
        momentTime = moment(timestamp, ["YYYY-MM-DD HH:mm:ss Z", "YYYY-MM-DD HH:mm:ss"]);
    }
    
    if (momentTime.isValid()) {
        var html = '<span title="' + momentTime.format('LLLL') + '">' + momentTime.fromNow() + '</span>';
        
        // Get the Last Seen timestamp from the previous column
        var lastSeenCell = $('td:eq(' + (col - 1) + ')', row);
        var lastSeenTime = lastSeenCell.find('time');
        
        if (lastSeenTime.length > 0) {
            var lastSeenTitle = lastSeenTime.attr('title');
            if (lastSeenTitle) {
                var lastSeenMoment = moment(lastSeenTitle);
                if (lastSeenMoment.isValid()) {
                    var daysDiff = lastSeenMoment.diff(momentTime, 'days');
                    
                    // If Munki run is more than 3 days older than Last Seen, add danger class
                    if (daysDiff > 3) {
                        html = '<span class="text-danger" title="' + momentTime.format('LLLL') + ' (Out of sync: ' + daysDiff + ' days)">' + momentTime.fromNow() + '</span>';
                    }
                }
            }
        }
        
        cell.html(html);
    } else {
        cell.html('<span class="text-muted">Invalid</span>');
    }
};
