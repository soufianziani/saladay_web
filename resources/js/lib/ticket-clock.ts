export function pcLocalDateTime(now = new Date()): string {
    const pad = (value: number) => String(value).padStart(2, '0');
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
}

export function formatTicketDate(now = new Date()): string {
    return formatPosDate(pcLocalDateTime(now));
}

export function formatPosDate(value: string): string {
    const local = /^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}:\d{2})(?::(\d{2}))?)?$/.exec(value);
    if (!local) {
        const instant = new Date(value);
        return Number.isNaN(instant.getTime()) ? '—' : formatTicketDate(instant);
    }

    const [, year, month, day, time, seconds] = local;
    return `${day}/${month}/${year}${time ? ` ${time}:${seconds ?? '00'}` : ''}`;
}

export function ticketClockHeaders(now?: Date) {
    return { 'X-POS-Local-DateTime': pcLocalDateTime(now) };
}
