import React from 'react';
import { AppLayout } from '@/layouts/AppLayout';
import { Head, useForm, router, usePage } from '@inertiajs/react';

interface Unit {
    id: number;
    name: string;
}

interface Document {
    id: number;
    original_name: string;
}

interface HistoryEntry {
    id: number;
    action_type: string;
    observation: string | null;
    created_at: string;
}

interface ProcessData {
    id: number;
    protocol: string;
    subject: string;
    description: string | null;
    status: string;
    current_unit?: { id: number; name: string } | null;
    documents: Document[];
    histories: HistoryEntry[];
}

interface ShowProps {
    process: ProcessData;
}

interface PageProps {
    units?: Unit[];
    [key: string]: unknown;
}

export default function Show({ process }: ShowProps) {
    const { props } = usePage<PageProps>();
    const units = props.units || [];

    const tramitarForm = useForm({
        destination_unit_id: '',
        observation: '',
    });

    const tramitar = (e: React.FormEvent) => {
        e.preventDefault();
        tramitarForm.post(`/processes/${process.id}/tramitar`);
    };

    const concluir = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(`/processes/${process.id}/concluir`);
    };

    const uploadDoc = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const form = e.currentTarget;
        const formData = new FormData(form);
        router.post(`/processes/${process.id}/documents`, formData, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <>
            <Head title={`Processo ${process.protocol}`} />
            <div className="max-w-5xl mx-auto space-y-6">
                <div className="mb-6">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Processo {process.protocol}</h1>
                </div>

                <div className="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 className="text-xl font-medium text-gray-900 dark:text-white">{process.subject}</h3>
                    <p className="mt-2 text-gray-600 dark:text-gray-400">Unidade Atual: {process.current_unit?.name || '-'}</p>
                    <p className="mt-2 text-gray-600 dark:text-gray-400">Status: {process.status}</p>
                    {process.description && <p className="mt-4 text-gray-700 dark:text-gray-300">{process.description}</p>}
                </div>

                {process.status !== 'completed' && (
                    <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                        <div className="flex justify-between items-center mb-4">
                            <h3 className="text-lg font-medium text-gray-900 dark:text-white">Tramitar Processo</h3>
                            <form onSubmit={concluir}>
                                <button type="submit" className="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 text-sm transition-colors">
                                    Concluir Processo
                                </button>
                            </form>
                        </div>
                        <form onSubmit={tramitar}>
                            <div className="mb-4">
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2">Unidade de Destino</label>
                                {units.length > 0 ? (
                                    <select
                                        value={tramitarForm.data.destination_unit_id}
                                        onChange={e => tramitarForm.setData('destination_unit_id', e.target.value)}
                                        className="shadow border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-200 dark:bg-gray-700 dark:border-gray-600"
                                        required
                                    >
                                        <option value="">Selecione...</option>
                                        {units.map(u => <option key={u.id} value={u.id}>{u.name}</option>)}
                                    </select>
                                ) : (
                                    <input
                                        type="number"
                                        placeholder="ID da Unidade Destino"
                                        value={tramitarForm.data.destination_unit_id}
                                        onChange={e => tramitarForm.setData('destination_unit_id', e.target.value)}
                                        className="shadow border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-200 dark:bg-gray-700 dark:border-gray-600"
                                        required
                                    />
                                )}
                            </div>
                            <div className="mb-4">
                                <label className="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2">Observação</label>
                                <textarea value={tramitarForm.data.observation} onChange={e => tramitarForm.setData('observation', e.target.value)} className="shadow border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-200 dark:bg-gray-700 dark:border-gray-600"></textarea>
                            </div>
                            <button type="submit" disabled={tramitarForm.processing} className="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50 text-sm transition-colors">
                                Enviar
                            </button>
                        </form>
                    </div>
                )}

                <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 className="text-lg font-medium text-gray-900 dark:text-white mb-4">Documentos</h3>
                    {process.documents && process.documents.length > 0 ? (
                        <ul className="mb-6 space-y-2 border-b dark:border-gray-700 pb-4">
                            {process.documents.map(doc => (
                                <li key={doc.id} className="flex justify-between items-center bg-gray-50 dark:bg-gray-700 p-3 rounded">
                                    <p className="font-medium text-gray-900 dark:text-white text-sm">{doc.original_name}</p>
                                    <a href={`/processes/${process.id}/documents/${doc.id}`} className="text-blue-600 hover:text-blue-800 text-sm">Baixar</a>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="mb-6 text-gray-500 dark:text-gray-400 text-sm">Nenhum documento.</p>
                    )}

                    {process.status !== 'completed' && (
                        <form onSubmit={uploadDoc} encType="multipart/form-data">
                            <h4 className="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Novo Documento</h4>
                            <div className="flex items-center gap-4">
                                <input type="file" name="file" required className="text-sm" />
                                <button type="submit" className="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 text-sm transition-colors">
                                    Enviar
                                </button>
                            </div>
                        </form>
                    )}
                </div>

                <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 className="text-lg font-medium text-gray-900 dark:text-white mb-4">Histórico</h3>
                    <ul className="space-y-4">
                        {process.histories?.map(history => (
                            <li key={history.id} className="border-l-2 border-gray-200 dark:border-gray-600 pl-4">
                                <p className="text-xs text-gray-500 dark:text-gray-400">{new Date(history.created_at).toLocaleString('pt-BR')}</p>
                                <p className="font-medium text-gray-800 dark:text-gray-200 text-sm">{history.action_type}</p>
                                {history.observation && <p className="text-sm text-gray-600 dark:text-gray-400">{history.observation}</p>}
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </>
    );
}

Show.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
