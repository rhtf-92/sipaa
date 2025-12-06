import { Component } from 'react';
import type { ReactNode } from 'react';
import { AlertTriangle, RefreshCw } from 'lucide-react';
import { Button } from './Button';

interface Props {
    children: ReactNode;
    fallback?: ReactNode;
}

interface State {
    hasError: boolean;
    error?: Error;
}

export class ErrorBoundary extends Component<Props, State> {
    constructor(props: Props) {
        super(props);
        this.state = { hasError: false };
    }

    static getDerivedStateFromError(error: Error): State {
        return { hasError: true, error };
    }

    componentDidCatch(error: Error, errorInfo: React.ErrorInfo) {
        console.error('Error caught by boundary:', error, errorInfo);
    }

    handleReset = () => {
        this.setState({ hasError: false, error: undefined });
    };

    render() {
        if (this.state.hasError) {
            if (this.props.fallback) {
                return this.props.fallback;
            }

            return (
                <div className="flex flex-col items-center justify-center min-h-[400px] p-8">
                    <div className="bg-red-50 border border-red-200 rounded-xl p-8 max-w-md text-center">
                        <AlertTriangle className="mx-auto text-red-500 mb-4" size={48} />
                        <h2 className="text-xl font-bold text-red-800 mb-2">
                            Algo salió mal
                        </h2>
                        <p className="text-red-600 mb-4">
                            Ha ocurrido un error inesperado. Por favor, intenta recargar la página.
                        </p>
                        {this.state.error && (
                            <p className="text-sm text-red-500 mb-4 font-mono bg-red-100 p-2 rounded">
                                {this.state.error.message}
                            </p>
                        )}
                        <div className="flex gap-2 justify-center">
                            <Button onClick={this.handleReset} variant="outline">
                                <RefreshCw size={16} className="mr-2" />
                                Reintentar
                            </Button>
                            <Button onClick={() => window.location.reload()}>
                                Recargar página
                            </Button>
                        </div>
                    </div>
                </div>
            );
        }

        return this.props.children;
    }
}
