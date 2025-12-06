import type { ReactNode } from 'react';
import { TrendingUp, TrendingDown, Minus } from 'lucide-react';

interface StatCardProps {
    title: string;
    value: string | number;
    icon?: ReactNode;
    trend?: {
        value: number;
        label: string;
    };
    color?: 'blue' | 'green' | 'purple' | 'orange' | 'red' | 'gray';
    onClick?: () => void;
}

const colorStyles = {
    blue: {
        bg: 'bg-blue-50',
        border: 'border-blue-200',
        iconBg: 'bg-blue-100',
        iconColor: 'text-blue-600',
        valueColor: 'text-blue-700',
    },
    green: {
        bg: 'bg-green-50',
        border: 'border-green-200',
        iconBg: 'bg-green-100',
        iconColor: 'text-green-600',
        valueColor: 'text-green-700',
    },
    purple: {
        bg: 'bg-purple-50',
        border: 'border-purple-200',
        iconBg: 'bg-purple-100',
        iconColor: 'text-purple-600',
        valueColor: 'text-purple-700',
    },
    orange: {
        bg: 'bg-orange-50',
        border: 'border-orange-200',
        iconBg: 'bg-orange-100',
        iconColor: 'text-orange-600',
        valueColor: 'text-orange-700',
    },
    red: {
        bg: 'bg-red-50',
        border: 'border-red-200',
        iconBg: 'bg-red-100',
        iconColor: 'text-red-600',
        valueColor: 'text-red-700',
    },
    gray: {
        bg: 'bg-white',
        border: 'border-gray-200',
        iconBg: 'bg-gray-100',
        iconColor: 'text-gray-600',
        valueColor: 'text-gray-900',
    },
};

export function StatCard({ title, value, icon, trend, color = 'gray', onClick }: StatCardProps) {
    const styles = colorStyles[color];

    const getTrendIcon = () => {
        if (!trend) return null;
        if (trend.value > 0) return <TrendingUp className="text-green-500" size={14} />;
        if (trend.value < 0) return <TrendingDown className="text-red-500" size={14} />;
        return <Minus className="text-gray-400" size={14} />;
    };

    const getTrendColor = () => {
        if (!trend) return '';
        if (trend.value > 0) return 'text-green-600';
        if (trend.value < 0) return 'text-red-600';
        return 'text-gray-500';
    };

    return (
        <div
            className={`${styles.bg} ${styles.border} border rounded-xl p-5 transition-all ${onClick ? 'cursor-pointer hover:shadow-md hover:-translate-y-0.5' : ''
                }`}
            onClick={onClick}
        >
            <div className="flex items-start justify-between">
                <div>
                    <p className="text-sm font-medium text-gray-500">{title}</p>
                    <p className={`text-3xl font-bold ${styles.valueColor} mt-1`}>{value}</p>
                    {trend && (
                        <div className={`flex items-center gap-1 mt-2 ${getTrendColor()}`}>
                            {getTrendIcon()}
                            <span className="text-sm font-medium">
                                {trend.value > 0 ? '+' : ''}{trend.value}%
                            </span>
                            <span className="text-xs text-gray-400">{trend.label}</span>
                        </div>
                    )}
                </div>
                {icon && (
                    <div className={`${styles.iconBg} p-3 rounded-xl`}>
                        <div className={styles.iconColor}>{icon}</div>
                    </div>
                )}
            </div>
        </div>
    );
}

interface StatGridProps {
    children: ReactNode;
    columns?: 2 | 3 | 4 | 5;
}

export function StatGrid({ children, columns = 4 }: StatGridProps) {
    const gridCols = {
        2: 'md:grid-cols-2',
        3: 'md:grid-cols-3',
        4: 'md:grid-cols-4',
        5: 'md:grid-cols-5',
    };

    return (
        <div className={`grid grid-cols-1 ${gridCols[columns]} gap-4`}>
            {children}
        </div>
    );
}
