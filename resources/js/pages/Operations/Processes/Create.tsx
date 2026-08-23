import React from 'react';
import { AppLayout } from '@/layouts/AppLayout';
import { Head, useForm } from '@inertiajs/react';

interface Unit {
    id: number;
    name: string;
}

interface ActionData {
    id: number;
    title: string;
    description: string | null;
}

interface CreateProps {
    units: Unit[];
    action: ActionData | null;
}

export default function Create({ units, action }: CreateProps) {
    const { data, setData, post, processing } = useForm({
        subject: action ? `Processo originado da ação: ${action.title}` : '',
        description: action ? (action.description || '') : '',
        action_id: action ? String(action.id) : '',
        origin_unit_id: '',
        current_unit_id: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/processes');
    };

    return (
        <>
            <Head title="Novo Processo" />
            <div className="max-w-3xl mx-auto">
                <div className="mb-6">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Novo Processo</h1>
                </div>
                <div className="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <form onSubmit={submit}>
                        <div className="mb-4">
                            <label className="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2">Assunto</label>
                            <input type="text" value={data.subject} onChange={e => setData('subject', e.target.value)} className="shadow border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-200 dark:bg-gray-700 dark:border-gray-600" required />
                        </div>
                        <div className="mb-4">
                            <label className="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2">Unidade de Origem / Atual</label>
                            <select value={data.origin_unit_id} onChange={e => {
                                setData('origin_unit_id', e.target.value);
                                setData('current_unit_id', e.target.value);
                            }} className="shadow border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-200 dark:bg-gray-700 dark:border-gray-600" required>
                                <option value="">Selecione...</option>
                                {units.map(u => <option key={u.id} value={u.id}>{u.name}</option>)}
                            </select>
                        </div>
                        <button type="submit" disabled={processing} className="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50 transition-colors">
                            Salvar Processo
                        </button>
                    </form>
                </div>
            </div>
        </>
    );
}

Create.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
