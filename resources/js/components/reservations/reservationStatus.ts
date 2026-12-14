import type { ReservationStatus } from '@/types/reservation';

export const STATUS_LABELS: Record<ReservationStatus, string> = {
    pending: 'Pending',
    approved: 'Approved',
    ready_for_pickup: 'Ready for Pickup',
    fulfilled: 'Fulfilled',
    rejected: 'Rejected',
    cancelled: 'Cancelled',
    expired: 'Expired',
};

export const STATUS_STYLES: Record<
    ReservationStatus,
    { lightBg: string; lightColor: string; darkBg: string; darkColor: string }
> = {
    pending: {
        lightBg: '#fef3c7',
        lightColor: '#92400e',
        darkBg: 'rgba(245, 158, 11, 0.16)',
        darkColor: '#fcd34d',
    },
    approved: {
        lightBg: '#e0f2fe',
        lightColor: '#075985',
        darkBg: 'rgba(14, 165, 233, 0.16)',
        darkColor: '#7dd3fc',
    },
    ready_for_pickup: {
        lightBg: '#dcfce7',
        lightColor: '#166534',
        darkBg: 'rgba(34, 197, 94, 0.16)',
        darkColor: '#86efac',
    },
    fulfilled: {
        lightBg: '#f4f4f5',
        lightColor: '#18181b',
        darkBg: '#27272a',
        darkColor: '#fafafa',
    },
    rejected: {
        lightBg: '#fee2e2',
        lightColor: '#991b1b',
        darkBg: 'rgba(239, 68, 68, 0.16)',
        darkColor: '#fca5a5',
    },
    cancelled: {
        lightBg: '#f4f4f5',
        lightColor: '#52525b',
        darkBg: '#27272a',
        darkColor: '#a1a1aa',
    },
    expired: {
        lightBg: '#f4f4f5',
        lightColor: '#71717a',
        darkBg: '#27272a',
        darkColor: '#a1a1aa',
    },
};

export const formatDate = (isoString: string | null): string => {
    if (!isoString) return '—';
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return isoString;

    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    }).format(date);
};
