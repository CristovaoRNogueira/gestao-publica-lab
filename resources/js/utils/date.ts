export function getAppTimezone(): string {
    if (typeof document !== 'undefined') {
        const meta = document.querySelector('meta[name="app-timezone"]');
        if (meta) {
            return meta.getAttribute('content') || 'America/Sao_Paulo';
        }
    }
    return 'America/Sao_Paulo';
}

export function formatOccurrence(startAt: string, endAt?: string | null, allDay?: boolean): string {
    const tz = getAppTimezone();
    const start = new Date(startAt);
    
    // Dia inteiro (uma data só)
    if (allDay && !endAt) {
        return `${start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' })} · Dia inteiro`;
    }
    
    // Dia inteiro com data final
    if (allDay && endAt) {
        const end = new Date(endAt);
        const startStr = start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' });
        const endStr = end.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' });
        
        if (startStr === endStr) {
            return `${startStr} · Dia inteiro`;
        }
        return `${startStr} → ${endStr} · Dia inteiro`;
    }

    // Com horários e datas
    const startDateStr = start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' });
    const startTimeStr = start.toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' });

    if (!endAt) {
        return `${startDateStr} · ${startTimeStr}`;
    }

    const end = new Date(endAt);
    const endDateStr = end.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' });
    const endTimeStr = end.toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' });

    // Mesmo dia
    if (startDateStr === endDateStr) {
        return `${startDateStr} · ${startTimeStr} → ${endTimeStr}`;
    }

    // Dias diferentes
    return `${startDateStr} · ${startTimeStr} → ${endDateStr} · ${endTimeStr}`;
}

export function formatOccurrenceShow(startAt: string, endAt?: string | null, allDay?: boolean): { date: string, time: string } {
    const tz = getAppTimezone();
    const start = new Date(startAt);
    
    // Dia inteiro
    if (allDay) {
        const startStr = start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long', year: 'numeric' });
        
        if (!endAt) {
            return { date: startStr, time: 'Dia inteiro' };
        }
        
        const end = new Date(endAt);
        const endStr = end.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long', year: 'numeric' });
        
        if (startStr === endStr) {
            return { date: startStr, time: 'Dia inteiro' };
        }
        
        return {
            date: `${start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long' })} → ${end.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long', year: 'numeric' })}`,
            time: 'Dia inteiro'
        };
    }

    const startDateStr = start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long', year: 'numeric' });
    const startTimeStr = start.toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' });

    if (!endAt) {
        return { date: startDateStr, time: startTimeStr };
    }

    const end = new Date(endAt);
    const endDateStr = end.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long', year: 'numeric' });
    const endTimeStr = end.toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' });

    if (startDateStr === endDateStr) {
        return { date: startDateStr, time: `${startTimeStr} → ${endTimeStr}` };
    }

    return {
        date: `${start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long' })} → ${end.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long', year: 'numeric' })}`,
        time: `${startTimeStr} → ${endTimeStr}`
    };
}

export function formatDate(dateString: string): string {
    const tz = getAppTimezone();
    return new Date(dateString).toLocaleDateString('pt-BR', { timeZone: tz });
}

export function formatDateTime(dateString: string): string {
    const tz = getAppTimezone();
    return new Date(dateString).toLocaleString('pt-BR', { timeZone: tz, dateStyle: 'short', timeStyle: 'short' });
}

export function formatDueDate(dateString: string): string {
    const tz = getAppTimezone();
    // Prazo is generally a date field (Y-m-d), but we parse it ensuring timezone correctness if it comes with time.
    // If it's strictly Y-m-d, it parses as midnight UTC, so formatting it in a negative timezone would shift it to previous day.
    // However, usually we format it directly as it is if it's Y-m-d, or append T12:00:00Z to avoid shifts.
    // Let's handle it safely by parsing parts or using UTC if it's a date-only string.
    if (dateString.length === 10) {
        // YYYY-MM-DD
        const parts = dateString.split('-');
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    
    return new Date(dateString).toLocaleDateString('pt-BR', { timeZone: tz });
}

export interface OccurrenceData {
    start_at: string;
    end_at?: string | null;
    all_day?: boolean;
}

export function formatGroupedOccurrences(occurrences: OccurrenceData[]): { dateShort: string, dateFull: string, times: string }[] {
    if (!occurrences || occurrences.length === 0) return [];
    
    const tz = getAppTimezone();
    const sorted = [...occurrences].sort((a, b) => new Date(a.start_at).getTime() - new Date(b.start_at).getTime());
    
    const results: { dateShort: string, dateFull: string, times: string }[] = [];
    let currentGroup: { dateStr: string, dateObj: Date, occurrences: OccurrenceData[] } | null = null;

    const pushCurrentGroup = () => {
        if (!currentGroup) return;
        const times = currentGroup.occurrences.map(o => {
            if (o.all_day) return 'Dia inteiro';
            const s = new Date(o.start_at).toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' });
            if (o.end_at) {
                const endObj = new Date(o.end_at);
                const endStr = endObj.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' });
                if (endStr !== currentGroup!.dateStr) {
                    return `${s} → ${endStr} ${endObj.toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' })}`;
                }
                const e = endObj.toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' });
                return `${s} → ${e}`;
            }
            return s;
        });
        
        // Remove duplicates if 'Dia inteiro' is present multiple times
        const uniqueTimes = Array.from(new Set(times));
        
        results.push({
            dateShort: currentGroup.dateStr,
            dateFull: currentGroup.dateObj.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit', year: 'numeric' }),
            times: uniqueTimes.join(' · ')
        });
        currentGroup = null;
    };

    for (const occ of sorted) {
        const start = new Date(occ.start_at);
        const startDateStr = start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' });

        if (currentGroup && currentGroup.dateStr === startDateStr) {
            currentGroup.occurrences.push(occ);
        } else {
            pushCurrentGroup();
            currentGroup = { dateStr: startDateStr, dateObj: start, occurrences: [occ] };
        }
    }
    
    pushCurrentGroup();
    return results;
}

export function formatGroupedOccurrencesShow(occurrences: OccurrenceData[]): { date: string, time: string, monthShort: string, day: string }[] {
    if (!occurrences || occurrences.length === 0) return [];
    
    const tz = getAppTimezone();
    const sorted = [...occurrences].sort((a, b) => new Date(a.start_at).getTime() - new Date(b.start_at).getTime());
    
    const results: { date: string, time: string, monthShort: string, day: string }[] = [];
    let currentGroup: { dateStr: string, dateObj: Date, occurrences: OccurrenceData[] } | null = null;

    const pushCurrentGroup = () => {
        if (!currentGroup) return;
        const times = currentGroup.occurrences.map(o => {
            const s = new Date(o.start_at).toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' });
            if (o.end_at) {
                const e = new Date(o.end_at).toLocaleTimeString('pt-BR', { timeZone: tz, hour: '2-digit', minute: '2-digit' });
                return `${s} → ${e}`;
            }
            return s;
        });
        const dateFormatted = currentGroup.dateObj.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: 'long', year: 'numeric' });
        results.push({ 
            date: dateFormatted, 
            time: times.join(' · '),
            monthShort: currentGroup.dateObj.toLocaleDateString('pt-BR', { timeZone: tz, month: 'short' }),
            day: currentGroup.dateObj.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit' })
        });
        currentGroup = null;
    };

    for (const occ of sorted) {
        const start = new Date(occ.start_at);
        const startDateStr = start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' });
        
        let isMultiDay = false;
        if (occ.end_at && !occ.all_day) {
            const end = new Date(occ.end_at);
            const endDateStr = end.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit', month: '2-digit' });
            if (startDateStr !== endDateStr) isMultiDay = true;
        }

        if (occ.all_day || isMultiDay) {
            pushCurrentGroup();
            const formatted = formatOccurrenceShow(occ.start_at, occ.end_at, occ.all_day);
            results.push({
                date: formatted.date,
                time: formatted.time,
                monthShort: start.toLocaleDateString('pt-BR', { timeZone: tz, month: 'short' }),
                day: start.toLocaleDateString('pt-BR', { timeZone: tz, day: '2-digit' })
            });
            continue;
        }

        if (currentGroup && currentGroup.dateStr === startDateStr) {
            currentGroup.occurrences.push(occ);
        } else {
            pushCurrentGroup();
            currentGroup = { dateStr: startDateStr, dateObj: start, occurrences: [occ] };
        }
    }
    
    pushCurrentGroup();
    return results;
}
