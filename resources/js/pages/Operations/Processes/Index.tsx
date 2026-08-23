import React from 'react';
import { AppLayout } from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';

interface ProcessItem {
    id: number;
    protocol: string;
    subject: string;
    status: string;
    current_unit?: { id: number; name: string } | null;
}

interface PaginatedProcesses {
    data: ProcessItem[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

interface IndexProps {
    processes: PaginatedProcesses;
}

const statusLabels: Record<string, string> = {
    open: 'Aberto',
    in_progress: 'Em Andamento',
    completed: 'Concluído',
};

const statusColors: Record<string, string> = {
    open: 'bg-blue-100 text-blue-800',
    in_progress: 'bg-yellow-100 text-yellow-800',
    completed: 'bg-green-100 text-green-800',
};

export default function Index({ processes }: IndexProps) {
    return (
        <>
            <Head title="Processos" />
            <div className="max-w-7xl mx-auto">
                <div className="flex justify-between items-center mb-6">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Processos</h1>
                    <Link href="/processes/create" className="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium">
                        + Novo Processo
                    </Link>
                </div>

                <div className="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-lg p-4 mb-6">
                    <form className="flex gap-4 items-end" method="GET" action="/processes">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
                            <select name="status" className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 shadow-sm text-sm">
                                <option value="">Todos</option>
                                <option value="open">Aberto</option>
                                <option value="in_progress">Em Andamento</option>
                                <option value="completed">Concluído</option>
                            </select>
                        </div>
                        <button type="submit" className="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 text-sm transition-colors">Filtrar</button>
                    </form>
                </div>

                {/* Mobile Cards */}
                <div className="md:hidden space-y-3">
                    {processes.data.length === 0 ? (
                        <div className="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-8 text-center">
                            <p className="text-gray-500 dark:text-gray-400">Nenhum processo encontrado.</p>
                        </div>
                    ) : (
                        processes.data.map((process) => (
                            <Link key={process.id} href={`/processes/${process.id}`} className="block bg-white dark:bg-gray-800 shadow-sm rounded-lg p-4 hover:shadow-md transition-shadow">
                                <div className="flex justify-between items-start mb-2">
                                    <span className="text-sm font-mono text-gray-600 dark:text-gray-400">{process.protocol}</span>
                                    <span className={`px-2 py-1 text-xs font-medium rounded-full ${statusColors[process.status] || 'bg-gray-100 text-gray-700'}`}>
                                        {statusLabels[process.status] || process.status}
                                    </span>
                                </div>
                                <h3 className="text-sm font-semibold text-gray-900 dark:text-white">{process.subject}</h3>
                                {process.current_unit?.name && (
                                    <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">📁 {process.current_unit.name}</p>
                                )}
                            </Link>
                        ))
                    )}
                </div>

                {/* Desktop Table */}
                <div className="hidden md:block bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-lg">
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead>
                                <tr>
                                    <th className="px-6 py-3 bg-gray-50 dark:bg-gray-700 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Protocolo</th>
                                    <th className="px-6 py-3 bg-gray-50 dark:bg-gray-700 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Assunto</th>
                                    <th className="px-6 py-3 bg-gray-50 dark:bg-gray-700 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Unidade Atual</th>
                                    <th className="px-6 py-3 bg-gray-50 dark:bg-gray-700 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                    <th className="px-6 py-3 bg-gray-50 dark:bg-gray-700 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {processes.data.map((process) => (
                                    <tr key={process.id}>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{process.protocol}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{process.subject}</td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{process.current_unit?.name || '-'}</td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className={`px-2 py-1 text-xs font-medium rounded-full ${statusColors[process.status] || 'bg-gray-100 text-gray-700'}`}>
                                                {statusLabels[process.status] || process.status}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <Link href={`/processes/${process.id}`} className="text-blue-600 hover:text-blue-900">Ver / Tramitar</Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}

Index.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
