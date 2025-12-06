import { Loader2 } from 'lucide-react';

interface PageLoaderProps {
    message?: string;
}

export function PageLoader({ message = 'Cargando...' }: PageLoaderProps) {
    return (
        <div className="flex flex-col items-center justify-center min-h-[400px] p-8">
            <div className="relative">
                <div className="w-16 h-16 border-4 border-blue-200 rounded-full animate-spin border-t-blue-600"></div>
                <Loader2 className="absolute inset-0 m-auto text-blue-600 animate-pulse" size={24} />
            </div>
            <p className="mt-4 text-gray-500 font-medium">{message}</p>
        </div>
    );
}

export function TableLoader() {
    return (
        <div className="animate-pulse space-y-4">
            <div className="h-10 bg-gray-200 rounded"></div>
            {[1, 2, 3, 4, 5].map((i) => (
                <div key={i} className="h-14 bg-gray-100 rounded"></div>
            ))}
        </div>
    );
}

export function CardLoader() {
    return (
        <div className="animate-pulse">
            <div className="h-6 bg-gray-200 rounded w-1/3 mb-4"></div>
            <div className="h-20 bg-gray-100 rounded"></div>
        </div>
    );
}
