import { Badge } from '@/components/ui/badge';
import type { OrderStatusValue } from '@/types/order';

type OrderStatusBadgeProps = {
    status: OrderStatusValue;
};

const statusConfig: Record<
    OrderStatusValue,
    {
        label: string;
        variant: 'default' | 'secondary' | 'destructive' | 'outline';
    }
> = {
    pending_confirmation: {
        label: 'Menunggu Konfirmasi',
        variant: 'secondary',
    },
    approved: {
        label: 'Disetujui',
        variant: 'default',
    },
    rejected: {
        label: 'Ditolak',
        variant: 'destructive',
    },
    cancelled: {
        label: 'Dibatalkan',
        variant: 'outline',
    },
    expired: {
        label: 'Kedaluwarsa',
        variant: 'outline',
    },
    completed: {
        label: 'Selesai',
        variant: 'default',
    },
};

export default function OrderStatusBadge({ status }: OrderStatusBadgeProps) {
    const config = statusConfig[status] ?? {
        label: status,
        variant: 'outline' as const,
    };

    return <Badge variant={config.variant}>{config.label}</Badge>;
}
