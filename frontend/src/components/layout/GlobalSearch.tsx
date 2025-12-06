import { useState, useRef, useEffect } from 'react';
import { Search, X, FileText, Users, GraduationCap, Building2 } from 'lucide-react';

interface SearchResult {
    id: string;
    type: 'estudiante' | 'docente' | 'matricula' | 'sede';
    title: string;
    subtitle: string;
    link: string;
}

// Mock de resultados de búsqueda
const mockSearch = (query: string): SearchResult[] => {
    if (!query || query.length < 2) return [];

    const results: SearchResult[] = [
        { id: '1', type: 'estudiante', title: 'García López, Juan Carlos', subtitle: 'EST-001 • Computación', link: '/matricula/estudiantes' },
        { id: '2', type: 'estudiante', title: 'Martínez Ruiz, María Elena', subtitle: 'EST-002 • Enfermería', link: '/matricula/estudiantes' },
        { id: '3', type: 'docente', title: 'Prof. Roberto Sánchez', subtitle: 'Matemáticas', link: '/planificacion/docentes' },
        { id: '4', type: 'sede', title: 'Sede Central', subtitle: 'Av. Principal 123', link: '/institucion/sedes' },
    ];

    return results.filter(r =>
        r.title.toLowerCase().includes(query.toLowerCase()) ||
        r.subtitle.toLowerCase().includes(query.toLowerCase())
    );
};

const iconMap = {
    estudiante: GraduationCap,
    docente: Users,
    matricula: FileText,
    sede: Building2,
};

const colorMap = {
    estudiante: 'text-blue-600 bg-blue-50',
    docente: 'text-green-600 bg-green-50',
    matricula: 'text-purple-600 bg-purple-50',
    sede: 'text-orange-600 bg-orange-50',
};

export function GlobalSearch() {
    const [query, setQuery] = useState('');
    const [isOpen, setIsOpen] = useState(false);
    const [results, setResults] = useState<SearchResult[]>([]);
    const inputRef = useRef<HTMLInputElement>(null);
    const containerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
                setIsOpen(false);
            }
        };

        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    useEffect(() => {
        const handler = setTimeout(() => {
            setResults(mockSearch(query));
        }, 200);

        return () => clearTimeout(handler);
    }, [query]);

    const handleFocus = () => {
        setIsOpen(true);
    };

    const handleClear = () => {
        setQuery('');
        setResults([]);
        inputRef.current?.focus();
    };

    return (
        <div ref={containerRef} className="relative">
            <div className="relative">
                <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
                <input
                    ref={inputRef}
                    type="text"
                    placeholder="Buscar estudiantes, docentes, sedes..."
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    onFocus={handleFocus}
                    className="w-80 pl-10 pr-10 py-2 bg-gray-100 border border-transparent rounded-lg focus:outline-none focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-all"
                />
                {query && (
                    <button
                        onClick={handleClear}
                        className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                    >
                        <X size={16} />
                    </button>
                )}
            </div>

            {/* Resultados */}
            {isOpen && query.length >= 2 && (
                <div className="absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-xl border border-gray-200 max-h-96 overflow-y-auto z-50 animate-scale-in">
                    {results.length > 0 ? (
                        <div className="py-2">
                            {results.map((result) => {
                                const Icon = iconMap[result.type];
                                return (
                                    <a
                                        key={result.id}
                                        href={result.link}
                                        className="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 transition-colors"
                                    >
                                        <div className={`p-2 rounded-lg ${colorMap[result.type]}`}>
                                            <Icon size={18} />
                                        </div>
                                        <div>
                                            <p className="font-medium text-gray-900">{result.title}</p>
                                            <p className="text-sm text-gray-500">{result.subtitle}</p>
                                        </div>
                                    </a>
                                );
                            })}
                        </div>
                    ) : (
                        <div className="py-8 text-center text-gray-500">
                            <Search className="mx-auto text-gray-300" size={32} />
                            <p className="mt-2">No se encontraron resultados</p>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
